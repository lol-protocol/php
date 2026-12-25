<?php

namespace Tests\PhoneDirectory;

/** What the commands print: the list of errors cut at ten, the empty phone and the type asked for. */
class CliOutputTest extends CliCase
{
    public function testAnImportListsTenErrorsAndSaysHowManyMoreThereAre(): void
    {
        $names = fn(int $count) => implode("\n\n", array_map(fn(int $i) => "SMITH, John {$i}", range(1, $count)));

        [, $ten] = $this->runOnDatabase('import ' . $this->temporaryFile($names(10)) . ' --language=en');
        [, $twelve] = $this->runOnDatabase('import ' . $this->temporaryFile($names(12)) . ' --language=en --lote=1');

        $this->assertStringContainsString('Errores: 10', $ten);
        $this->assertStringNotContainsString(' más', $ten);
        $this->assertStringContainsString('... y 2 más', $twelve);
        $this->assertSame(10, substr_count($twelve, '  línea '));
    }

    public function testAnEntryShowsItsPhoneOnlyWhenItHasOne(): void
    {
        $file = $this->temporaryFile("SMITH, Ann\n1 Oak Avenue\n555-123-4567\n\nSMITH, Bob\n2 Oak Avenue");
        $this->runOnDatabase("import {$file} --country=US");

        [, $stdout] = $this->runOnDatabase('search --name=smith');

        $this->assertMatchesRegularExpression('/Smith, Ann .*\| 555-123-4567/', $stdout);
        $this->assertDoesNotMatchRegularExpression('/Smith, Bob.*\| *(\||$)/m', $stdout, 'no empty column');
    }

    public function testAskingForBusinessesDoesNotShowPeople(): void
    {
        $file = $this->temporaryFile("SOL, Juan\nCalle Mayor 12\n\nFarmacia Sol\nCalle Luna 5");
        $this->runOnDatabase("import {$file} --language=es");

        [, $businesses] = $this->runOnDatabase('search --name=sol --type=juridical');
        [, $people] = $this->runOnDatabase('search --name=sol --type=natural');

        $this->assertStringContainsString('Farmacia Sol', $businesses);
        $this->assertStringNotContainsString('Juan', $businesses);
        $this->assertStringContainsString('Juan', $people);
        $this->assertStringNotContainsString('Farmacia', $people);
    }
}
