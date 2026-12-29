<?php

namespace Dagger\Tests\Unit\Connection;

use Dagger\Connection\CliDownloader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CliDownloaderTest extends TestCase
{
    #[Test]
    #[DataProvider('platforms')]
    public function itNamesTheArchivePublishedForThePlatform(
        string $osFamily,
        string $machine,
        string $expected,
    ): void {
        $downloader = new class ($osFamily, $machine) extends CliDownloader {
            public function __construct(
                private readonly string $osFamily,
                private readonly string $machine,
            ) {
                parent::__construct();
            }

            public function archiveName(string $version): string
            {
                return $this->getDefaultCliArchiveName($version);
            }

            protected function getOsFamily(): string
            {
                return $this->osFamily;
            }

            protected function getMachine(): string
            {
                return $this->machine;
            }
        };

        self::assertSame($expected, $downloader->archiveName('1.0.0'));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function platforms(): iterable
    {
        yield 'macOS on Apple Silicon' => ['Darwin', 'arm64', 'dagger_v1.0.0_darwin_arm64.tar.gz'];
        yield 'macOS on Intel' => ['Darwin', 'x86_64', 'dagger_v1.0.0_darwin_amd64.tar.gz'];
        yield 'Linux on x86-64' => ['Linux', 'x86_64', 'dagger_v1.0.0_linux_amd64.tar.gz'];
        yield 'Linux on 64-bit ARM' => ['Linux', 'aarch64', 'dagger_v1.0.0_linux_arm64.tar.gz'];
        yield 'Linux on ARMv7' => ['Linux', 'armv7l', 'dagger_v1.0.0_linux_armv7.tar.gz'];
        yield '32-bit Linux on ARMv8' => ['Linux', 'armv8l', 'dagger_v1.0.0_linux_armv7.tar.gz'];
        yield 'Windows on x86-64' => ['Windows', 'AMD64', 'dagger_v1.0.0_windows_amd64.zip'];
        yield 'Windows on 64-bit ARM' => ['Windows', 'ARM64', 'dagger_v1.0.0_windows_arm64.zip'];
    }
}
