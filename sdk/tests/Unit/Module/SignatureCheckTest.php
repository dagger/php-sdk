<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module;

use Dagger\Exception\RegistrationError\Invalid;
use Dagger\Module\Description;
use Dagger\Module\SignatureCheck;
use Dagger\Tests\Unit\Unsupported\NullableArguments;
use Dagger\ValueObject\DaggerFunction;
use Dagger\ValueObject\DaggerObject;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

#[Group('unit')]
#[CoversClass(SignatureCheck::class)]
#[CoversClass(Description::class)]
class SignatureCheckTest extends TestCase
{
    #[Test, DataProvider('provideRefusals')]
    public function itRefusesANullableArgumentThatIsNotClearlyOptional(string $method, string $expected): void
    {
        $reflection = new ReflectionMethod(NullableArguments::class, $method);

        self::expectException(Invalid::class);
        self::expectExceptionMessage(sprintf(
            '%s::%s() (%s:%d) %s',
            NullableArguments::class,
            $method,
            $reflection->getFileName(),
            $reflection->getStartLine(),
            $expected,
        ));

        self::check($method);
    }

    /** @return Generator<string, array{string, string}> */
    public static function provideRefusals(): Generator
    {
        $choice = " without a default value.\nPHP requires this argument, but Dagger lets the caller omit any argument"
            . " that accepts null. Choose one:\n";
        $string = "takes '?string \$tag'$choice- '?string \$tag = null', after every required argument, if the caller"
            . " may omit it;\n- 'string \$tag' if the caller must give it.";
        yield 'constructor' => ['__construct', $string];
        yield 'nullable type' => ['short', $string];
        yield 'union with null' => ['union', $string];
        yield 'object' => ['object', "takes '?Dagger\\Directory \$tag'$choice"];
        yield 'list' => ['list', "takes '?array \$tag'$choice"];

        $ignored = "gives '\$tag' a default value before a required argument.\nPHP ignores that default value."
            . " Move '\$tag' after every required argument.";
        yield 'default value that PHP ignores' => ['ignoredValue', $ignored];
        yield 'null default that PHP ignores' => ['ignoredNull', $ignored];

        yield 'variadic' => ['variadic', "takes the nullable variadic argument '\$tag'."];
        yield 'variadic of lists' => ['variadicList', "takes the nullable variadic argument '\$tag'."];
    }

    #[Test]
    public function itAcceptsAnArgumentWhoseSignatureSaysItIsOptional(): void
    {
        self::expectNotToPerformAssertions();

        self::check('accepted');
    }

    #[Test]
    public function itChecksEveryObjectOfAModule(): void
    {
        $directory = sys_get_temp_dir() . '/dagger-signature-' . bin2hex(random_bytes(8));
        mkdir($directory);
        copy((string) (new ReflectionMethod(NullableArguments::class, 'short'))->getFileName(), "$directory/Copy.php");

        self::expectException(Invalid::class);

        try {
            Description::fromDirectory($directory);
        } finally {
            unlink("$directory/Copy.php");
            rmdir($directory);
        }
    }

    private static function check(string $method): void
    {
        $function = DaggerFunction::fromReflection(new ReflectionMethod(NullableArguments::class, $method));

        SignatureCheck::check(new DaggerObject(NullableArguments::class, functions: [$function]));
    }
}
