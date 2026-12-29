<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module;

use Dagger\Client;
use Dagger\Directory;
use Dagger\GraphQl\QueryBuilderChain;
use Dagger\Id;
use Dagger\Module\ValueCodec;
use Dagger\Platform;
use Dagger\Tests\Unit\Module\State\Accessors;
use Dagger\Tests\Unit\Module\State\Blank;
use Dagger\Tests\Unit\Module\State\Build;
use Dagger\Tests\Unit\Module\State\Node;
use Dagger\Tests\Unit\Module\State\Untyped;
use Dagger\Tests\Unit\Module\State\Version;
use Dagger\ValueObject\Type;
use DaggerModule\Mode;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Throwable;

/** The state of an object, which the engine keeps as JSON between two calls. */
#[Group('unit')]
#[CoversClass(ValueCodec::class)]
class ObjectStateTest extends TestCase
{
    #[Test, DataProvider('provideObjects')]
    public function itRestoresAnObjectAsItWasSaved(object $object): void
    {
        self::assertEquals($object, $this->restore($object::class, $this->save($object)));
    }

    /** @return Generator<string, array{object}> */
    public static function provideObjects(): Generator
    {
        yield 'readonly, promoted and private properties' => [new Build('one', cached: true)];
        yield 'private property of a parent' => [(new Build('one'))->withSecret('changed')];
        yield 'nested plain objects' => [new Build('one', new Version('2', new Version('1')))];
        yield 'object without properties' => [new Blank()];
        yield 'accessors of another type' => [new Accessors()];

        foreach (
            [
                'whole float' => ['ratio' => 2.0],
                'float' => ['ratio' => 0.1 + 0.2],
                'int of a union' => ['id' => 12],
                'numeric string of a union' => ['id' => '12'],
                'enum' => ['mode' => Mode::Slow],
                'scalar' => ['platform' => new Platform('linux/amd64')],
                'immutable date' => ['startedAt' => new DateTimeImmutable('2024-01-02T03:04:05+02:00')],
                'mutable date' => ['endedAt' => new DateTime('2024-01-02T03:04:05+02:00')],
                'interval' => ['timeout' => new DateInterval('P1Y2M3DT4H5M6S')],
                'nested object without properties' => ['blank' => new Blank()],
            ] as $name => $properties
        ) {
            $build = new Build('one');
            foreach ($properties as $property => $value) {
                $build->$property = $value;
            }

            yield $name => [$build];
        }
    }

    #[Test]
    public function itSavesTheValuesOfEveryProperty(): void
    {
        $version = new Version('1');
        $version->mode = Mode::Fast;
        $version->platform = new Platform('linux/amd64');
        $version->source = $this->directory();

        $build = new Build('one', $version);
        $build->ratio = 2.0;
        $build->source = $this->directory();
        $build->blank = new Blank();
        $build->startedAt = new DateTimeImmutable('2024-01-02T03:04:05.678+02:00');

        $saved = json_decode($this->save($build), true);
        unset($saved['built']);

        self::assertEquals(
            [
                'title' => '* one',
                'version' => [
                    'label' => 'v1',
                    'mode' => 'Fast',
                    'platform' => 'linux/amd64',
                    'source' => 'the-id',
                    'previous' => null,
                ],
                'cached' => false,
                'attempts' => 0,
                'secret' => 'default',
                'ratio' => 2.0,
                'id' => 0,
                'mode' => null,
                'platform' => null,
                'source' => 'the-id',
                'startedAt' => '2024-01-02T03:04:05+02:00',
                'endedAt' => null,
                'timeout' => null,
                'blank' => [],
            ],
            $saved,
        );
    }

    #[Test, DataProvider('provideEncoded')]
    public function itEncodes(string $expected, mixed $value): void
    {
        self::assertSame($expected, $this->save($value));
    }

    /** @return Generator<string, array{string, mixed}> */
    public static function provideEncoded(): Generator
    {
        yield 'object without properties' => ['{}', new Blank()];
        yield 'list of objects without properties' => ['[{}]', [new Blank()]];
        yield 'whole float' => ['2.0', 2.0];
        yield 'empty array beside an object' => ['{"a":[],"b":{}}', ['a' => [], 'b' => new Blank()]];
        yield 'map' => ['{"a":null}', ['a' => null]];
        yield 'enum in a map' => ['{"a":"Fast"}', ['a' => Mode::Fast]];
        yield 'text' => ['"\u00e9\/\u001b\""', "é/\e\""];
    }

    #[Test]
    public function itLoadsTheIdsANestedPlainObjectHolds(): void
    {
        $build = $this->restore(Build::class, '{"version":{"label":"v1","source":"the-id"}}');
        $version = $build->version();

        self::assertInstanceOf(Directory::class, $version->source);
    }

    #[Test]
    public function itKeepsTheOffsetOfADate(): void
    {
        $build = $this->restore(Build::class, '{"startedAt":"2024-01-02T03:04:05+02:00"}');

        self::assertSame('2024-01-02T03:04:05+02:00', $build->startedAt->format(DateTimeInterface::ATOM));
    }

    #[Test]
    public function itLeavesAPropertyWithoutStateAsDeclared(): void
    {
        $build = $this->restore(Build::class, '{}');

        self::assertSame(0.5, $build->ratio);
        self::assertFalse((new ReflectionProperty(Build::class, 'title'))->isInitialized($build));
    }

    #[Test]
    public function itSavesNoUninitialisedProperty(): void
    {
        $saved = json_decode($this->save($this->restore(Build::class, '{}')), true);

        self::assertArrayNotHasKey('title', $saved);
    }

    #[Test]
    public function itIgnoresStateWithoutAProperty(): void
    {
        self::assertEquals(new Blank(), $this->restore(Blank::class, '{"removed":1}'));
    }

    #[Test]
    public function itReadsAnEmptyEnumCaseAsNull(): void
    {
        self::assertNull($this->restore(Build::class, '{"mode":""}')->mode);
    }

    #[Test]
    public function itSavesAnObjectHeldTwice(): void
    {
        $node = new Node();

        self::assertSame(
            '[{"parent":null,"child":null},{"parent":null,"child":null}]',
            $this->save([$node, $node]),
        );
    }

    #[Test]
    public function itRestoresAReferenceToAnEnclosingObjectAsNull(): void
    {
        $node = new Node();
        $node->child = new Node();
        $node->child->parent = $node;

        $restored = $this->restore(Node::class, $this->save($node));

        self::assertNotNull($restored->child);
        self::assertNull($restored->child->parent);
    }

    #[Test, DataProvider('provideRefused')]
    public function itRefuses(string $state, string $message): void
    {
        self::expectException(Throwable::class);
        self::expectExceptionMessage($message);

        $this->restore(Build::class, $state);
    }

    /** @return Generator<string, array{string, string}> */
    public static function provideRefused(): Generator
    {
        yield 'null for a non-nullable property' => ['{"ratio":null}', 'ratio'];
        yield 'text for an object' => ['{"version":"v1"}', 'Version'];
        yield 'unknown enum case' => ['{"mode":"Medium"}', "'Fast', 'Slow'"];
        yield 'int for an enum' => ['{"mode":1}', 'int'];
        yield 'int for a scalar' => ['{"platform":1}', 'int'];
        yield 'int for an ID' => ['{"version":{"source":1}}', 'int'];
        yield 'text that is no date' => ['{"startedAt":"yesterday"}', 'yesterday'];
        yield 'date without a time' => ['{"startedAt":"2024-01-02"}', '2024-01-02'];
        yield 'text that is no interval' => ['{"timeout":"soon"}', 'interval'];
    }

    #[Test]
    public function itCastsAValueOfAnotherType(): void
    {
        $build = $this->restore(Build::class, '{"attempts":"abc","ratio":"1.5","cached":"false","title":7}');

        self::assertSame(0, $build->attempts());
        self::assertSame(1.5, $build->ratio);
        self::assertTrue($build->isCached());
        self::assertSame('7', $build->title);
    }

    #[Test, DataProvider('provideUntyped')]
    public function itRefusesAnUntypedProperty(string $state): void
    {
        self::expectExceptionMessage('You must define a type');

        $this->restore(Untyped::class, $state);
    }

    /** @return Generator<string, array{string}> */
    public static function provideUntyped(): Generator
    {
        yield 'array' => ['{"options":["a"]}'];
        yield 'mixed' => ['{"anything":1}'];
    }

    #[Test]
    public function itSavesAndRestoresStaticProperties(): void
    {
        Build::$built = 3;
        $saved = $this->save(new Build('one'));
        Build::$built = 0;

        $this->restore(Build::class, $saved);

        self::assertSame(3, Build::$built);
        Build::$built = 0;
    }

    private function save(mixed $value): string
    {
        return $this->codec()->encode($value);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function restore(string $class, string $state): object
    {
        return $this->codec()->decode(json_decode($state, true, flags: JSON_THROW_ON_ERROR), new Type($class));
    }

    private function directory(): Directory
    {
        $directory = self::createStub(Directory::class);
        $directory->method('id')->willReturn(new Id('the-id'));

        return $directory;
    }

    private function codec(): ValueCodec
    {
        $client = self::createStub(Client::class);
        $client->method('loadObjectFromId')->willReturnCallback(
            static fn(string $class) => new $class($client, new QueryBuilderChain()),
        );

        return ValueCodec::forClient($client);
    }
}
