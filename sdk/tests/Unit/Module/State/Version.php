<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use Dagger\Directory;
use Dagger\Platform;
use DaggerModule\Mode;

/** Not a Dagger object: only the serialiser restores it. */
final class Version
{
    public readonly string $label;

    public ?Mode $mode = null;

    public ?Platform $platform = null;

    public ?Directory $source = null;

    public function __construct(string $number, private readonly ?Version $previous = null)
    {
        $this->label = "v$number";
    }

    public function previous(): ?Version
    {
        return $this->previous;
    }
}
