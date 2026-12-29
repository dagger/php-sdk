<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\Union;

/** Without #[DaggerObject], the serialiser decodes it whole. */
class PlainHolder
{
    public function __construct(
        public Leaf|string $objectOrString = 'default',
    ) {
    }
}
