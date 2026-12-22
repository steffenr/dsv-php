<?php

declare(strict_types=1);

namespace SteffenR\Dsv\Tests\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * Checks the links of the agent guidance.
 *
 * Sources are AGENTS.md and every Markdown page under docs/knowledge/. Every relative link must
 * resolve to an existing path inside the repository, an anchor must name a heading of its
 * Markdown target, and every knowledge page must be reachable from AGENTS.md.
 */
final class KnowledgeLinks
{
    /**
     * @return list<string> one line per problem, empty when everything resolves
     */
    public static function check(string $root): array
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');
        $entry = $root . '/AGENTS.md';
        $pages = self::pages($root . '/docs/knowledge');

        /** @var array<string, list<string>> $links outgoing knowledge links per source file */
        $links = [];
        foreach ([$entry, ...$pages] as $file) {
            $links[$file] = [];
        }

        $errors = [];
        foreach (array_keys($links) as $file) {
            foreach (self::hrefs($file) as $href) {
                if (preg_match('#^(?:[a-z][\w+.-]*:|//)#i', $href) === 1) {
                    continue;
                }
                $source = substr($file, \strlen($root) + 1) . ' → ' . $href;
                if (preg_match('/%(?![0-9A-Fa-f]{2})/', $href) === 1) {
                    $errors[] = $source . ' (malformed percent-encoding)';
                    continue;
                }
                $parts = explode('#', $href, 2);
                $path = rawurldecode($parts[0]);
                $anchor = rawurldecode($parts[1] ?? '');
                $target = $path === '' ? $file : self::normalise(\dirname($file) . '/' . $path);
                if (!str_starts_with($target, $root . '/') || !file_exists($target)) {
                    $errors[] = $source . ' (missing or outside repository)';
                } elseif ($anchor !== '' && str_ends_with($target, '.md') && !isset(self::headings($target)[$anchor])) {
                    $errors[] = $source . ' (missing heading)';
                } elseif (\array_key_exists($target, $links)) {
                    $links[$file][] = $target;
                }
            }
        }

        // A group of pages can link to each other and still be unreachable from the entry point.
        $reachable = [$entry => true];
        $queue = [$entry];
        while ($queue !== []) {
            $file = array_shift($queue);
            if ($file === null) {
                break;
            }
            foreach ($links[$file] as $target) {
                if (!isset($reachable[$target])) {
                    $reachable[$target] = true;
                    $queue[] = $target;
                }
            }
        }
        foreach ($pages as $page) {
            if (!isset($reachable[$page])) {
                $errors[] = substr($page, \strlen($root) + 1) . ' (unreachable from AGENTS.md)';
            }
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private static function pages(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }
        $pages = [];
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        );
        foreach ($files as $file) {
            if ($file instanceof SplFileInfo && $file->isFile() && $file->getExtension() === 'md') {
                $pages[] = $file->getPathname();
            }
        }
        sort($pages);

        return $pages;
    }

    /**
     * The file without fenced code blocks and HTML comments.
     */
    private static function markdown(string $file): string
    {
        $text = file_get_contents($file);
        if ($text === false) {
            throw new RuntimeException('Cannot read ' . $file);
        }
        $text = preg_replace('/^ *(```|~~~).*?^ *\1[ \t]*\r?$/ms', '', $text);
        if ($text === null) {
            throw new RuntimeException('Cannot strip code blocks from ' . $file);
        }
        $text = preg_replace('/<!--.*?-->/s', '', $text);
        if ($text === null) {
            throw new RuntimeException('Cannot strip comments from ' . $file);
        }

        return $text;
    }

    /**
     * @return list<string>
     */
    private static function hrefs(string $file): array
    {
        $body = preg_replace('/`[^`\n]*`/', '', self::markdown($file));
        if ($body === null) {
            throw new RuntimeException('Cannot strip code spans from ' . $file);
        }
        preg_match_all('/\[[^\]\n]*\]\(\s*([^\s)]+)(?:\s+"[^"]*")?\s*\)/', $body, $matches);

        return array_values($matches[1]);
    }

    /**
     * @return array<string, true>
     */
    private static function headings(string $file): array
    {
        preg_match_all('/^#{1,6}\s+(.+)$/m', self::markdown($file), $matches);
        $ids = [];
        foreach ($matches[1] as $title) {
            $base = mb_strtolower(trim($title));
            $base = preg_replace('/[^\p{L}\p{N}_ -]/u', '', $base);
            if ($base === null) {
                throw new RuntimeException('Cannot slug heading "' . $title . '" of ' . $file);
            }
            $base = str_replace(' ', '-', $base);
            $id = $base;
            for ($i = 1; isset($ids[$id]); $i++) {
                $id = $base . '-' . $i;
            }
            $ids[$id] = true;
        }

        return $ids;
    }

    /**
     * Resolves "." and ".." without touching the file system, so missing paths stay checkable.
     */
    private static function normalise(string $path): string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $part;
        }

        return '/' . implode('/', $parts);
    }
}
