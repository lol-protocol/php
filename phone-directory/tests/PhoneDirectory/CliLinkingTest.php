<?php

namespace Tests\PhoneDirectory;

/** Linking directories and clearing the data before an import. */
class CliLinkingTest extends CliCase
{
    public function testLinkAcrossTwoDirectories(): void
    {
        $first = $this->temporaryFile("GARCÍA LÓPEZ, José\nCalle Mayor 12\n555-123-4567");
        $second = $this->temporaryFile("GARCÍA LÓPEZ, José\nAvenida Nueva 5\n555-999-8888");

        $this->runOnDatabase("import {$first} --catalog=es_1930_madrid");
        $this->runOnDatabase("import {$second} --catalog=es_1975_national");

        [$exitCode, $stdout] = $this->runOnDatabase('link --sources=es_1930_madrid,es_1975_national');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('1 enlace(s) propuesto(s)', $stdout);
        $this->assertStringContainsString('es_1930_madrid', $stdout);
        $this->assertStringContainsString('es_1975_national', $stdout);
    }

    public function testLinkRequiresAtLeastTwoSources(): void
    {
        $this->assertCliRejects('link --sources=only_one', 'al menos dos');
    }

    public function testClearWipesExistingDataBeforeImport(): void
    {
        $file = $this->temporaryFile("SMITH, John\n123 Main Street");

        $this->runOnDatabase("import {$file}");
        $this->runOnDatabase("import {$file} --clear");

        [, $statsOut] = $this->runOnDatabase('stats');

        $this->assertStringContainsString('Total: 1', $statsOut);
    }

    public function testLinkOnAnEmptyDatabaseProposesNothingInsteadOfFailingOnAMissingTable(): void
    {
        [$exitCode, $stdout, $stderr] = $this->runOnDatabase('link --sources=a,b');

        $this->assertSame(0, $exitCode, $stderr);
        $this->assertStringContainsString('0 enlace(s) propuesto(s)', $stdout);
    }
}
