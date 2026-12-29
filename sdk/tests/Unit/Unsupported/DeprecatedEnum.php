<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Unsupported;

use Dagger\Attribute;

#[Attribute\DaggerObject]
#[Attribute\Deprecated('Use another enum.')]
enum DeprecatedEnum
{
    case Low;
}
