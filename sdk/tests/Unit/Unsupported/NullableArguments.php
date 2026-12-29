<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Unsupported;

use Dagger\Attribute;
use Dagger\Directory;

#[Attribute\DaggerObject]
interface NullableArguments
{
    #[Attribute\DaggerFunction]
    public function __construct(?string $tag);

    #[Attribute\DaggerFunction]
    public function short(?string $tag): string;

    #[Attribute\DaggerFunction]
    public function union(string|null $tag): string;

    #[Attribute\DaggerFunction]
    public function object(?Directory $tag): string;

    #[Attribute\DaggerFunction]
    public function list(#[Attribute\ListOfType('string')] ?array $tag): string;

    #[Attribute\DaggerFunction]
    public function ignoredValue(?string $tag = 'dev', string $target): string;

    #[Attribute\DaggerFunction]
    public function ignoredNull(?string $tag = null, string $target): string;

    #[Attribute\DaggerFunction]
    public function variadic(?string ...$tag): string;

    #[Attribute\DaggerFunction]
    public function variadicList(#[Attribute\ListOfType('string')] ?array ...$tag): string;

    #[Attribute\DaggerFunction]
    public function accepted(
        #[Attribute\DefaultPath('.')] ?Directory $path,
        string $required,
        ?string $null = null,
        ?string $value = 'dev',
        string ...$rest,
    ): string;
}
