<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/solicitudes.php: depurar las cerradas viejas, los errores de uso y --solo-nuevas, que anuncia cada una una vez. */
final class SolicitudesDepurarCliTest extends PruebaDeSolicitudesCli
{

    public function testDepurarErasesOldClosedOnesAndPrintsOnlyACount(): void
    {
        $vieja = $this->repo->crear(6128479601, 'acceso', 'Texto', 'vieja@example.com', time() - 800 * 86400);
        $this->repo->cerrar($vieja, 'atender', 'Nota', time() - 500 * 86400);
        $pendiente = $this->repo->crear(6128479601, 'acceso', 'Espera', 'espera@example.com', time() - 800 * 86400);

        $this->assertSame([0, '', ''], $this->correr('--depurar', '--meses=240'), 'a retention that reaches nothing says nothing');
        [$codigo, $salida, $error] = $this->correr('--depurar');

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertSame("Se borraron el correo y el texto de 1 solicitud cerrada hace más de 12 meses.\n", $salida);
        $this->assertSame('', $this->repo->ver($vieja)['contacto']);
        $this->assertSame('espera@example.com', $this->repo->ver($pendiente)['contacto'], 'one that waits is never erased');
        $this->assertSame('', $this->correr('--depurar')[1], 'silent when there is nothing to erase');
    }

    public function testUsageErrorsExitWithTwoAndChangeNothing(): void
    {
        $n = $this->repo->crear(6128479601, 'acceso', 'x', 'a@example.com');

        foreach ([['--raro'], ['--ver=x'], ['--ver=1', '--atender=1'], ['--nota=algo'], ['--ver=1', '--nota=algo'], ["--atender={$n}", '--meses=0'], ['--depurar', '--meses=241'], ['suelto']] as $args) {
            $this->assertSame(2, $this->correr(...$args)[0], implode(' ', $args));
        }
        $this->assertSame('pendiente', $this->repo->ver($n)['estado']);
    }

    public function testDepurarAlsoErasesTheDeliveriesThatExpiredLongAgoAndSaysSoOnlyWhenThereWere(): void
    {
        $entregas = new \App\Repositories\Genealogy\EntregaRepository($this->db);
        $this->db->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479601, 'Rosa', 'Prueba')");
        $entregas->crear(6128479601, 2, time() - 800 * 86400);
        $entregas->crear(6128479601, 2, time() - 800 * 86400);
        $viva = $entregas->crear(6128479601, 30);

        [$codigo, $salida, $error] = $this->correr('--depurar');

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertSame("Se borraron 2 entregas con clave vencidas hace más de 12 meses.\n", $salida);
        $this->assertSame(1, (int)$this->db->fetchValue('SELECT COUNT(*) FROM entregas_persona'));
        $this->assertSame(6128479601, $entregas->abrir($viva['token'], $viva['clave']), 'the one that works still works');
        $this->assertSame([0, '', ''], $this->correr('--depurar'), 'nothing left to erase: nothing said');
    }

    public function testDepurarAlsoErasesTheEmailsOfTheExclusionsDecidedLongAgoAndPrintsOnlyACount(): void
    {
        $exclusiones = new \App\Repositories\Genealogy\ExclusionRepository($this->db);
        $exclusiones->solicitar('s-vieja', 6128479601, 'persona', 'seguridad', 'formulario', time() - 800 * 86400, 'vieja@example.com');
        $exclusiones->rechazar('s-vieja', 'no_corresponde', 'revisor', time() - 500 * 86400);
        $exclusiones->solicitar('s-espera', 6128479601, 'persona', 'seguridad', 'formulario', time() - 800 * 86400, 'espera@example.com');

        $this->assertSame([0, "Se borró el correo de 1 solicitud de exclusión decidida hace más de 12 meses.\n", ''], $this->correr('--depurar'));
        $this->assertNull($exclusiones->contactoDe('s-vieja'));
        $this->assertSame('rechazada', $exclusiones->find('s-vieja')['estado'], 'the request stays');
        $this->assertSame('espera@example.com', $exclusiones->contactoDe('s-espera'), 'one that waits is never erased');
        $this->assertSame([0, '', ''], $this->correr('--depurar'));
    }

    public function testSoloNuevasIsSilentWhenNothingArrivedAndAnnouncesEachOnceWithoutWhoAsked(): void
    {
        $this->assertSame([0, '', ''], $this->correr('--solo-nuevas'), 'cron mails whatever is printed');

        $n = $this->repo->crear(6128479601, 'supresion', 'Mi dirección es Calle Falsa 123', 'secreto@example.com');
        [$codigo, $salida, $error] = $this->correr('--solo-nuevas');

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertStringContainsString('Llegó 1 solicitud de datos:', $salida);
        $this->assertStringContainsString("n.º {$n}  supresion  persona 6128479601", $salida);
        $this->assertStringContainsString('docs/SOLICITUDES.md', $salida);
        $this->assertStringNotContainsString('secreto@example.com', $salida);
        $this->assertStringNotContainsString('Calle Falsa', $salida);
        $this->assertSame([0, '', ''], $this->correr('--solo-nuevas'), 'the next run has nothing new to say');

        $otra = $this->repo->crear(6128479602, 'acceso', 'x', 'b@example.com');
        $tercera = $this->correr('--solo-nuevas')[1];
        $this->assertStringContainsString("n.º {$otra}", $tercera);
        $this->assertStringNotContainsString("n.º {$n}", $tercera, 'only the one that arrived since');
    }

    public function testTheExclusionsAreCountedOnceAndNeverSayWhose(): void
    {
        $exclusiones = new \App\Repositories\Genealogy\ExclusionRepository($this->db);
        $exclusiones->solicitar('s-1', 6128479601, 'persona', 'seguridad', 'formulario', strtotime('2026-05-04 12:00:00 UTC'), 'secreto@example.com', true);
        $exclusiones->solicitar('s-2', 6128479602, 'persona', 'otro', 'formulario');
        $atencion = "ATENCIÓN: 1 pide un bloqueo temporal, que se responde en dos días hábiles.\nSe atienden en el panel /x/.\n";

        $this->assertSame([0, "Llegaron 2 solicitudes de exclusión.\n{$atencion}", ''], $this->correr('--solo-nuevas'));
        $this->assertSame([0, '', ''], $this->correr('--solo-nuevas'), 'each one is announced once');
        $this->assertSame([0, "2 solicitudes de exclusión esperan decisión; la más antigua, desde el 2026-05-04.\n{$atencion}", ''], $this->correr());

        $exclusiones->bloquear('s-1', 'Cédula vista.', 'revisor');
        $this->assertStringNotContainsString('ATENCIÓN', $this->correr()[1], 'the block was answered');
        $exclusiones->rechazar('s-1', 'no_corresponde', 'revisor');
        $exclusiones->rechazar('s-2', 'no_corresponde', 'revisor');
        $this->assertSame([0, '', ''], $this->correr());
    }

    public function testSoloNuevasChangesNothingElseAndGoesAlone(): void
    {
        $n = $this->repo->crear(6128479601, 'acceso', 'x', 'a@example.com');
        $this->correr('--solo-nuevas');

        $this->assertSame('pendiente', $this->repo->ver($n)['estado'], 'announcing closes nothing');
        $this->assertStringContainsString("n.º {$n}", $this->correr()[1], 'and the listing still has it: that is the reminder');
        foreach ([['--solo-nuevas', '--depurar'], ['--solo-nuevas', "--atender={$n}"], ['--solo-nuevas', '--nota=x'], ['--solo-nuevas', '--meses=3'], ['--solo-nuevas', '--ver=1']] as $args) {
            $this->assertSame(2, $this->correr(...$args)[0], implode(' ', $args));
        }
    }
}
