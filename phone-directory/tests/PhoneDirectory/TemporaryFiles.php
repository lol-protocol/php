<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\After;

/** Temporary files and paths for a test, deleted when it ends, also when it fails. */
trait TemporaryFiles
{
    /** @var list<string> */
    private array $temporaryPaths = [];

    /** A new file with that content. */
    protected function temporaryFile(string $content = ''): string
    {
        $path = $this->freePath('.txt');
        file_put_contents($path, $content);

        return $path;
    }

    /** A path where nothing exists yet: whatever the test creates there (a file, or a directory of files) is deleted too. */
    protected function freePath(string $suffix): string
    {
        return $this->temporaryPaths[] = sys_get_temp_dir() . '/phonedir_' . bin2hex(random_bytes(8)) . $suffix;
    }

    #[After]
    protected function deleteTemporaryPaths(): void
    {
        foreach ($this->temporaryPaths as $path) {
            if (is_dir($path)) {
                array_map('unlink', glob($path . '/*') ?: []);
                rmdir($path);
            } elseif (file_exists($path)) {
                unlink($path);
            }
        }
        $this->temporaryPaths = [];
    }
}
