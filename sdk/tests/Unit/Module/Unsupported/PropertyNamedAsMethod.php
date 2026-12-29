<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Unsupported;

use Dagger\Attribute;

#[Attribute\DaggerObject]
class PropertyNamedAsMethod
{
    #[Attribute\DaggerFunction]
    public string $value {
        get => 'property';
    }

    #[Attribute\DaggerFunction]
    public function value(): string
    {
        return 'method';
    }
}
