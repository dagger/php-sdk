<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use ArrayIterator;
use Dagger\Attribute;
use IteratorAggregate;
use Traversable;

/** @implements IteratorAggregate<int, string> */
#[Attribute\DaggerObject]
final class Paths implements IteratorAggregate
{
    public ?Paths $nested = null;

    /** @param list<string> $paths */
    public function __construct(
        public string $root,
        #[Attribute\ListOfType('string')]
        public array $paths,
    ) {
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->paths);
    }
}
