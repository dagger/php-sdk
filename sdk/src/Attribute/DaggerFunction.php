<?php

declare(strict_types=1);

namespace Dagger\Attribute;

/** Exposes a public method, or a public property, which callers read like a function without arguments. */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final readonly class DaggerFunction
{
}
