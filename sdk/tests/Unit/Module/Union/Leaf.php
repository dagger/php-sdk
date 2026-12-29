<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Union;

use Dagger\Attribute;
use DaggerModule\Mode;

#[Attribute\DaggerObject]
class Leaf
{
    /** @param list<Mode> $modes */
    public function __construct(
        #[Attribute\ListOfType(Mode::class)]
        public array $modes = [],
    ) {
    }
}
