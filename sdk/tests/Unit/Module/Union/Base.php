<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Union;

use Dagger\Attribute;

#[Attribute\DaggerObject]
class Base
{
    public Leaf|string $inherited = 'default';

    private Leaf|string $hidden = 'default';

    public function hide(Leaf|string $value): static
    {
        $this->hidden = $value;

        return $this;
    }

    public function hidden(): Leaf|string
    {
        return $this->hidden;
    }
}
