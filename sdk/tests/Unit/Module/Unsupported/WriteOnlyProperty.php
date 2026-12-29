<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Unsupported;

use Dagger\Attribute;

#[Attribute\DaggerObject]
class WriteOnlyProperty
{
    public string $stored = '';

    #[Attribute\DaggerFunction]
    public string $value {
        set {
            $this->stored = $value;
        }
    }
}
