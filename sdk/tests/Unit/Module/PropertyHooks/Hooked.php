<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\PropertyHooks;

use Dagger\Attribute;
use RuntimeException;

#[Attribute\DaggerObject]
class Hooked extends HookedParent
{
    #[Attribute\DaggerFunction]
    public string $tag = 'latest' {
        set => "$value!";
    }

    /** @var list<string> */
    #[Attribute\DaggerFunction]
    #[Attribute\ListOfType('string')]
    public array $names = [] {
        set => [...$value, 'added'];
    }

    #[Attribute\DaggerFunction]
    public string $label = 'raw' {
        get => "<$this->label>";
    }

    public string $lazy {
        get => $this->lazy ??= throw new RuntimeException('the lazy hook ran');
    }

    public string $internal = 'raw' {
        get => "<$this->internal>";
    }

    #[Attribute\DaggerFunction]
    public private(set) string $sealed = 'sealed';

    private string $registry = 'docker.io';

    #[Attribute\DaggerFunction]
    #[Attribute\Doc('Where the image is.')]
    public string $reference {
        get => "$this->registry:$this->tag";
    }

    #[Attribute\DaggerFunction]
    #[Attribute\ListOfType('string')]
    public array $parts {
        get => [1 => $this->registry, 3 => $this->tag];
    }

    #[Attribute\DaggerFunction]
    public string $failing {
        get => throw new RuntimeException('the hook ran');
    }

    public string $hidden {
        get => throw new RuntimeException('the hidden hook ran');
    }

    public string $writeOnly {
        set {
            $this->registry = $value;
        }
    }

    #[Attribute\DaggerFunction]
    public function describe(): string
    {
        return "$this->registry $this->tag $this->internal " . implode(',', $this->names);
    }
}
