<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Union;

use Countable;
use Dagger\Attribute;
use Traversable;

#[Attribute\DaggerObject]
class IntersectionHolder
{
    public function __construct(
        public (Countable&Traversable)|Leaf $value,
    ) {
    }
}
