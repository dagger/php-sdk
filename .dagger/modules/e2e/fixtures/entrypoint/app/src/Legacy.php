<?php

declare(strict_types=1);

namespace DaggerModule;

use Dagger\Attribute;

#[Attribute\DaggerObject]
#[Attribute\Deprecated('Use EntrypointApp instead.')]
class Legacy
{
    #[Attribute\DaggerFunction]
    #[Attribute\Deprecated('Use greeting instead.')]
    public string $note = '';
}
