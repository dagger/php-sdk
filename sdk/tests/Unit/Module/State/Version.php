<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use Dagger\Attribute;
use Dagger\Directory;
use Dagger\Platform;
use DaggerModule\Helper;
use DaggerModule\Mode;

/** Not a Dagger object. */
final class Version
{
    public readonly string $label;

    public ?Mode $mode = null;

    public ?Platform $platform = null;

    public ?Directory $source = null;

    /** @var list<?Mode> */
    #[Attribute\ListOfType(Mode::class, nullable: true)]
    public array $modes = [];

    public ?Helper $helper = null;

    public ?self $next = null;

    public function __construct(string $number, private readonly ?Version $previous = null)
    {
        $this->label = "v$number";
    }

    public function previous(): ?Version
    {
        return $this->previous;
    }
}
