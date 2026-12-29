<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Client;

use Dagger\Client\AbstractInputObject;
use Dagger\Client\QueryBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
#[CoversClass(QueryBuilder::class)]
#[CoversClass(AbstractInputObject::class)]
class QueryBuilderTest extends TestCase
{
    #[Test]
    public function itOmitsOnlyANullFieldOfAnInputObject(): void
    {
        $input = new class extends AbstractInputObject {
            public ?string $null = null;
            public string $empty = '';
            public string $zero = '0';
            public int $int = 0;
            public bool $false = false;
            public array $list = [];
        };

        self::assertSame('{empty: "", zero: "0", int: 0, false: false, list: []}', (string) $input);
    }

    #[Test]
    public function itEscapesControlCharactersOfAMultiLineString(): void
    {
        $value = "\e[1mHello\e[0m\nworld";
        $input = new class ($value) extends AbstractInputObject {
            public function __construct(public string $value)
            {
            }
        };

        $query = (new QueryBuilder('withExec'))
            ->setArgument('arg', $value)
            ->setArgument('args', ['echo', $value])
            ->setArgument('input', $input)
            ->getQuery();

        $literal = '"\u001b[1mHello\u001b[0m\nworld"';
        self::assertSame(
            "query { withExec(arg: $literal args: [\"echo\", $literal] input: {value: $literal}) }",
            (string) $query,
        );
    }
}
