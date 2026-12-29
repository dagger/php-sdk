<?php

declare(strict_types=1);

namespace Dagger\Service\Serialisation;

use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;
use Symfony\Component\TypeInfo\Type;

/** Reads the type a property declares, whatever its accessors or the constructor take. */
final readonly class DeclaredTypeExtractor implements PropertyTypeExtractorInterface
{
    private ReflectionExtractor $reflection;

    public function __construct()
    {
        $this->reflection = new ReflectionExtractor([], [], [], false);
    }

    public function getType(string $class, string $property, array $context = []): ?Type
    {
        $declaringClass = StateNormalizer::property($class, $property)?->class;

        return $declaringClass === null ? null : $this->reflection->getType($declaringClass, $property);
    }

    /** Symfony 7 declares this method, which its serialiser does not call when getType() exists. */
    public function getTypes(string $class, string $property, array $context = []): ?array
    {
        return null;
    }
}
