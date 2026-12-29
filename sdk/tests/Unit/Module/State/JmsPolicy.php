<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use Dagger\Attribute;
use JMS\Serializer\Annotation as Serializer;

#[Attribute\DaggerObject]
#[Serializer\ExclusionPolicy(Serializer\ExclusionPolicy::ALL)] // @phpstan-ignore attribute.notFound, class.notFound
final class JmsPolicy
{
    public string $token = 'default';

    #[Serializer\Expose] // @phpstan-ignore attribute.notFound
    public string $name = 'one';
}
