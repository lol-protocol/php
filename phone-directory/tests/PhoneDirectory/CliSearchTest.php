<?php

namespace Tests\PhoneDirectory;

/** Searching, paging, the catalog and the juridical entities. */
class CliSearchTest extends CliCase
{
    public function testPublishableMakesARecentBusinessWithAGivenNameVisible(): void
    {
        $file = $this->temporaryFile("Farmacia Rosa\nCalle Sol 5\n555-123-4567");
        $this->runOnDatabase("import {$file} --country=ES --language=es --source=es_1975_national");

        [, $hidden] = $this->runOnDatabase('search --name=farmacia --publico');
        $this->assertStringContainsString('0 resultado(s)', $hidden);

        [, $owner] = $this->runOnDatabase('search --name=farmacia');
        $this->assertMatchesRegularExpression('/\[empresa #(\d+)\] Farmacia Rosa/', $owner);
        preg_match('/\[empresa #(\d+)\]/', $owner, $m);

        [$exit, $out] = $this->runOnDatabase(['publishable', $m[1], '--evidence=Registro Mercantil de Madrid']);
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('es publicable', $out);

        [, $shown] = $this->runOnDatabase('search --name=farmacia --publico');
        $this->assertStringContainsString('1 resultado(s)', $shown);
        $this->assertStringContainsString('publicable', $shown);

        [$exit] = $this->runOnDatabase("publishable {$m[1]} --clear");
        $this->assertSame(0, $exit);
        [, $again] = $this->runOnDatabase('search --name=farmacia --publico');
        $this->assertStringContainsString('0 resultado(s)', $again);

        foreach ([
            "publishable {$m[1]}",
            "publishable {$m[1]} --evidence=x --publico",
            "publishable 999 --evidence=x",
            "publishable abc --evidence=x",
            "publishable {$m[1]} --clear --evidence=x",
        ] as $command) {
            [$code] = $this->runOnDatabase($command);
            $this->assertSame(1, $code, $command);
        }
    }

    public function testSearchInPages(): void
    {
        $file = $this->temporaryFile("SMITH, Ann\n1 Oak Avenue\n\nSMITH, Bob\n2 Oak Avenue\n\nSMITH, Cy\n3 Oak Avenue\n\nSMITH, Di\n4 Oak Avenue\n\nSMITH, Ed\n5 Oak Avenue");
        $this->runOnDatabase("import {$file} --country=US");

        [, $first] = $this->runOnDatabase('search --name=smith --limite=2');
        [, $second] = $this->runOnDatabase('search --name=smith --limite=2 --desde=2');
        [, $last] = $this->runOnDatabase('search --name=smith --limite=2 --desde=4');

        $this->assertStringContainsString('2 resultado(s)', $first);
        $this->assertStringContainsString('Smith, Ann', $first);
        $this->assertStringContainsString('Smith, Cy', $second);
        $this->assertStringNotContainsString('Smith, Ann', $second);
        $this->assertStringContainsString('1 resultado(s)', $last);
        $this->assertStringContainsString('Smith, Ed', $last);

        $this->assertCliRejects('search --name=smith --limite=0', '--limite');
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
        $file = $this->temporaryFile("Farmacia Central\nCalle Luna 3\n555-444-5555");

        $this->runOnDatabase("import {$file} --country=ES --language=es");

        [$exitCode, $stdout] = $this->runOnDatabase('search --name=farmacia --type=juridical');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('[empresa #', $stdout);
        $this->assertStringContainsString('Farmacia Central', $stdout);
    }

    public function testSearchShowsTheIdOfEachPerson(): void
    {
        $this->importOldAndRecent();

        [, $stdout] = $this->runOnDatabase('search --name=garcia');

        $this->assertStringContainsString('[persona #1] García López, José', $stdout);
        $this->assertStringContainsString('[persona #2] García Ruiz, José', $stdout);
    }
}
