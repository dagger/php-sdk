<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use ArrayIterator;
use Dagger\Attribute;
use Dagger\Directory;
use Dagger\Platform;
use DaggerModule\Mode;
use DateInterval;
use DateTime;
use DateTimeImmutable;

#[Attribute\DaggerObject]
final class Build extends AbstractBuild
{
    public static int $built = 0;

    public readonly string $title;

    public float $ratio = 0.5;

    public int|string $id = 0;

    public int|float $size = 0;

    public Version|string|null $base = null;

    public Mode|string|null $label = null;

    public Version|array|null $tags = null;

    public ?ArrayIterator $steps = null;

    public ?Mode $mode = null;

    public ?Platform $platform = null;

    public ?Directory $source = null;

    public ?DateTimeImmutable $startedAt = null;

    public ?DateTime $endedAt = null;

    public ?DateInterval $timeout = null;

    public ?Blank $blank = null;

    /** @param string $title a constructor that runs again would decorate it twice */
    public function __construct(
        string $title,
        private readonly ?Version $version = null,
        private bool $cached = false,
        string $zone = 'UTC',
    ) {
        parent::__construct($zone);
        $this->title = "* $title";
    }

    public function version(): ?Version
    {
        return $this->version;
    }

    public function isCached(): bool
    {
        return $this->cached;
    }
}
