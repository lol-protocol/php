<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/copias.php: copia los dos sitios, borra las viejas tras una buena, avisa de un sitio que falla y envía cada copia nueva. */
final class CopiasCliTest extends PruebaDeCopiasCli
{

    public function testItCopiesBothSitesAndSaysNothing(): void
    {
        [$codigo, $salida, $error] = $this->correr('--destino=' . $this->dir . '/copias');

        $this->assertSame([0, '', ''], [$codigo, $salida, $error], 'cron mails whatever is printed: a good run is silent');
        $hoy = date('Y-m-d');
        $this->assertSame(["genealogy-{$hoy}.sqlite", "pos-{$hoy}.sqlite"], $this->copias());
    }

    public function testItDeletesTheOldCopiesAfterAGoodOne(): void
    {
        mkdir($this->dir . '/copias');
        $vieja = $this->dir . '/copias/genealogy-' . date('Y-m-d', strtotime('-40 days')) . '.sqlite';
        file_put_contents($vieja, 'x');

        $this->assertSame(0, $this->correr('--destino=' . $this->dir . '/copias', '--sitios=genealogy')[0]);
        $this->assertFileDoesNotExist($vieja);

        // another retention keeps it
        file_put_contents($vieja, 'x');
        $this->assertSame(0, $this->correr('--destino=' . $this->dir . '/copias', '--sitios=genealogy', '--dias=60')[0]);
        $this->assertFileExists($vieja);
    }

    public function testAFailingSiteIsReportedButTheOthersAreCopiedAndNothingOfItAgesOut(): void
    {
        mkdir($this->dir . '/copias');
        unlink($this->dir . '/origen/p.sqlite');
        $viejaPos = $this->dir . '/copias/pos-' . date('Y-m-d', strtotime('-40 days')) . '.sqlite';
        file_put_contents($viejaPos, 'la última buena');

        [$codigo, $salida, $error] = $this->correr('--destino=' . $this->dir . '/copias');

        $this->assertSame(1, $codigo);
        $this->assertSame('', $salida);
        $this->assertStringContainsString('Copia de pos: No existe la base SQLite', $error);
        $this->assertFileExists($this->dir . '/copias/genealogy-' . date('Y-m-d') . '.sqlite', 'the other site was still copied');
        $this->assertFileExists($viejaPos, 'a failing backup must not age out the copies that were good');
    }

    public function testTheSendCommandRunsOncePerNewCopy(): void
    {
        $registro = $this->dir . '/copias/enviados.txt';
        mkdir($this->dir . '/copias');

        [$codigo, , $error] = $this->correr('--destino=' . $this->dir . '/copias', '--enviar=basename {archivo} >> ' . $registro);

        $this->assertSame([0, ''], [$codigo, $error]);
        $enviados = file($registro, FILE_IGNORE_NEW_LINES);
        sort($enviados);
        $hoy = date('Y-m-d');
        $this->assertSame(["genealogy-{$hoy}.sqlite", "pos-{$hoy}.sqlite"], $enviados);
    }

    public function testAFailingSendIsAnErrorExitCodeOne(): void
    {
        [$codigo, , $error] = $this->correr('--destino=' . $this->dir . '/copias', '--sitios=genealogy', '--enviar=false {archivo}');

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString('Copia de genealogy: El comando para enviar la copia falló', $error);
        $this->assertFileExists($this->dir . '/copias/genealogy-' . date('Y-m-d') . '.sqlite', 'the local copy is there');
    }

    public function testUsageErrorsExitWithTwoAndTouchNothing(): void
    {
        foreach ([
            [],
            ['--destino=' . $this->dir . '/copias', '--dias=0'],
            ['--destino=' . $this->dir . '/copias', '--dias=99999'],
            ['--destino=' . $this->dir . '/copias', '--enviar=rsync origen destino'],
            ['--destino=' . $this->dir . '/copias', '--sitios='],
            ['--destino=' . $this->dir . '/copias', '--sitios=../x'],
            ['--destino=' . $this->dir . '/copias', '--raro'],
        ] as $args) {
            $this->assertSame(2, $this->correr(...$args)[0], implode(' ', $args));
        }
        $this->assertDirectoryDoesNotExist($this->dir . '/copias');
    }
}
