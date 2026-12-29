<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module;

use ArrayObject;
use Dagger\Client;
use Dagger\Client\IdAble;
use Dagger\Container;
use Dagger\GraphQl\QueryBuilderChain;
use Dagger\Id;
use Dagger\Module\UnionProperty;
use Dagger\Module\UnionSubscriber;
use Dagger\Module\ValueCodec;
use Dagger\Platform;
use Dagger\Tests\Unit\Module\Union\Base;
use Dagger\Tests\Unit\Module\Union\Blank;
use Dagger\Tests\Unit\Module\Union\Child;
use Dagger\Tests\Unit\Module\Union\Holder;
use Dagger\Tests\Unit\Module\Union\IntersectionHolder;
use Dagger\Tests\Unit\Module\Union\Leaf;
use Dagger\Tests\Unit\Module\Union\OtherLeaf;
use Dagger\Tests\Unit\Module\Union\PlainHolder;
use Dagger\ValueObject\Type;
use DaggerModule\Mode;
use DaggerModule\Shape;
use DateTimeImmutable;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

use function json_decode;

#[Group('unit')]
#[CoversClass(UnionProperty::class)]
#[CoversClass(UnionSubscriber::class)]
#[CoversClass(ValueCodec::class)]
class UnionPropertyTest extends TestCase
{
    private function codec(): ValueCodec
    {
        $client = self::createStub(Client::class);
        $client->method('loadObjectFromId')->willReturnCallback(
            static fn(string $class, Id $id) => new $class($client, new QueryBuilderChain()),
        );

        return ValueCodec::forClient($client);
    }

    /**
     * @template T of object
     * @param T $holder
     * @return T
     */
    private function afterOneCall(object $holder): object
    {
        $codec = $this->codec();

        return $codec->decode(json_decode($codec->encode($holder), true), new Type($holder::class));
    }

    /** @param array<string, mixed> $properties */
    #[Test, DataProvider('provideRestored')]
    public function itRestoresTheValueOfAUnion(array $properties): void
    {
        $holder = new Holder(...$properties);

        self::assertEquals($holder, $this->afterOneCall($holder));
    }

    /** @return Generator<string, array{array<string, mixed>}> */
    public static function provideRestored(): Generator
    {
        $leaf = new Leaf([Mode::Fast]);

        yield 'object beside a string' => [['objectOrString' => $leaf]];
        yield 'string beside an object' => [['objectOrString' => 'text']];
        yield 'object beside null' => [['objectOrNull' => $leaf]];
        yield 'object beside a string and null' => [['objectOrStringOrNull' => $leaf]];
        yield 'null beside an object and a string' => [['objectOrStringOrNull' => null]];
        yield 'object beside an enum' => [['objectOrEnum' => $leaf]];
        yield 'enum beside an object' => [['objectOrEnum' => Mode::Fast]];
        yield 'int beside an object and an enum' => [['objectOrEnum' => 3]];
        yield 'self' => [['selfOrString' => new Holder(objectOrString: $leaf)]];
        yield 'scalar beside an int' => [['scalarOrInt' => new Platform('linux/amd64')]];
        yield 'int among scalars' => [['scalars' => 3]];
        yield 'numeric string among scalars' => [['scalars' => '3']];
        yield 'bool among scalars' => [['scalars' => false]];
        yield 'null among scalars' => [['scalars' => null]];
        yield 'list beside a string' => [['listOrString' => [Mode::Slow, Mode::Fast]]];
        yield 'keyed array beside a string' => [['listOrString' => ['key' => 'Fast']]];
        yield 'string beside a list' => [['listOrString' => 'text']];
        yield 'array beside an object' => [['objectOrArray' => ['modes' => ['Fast']]]];
        yield 'string beside an enum' => [['enumOrString' => 'Fast']];
        yield 'object without properties' => [['blankOrInt' => new Blank()]];
        yield 'object beside an ID' => [['idOrObject' => $leaf]];
        yield 'string beside an ID' => [['idOrString' => 'the-id']];
    }

    #[Test]
    public function itRestoresAUnionWithoutADefault(): void
    {
        $holder = new Holder();
        $holder->withoutDefault = new Leaf([Mode::Fast]);

        self::assertEquals($holder->withoutDefault, $this->afterOneCall($holder)->withoutDefault);
    }

    #[Test]
    public function itRestoresAnIdBesideAnInt(): void
    {
        $container = self::createStub(Container::class);
        $container->method('id')->willReturn(new Id('the-id'));

        self::assertInstanceOf(Container::class, $this->afterOneCall(new Holder(idOrInt: $container))->idOrInt);
    }

    #[Test, DataProvider('provideRefused')]
    public function itRefusesToStoreAnObjectItCouldNotRestore(string $message, Holder $holder): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage($message);

        $this->codec()->encode($holder);
    }

    /** @return Generator<string, array{string, Holder}> */
    public static function provideRefused(): Generator
    {
        yield 'first of two objects' => ['Holder::$objects (', new Holder(objects: new Leaf())];
        yield 'scalar as a foreign interface' => [
            'Holder::$foreignInterfaceOrInt (',
            new Holder(foreignInterfaceOrInt: new Platform('linux/amd64')),
        ];
        yield 'scalar as a foreign interface beside an enum' => [
            'Holder::$foreignInterfaceOrEnum (',
            new Holder(foreignInterfaceOrEnum: new Platform('linux/amd64')),
        ];
        yield 'second of two objects' => ['Holder::$objects (', new Holder(objects: new OtherLeaf())];
        yield 'object beside an array' => ['Holder::$objectOrArray (', new Holder(objectOrArray: new Leaf())];
        yield 'enum beside a string' => ['Holder::$enumOrString (', new Holder(enumOrString: Mode::Fast)];
        yield 'date' => ['Holder::$dateOrInt (', new Holder(dateOrInt: new DateTimeImmutable())];
        yield 'subclass' => ['Holder::$objectOrString (', new Holder(objectOrString: new class extends Leaf {
        })];
        yield 'object in a class that is not a Dagger object' => [
            'PlainHolder::$objectOrString (',
            new Holder(plain: new PlainHolder(new Leaf())),
        ];
    }

    #[Test]
    public function itRefusesAnIdBesideAString(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('Holder::$idOrString (');

        $this->codec()->encode(new Holder(idOrString: self::createStub(Container::class)));
    }

    #[Test]
    public function itRefusesAStateThatFitsTwoObjects(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('Holder::$objects (');

        $this->codec()->decode(['objects' => ['label' => 'other']], new Type(Holder::class));
    }

    #[Test]
    public function itRefusesAListForAnObject(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('Holder::$blankOrInt (');

        $this->codec()->decode(['blankOrInt' => ['a', 'b']], new Type(Holder::class));
    }

    #[Test]
    public function itNamesTheObjectAndThePropertyItRefuses(): void
    {
        self::expectExceptionObject(new InvalidArgumentException(
            'The next call could not restore the ' . OtherLeaf::class . ' held by ' . Holder::class
            . '::$objects (' . Leaf::class . '|' . OtherLeaf::class . '|null); declare a single type',
        ));

        $this->codec()->encode(new Holder(objects: new OtherLeaf()));
    }

    #[Test]
    public function itDecodesAModuleInterfaceBesideAnInt(): void
    {
        /** @var Shape&IdAble&Stub $shape */
        $shape = self::createStubForIntersectionOfInterfaces([Shape::class, IdAble::class]);
        $shape->method('id')->willReturn(new Id('the-id'));
        $state = $this->codec()->encode(new Holder(interfaceOrInt: $shape));

        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('Shape exists; run dagger generate');

        $this->codec()->decode(json_decode($state, true), new Type(Holder::class));
    }

    #[Test]
    public function itRestoresAnInheritedUnionAndTheParentType(): void
    {
        $child = new Child();
        $child->inherited = new Leaf([Mode::Fast]);
        $child->parentOrInt = new Base();

        self::assertEquals($child, $this->afterOneCall($child));
    }

    #[Test]
    public function itRefusesAnObjectInAPrivatePropertyOfAParent(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('Base::$hidden (');

        $this->codec()->encode((new Child())->hide(new Leaf()));
    }

    #[Test]
    public function itLeavesAStaticPropertyAlone(): void
    {
        Holder::$shared = new Leaf();

        try {
            self::assertEquals(new Holder(), $this->afterOneCall(new Holder()));
        } finally {
            Holder::$shared = 'default';
        }
    }

    #[Test]
    public function itRestoresAnObjectBesideAnIntersection(): void
    {
        $holder = new IntersectionHolder(new Leaf([Mode::Fast]));

        self::assertEquals($holder, $this->afterOneCall($holder));
    }

    #[Test]
    public function itRefusesAnIntersection(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('IntersectionHolder::$value (');

        $this->codec()->encode(new IntersectionHolder(new ArrayObject()));
    }
}
