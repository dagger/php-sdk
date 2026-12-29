<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Unsupported;

use Dagger\Attribute;

#[Attribute\DaggerObject]
interface NullableWithoutDefault
{
    #[Attribute\DaggerFunction]
    public function label(?string $tag): string;
}
