<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regla del proyecto: ningún archivo de lógica de src/, bin/ ni examples/ supera 100 líneas de código,
 * sin contar las vacías ni las de comentario. Los tests quedan fuera por ahora (ver 02-PENDIENTES.md).
 */
class FileSizeLimitTest extends TestCase
{
    private const MAX_LINES = 100;

    /** @return array<string, array{string}> */
    public static function logicFiles(): array
    {
        $root = dirname(__DIR__, 2);
        $cases = [];
        foreach (['src', 'bin', 'examples'] as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/{$dir}", \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->getExtension() === 'php') {
                    $cases[substr($file->getPathname(), strlen($root) + 1)] = [$file->getPathname()];
                }
            }
        }
        ksort($cases);

        return $cases;
    }

    #[DataProvider('logicFiles')]
    public function testFileStaysWithinLineLimit(string $file): void
    {
        $lines = count(array_filter(file($file) ?: [], static fn(string $l): bool => trim($l) !== '' && preg_match('~^\s*(//|#(?!\[)|/?\*)~', $l) !== 1));

        $this->assertLessThanOrEqual(self::MAX_LINES, $lines, sprintf('%s tiene %d líneas de código (máximo %d): divídelo en colaboradores.', $file, $lines, self::MAX_LINES));
    }
}
