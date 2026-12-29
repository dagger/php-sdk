<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use Dagger\Attribute;
use DaggerModule\Mode;
use DateTimeZone;

abstract class AbstractBuild
{
    protected int $attempts = 0;

    private string $secret = 'default';

    private readonly DateTimeZone $zone;

    /** @var list<Mode> */
    #[Attribute\ListOfType(Mode::class)]
    private array $modes = [];

    public function withSecret(string $secret): static
    {
        $this->secret = $secret;
        $this->attempts++;

        return $this;
    }

    public function __construct(string $zone)
    {
        $this->zone = new DateTimeZone($zone);
    }

    public function getZone(): string
    {
        return $this->zone->getName();
    }

    /** @param list<Mode> $modes */
    public function withModes(array $modes): static
    {
        $this->modes = $modes;

        return $this;
    }

    /** @return list<Mode> */
    public function modes(): array
    {
        return $this->modes;
    }

    public function secret(): string
    {
        return $this->secret;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }
}
