<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Union;

use Dagger\Attribute;
use Dagger\Container;
use Dagger\Platform;
use DaggerModule\Mode;
use DaggerModule\Shape;
use DateTimeImmutable;
use Stringable;

#[Attribute\DaggerObject]
class Holder
{
    public static Leaf|OtherLeaf|string $shared = 'default';

    // @phpstan-ignore class.notFound
    public NotInstalled|int $missingOrInt = 1;

    public Leaf|string $withoutDefault;

    public function __construct(
        public Leaf|string $objectOrString = 'default',
        public Leaf|null $objectOrNull = null,
        public Leaf|string|null $objectOrStringOrNull = 'default',
        public Leaf|Mode|int $objectOrEnum = 1,
        public self|string $selfOrString = 'default',
        public Container|int $idOrInt = 1,
        public Platform|int $scalarOrInt = 1,
        public int|string|bool|null $scalars = 'default',
        #[Attribute\ListOfType(Mode::class)]
        public array|string $listOrString = 'default',
        public Leaf|OtherLeaf|null $objects = null,
        public Leaf|array $objectOrArray = [],
        public Mode|string $enumOrString = 'default',
        public Container|string $idOrString = 'default',
        public DateTimeImmutable|int $dateOrInt = 1,
        public ?PlainHolder $plain = null,
        public Blank|int $blankOrInt = 1,
        public Container|Leaf|null $idOrObject = null,
        public Shape|int $interfaceOrInt = 1,
        public Stringable|int $foreignInterfaceOrInt = 1,
        public Stringable|Mode|null $foreignInterfaceOrEnum = null,
    ) {
    }
}
