<?php

declare(strict_types=1);

namespace DaggerModule;

use Dagger\Attribute;

#[Attribute\DaggerObject]
enum Level: string
{
    case Low = 'a low level';
    case High = 'a high level';

    #[Attribute\Deprecated('Use Low instead.')]
    case Lowest = 'the lowest level';
}
