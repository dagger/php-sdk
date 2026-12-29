<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Service\Serialisation;

use Dagger\Client;
use Dagger\Id;
use Dagger\Json;
use Dagger\Platform;
use Dagger\Service\Serialisation\EngineValueNormalizer;
use Dagger\Tests\Unit\Fixture\IntBackedEnum;
use Dagger\Tests\Unit\Fixture\PureEnum;
use Dagger\Tests\Unit\Fixture\StringBackedEnum;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;

#[Group('unit')]
#[CoversClass(EngineValueNormalizer::class)]
class EngineValueNormalizerTest extends TestCase
{
    #[Test, DataProvider('provideValues')]
    public function itWritesAndReadsAValueAsText(object $value, string $text): void
    {
        $sut = new EngineValueNormalizer(self::createStub(Client::class));

        self::assertSame($text, $sut->normalize($value));
        self::assertEquals($value, $sut->denormalize($text, $value::class));
    }

    /** @return Generator<string, array{object, string}> */
    public static function provideValues(): Generator
    {
        yield 'string-backed enum' => [StringBackedEnum::Foo, 'Foo'];
        yield 'int-backed enum' => [IntBackedEnum::High, 'High'];
        yield 'pure enum' => [PureEnum::Low, 'Low'];
        yield 'platform' => [new Platform('linux/amd64'), 'linux/amd64'];
        yield 'JSON' => [new Json('{"a":true}'), '{"a":true}'];
        yield 'ID' => [new Id('1234-567-89'), '1234-567-89'];
    }

    #[Test]
    public function itRefusesTheBackingValueOfAnEnum(): void
    {
        self::expectException(NotNormalizableValueException::class);
        self::expectExceptionMessage("available cases are: 'Foo', 'Bar', 'Baz'");

        (new EngineValueNormalizer(self::createStub(Client::class)))
            ->denormalize(StringBackedEnum::Foo->value, StringBackedEnum::class);
    }
}
