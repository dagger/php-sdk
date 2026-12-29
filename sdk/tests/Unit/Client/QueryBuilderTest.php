<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Client;

use Dagger\Client\AbstractInputObject;
use Dagger\Client\IdAble;
use Dagger\Client\QueryBuilder;
use Dagger\Id;
use Dagger\NetworkProtocol;
use Dagger\Platform;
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

    #[Test]
    public function itWritesAnObjectInAListAsItsId(): void
    {
        $file = new class implements IdAble {
            public function id(): Id
            {
                return new Id('file-id');
            }
        };

        $query = (new QueryBuilder('withFiles'))
            ->setArgument('sources', [$file, $file])
            ->setArgument('nested', [[$file]])
            ->getQuery();

        self::assertSame(
            'query { withFiles(sources: ["file-id", "file-id"] nested: [["file-id"]]) }',
            (string) $query,
        );
    }

    #[Test]
    public function itWritesAScalarInAListOrAnInputObjectAsAString(): void
    {
        $platform = new Platform('linux/amd64');
        $input = new class ($platform) extends AbstractInputObject {
            public function __construct(public Platform $platform)
            {
            }
        };

        $query = (new QueryBuilder('build'))
            ->setArgument('platforms', [$platform])
            ->setArgument('input', $input)
            ->getQuery();

        self::assertSame(
            'query { build(platforms: ["linux/amd64"] input: {platform: "linux/amd64"}) }',
            (string) $query,
        );
    }

    #[Test]
    public function itWritesAnEnumInAnInputObjectAsItsName(): void
    {
        $input = new class (NetworkProtocol::TCP) extends AbstractInputObject {
            public function __construct(public NetworkProtocol $protocol)
            {
            }
        };

        $query = (new QueryBuilder('up'))
            ->setArgument('ports', [$input])
            ->getQuery();

        self::assertSame('query { up(ports: [{protocol: TCP}]) }', (string) $query);
    }
}
