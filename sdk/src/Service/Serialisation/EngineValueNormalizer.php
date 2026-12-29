<?php

declare(strict_types=1);

namespace Dagger\Service\Serialisation;

use Dagger\Client;
use Dagger\Client\AbstractScalar;
use Dagger\Client\IdAble;
use Dagger\Id;
use ReflectionEnum;
use ReflectionException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use UnitEnum;

/** Writes what the engine reads as text: an enum by case name, an API object by ID, a scalar as is. */
final readonly class EngineValueNormalizer implements NormalizerInterface, DenormalizerInterface
{
    public function __construct(
        private Client $client,
    ) {
    }

    public function getSupportedTypes(?string $format): array
    {
        return [UnitEnum::class => true, IdAble::class => true, AbstractScalar::class => true];
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof UnitEnum || $data instanceof IdAble || $data instanceof AbstractScalar;
    }

    public function normalize(mixed $data, ?string $format = null, array $context = []): string
    {
        return match (true) {
            $data instanceof UnitEnum => $data->name,
            $data instanceof IdAble => (string) $data->id(),
            default => (string) $data,
        };
    }

    public function supportsDenormalization(
        mixed $data,
        string $type,
        ?string $format = null,
        array $context = [],
    ): bool {
        return is_subclass_of($type, UnitEnum::class)
            || is_subclass_of($type, IdAble::class)
            || is_subclass_of($type, AbstractScalar::class);
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): ?object
    {
        if (!is_string($data)) {
            throw new NotNormalizableValueException(sprintf(
                '%s is not a value of the type %s',
                get_debug_type($data),
                $type,
            ));
        }

        return match (true) {
            is_subclass_of($type, UnitEnum::class) => $data === '' ? null : self::enumCase($type, $data),
            is_subclass_of($type, IdAble::class) => $this->client->loadObjectFromId($type, new Id($data)),
            default => new $type($data),
        };
    }

    /** @param class-string<UnitEnum> $enum */
    private static function enumCase(string $enum, string $name): UnitEnum
    {
        try {
            return (new ReflectionEnum($enum))->getCase($name)->getValue();
        } catch (ReflectionException) {
            throw new NotNormalizableValueException(sprintf(
                "'%s' is not a case of '%s', available cases are: '%s'",
                $name,
                $enum,
                implode("', '", array_column($enum::cases(), 'name')),
            ));
        }
    }
}
