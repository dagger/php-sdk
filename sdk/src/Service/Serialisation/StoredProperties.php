<?php

declare(strict_types=1);

namespace Dagger\Service\Serialisation;

use Dagger\Service\PropertyHooks;
use JMS\Serializer\Accessor\AccessorStrategyInterface;
use JMS\Serializer\Accessor\DefaultAccessorStrategy;
use JMS\Serializer\Context;
use JMS\Serializer\DeserializationContext;
use JMS\Serializer\Exception\UninitializedPropertyException;
use JMS\Serializer\Exclusion\ExclusionStrategyInterface;
use JMS\Serializer\Metadata\ClassMetadata;
use JMS\Serializer\Metadata\PropertyMetadata;
use JMS\Serializer\SerializationContext;
use ReflectionProperty;

/** Limits an object's state to the values it stores, read and written without running a hook. */
final readonly class StoredProperties implements AccessorStrategyInterface, ExclusionStrategyInterface
{
    private DefaultAccessorStrategy $default;

    public function __construct()
    {
        $this->default = new DefaultAccessorStrategy();
    }

    public function shouldSkipClass(ClassMetadata $metadata, Context $context): bool
    {
        return false;
    }

    public function shouldSkipProperty(PropertyMetadata $property, Context $context): bool
    {
        $reflection = self::reflect($property);

        return $reflection !== null && PropertyHooks::areVirtual($reflection);
    }

    public function getValue(object $object, PropertyMetadata $metadata, SerializationContext $context): mixed
    {
        $property = self::reflect($metadata);

        if ($property === null || !PropertyHooks::exist($property)) {
            return $this->default->getValue($object, $metadata, $context);
        }

        return $property->isInitialized($object)
            ? $property->getRawValue($object)
            : throw new UninitializedPropertyException("Uninitialized property $metadata->class::\$$metadata->name");
    }

    public function setValue(
        object $object,
        mixed $value,
        PropertyMetadata $metadata,
        DeserializationContext $context,
    ): void {
        $property = self::reflect($metadata);
        if ($property === null || !PropertyHooks::exist($property)) {
            $this->default->setValue($object, $value, $metadata, $context);

            return;
        }

        $property->setRawValue($object, $value);
    }

    private static function reflect(PropertyMetadata $metadata): ?ReflectionProperty
    {
        return property_exists($metadata->class, $metadata->name)
            ? new ReflectionProperty($metadata->class, $metadata->name)
            : null;
    }
}
