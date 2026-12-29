<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module\State;

use Dagger\Attribute;
use JMS\Serializer\Annotation as Serializer;

#[Attribute\DaggerObject]
final class JmsExcluded
{
    #[Serializer\Exclude] // @phpstan-ignore attribute.notFound
    public string $token = 'default';

    #[Serializer\Type('string')] // @phpstan-ignore attribute.notFound
    public string $name = 'one';
}
