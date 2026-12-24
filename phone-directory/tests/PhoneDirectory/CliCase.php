<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;

/** Runs bin/phonedir as a subprocess against a temporary database. */
abstract class CliCase extends TestCase
{
    use TemporaryFiles;

    protected string $binary;

    protected string $dbFile;

    protected function setUp(): void
    {
        $this->binary = dirname(__DIR__, 2) . '/bin/phonedir';
        $this->dbFile = $this->freePath('.sqlite');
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
     * Runs the command against the temporary database.
     *
     * @param string|list<string> $command a list when an argument contains spaces
     */
    protected function runOnDatabase(string|array $command): array
    {
        return $this->runCliArgs([...(is_array($command) ? $command : explode(' ', $command)), "--dsn=sqlite:{$this->dbFile}"]);
    }

    /**
     * The command fails with exit code 1, says why on stderr and prints nothing on stdout.
     *
     * @param string|list<string> $command a list when an argument contains spaces
     */
    protected function assertCliRejects(string|array $command, string $message, string $case = ''): void
    {
        [$exitCode, $stdout, $stderr] = $this->runOnDatabase($command);

        $this->assertSame(1, $exitCode, $case);
        $this->assertStringContainsString($message, $stderr, $case);
        $this->assertSame('', $stdout, $case);
    }

    // --- the visitor's view (--publico) -------------------------------------------------------------

    protected function importOldAndRecent(): void
    {
        $old = $this->temporaryFile("GARCÍA LÓPEZ, José\nCalle Mayor 12\n555-123-4567");
        $recent = $this->temporaryFile("GARCÍA RUIZ, José\nAvenida Nueva 5\n555-999-8888");
        $this->runOnDatabase("import {$old} --catalog=es_1930_madrid");
        $this->runOnDatabase("import {$recent} --catalog=es_1975_national");
    }
}
