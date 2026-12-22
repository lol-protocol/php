<?php

namespace Tests\PhoneDirectory;

/** Searching, paging, the catalog and the juridical entities. */
class CliSearchTest extends CliCase
{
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

    public function testSearchShowsTheIdOfEachPerson(): void
    {
        [$old, $recent] = $this->importOldAndRecent();

        [, $stdout] = $this->runCli("search --name=garcia --dsn=sqlite:{$this->dbFile}");

        $this->assertStringContainsString('[persona #1] García López, José', $stdout);
        $this->assertStringContainsString('[persona #2] García Ruiz, José', $stdout);

        unlink($old);
        unlink($recent);
    }
}
