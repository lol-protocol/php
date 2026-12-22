<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeSolicitudesCli;

/**
 * bin/solicitudes.php --depurar: erasing the old closed solicitudes and the expired deliveries.
 */
class SolicitudesCliDepurarTest extends PruebaDeSolicitudesCli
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
}
