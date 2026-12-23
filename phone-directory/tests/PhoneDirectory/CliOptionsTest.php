<?php

namespace Tests\PhoneDirectory;

/** Opciones mal escritas: fallan con un aviso en vez de ignorarse y cambiar el resultado sin decirlo. */
class CliOptionsTest extends CliCase
{
    /** @return array<string, array{0: list<string>, 1: string}> */
    public static function badOptions(): array
    {
        return [
            // Ignorarla mostraría la vista del propietario a quien pidió la del visitante.
            'a misspelled option' => [['search', '--name=x', '--publco'], 'opción desconocida: --publco'],
            // Contarla como puesta vaciaría las tablas de quien escribió que no.
            'a flag with a value' => [['import', __FILE__, '--clear=no'], '--clear no lleva valor'],
            'an unknown type' => [['search', '--name=x', '--type=personas'], '--type debe ser natural, juridical o all'],
            'an unknown catalog subcommand' => [['catalog', 'lsit'], 'uso: phonedir catalog list'],
            'the same directory twice' => [['link', '--sources=a,a'], 'al menos dos ids de directorio'],
        ];
    }

    /** @param list<string> $args */
    #[\PHPUnit\Framework\Attributes\DataProvider('badOptions')]
    public function testABadOptionFailsWithAMessage(array $args, string $message): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCliArgs([...$args, "--dsn=sqlite:{$this->dbFile}"]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString($message, $stderr);
        $this->assertSame('', $stdout);
    }

    public function testCatalogListCombinesCountryAndYears(): void
    {
        [$exitCode, $stdout] = $this->runCli('catalog list --country=ES --year-from=1930 --year-to=1940');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('es_1930_madrid', $stdout);
        $this->assertStringNotContainsString('uk_1930', $stdout);
        $this->assertStringNotContainsString('es_1975', $stdout);
    }

    public function testMarkingInANewDatabaseSaysThereIsNoSuchEntry(): void
    {
        [, , $deceased] = $this->runCli("deceased 1 --clear --dsn=sqlite:{$this->dbFile}");
        [, , $publishable] = $this->runCli("publishable 1 --clear --dsn=sqlite:{$this->dbFile}");

        $this->assertStringContainsString('no hay ninguna entrada con id 1', $deceased);
        $this->assertStringContainsString('no hay ninguna empresa con id 1', $publishable);
    }

    public function testARepeatedSourceDoesNotRepeatTheLinks(): void
    {
        $this->importOldAndRecent();
        $same = $this->writeSampleFile("GARCÍA LÓPEZ, José\nCalle Mayor 12\n555-123-4567");
        $this->runCli("import {$same} --catalog=es_1975_national --dsn=sqlite:{$this->dbFile}");

        $ids = 'es_1930_madrid,es_1975_national';
        [, $once] = $this->runCli("link --sources={$ids} --dsn=sqlite:{$this->dbFile}");
        [, $twice] = $this->runCli("link --sources={$ids},es_1930_madrid --dsn=sqlite:{$this->dbFile}");

        $this->assertStringContainsString('López', $once);
        $this->assertSame($once, $twice);
    }
}
