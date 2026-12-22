<?php

declare(strict_types=1);

namespace SteffenR\Dsv\Tests;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use SteffenR\Dsv\Tests\Support\KnowledgeLinks;

final class KnowledgeLinksTest extends TestCase
{
    public function testRepositoryGuidanceLinksResolve(): void
    {
        self::assertSame([], KnowledgeLinks::check(\dirname(__DIR__)));
    }

    public function testBrokenLinksAnchorsAndUnreachablePagesAreReported(): void
    {
        $root = self::tempDirectory();
        try {
            self::write($root . '/AGENTS.md', '[Testing](docs/knowledge/testing.md#fixtures)');
            self::write($root . '/docs/knowledge/testing.md', "## Fixtures\n\n[Schema](schema.md)\n\n`[Example](missing.md)`\n");
            self::write($root . '/docs/knowledge/schema.md', "[Testing](testing.md)\n[Local](#local)\n\n## Local\n\n[Web](https://example.org)\n");
            self::assertSame([], KnowledgeLinks::check($root));

            self::write($root . '/AGENTS.md', "[Missing](gone.md)\n[Missing section](#gone)\n\n```md\n# Gone\n```\n");
            self::assertSame([
                'AGENTS.md → gone.md (missing or outside repository)',
                'AGENTS.md → #gone (missing heading)',
                'docs/knowledge/schema.md (unreachable from AGENTS.md)',
                'docs/knowledge/testing.md (unreachable from AGENTS.md)',
            ], KnowledgeLinks::check($root));
        } finally {
            self::remove($root);
        }
    }

    public function testMalformedPercentEncodingIsReported(): void
    {
        $root = self::tempDirectory();
        try {
            self::write($root . '/AGENTS.md', "[Testing](docs/knowledge/testing.md)\n[Bad](docs/knowledge/testing.md#bad%)\n");
            self::write($root . '/docs/knowledge/testing.md', "## Fixtures\n");
            self::assertSame(
                ['AGENTS.md → docs/knowledge/testing.md#bad% (malformed percent-encoding)'],
                KnowledgeLinks::check($root),
            );
        } finally {
            self::remove($root);
        }
    }

    private static function tempDirectory(): string
    {
        $dir = sys_get_temp_dir() . '/dsv-knowledge-' . bin2hex(random_bytes(6));
        mkdir($dir . '/docs/knowledge', 0o777, true);

        return $dir;
    }

    private static function write(string $file, string $contents): void
    {
        file_put_contents($file, $contents);
    }

    private static function remove(string $dir): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            if ($file instanceof SplFileInfo) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
        }
        rmdir($dir);
    }
}
