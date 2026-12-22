<?php

namespace Tests\PhoneDirectory;

/** Linking directories and clearing the data before an import. */
class CliLinkingTest extends CliCase
{
    public function testLinkAcrossTwoDirectories(): void
    {
        $first = $this->writeSampleFile("GARCÍA LÓPEZ, José\nCalle Mayor 12\n555-123-4567");
        $second = $this->writeSampleFile("GARCÍA LÓPEZ, José\nAvenida Nueva 5\n555-999-8888");

        $this->runCli("import {$first} --catalog=es_1930_madrid --dsn=sqlite:{$this->dbFile}");
        $this->runCli("import {$second} --catalog=es_1975_national --dsn=sqlite:{$this->dbFile}");

        [$exitCode, $stdout] = $this->runCli("link --sources=es_1930_madrid,es_1975_national --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('1 enlace(s) propuesto(s)', $stdout);
        $this->assertStringContainsString('es_1930_madrid', $stdout);
        $this->assertStringContainsString('es_1975_national', $stdout);

        unlink($first);
        unlink($second);
    }

    public function testLinkRequiresAtLeastTwoSources(): void
    {
        [$exitCode, , $stderr] = $this->runCli("link --sources=only_one --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('al menos dos', $stderr);
    }

    public function testClearWipesExistingDataBeforeImport(): void
    {
        $file = $this->writeSampleFile("SMITH, John\n123 Main Street");

        $this->runCli("import {$file} --dsn=sqlite:{$this->dbFile}");
        $this->runCli("import {$file} --dsn=sqlite:{$this->dbFile} --clear");

        [, $statsOut] = $this->runCli("stats --dsn=sqlite:{$this->dbFile}");

        $this->assertStringContainsString('Total: 1', $statsOut);

        unlink($file);
    }

    public function testLinkOnAnEmptyDatabaseProposesNothingInsteadOfFailingOnAMissingTable(): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCli("link --sources=a,b --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(0, $exitCode, $stderr);
        $this->assertStringContainsString('0 enlace(s) propuesto(s)', $stdout);
    }
}
