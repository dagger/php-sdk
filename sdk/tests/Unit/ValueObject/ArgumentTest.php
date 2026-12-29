<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\ValueObject;

use Dagger\Attribute\DaggerFunction;
use Dagger\Attribute\DaggerObject;
use Dagger\Attribute\DefaultPath;
use Dagger\Attribute\ListOfType;
use Dagger\Directory;
use Dagger\Exception\RegistrationError\Invalid;
use Dagger\Exception\RegistrationError\MissingAttribute;
use Dagger\Exception\UnsupportedType;
use Dagger\File;
use Dagger\Json;
use Dagger\Tests\Unit\Fixture\DaggerObjectWithDaggerFunctions;
use Dagger\Tests\Unit\Fixture\EnumDefaults;
use Dagger\Tests\Unit\Unsupported\NullableWithoutDefault;
use Dagger\ValueObject\Argument;
use Dagger\ValueObject\Type;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use RuntimeException;

#[Group('unit')]
#[CoversClass(Argument::class)]
class ArgumentTest extends TestCase
{
    #[Test]
    #[DataProvider('provideInvalidArguments')]
    public function itCannotTakeInvalidArguments(
        ReflectionParameter $reflection,
        RuntimeException $expected,
    ): void {
        self::expectExceptionObject($expected);

        Argument::fromReflection($reflection);
    }

    #[Test]
    public function itCannotDefaultToNullIfNonNullable(): void
    {
        $nonNullableType = new Type('string', false);
        $nullDefault = new Json('null');

        self::expectException(RuntimeException::class);

        new Argument('sut', '', $nonNullableType, $nullDefault);
    }

    #[Test]
    #[DataProvider('provideReflectionParameters')]
    public function itBuildsFromReflectionParameter(
        Argument $expected,
        ReflectionParameter $reflectionParameter,
    ): void {
        $actual = Argument::fromReflection($reflectionParameter);

        self::assertEquals($expected, $actual);
    }

    /** @return Generator<array{0: ReflectionParameter, 1: RuntimeException}> */
    public static function provideInvalidArguments(): Generator
    {
        yield 'Missing typehint for an argument' => [
            (new ReflectionClass(new #[DaggerObject] class () {
                #[DaggerFunction]
                public function func($noType): void {}
            }))->getMethod('func')->getParameters()[0],
            new RuntimeException('Argument "noType" cannot be supported without a typehint')
        ];

        yield 'Missing ListOfType on array argument' => [
            (new ReflectionClass(new #[DaggerObject] class () {
                #[DaggerFunction]
                public function func(array $noSubtype): void {}
            }))->getMethod('func')->getParameters()[0],
            MissingAttribute::listOfType('func', 'noSubtype')
        ];

        yield 'Unsupported type that allows null' => [
            (new ReflectionClass(new #[DaggerObject] class () {
                #[DaggerFunction]
                public function func(mixed $anything): void {}
            }))->getMethod('func')->getParameters()[0],
            new UnsupportedType('No matching "Dagger\TypeDefKind" for "mixed"')
        ];
    }

    /** @return Generator<array{ 0: Argument, 1:ReflectionNamedType}> */
    public static function provideReflectionParameters(): Generator
    {
        yield 'bool' => [
            new Argument('value', '', new Type('bool'), null),
            self::getReflectionParameter(
                DaggerObjectWithDaggerFunctions::class,
                'requiredBool',
                'value',
            ),
        ];

        yield 'explicitly optional string' => [
            new Argument(
                'value',
                '',
                new Type('string', true),
                new Json('null'),
            ),
            self::getReflectionParameter(
                DaggerObjectWithDaggerFunctions::class,
                'explicitlyOptionalString',
                'value',
            )
        ];

        yield 'annotated string' => [
            new Argument(
                'value',
                'this value should have a description',
                new Type('string', false),
                null,
            ),
            self::getReflectionParameter(
                DaggerObjectWithDaggerFunctions::class,
                'annotatedString',
                'value',
            ),
        ];

        yield 'explicitly optional File' => [
            new Argument(
                'value',
                '',
                new Type(File::class, true),
                new Json('null'),
            ),
            self::getReflectionParameter(
                DaggerObjectWithDaggerFunctions::class,
                'explicitlyOptionalFile',
                'value',
            )
        ];

        yield 'File with default path' => [
            new Argument(
                'value',
                '',
                new Type(File::class, false),
                null,
                './test',
            ),
            self::getReflectionParameter(
                DaggerObjectWithDaggerFunctions::class,
                'fileWithDefaultPath',
                'value',
            )
        ];
    }

    #[Test, DataProvider('provideNullablesWithoutDefault')]
    public function itRefusesANullableArgumentWithoutADefault(
        string $method,
        string $argument,
        ReflectionParameter $reflection,
    ): void {
        self::expectExceptionObject(Invalid::nullableWithoutDefault($method, $argument));

        Argument::fromReflection($reflection);
    }

    /** @return Generator<string, array{string, string, ReflectionParameter}> */
    public static function provideNullablesWithoutDefault(): Generator
    {
        $class = new ReflectionClass(new #[DaggerObject] class ('') {
            #[DaggerFunction]
            public function __construct(public ?string $promoted) {}

            #[DaggerFunction]
            public function func(
                ?string $short,
                string|null $union,
                ?Directory $object,
                #[ListOfType('string')] ?array $list,
            ): void {}

            #[DaggerFunction]
            public function ordered(?string $ignoredDefault = null, string $required): void {}
        });

        foreach ($class->getMethod('func')->getParameters() as $parameter) {
            yield $parameter->name => ['func', $parameter->name, $parameter];
        }
        yield 'default that PHP ignores before a required argument' => [
            'ordered',
            'ignoredDefault',
            $class->getMethod('ordered')->getParameters()[0],
        ];
        yield 'promoted property' => ['__construct', 'promoted', $class->getConstructor()->getParameters()[0]];
        yield 'interface function' => [
            'label',
            'tag',
            (new ReflectionMethod(NullableWithoutDefault::class, 'label'))->getParameters()[0],
        ];
    }

    #[Test, DataProvider('provideNullableVariadics')]
    public function itRefusesANullableVariadicArgument(ReflectionParameter $reflection): void
    {
        self::expectExceptionObject(
            Invalid::nullableVariadic($reflection->getDeclaringFunction()->getName(), $reflection->name),
        );

        Argument::fromReflection($reflection);
    }

    /** @return Generator<string, array{ReflectionParameter}> */
    public static function provideNullableVariadics(): Generator
    {
        $class = new ReflectionClass(new #[DaggerObject] class () {
            #[DaggerFunction]
            public function strings(?string ...$values): void {}

            #[DaggerFunction]
            public function lists(#[ListOfType('string')] ?array ...$values): void {}
        });

        foreach ($class->getMethods() as $method) {
            yield $method->name => [$method->getParameters()[0]];
        }
    }

    #[Test, DataProvider('provideOptionalNullables')]
    public function itLetsANullableArgumentBeOptional(?Json $default, ReflectionParameter $reflection): void
    {
        $argument = Argument::fromReflection($reflection);

        self::assertFalse($argument->isRequired());
        self::assertEquals($default, $argument->default);
    }

    /** @return Generator<string, array{Json, ReflectionParameter}> */
    public static function provideOptionalNullables(): Generator
    {
        $class = new ReflectionClass(new #[DaggerObject] class () {
            #[DaggerFunction]
            public function __construct(public ?string $promoted = null) {}

            #[DaggerFunction]
            public function func(
                #[DefaultPath('.')] ?Directory $defaultPath,
                ?string $null = null,
                ?string $value = 'a',
            ): void {}
        });

        foreach ($class->getMethod('func')->getParameters() as $parameter) {
            yield $parameter->name => [new Json($parameter->name === 'value' ? '"a"' : 'null'), $parameter];
        }
        yield 'promoted property' => [new Json('null'), $class->getConstructor()->getParameters()[0]];
    }

    /**
     * Dagger identifies an enum member by its case name, so a default must be
     * serialised as the case name - including when it sits inside a list.
     */
    #[Test]
    #[DataProvider('provideEnumDefaults')]
    public function itSerialisesEnumDefaultsByCaseName(
        string $method,
        Json $expected,
    ): void {
        $argument = Argument::fromReflection(
            self::getReflectionParameter(EnumDefaults::class, $method, 'value'),
        );

        self::assertEquals($expected, $argument->default);
    }

    /** @return Generator<array{string, Json}> */
    public static function provideEnumDefaults(): Generator
    {
        yield 'enum' => ['scalar', new Json('"Bar"')];

        yield 'nullable enum' => ['nullable', new Json('null')];

        // json_encode() throws on a pure enum, so this only works because
        // getDefault() unwraps it to the case name first.
        yield 'pure enum' => ['pure', new Json('"High"')];

        yield 'list of enums' => [
            'listOfEnums',
            new Json('["Foo","Baz"]'),
        ];
    }

    private static function getReflectionParameter(
        string $class,
        string $method,
        string $parameter,
    ): ReflectionParameter {
        $parameters = (new ReflectionMethod($class, $method))->getParameters();

        return array_filter($parameters, fn($p) => $p->name === $parameter)[0];
    }
}
