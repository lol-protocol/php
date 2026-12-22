<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeSolicitudesCli;

/**
 * bin/solicitudes.php: the listing, --ver, --atender and --rechazar, and the usage errors.
 */
class SolicitudesCliTest extends PruebaDeSolicitudesCli
{
    public function testWithNothingWaitingItSaysNothing(): void
    {
        $this->assertSame([0, '', ''], $this->correr(), 'cron mails whatever is printed');
    }

    public function testTheListingNamesWhatWaitsButNeverWhoAskedNorWhatTheyWrote(): void
    {
        $this->repo->crear(6128479601, 'supresion', 'Mi texto privado', 'ella@example.com', time() - 2 * 86400 - 3600);
        $cerrada = $this->repo->crear(6128479602, 'acceso', 'Otra', 'otra@example.com');
        $this->repo->cerrar($cerrada, 'atender', null);

        [$codigo, $salida, $error] = $this->correr();

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertStringContainsString('1 solicitud de datos espera respuesta', $salida);
        $this->assertStringContainsString('n.º 1  supresion  persona 6128479601  lleva 2 d 1 h', $salida);
        $this->assertStringNotContainsString('ella@example.com', $salida);
        $this->assertStringNotContainsString('Mi texto privado', $salida);
        $this->assertStringNotContainsString('persona 6128479602', $salida, 'the closed one is not listed');
    }

    public function testVerShowsTheOwnerWhoAskedAndWhatTheyWrote(): void
    {
        $n = $this->repo->crear(6128479601, 'rectificacion', 'Mi apellido está mal escrito', 'ella@example.com');

        [$codigo, $salida, $error] = $this->correr("--ver={$n}");

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertStringContainsString('Corregir un dato mío sobre la persona 6128479601 (pendiente', $salida);
        $this->assertStringContainsString('Responder a: ella@example.com', $salida);
        $this->assertStringContainsString('Mi apellido está mal escrito', $salida);
    }

    public function testAtenderAndRechazarCloseOnceAndKeepTheNote(): void
    {
        $uno = $this->repo->crear(6128479601, 'acceso', 'x', 'a@example.com');
        $dos = $this->repo->crear(6128479601, 'supresion', 'x', 'b@example.com');

        $this->assertSame([0, "La solicitud {$uno} quedó como «atendida».\n"], array_slice($this->correr("--atender={$uno}", '--nota=Resumen mandado'), 0, 2));
        $this->assertSame([0, "La solicitud {$dos} quedó como «rechazada».\n"], array_slice($this->correr("--rechazar={$dos}", '--nota=No respondió el dato'), 0, 2));

        $this->assertSame(['atendida', 'Resumen mandado'], [$this->repo->ver($uno)['estado'], $this->repo->ver($uno)['nota']]);
        $this->assertSame('rechazada', $this->repo->ver($dos)['estado']);
        [$codigo, , $error] = $this->correr("--atender={$uno}");
        $this->assertSame(1, $codigo, 'closed already');
        $this->assertStringContainsString('ya estaba cerrada', $error);
        $this->assertSame('', $this->correr()[1], 'nothing waits any more');
        $this->assertStringContainsString('Cerrada el', $this->correr("--ver={$uno}")[1]);
        $this->assertStringContainsString('Resumen mandado', $this->correr("--ver={$uno}")[1]);
    }

    public function testASolicitudThatDoesNotExistExitsWithOne(): void
    {
        foreach (['--ver=99', '--atender=99', '--rechazar=99'] as $opcion) {
            [$codigo, $salida, $error] = $this->correr($opcion);
            $this->assertSame([1, ''], [$codigo, $salida], $opcion);
            $this->assertNotSame('', $error, $opcion);
        }
    }

    public function testUsageErrorsExitWithTwoAndChangeNothing(): void
    {
        $n = $this->repo->crear(6128479601, 'acceso', 'x', 'a@example.com');

        foreach ([['--raro'], ['--ver=x'], ['--ver=1', '--atender=1'], ['--nota=algo'], ['--ver=1', '--nota=algo'], ["--atender={$n}", '--meses=0'], ['--depurar', '--meses=241'], ['suelto']] as $args) {
            $this->assertSame(2, $this->correr(...$args)[0], implode(' ', $args));
        }
        $this->assertSame('pendiente', $this->repo->ver($n)['estado']);
    }
}
