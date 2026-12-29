<?php

declare(strict_types=1);

namespace Dagger\Module;

use Dagger\Attribute;
use InvalidArgumentException;
use JMS\Serializer\EventDispatcher\EventSubscriberInterface;
use JMS\Serializer\EventDispatcher\PreSerializeEvent;
use ReflectionClass;
use ReflectionProperty;

use function is_object;

/** Refuses to store an object in a union property that the next call could not restore it from. */
final readonly class UnionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            [
                'event' => 'serializer.pre_serialize',
                'format' => 'json',
                'method' => 'onPreSerialize',
            ],
        ];
    }

    public function onPreSerialize(PreSerializeEvent $event): void
    {
        $object = $event->getObject();
        $class = new ReflectionClass($object);

        // Only the properties that ValueCodec sees are decoded by their union.
        $decoded = $class->getAttributes(Attribute\DaggerObject::class) !== [];
        foreach ($class->getProperties() as $property) {
            self::check($property, $object, $decoded);
        }

        while (($class = $class->getParentClass()) !== false) {
            foreach ($class->getProperties(ReflectionProperty::IS_PRIVATE) as $property) {
                self::check($property, $object, false);
            }
        }
    }

    private static function check(ReflectionProperty $property, object $object, bool $decoded): void
    {
        $union = UnionProperty::fromReflection($property);
        if ($union === null || !$property->isInitialized($object)) {
            return;
        }

        $value = $property->getValue($object);
        if (!is_object($value) || ($decoded && $union->canRestore($value))) {
            return;
        }

        $type = $value::class;

        throw new InvalidArgumentException(
            "The next call could not restore the $type held by $union; declare a single type",
        );
    }
}
