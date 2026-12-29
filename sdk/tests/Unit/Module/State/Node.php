<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use Dagger\Attribute;

#[Attribute\DaggerObject]
final class Node
{
    public ?Node $parent = null;

    public ?Node $child = null;
}
