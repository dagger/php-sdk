<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use Dagger\Attribute;

#[Attribute\DaggerObject]
final class Untyped
{
    public array $options = [];

    public mixed $anything = null;
}
