<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Unsupported;

use Dagger\Attribute;

#[Attribute\DaggerObject]
interface InterfaceProperty
{
    #[Attribute\DaggerFunction]
    public string $value { get; }
}
