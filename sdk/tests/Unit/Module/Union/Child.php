<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Union;

use Dagger\Attribute;

#[Attribute\DaggerObject]
class Child extends Base
{
    public parent|int $parentOrInt = 1;
}
