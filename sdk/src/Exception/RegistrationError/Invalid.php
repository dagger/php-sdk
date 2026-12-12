<?php

declare(strict_types=1);

namespace Dagger\Exception\RegistrationError;

use Dagger\Exception\RegistrationError;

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

    public static function agentTakesOneBase(string $methodName): self
    {
        return new self(<<<TEXT
            '$methodName' is labeled as an agent, but does not require exactly one LLM.
            Agents must require one non-null LLM, the base they extend, and take no other LLM.
            TEXT);
    }

    public static function deprecatesRequired(string $methodName, string $argName): self
    {
        return new self(<<<TEXT
            '$methodName' deprecates '$argName', which is required.
            Only an optional argument can be deprecated: one with a default value, a nullable type or #[DefaultPath].
            To deprecate the field of a promoted property alone, declare the property outside the constructor.
            TEXT);
    }

    public static function cannotBeDeprecated(string $name, string $kind, string $instead): self
    {
        return new self(<<<TEXT
            '$name' is deprecated, but the engine cannot deprecate $kind.
            Deprecate $instead instead.
            TEXT);
    }
}
