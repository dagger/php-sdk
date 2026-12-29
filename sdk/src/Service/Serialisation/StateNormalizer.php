<?php

declare(strict_types=1);

namespace Dagger\Service\Serialisation;

use ArrayIterator;
use ArrayObject;
use ReflectionClass;
use ReflectionObject;
use ReflectionProperty;
use Symfony\Component\PropertyAccess\Exception\UninitializedPropertyException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Traversable;

/** Saves the properties of an object, whatever their visibility, and restores them without its constructor. */
final class StateNormalizer extends AbstractObjectNormalizer
{
    public function __construct()
    {
        parent::__construct(propertyTypeExtractor: new DeclaredTypeExtractor(), defaultContext: [
            self::PRESERVE_EMPTY_OBJECTS => true,
            self::CIRCULAR_REFERENCE_HANDLER => static fn() => null,
        ]);
    }

    public function getSupportedTypes(?string $format): array
    {
        return ['object' => true];
    }

    /** The module's iterable objects have a state too, while a built-in one is only its elements. */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return is_object($data)
            && (!$data instanceof Traversable || !(new ReflectionClass($data))->isInternal());
    }

    /** A private property of a parent is found too, and a static one is no state of the object. */
    public static function property(object|string $class, string $name): ?ReflectionProperty
    {
        $reflection = is_object($class) ? new ReflectionObject($class) : new ReflectionClass($class);
        do {
            if ($reflection->hasProperty($name)) {
                $property = $reflection->getProperty($name);

                return $property->isStatic() ? null : $property;
            }
        } while ($reflection = $reflection->getParentClass());

        return null;
    }

    protected function prepareForDenormalization(mixed $data): array
    {
        return is_array($data)
            ? $data
            : throw new NotNormalizableValueException(get_debug_type($data) . ' is not the state of an object');
    }

    protected function instantiateObject(
        array &$data,
        string $class,
        array &$context,
        ReflectionClass $reflectionClass,
        array|bool $allowedAttributes,
        ?string $format = null,
    ): object {
        return in_array($class, [ArrayIterator::class, ArrayObject::class], true)
            ? new $class($data)
            : $reflectionClass->newInstanceWithoutConstructor();
    }

    protected function extractAttributes(object $object, ?string $format = null, array $context = []): array
    {
        $names = [];
        $reflection = new ReflectionObject($object);
        do {
            foreach ($reflection->getProperties() as $property) {
                if (!$property->isStatic() && !isset($names[$property->name])) {
                    $names[$property->name] = JmsAttributes::exclude($property) ? null : $property->name;
                }
            }
        } while ($reflection = $reflection->getParentClass());

        return array_values(array_filter($names, is_string(...)));
    }

    protected function getAttributeValue(
        object $object,
        string $attribute,
        ?string $format = null,
        array $context = [],
    ): mixed {
        $property = self::property($object, $attribute);

        return $property?->isInitialized($object)
            ? $property->getValue($object)
            : throw new UninitializedPropertyException("$attribute is not initialised");
    }

    protected function setAttributeValue(
        object $object,
        string $attribute,
        mixed $value,
        ?string $format = null,
        array $context = [],
    ): void {
        $property = self::property($object, $attribute);

        // Only the class that declares a readonly property can initialise it.
        $property?->getDeclaringClass()->getProperty($attribute)->setValue($object, $value);
    }
}
