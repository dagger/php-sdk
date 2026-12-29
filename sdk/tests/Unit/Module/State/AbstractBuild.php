<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use DateTimeZone;

abstract class AbstractBuild
{
    protected int $attempts = 0;

    private string $secret = 'default';

    private readonly DateTimeZone $zone;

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

    public function secret(): string
    {
        return $this->secret;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }
}
