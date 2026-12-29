<?php

declare(strict_types=1);

namespace Dagger\Module;

use Dagger\Attribute\DefaultPath;
use Dagger\Exception\RegistrationError\Invalid;
use Dagger\ValueObject\DaggerObject;
use ReflectionMethod;
use ReflectionParameter;
use Roave\BetterReflection\Reflection\ReflectionClass as SourceReflectionClass;

/** Refuses, at generation only, a signature that would mean something else to Dagger than to PHP. */
final readonly class SignatureCheck
{
    public static function check(DaggerObject $object): void
    {
        foreach ($object->daggerFunctions as $function) {
            $method = new ReflectionMethod($object->name, $function->isConstructor() ? '__construct' : $function->name);
            foreach ($method->getParameters() as $parameter) {
                self::checkNullable($parameter, $method);
            }
        }
    }

    private static function checkNullable(ReflectionParameter $parameter, ReflectionMethod $method): void
    {
        if (!$parameter->allowsNull()) {
            return;
        }

        if ($parameter->isVariadic()) {
            throw Invalid::nullableVariadic($parameter);
        }

        if ($parameter->isOptional() || $parameter->getAttributes(DefaultPath::class) !== []) {
            return;
        }

        throw self::declaresDefault($parameter, $method)
            ? Invalid::ignoredDefault($parameter)
            : Invalid::nullableWithoutDefault($parameter);
    }

    /** PHP's own reflection hides a default value written before a required parameter. */
    private static function declaresDefault(ReflectionParameter $parameter, ReflectionMethod $method): bool
    {
        return SourceReflectionClass::createFromName($method->class)
            ->getMethod($method->name)
            ?->getParameter($parameter->name)
            ?->isDefaultValueAvailable() === true;
    }
}
