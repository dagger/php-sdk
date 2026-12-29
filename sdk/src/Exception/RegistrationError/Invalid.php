<?php

declare(strict_types=1);

namespace Dagger\Exception\RegistrationError;

use Dagger\Exception\RegistrationError;
use ReflectionParameter;

final class Invalid extends \RuntimeException implements RegistrationError
{
    public static function requires(string $methodName, string $role, string $argName, string $rule): self
    {
        return new self(<<<TEXT
            '$methodName' is labeled as $role, but requires '$argName'.
            $rule; every other argument must be optional.
            TEXT);
    }

    public static function returns(string $methodName, string $role, string $returnType, string $rule): self
    {
        return new self(<<<TEXT
            '$methodName' is labeled as $role, but returns '$returnType'.
            $rule.
            TEXT);
    }

    public static function nullableWithoutDefault(ReflectionParameter $parameter): self
    {
        $function = self::describeFunction($parameter);
        $type = $parameter->getType();
        $nonNullable = ltrim((string) $type, '?');

        return new self(<<<TEXT
            $function takes '$type \$$parameter->name' without a default value.
            PHP requires this argument, but Dagger lets the caller omit any argument that accepts null. Choose one:
            - '$type \$$parameter->name = null', after every required argument, if the caller may omit it;
            - '$nonNullable \$$parameter->name' if the caller must give it.
            TEXT);
    }

    public static function ignoredDefault(ReflectionParameter $parameter): self
    {
        $function = self::describeFunction($parameter);

        return new self(<<<TEXT
            $function gives '\$$parameter->name' a default value before a required argument.
            PHP ignores that default value. Move '\$$parameter->name' after every required argument.
            TEXT);
    }

    public static function nullableVariadic(ReflectionParameter $parameter): self
    {
        $function = self::describeFunction($parameter);

        return new self(<<<TEXT
            $function takes the nullable variadic argument '\$$parameter->name'.
            Its '?' allows null values, not a null list. Give it a non-nullable type,
            or take '?array \$$parameter->name = null' with #[ListOfType].
            TEXT);
    }

    public static function agentTakesOneBase(string $methodName): self
    {
        return new self(<<<TEXT
            '$methodName' is labeled as an agent, but does not require exactly one LLM.
            Agents must require one non-null LLM, the base they extend, and take no other LLM.
            TEXT);
    }

    private static function describeFunction(ReflectionParameter $parameter): string
    {
        $function = $parameter->getDeclaringFunction();
        $class = $parameter->getDeclaringClass()?->getName();

        return "$class::{$function->getName()}() ({$function->getFileName()}:{$function->getStartLine()})";
    }
}
