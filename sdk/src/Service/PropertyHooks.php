<?php

declare(strict_types=1);

namespace Dagger\Service;

use ReflectionProperty;

use const PHP_VERSION_ID;

/** Reads the hooks of a property, which no property has before PHP 8.4. */
final readonly class PropertyHooks
{
    public static function exist(ReflectionProperty $property): bool
    {
        return PHP_VERSION_ID >= 80400 && $property->hasHooks();
    }

    /** A virtual property stores no value: it is only its hooks. */
    public static function areVirtual(ReflectionProperty $property): bool
    {
        return PHP_VERSION_ID >= 80400 && $property->isVirtual();
    }

    public static function haveGet(ReflectionProperty $property): bool
    {
        return PHP_VERSION_ID >= 80400 && $property->hasHook(\PropertyHookType::Get);
    }
}
