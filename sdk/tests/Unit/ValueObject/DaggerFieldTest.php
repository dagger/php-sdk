<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\ValueObject;

use Dagger\Attribute\DaggerFunction;
use Dagger\Attribute\DaggerObject;
use Dagger\Attribute\ListOfType;
use Dagger\Exception\RegistrationError\MissingAttribute;
use Dagger\ValueObject\DaggerField;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

#[Group('unit')]
#[CoversClass(DaggerField::class)]
class DaggerFieldTest extends TestCase
{
    #[Test]
    public function itRequiresListOfTypeOnAnArrayField(): void
    {
        $object = new #[DaggerObject] class () {
            #[DaggerFunction]
            public array $noSubtype = [];
        };

        self::expectException(MissingAttribute::class);
        self::expectExceptionMessage('array fields require ' . ListOfType::class);

        DaggerField::fromReflection(new ReflectionProperty($object, 'noSubtype'));
    }
}
