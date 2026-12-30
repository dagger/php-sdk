<?php

declare(strict_types=1);

namespace Dagger\Tests\Unit\Module;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
#[CoversNothing]
class DaggerModuleCommandTest extends TestCase
{
    /** @return array<string, array{list<string>, string}> */
    public static function misuses(): array
    {
        return [
            'no command' => [[], "unknown command ''"],
            'an unknown command' => [['build'], "unknown command 'build'"],
            'an unknown option' => [['call', '--output', 'f', '--ouput', 'f'], 'unexpected argument --ouput'],
            "another command's option" => [['call', '--output', 'f', '--name', 'm'], 'unexpected argument --name'],
            'an argument that is no option' => [['call', 'output', 'f'], 'unexpected argument output'],
            'an option without a value' => [['call', '--output'], '--output needs a value'],
            'an option given twice' => [['call', '--output', 'f', '--output', 'g'], '--output is given twice'],
            'no name' => [['generate', '--client-version', 'v1.0.0', '--output', 'd'], '--name is missing'],
            'no client version' => [['generate', '--name', 'm', '--output', 'd'], '--client-version is missing'],
            'no output' => [['generate', '--name', 'm', '--client-version', 'v1.0.0'], '--output is missing'],
        ];
    }

    /** @param list<string> $args */
    #[Test]
    #[DataProvider('misuses')]
    public function itRefusesAMisuseBeforeAnyWork(array $args, string $problem): void
    {
        [$exitCode, $stderr] = $this->runOutsideAModule($args);

        self::assertSame(2, $exitCode, $stderr);
        self::assertStringStartsWith("dagger-module: $problem\nusage: dagger-module ", $stderr);
    }

    /** @return array<string, array{list<string>}> */
    public static function validUses(): array
    {
        return [
            'generate' => [['generate', '--name', 'm', '--client-version', 'v1.0.0', '--output', 'd']],
            'generate, reordered' => [['generate', '--output', 'd', '--client-version', 'v1.0.0', '--name', 'm']],
            'call' => [['call', '--output', 'f']],
        ];
    }

    /**
     * Valid options lead to the next check, that the module is installed.
     *
     * @param list<string> $args
     */
    #[Test]
    #[DataProvider('validUses')]
    public function itAcceptsTheOptionsOfEachCommand(array $args): void
    {
        [$exitCode, $stderr] = $this->runOutsideAModule($args);

        self::assertSame(1, $exitCode, $stderr);
        self::assertStringContainsString("the module's dependencies are not installed", $stderr);
    }

    /**
     * @param list<string> $args
     * @return array{int, string}
     */
    private function runOutsideAModule(array $args): array
    {
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__, 3) . '/bin/dagger-module', ...$args],
            [2 => ['pipe', 'w']],
            $pipes,
            __DIR__,
        );
        self::assertIsResource($process);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        return [proc_close($process), $stderr];
    }
}
