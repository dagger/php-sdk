<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use Dagger\Attribute;

/** Its accessors have other types than the property. */
#[Attribute\DaggerObject]
final class Accessors
{
    private int $size = 0;

    public function setSize(string $size): void
    {
        $this->size = (int) $size;
    }

    public function getSize(): string
    {
        return "$this->size MB";
    }
}
