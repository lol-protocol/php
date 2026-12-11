<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;

/** Exercises bin/phonedir as a real subprocess, the way a user would run it. */
class CliTest extends TestCase
{
    private string $binary;
    private string $dbFile;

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

    private function runCli(string $command): array
    {
        return $this->runCliArgs(explode(' ', $command));
    }

    /** For arguments that contain spaces, which runCli() would split. */
    private function runCliArgs(array $args): array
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

    private function writeSampleFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'phonedir_sample_') . '.txt';
        file_put_contents($path, $content);

        return $path;
    }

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

    public function testPublishableMakesARecentBusinessWithAGivenNameVisible(): void
    {
        $file = $this->writeSampleFile("Farmacia Rosa\nCalle Sol 5\n555-123-4567");
        $dsn = "--dsn=sqlite:{$this->dbFile}";
        $this->runCli("import {$file} --country=ES --language=es --source=es_1975_national {$dsn}");

        [, $hidden] = $this->runCli("search --name=farmacia --publico {$dsn}");
        $this->assertStringContainsString('0 resultado(s)', $hidden);

        [, $owner] = $this->runCli("search --name=farmacia {$dsn}");
        $this->assertMatchesRegularExpression('/\[empresa #(\d+)\] Farmacia Rosa/', $owner);
        preg_match('/\[empresa #(\d+)\]/', $owner, $m);

        [$exit, $out] = $this->runCliArgs(['publishable', $m[1], '--evidence=Registro Mercantil de Madrid', "--dsn=sqlite:{$this->dbFile}"]);
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('es publicable', $out);

        [, $shown] = $this->runCli("search --name=farmacia --publico {$dsn}");
        $this->assertStringContainsString('1 resultado(s)', $shown);
        $this->assertStringContainsString('publicable', $shown);

        [$exit] = $this->runCli("publishable {$m[1]} --clear {$dsn}");
        $this->assertSame(0, $exit);
        [, $again] = $this->runCli("search --name=farmacia --publico {$dsn}");
        $this->assertStringContainsString('0 resultado(s)', $again);

        foreach ([
            "publishable {$m[1]} {$dsn}",
            "publishable {$m[1]} --evidence=x --publico {$dsn}",
            "publishable 999 --evidence=x {$dsn}",
            "publishable abc --evidence=x {$dsn}",
            "publishable {$m[1]} --clear --evidence=x {$dsn}",
        ] as $command) {
            [$code] = $this->runCli($command);
            $this->assertSame(1, $code, $command);
        }
        unlink($file);
    }

    public function testSearchInPages(): void
    {
        $file = $this->writeSampleFile("SMITH, Ann\n1 Oak Avenue\n\nSMITH, Bob\n2 Oak Avenue\n\nSMITH, Cy\n3 Oak Avenue\n\nSMITH, Di\n4 Oak Avenue\n\nSMITH, Ed\n5 Oak Avenue");
        $this->runCli("import {$file} --country=US --dsn=sqlite:{$this->dbFile}");

        [, $first] = $this->runCli("search --name=smith --limite=2 --dsn=sqlite:{$this->dbFile}");
        [, $second] = $this->runCli("search --name=smith --limite=2 --desde=2 --dsn=sqlite:{$this->dbFile}");
        [, $last] = $this->runCli("search --name=smith --limite=2 --desde=4 --dsn=sqlite:{$this->dbFile}");

        $this->assertStringContainsString('2 resultado(s)', $first);
        $this->assertStringContainsString('Smith, Ann', $first);
        $this->assertStringContainsString('Smith, Cy', $second);
        $this->assertStringNotContainsString('Smith, Ann', $second);
        $this->assertStringContainsString('1 resultado(s)', $last);
        $this->assertStringContainsString('Smith, Ed', $last);

        [$exit, , $stderr] = $this->runCli("search --name=smith --limite=0 --dsn=sqlite:{$this->dbFile}");
        $this->assertSame(1, $exit);
        $this->assertStringContainsString('--limite', $stderr);
        unlink($file);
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

    public function testImportFromCatalogSetsCountryAndLanguage(): void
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

    public function testCatalogListAndShow(): void
    {
        [$listExit, $listOut] = $this->runCli('catalog list --country=ES');
        $this->assertSame(0, $listExit);
        $this->assertStringContainsString('es_1930_madrid', $listOut);

        [$showExit, $showOut] = $this->runCli('catalog show es_1930_madrid');
        $this->assertSame(0, $showExit);
        $this->assertStringContainsString('Madrid', $showOut);
    }

    public function testJuridicalEntityIsClassifiedAndSearchable(): void
    {
        $file = $this->writeSampleFile("Farmacia Central\nCalle Luna 3\n555-444-5555");

        $this->runCli("import {$file} --country=ES --language=es --dsn=sqlite:{$this->dbFile}");

        [$exitCode, $stdout] = $this->runCli("search --name=farmacia --type=juridical --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('[empresa #', $stdout);
        $this->assertStringContainsString('Farmacia Central', $stdout);

        unlink($file);
    }

    // --- the visitor's view (--publico) -------------------------------------------------------------

    private function importOldAndRecent(): array
    {
        $old = $this->writeSampleFile("GARCÍA LÓPEZ, José\nCalle Mayor 12\n555-123-4567");
        $recent = $this->writeSampleFile("GARCÍA RUIZ, José\nAvenida Nueva 5\n555-999-8888");
        $this->runCli("import {$old} --catalog=es_1930_madrid --dsn=sqlite:{$this->dbFile}");
        $this->runCli("import {$recent} --catalog=es_1975_national --dsn=sqlite:{$this->dbFile}");

        return [$old, $recent];
    }

    public function testTheOwnerSeesEverythingByDefault(): void
    {
        [$old, $recent] = $this->importOldAndRecent();

        [$exitCode, $stdout] = $this->runCli("search --name=garcia --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('2 resultado(s)', $stdout);
        $this->assertStringNotContainsString('Vista pública', $stdout);

        unlink($old);
        unlink($recent);
    }

    public function testThePublicViewHidesRecentDirectoriesAndSaysSo(): void
    {
        [$old, $recent] = $this->importOldAndRecent();

        [$exitCode, $stdout] = $this->runCli("search --name=garcia --publico --hoy=2026-10-20 --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('García López, José', $stdout);
        $this->assertStringNotContainsString('García Ruiz', $stdout);
        $this->assertStringNotContainsString('555-999-8888', $stdout);
        $this->assertStringContainsString('1 resultado(s)', $stdout);
        $this->assertStringContainsString('Vista pública: solo guías hasta 1933', $stdout);

        [, $byPhone] = $this->runCli("search --phone=555-999-8888 --publico --hoy=2026-10-20 --dsn=sqlite:{$this->dbFile}");
        $this->assertStringContainsString('0 resultado(s)', $byPhone);

        unlink($old);
        unlink($recent);
    }

    public function testThePublicViewLinksNothingThatInvolvesARecentDirectory(): void
    {
        [$old, $recent] = $this->importOldAndRecent();

        [$exitCode, $stdout] = $this->runCli("link --sources=es_1930_madrid,es_1975_national --publico --hoy=2026-10-20 --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('0 enlace(s) propuesto(s)', $stdout);
        $this->assertStringContainsString('Vista pública', $stdout);

        unlink($old);
        unlink($recent);
    }

    public function testTheLimitOfThePublicViewFollowsTheReferenceDate(): void
    {
        [$old, $recent] = $this->importOldAndRecent();

        // In 2070 the 1975 directory is old enough (1975 + 92 < 2070): a visitor then sees both.
        [, $stdout] = $this->runCli("search --name=garcia --publico --hoy=2070-01-01 --dsn=sqlite:{$this->dbFile}");

        $this->assertStringContainsString('2 resultado(s)', $stdout);
        $this->assertStringContainsString('solo guías hasta 1977', $stdout);

        unlink($old);
        unlink($recent);
    }

    public function testAnInvalidReferenceDateFails(): void
    {
        foreach (['2026-13-40', 'ayer', '2026-1-1'] as $date) {
            [$exitCode, , $stderr] = $this->runCli("search --name=x --publico --hoy={$date} --dsn=sqlite:{$this->dbFile}");

            $this->assertSame(1, $exitCode, $date);
            $this->assertStringContainsString('--hoy debe ser una fecha AAAA-MM-DD', $stderr, $date);
        }
    }

    // --- a person recorded as dead (deceased) -----------------------------------------------------------

    private function markTheRecentGarciaDead(): void
    {
        [$exitCode, $stdout] = $this->runCliArgs(['deceased', '2', '--year=1988', '--evidence=Esquela, La Vanguardia, 12/03/1988', "--dsn=sqlite:{$this->dbFile}"]);
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('murió en 1988', $stdout);
    }

    public function testSearchShowsTheIdOfEachPerson(): void
    {
        [$old, $recent] = $this->importOldAndRecent();

        [, $stdout] = $this->runCli("search --name=garcia --dsn=sqlite:{$this->dbFile}");

        $this->assertStringContainsString('[persona #1] García López, José', $stdout);
        $this->assertStringContainsString('[persona #2] García Ruiz, José', $stdout);

        unlink($old);
        unlink($recent);
    }

    public function testADeadPersonOfARecentDirectoryAppearsInThePublicView(): void
    {
        [$old, $recent] = $this->importOldAndRecent();
        $this->markTheRecentGarciaDead();

        [, $stdout] = $this->runCli("search --name=garcia --publico --hoy=2026-10-20 --dsn=sqlite:{$this->dbFile}");

        $this->assertStringContainsString('2 resultado(s)', $stdout);
        $this->assertStringContainsString('García Ruiz, José', $stdout);
        $this->assertStringContainsString('† 1988', $stdout);
        $this->assertStringNotContainsString('Esquela', $stdout, 'the evidence is for the owner');
        $this->assertStringNotContainsString('La Vanguardia', $stdout);

        unlink($old);
        unlink($recent);
    }

    public function testTakingTheMarkBackHidesThePersonAgain(): void
    {
        [$old, $recent] = $this->importOldAndRecent();
        $this->markTheRecentGarciaDead();

        [$exitCode, $stdout] = $this->runCli("deceased 2 --clear --dsn=sqlite:{$this->dbFile}");
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Marca quitada', $stdout);

        [, $search] = $this->runCli("search --name=garcia --publico --hoy=2026-10-20 --dsn=sqlite:{$this->dbFile}");
        $this->assertStringContainsString('1 resultado(s)', $search);
        $this->assertStringNotContainsString('García Ruiz', $search);

        unlink($old);
        unlink($recent);
    }

    public function testDeceasedRefusesWhatCannotBeChecked(): void
    {
        [$old, $recent] = $this->importOldAndRecent();
        $dsn = "--dsn=sqlite:{$this->dbFile}";

        $cases = [
            'no id' => [['deceased', '--year=1988', '--evidence=x', $dsn], 'uso: phonedir deceased'],
            'id that is not a number' => [['deceased', 'dos', '--year=1988', '--evidence=x', $dsn], 'el id debe ser un número positivo'],
            'id 0' => [['deceased', '0', '--year=1988', '--evidence=x', $dsn], 'el id debe ser un número positivo'],
            'unknown id' => [['deceased', '99', '--year=1988', '--evidence=x', $dsn], 'no hay ninguna entrada con id 99'],
            'no evidence' => [['deceased', '2', '--year=1988', $dsn], 'uso: phonedir deceased'],
            'blank evidence' => [['deceased', '2', '--year=1988', '--evidence=   ', $dsn], 'Say where the death is documented'],
            'no year' => [['deceased', '2', '--evidence=x', $dsn], 'uso: phonedir deceased'],
            'year that is not a year' => [['deceased', '2', '--year=pronto', '--evidence=x', $dsn], '--year debe ser un año'],
            'death before the directory' => [['deceased', '2', '--year=1950', '--evidence=x', $dsn], 'would be a different person'],
            'death in the future' => [['deceased', '2', '--year=' . ((int) date('Y') + 1), '--evidence=x', $dsn], 'The year of death must be between'],
            'the public view' => [['deceased', '2', '--year=1988', '--evidence=x', '--publico', $dsn], '--publico no se usa con deceased'],
            'clear with a year' => [['deceased', '2', '--clear', '--year=1988', $dsn], '--clear no se combina'],
        ];

        foreach ($cases as $name => [$args, $message]) {
            [$exitCode, , $stderr] = $this->runCliArgs($args);

            $this->assertSame(1, $exitCode, $name);
            $this->assertStringContainsString($message, $stderr, $name);
        }

        // None of them left a mark behind.
        [, $stdout] = $this->runCli("search --name=garcia --publico --hoy=2026-10-20 --dsn=sqlite:{$this->dbFile}");
        $this->assertStringContainsString('1 resultado(s)', $stdout);

        unlink($old);
        unlink($recent);
    }

    public function testLinkOnAnEmptyDatabaseProposesNothingInsteadOfFailingOnAMissingTable(): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCli("link --sources=a,b --dsn=sqlite:{$this->dbFile}");

        $this->assertSame(0, $exitCode, $stderr);
        $this->assertStringContainsString('0 enlace(s) propuesto(s)', $stdout);
    }

    /** @return array<string, array{0: list<string>, 1: string}> */
    public static function badNumbers(): array
    {
        return [
            'min-score that is not a number' => [['link', '--sources=a,b', '--min-score=abc'], '--min-score debe ser un número entre 0 y 1'],
            'min-score above 1' => [['link', '--sources=a,b', '--min-score=2'], '--min-score debe ser un número entre 0 y 1'],
            'min-score below 0' => [['link', '--sources=a,b', '--min-score=-0.5'], '--min-score debe ser un número entre 0 y 1'],
            'desde that is not a number' => [['search', '--name=x', '--desde=abc'], '--desde tiene que ser un número entero'],
            'limite that is not a number' => [['search', '--name=x', '--limite=muchos'], '--limite tiene que ser un número entero'],
            'lote that is not a number' => [['import', __FILE__, '--lote=grande'], '--lote tiene que ser un número entero'],
            'year-from that is not a number' => [['catalog', 'list', '--year-from=abc'], '--year-from tiene que ser un número entero'],
            'year-to that is not a number' => [['catalog', 'list', '--year-to=abc'], '--year-to tiene que ser un número entero'],
        ];
    }

    /**
     * Un número mal escrito no se toma por 0: con --min-score eso enlazaría todo, y con --desde o --year-from
     * cambiaría la búsqueda sin avisar.
     *
     * @param list<string> $args
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('badNumbers')]
    public function testANumericOptionThatIsNotANumberFailsInsteadOfBecomingZero(array $args, string $message): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCliArgs([...$args, "--dsn=sqlite:{$this->dbFile}"]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString($message, $stderr);
        $this->assertSame('', $stdout);
    }
}
