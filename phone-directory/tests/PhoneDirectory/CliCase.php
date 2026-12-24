<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;

/** Runs bin/phonedir as a subprocess against a temporary database. */
abstract class CliCase extends TestCase
{
    protected string $binary;

    protected string $dbFile;

    protected function setUp(): void
    {
        $this->binary = dirname(__DIR__, 2) . '/bin/phonedir';
        $base = tempnam(sys_get_temp_dir(), 'phonedir_cli_');
        unlink($base); // tempnam() creates the file; we only want a unique, currently-free path
        $this->dbFile = $base . '.sqlite';
    }

    protected function tearDown(): void
    {
        @unlink($this->dbFile);
    }

    protected function runCli(string $command): array
    {
        return $this->runCliArgs(explode(' ', $command));
    }

    /** For arguments that contain spaces, which runCli() would split. */
    protected function runCliArgs(array $args): array
    {
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open(['php', $this->binary, ...$args], $descriptors, $pipes);
        $this->assertIsResource($process);

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        return [$exitCode, $stdout, $stderr];
    }

    /**
     * The command fails with exit code 1, says why on stderr and prints nothing on stdout.
     *
     * @param list<string> $args
     */
    protected function assertCliRejects(array $args, string $message): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCliArgs([...$args, "--dsn=sqlite:{$this->dbFile}"]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString($message, $stderr);
        $this->assertSame('', $stdout);
    }

    protected function writeSampleFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'phonedir_sample_') . '.txt';
        file_put_contents($path, $content);

        return $path;
    }

    // --- the visitor's view (--publico) -------------------------------------------------------------

    protected function importOldAndRecent(): array
    {
        $old = $this->writeSampleFile("GARCÍA LÓPEZ, José\nCalle Mayor 12\n555-123-4567");
        $recent = $this->writeSampleFile("GARCÍA RUIZ, José\nAvenida Nueva 5\n555-999-8888");
        $this->runCli("import {$old} --catalog=es_1930_madrid --dsn=sqlite:{$this->dbFile}");
        $this->runCli("import {$recent} --catalog=es_1975_national --dsn=sqlite:{$this->dbFile}");

        return [$old, $recent];
    }
}
