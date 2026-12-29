<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\PropertyHooks;

use Dagger\Attribute;

abstract class HookedParent
{
    #[Attribute\DaggerFunction]
    public string $inherited {
        get => static::class;
    }
}
