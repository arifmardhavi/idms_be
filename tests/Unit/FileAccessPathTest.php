<?php

namespace Tests\Unit;

use App\Support\FileAccessPath;
use PHPUnit\Framework\TestCase;

class FileAccessPathTest extends TestCase
{
    /**
     * @dataProvider normalizeProvider
     */
    public function test_normalize_resolves_path_variants(string $uri, string $expectedPath, bool $expectedTraversal): void
    {
        $normalized = FileAccessPath::normalize($uri);

        $this->assertSame($expectedPath, $normalized['path']);
        $this->assertSame($expectedTraversal, $normalized['traversal']);
    }

    public static function normalizeProvider(): array
    {
        return [
            'canonical' => ['/p_id/file.pdf', '/p_id/file.pdf', false],
            'root' => ['/', '/', false],
            'empty' => ['', '/', false],
            'double slash' => ['//p_id/file.pdf', '/p_id/file.pdf', false],
            'dot segment' => ['/./p_id/file.pdf', '/p_id/file.pdf', false],
            'parent inside path' => ['/nope/../p_id/file.pdf', '/p_id/file.pdf', false],
            'multiple slashes' => ['/a//b///c', '/a/b/c', false],
            'backslash separators' => ['/nope\\..\\p_id\\file.pdf', '/p_id/file.pdf', false],
            'parent at root' => ['/../p_id/file.pdf', '/p_id/file.pdf', true],
            'escape root' => ['/../../etc/passwd', '/etc/passwd', true],
            'escape after segment' => ['/a/../../x', '/x', true],
            'trailing slash' => ['/p_id/', '/p_id', false],
        ];
    }
}
