<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module;

use Dagger\Client;
use Dagger\Module\CallDispatcher;
use Dagger\Module\Description;
use Dagger\Module\InterfaceClients;
use Dagger\Module\ValueCodec;
use Dagger\ModuleNaming;
use Dagger\Service\PropertyHooks as Hooks;
use Dagger\Service\Serialisation\StoredProperties;
use Dagger\ValueObject\DaggerObject;
use Dagger\ValueObject\ListOfType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

#[Group('unit')]
#[RequiresPhp('>= 8.4.0')]
#[CoversClass(Hooks::class)]
#[CoversClass(StoredProperties::class)]
class PropertyHooksTest extends TestCase
{
    private const STATE = [
        'tag' => 'latest',
        'names' => [],
        'label' => 'raw',
        'internal' => 'raw',
        'sealed' => 'sealed',
        'registry' => 'docker.io',
    ];

    #[Test]
    public function itExposesAPropertyWithAGetHookAsAFunctionAndAnyOtherAsAField(): void
    {
        [$object] = Description::fromDirectory(__DIR__ . '/PropertyHooks')->objects;

        self::assertSame(['tag', 'names', 'sealed'], array_keys($object->daggerFields));
        self::assertSame(
            ['label', 'reference', 'parts', 'failing', 'inherited', 'describe'],
            array_keys($object->daggerFunctions),
        );
        self::assertSame('Where the image is.', $object->daggerFunctions['reference']->description);
        self::assertSame([], $object->daggerFunctions['reference']->arguments);
        self::assertInstanceOf(ListOfType::class, $object->daggerFunctions['parts']->returnType);
    }

    #[Test]
    public function itKeepsOnlyStoredValuesInTheStateWithoutRunningAHook(): void
    {
        self::assertEquals(self::STATE, json_decode($this->call(null, ''), true));
    }

    #[Test, DataProvider('provideCalls')]
    public function itRestoresTheStateWithoutRunningAHook(string $expected, string $function): void
    {
        $state = json_encode(['tag' => 'v1', 'names' => ['a']] + self::STATE, JSON_THROW_ON_ERROR);

        self::assertSame($expected, json_decode($this->call($state, $function), true));
    }

    /** @return Generator<string, array{string, string}> */
    public static function provideCalls(): Generator
    {
        yield 'method' => ['docker.io v1 <raw> a', 'describe'];
        yield 'get hook over a stored value' => ['<raw>', 'label'];
        yield 'virtual property' => ['docker.io:v1', 'reference'];
        yield 'inherited virtual property' => [PropertyHooks\Hooked::class, 'inherited'];
    }

    #[Test]
    public function itReadsAListWithGapsFromAVirtualProperty(): void
    {
        self::assertSame(['docker.io', 'latest'], json_decode($this->call('{}', 'parts'), true));
    }

    #[Test]
    public function itIgnoresAVirtualPropertyInAnOlderState(): void
    {
        self::assertSame('"docker.io:latest"', $this->call('{"reference":"old","parts":["old"]}', 'reference'));
    }

    #[Test]
    public function itLetsTheErrorOfAHookThrough(): void
    {
        self::expectExceptionMessage('the hook ran');

        $this->call('{}', 'failing');
    }

    #[Test]
    public function itDoesNotCallAVirtualPropertyWithoutTheAttribute(): void
    {
        self::expectExceptionMessage('has no function hidden');

        $this->call('{}', 'hidden');
    }

    /** @param class-string $class */
    #[Test, DataProvider('provideRefused')]
    public function itRefuses(string $class, string $message): void
    {
        self::expectExceptionMessage($message);

        DaggerObject::fromReflection(new ReflectionClass($class));
    }

    /** @return Generator<string, array{class-string, string}> */
    public static function provideRefused(): Generator
    {
        yield 'only a set hook' => [
            Unsupported\WriteOnlyProperty::class,
            'WriteOnlyProperty::$value\' is exposed, but it only has a set hook',
        ];
        yield 'a property and a method of the same name' => [
            Unsupported\PropertyNamedAsMethod::class,
            'A property and a method are both exposed as \'value\'',
        ];
    }

    #[Test]
    public function itRefusesAPropertyInAModuleInterface(): void
    {
        self::expectExceptionMessage('has the property $value; declare a method instead');

        InterfaceClients::render(
            DaggerObject::fromReflection(new ReflectionClass(Unsupported\InterfaceProperty::class)),
            self::createStub(ModuleNaming::class),
        );
    }

    private function call(?string $state, string $function): string
    {
        $dispatcher = new CallDispatcher(
            ValueCodec::forClient(self::createStub(Client::class)),
            __NAMESPACE__ . '\PropertyHooks',
        );

        return $dispatcher->call('Hooked', $state, $function, '{}');
    }
}
