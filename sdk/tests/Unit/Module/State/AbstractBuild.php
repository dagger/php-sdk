<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

abstract class AbstractBuild
{
    protected int $attempts = 0;

    private string $secret = 'default';

    public function withSecret(string $secret): static
    {
        $this->secret = $secret;
        $this->attempts++;

        return $this;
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
