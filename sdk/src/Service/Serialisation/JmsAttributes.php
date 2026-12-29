<?php

declare(strict_types=1);

namespace Dagger\Service\Serialisation;

use Error;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;

/** Reads JMS Serializer's attributes by name, so that a module that has them needs no JMS package. */
final readonly class JmsAttributes
{
    private const PREFIX = 'JMS\Serializer\Annotation\\';

    /** Whether they leave the property out of the state, which is deprecated, as is any use of the others. */
    public static function exclude(ReflectionProperty $property): bool
    {
        $class = $property->getDeclaringClass();
        $onProperty = self::of($property);
        $onClass = self::of($class);
        if ($onProperty === [] && $onClass === []) {
            return false;
        }

        $excluded = isset($onProperty['Exclude'])
            || isset($onClass['Exclude'])
            || (self::excludesByDefault($onClass['ExclusionPolicy'] ?? null) && !isset($onProperty['Expose']));

        $name = "$class->name::\$$property->name";
        if ($excluded) {
            self::deprecate("JMS attributes leave $name out of the state of its object. This is deprecated: a later"
                . ' version will save it. Keep a secret in a Dagger\Secret, which is saved as its ID.');

            return true;
        }

        foreach (array_diff(array_keys($onProperty), ['Expose']) as $attribute) {
            self::deprecate("The JMS attribute $attribute on $name has no effect: remove it."
                . ' Declare the elements of a list with #[Dagger\Attribute\ListOfType].');
        }

        return false;
    }

    /**
     * @param ReflectionClass<object>|ReflectionProperty $reflection
     * @return array<string, ReflectionAttribute<object>> by short name
     */
    private static function of(ReflectionClass|ReflectionProperty $reflection): array
    {
        $attributes = [];
        foreach ($reflection->getAttributes() as $attribute) {
            if (str_starts_with($attribute->getName(), self::PREFIX)) {
                $attributes[substr($attribute->getName(), strlen(self::PREFIX))] = $attribute;
            }
        }

        return $attributes;
    }

    /** @param ?ReflectionAttribute<object> $policy */
    private static function excludesByDefault(?ReflectionAttribute $policy): bool
    {
        try {
            $arguments = $policy?->getArguments() ?? ['none'];
        } catch (Error) {
            // ExclusionPolicy::ALL cannot be read without JMS: leaving a property out leaks nothing.
            return true;
        }

        return strtolower((string) (current($arguments) ?: 'none')) === 'all';
    }

    private static function deprecate(string $message): void
    {
        trigger_error($message, E_USER_DEPRECATED);
    }
}
