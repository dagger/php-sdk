<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Unsupported;

use Dagger\Attribute;

#[Attribute\DaggerObject]
final class RefusedRoles
{
    #[Attribute\DaggerFunction, Attribute\Check]
    public function check(string $name): string
    {
        return $name;
    }

    #[Attribute\DaggerFunction, Attribute\Generate]
    public function generate(string $name): string
    {
        return $name;
    }

    #[Attribute\DaggerFunction, Attribute\Up]
    public function up(string $name): string
    {
        return $name;
    }

    #[Attribute\DaggerFunction, Attribute\Agent]
    public function agent(string $name): string
    {
        return $name;
    }
}
