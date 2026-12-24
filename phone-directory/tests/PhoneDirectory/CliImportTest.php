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
        $file = $this->temporaryFile("SMITH, John\n123 Main Street\n555-123-4567\n\nJONES, Ann\n456 Oak Avenue\n\nLEE, Ken\n7 Elm Road");

        [$exit, $out] = $this->runOnDatabase("import {$file} --country=US --lote=2");

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Personas insertadas: 3', $out);
    }

    public function testImportRefusesAnInvalidBatchSize(): void
    {
        $file = $this->temporaryFile("SMITH, John\n123 Main Street");

        $this->assertCliRejects("import {$file} --lote=0", '--lote');
    }

    public function testImportMissingFileFails(): void
    {
        $this->assertCliRejects('import /no/such/file.txt', 'no se encontró el archivo');
    }

    public function testImportSearchAndStats(): void
    {
        $file = $this->temporaryFile("SMITH, John\n123 Main Street\n555-123-4567\n\nJONES, Ann\n456 Oak Avenue");

        [$importExit, $importOut] = $this->runOnDatabase("import {$file} --country=US");
        $this->assertSame(0, $importExit);
        $this->assertStringContainsString('Personas insertadas: 2', $importOut);
        $this->assertStringContainsString('Errores: 0', $importOut);

        [$searchExit, $searchOut] = $this->runOnDatabase('search --name=smith');
        $this->assertSame(0, $searchExit);
        $this->assertStringContainsString('Smith, John', $searchOut);
        $this->assertStringContainsString('1 resultado(s)', $searchOut);

        [$statsExit, $statsOut] = $this->runOnDatabase('stats');
        $this->assertSame(0, $statsExit);
        $this->assertStringContainsString('Total: 2', $statsOut);
    }

    public function testImportFromCatalogSetsTheCountryAndDetectsTheLanguage(): void
    {
        $file = $this->temporaryFile("GARCÍA LÓPEZ, José\nCalle Mayor 12\n555-123-4567");

        [$exitCode, $stdout] = $this->runOnDatabase("import {$file} --catalog=es_1930_madrid");
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Idioma detectado: es', $stdout);

        [, $searchOut] = $this->runOnDatabase('search --surname-sound=garcia --language=es');
        $this->assertStringContainsString('García López, José', $searchOut);
    }

    public function testImportUnknownCatalogIdFails(): void
    {
        $file = $this->temporaryFile("SMITH, John\n123 Main Street");

        $this->assertCliRejects("import {$file} --catalog=xx_0000_nowhere", 'directorio desconocido');
    }

    public function testAnImportThatCannotStartDoesNotClearTheTables(): void
    {
        $file = $this->temporaryFile("SMITH, John\n123 Main Street");
        $this->runOnDatabase("import {$file}");

        [$exitCode] = $this->runOnDatabase("import {$file} --language=xx --clear");
        [, $stats] = $this->runOnDatabase('stats');

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Total: 1', $stats);
    }
}
