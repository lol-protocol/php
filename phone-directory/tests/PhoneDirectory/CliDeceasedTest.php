<?php

namespace Tests\PhoneDirectory;

/** Recording and taking back a death from the command line. */
class CliDeceasedTest extends CliCase
{
    // --- a person recorded as dead (deceased) -----------------------------------------------------------

    private function markTheRecentGarciaDead(): void
    {
        [$exitCode, $stdout] = $this->runOnDatabase(['deceased', '2', '--year=1975', '--evidence=Esquela, La Vanguardia, 12/03/1975']);
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('murió en 1975', $stdout);
    }

    public function testADeadPersonOfARecentDirectoryAppearsInThePublicView(): void
    {
        $this->importOldAndRecent();
        $this->markTheRecentGarciaDead();

        [, $stdout] = $this->runOnDatabase('search --name=garcia --publico --hoy=2026-10-20');

        $this->assertStringContainsString('2 resultado(s)', $stdout);
        $this->assertStringContainsString('García Ruiz, José', $stdout);
        $this->assertStringContainsString('† 1975', $stdout);
        $this->assertStringNotContainsString('Esquela', $stdout, 'the evidence is for the owner');
        $this->assertStringNotContainsString('La Vanguardia', $stdout);
    }

    public function testARecentDeathIsRecordedButSaysThatAVisitorDoesNotSeeItYet(): void
    {
        $this->importOldAndRecent();
        [$exitCode, $stdout] = $this->runOnDatabase(['deceased', '2', '--year=' . date('Y'), '--evidence=Esquela']);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('no la ve todavía: murió hace menos de 50 años', $stdout);
        [, $search] = $this->runOnDatabase('search --name=garcia --publico');
        $this->assertStringNotContainsString('García Ruiz', $search);
    }

    public function testTakingTheMarkBackHidesThePersonAgain(): void
    {
        $this->importOldAndRecent();
        $this->markTheRecentGarciaDead();

        [$exitCode, $stdout] = $this->runOnDatabase('deceased 2 --clear');
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Marca quitada', $stdout);

        [, $search] = $this->runOnDatabase('search --name=garcia --publico --hoy=2026-10-20');
        $this->assertStringContainsString('1 resultado(s)', $search);
        $this->assertStringNotContainsString('García Ruiz', $search);
    }

    public function testDeceasedRefusesWhatCannotBeChecked(): void
    {
        $this->importOldAndRecent();

        $cases = [
            'no id' => [['deceased', '--year=1975', '--evidence=x'], 'uso: phonedir deceased'],
            'id that is not a number' => [['deceased', 'dos', '--year=1975', '--evidence=x'], 'el id debe ser un número positivo'],
            'id 0' => [['deceased', '0', '--year=1975', '--evidence=x'], 'el id debe ser un número positivo'],
            'unknown id' => [['deceased', '99', '--year=1975', '--evidence=x'], 'no hay ninguna entrada con id 99'],
            'no evidence' => [['deceased', '2', '--year=1975'], 'uso: phonedir deceased'],
            'blank evidence' => [['deceased', '2', '--year=1975', '--evidence=   '], 'Say where the death is documented'],
            'no year' => [['deceased', '2', '--evidence=x'], 'uso: phonedir deceased'],
            'year that is not a year' => [['deceased', '2', '--year=pronto', '--evidence=x'], '--year debe ser un año'],
            'death before the directory' => [['deceased', '2', '--year=1950', '--evidence=x'], 'would be a different person'],
            'death in the future' => [['deceased', '2', '--year=' . ((int) date('Y') + 1), '--evidence=x'], 'The year of death must be between'],
            'the public view' => [['deceased', '2', '--year=1975', '--evidence=x', '--publico'], '--publico no se usa con deceased'],
            'clear with a year' => [['deceased', '2', '--clear', '--year=1975'], '--clear no se combina'],
        ];

        foreach ($cases as $name => [$args, $message]) {
            $this->assertCliRejects($args, $message, $name);
        }

        // None of them left a mark behind.
        [, $stdout] = $this->runOnDatabase('search --name=garcia --publico --hoy=2026-10-20');
        $this->assertStringContainsString('1 resultado(s)', $stdout);
    }
}
