<?php

namespace Tests\PhoneDirectory;

/** Help and importing, in batches or from the catalog. */
class CliImportTest extends CliCase
{
    public function testHelpWithNoArguments(): void
    {
        [$exitCode, $stdout] = $this->runCli('help');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('phonedir import', $stdout);
        $this->assertStringContainsString('phonedir search', $stdout);
    }

    public function testUnknownCommandFailsWithHelp(): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCli('bogus');

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Comando desconocido', $stderr);
        $this->assertStringContainsString('Uso:', $stdout);
    }

    public function testImportInSmallBatchesGivesTheSameResult(): void
    {
        $file = $this->writeSampleFile("SMITH, John\n123 Main Street\n555-123-4567\n\nJONES, Ann\n456 Oak Avenue\n\nLEE, Ken\n7 Elm Road");

        [$exit, $out] = $this->runCli("import {$file} --country=US --lote=2 --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Personas insertadas: 3', $out);
        unlink($file);
    }

    public function testImportRefusesAnInvalidBatchSize(): void
    {
        $file = $this->writeSampleFile("SMITH, John\n123 Main Street");

        [$exit, , $stderr] = $this->runCli("import {$file} --lote=0 --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('--lote', $stderr);
        unlink($file);
    }

    public function testImportMissingFileFails(): void
    {
        [$exitCode, , $stderr] = $this->runCli("import /no/such/file.txt --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('no se encontró el archivo', $stderr);
    }

    public function testImportSearchAndStats(): void
    {
        $file = $this->writeSampleFile("SMITH, John\n123 Main Street\n555-123-4567\n\nJONES, Ann\n456 Oak Avenue");

        [$importExit, $importOut] = $this->runCli("import {$file} --country=US --dsn=sqlite:{$this->dbFile}");
        $this->assertSame(0, $importExit);
        $this->assertStringContainsString('Personas insertadas: 2', $importOut);
        $this->assertStringContainsString('Errores: 0', $importOut);

        [$searchExit, $searchOut] = $this->runCli("search --name=smith --dsn=sqlite:{$this->dbFile}");
        $this->assertSame(0, $searchExit);
        $this->assertStringContainsString('Smith, John', $searchOut);
        $this->assertStringContainsString('1 resultado(s)', $searchOut);

        [$statsExit, $statsOut] = $this->runCli("stats --dsn=sqlite:{$this->dbFile}");
        $this->assertSame(0, $statsExit);
        $this->assertStringContainsString('Total: 2', $statsOut);

        unlink($file);
    }

    public function testImportFromCatalogSetsTheCountryAndDetectsTheLanguage(): void
    {
        $file = $this->writeSampleFile("GARCÍA LÓPEZ, José\nCalle Mayor 12\n555-123-4567");

        [$exitCode, $stdout] = $this->runCli("import {$file} --catalog=es_1930_madrid --dsn=sqlite:{$this->dbFile}");
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Idioma detectado: es', $stdout);

        [, $searchOut] = $this->runCli("search --surname-sound=garcia --language=es --dsn=sqlite:{$this->dbFile}");
        $this->assertStringContainsString('García López, José', $searchOut);

        unlink($file);
    }

    public function testImportUnknownCatalogIdFails(): void
    {
        $file = $this->writeSampleFile("SMITH, John\n123 Main Street");

        [$exitCode, , $stderr] = $this->runCli("import {$file} --catalog=xx_0000_nowhere --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('directorio desconocido', $stderr);

        unlink($file);
    }

    public function testAnImportThatCannotStartDoesNotClearTheTables(): void
    {
        $file = $this->writeSampleFile("SMITH, John\n123 Main Street");
        $this->runCli("import {$file} --dsn=sqlite:{$this->dbFile}");

        [$exitCode] = $this->runCli("import {$file} --language=xx --clear --dsn=sqlite:{$this->dbFile}");
        [, $stats] = $this->runCli("stats --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Total: 1', $stats);

        unlink($file);
    }
}
