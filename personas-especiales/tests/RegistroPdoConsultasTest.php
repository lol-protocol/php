<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Motivo;
use PersonasEspeciales\Visibilidad;
use PHPUnit\Framework\TestCase;

/** Corre contra PostgreSQL de verdad (ver PostgresDePrueba). */
/** Las consultas del registro en PostgreSQL: por id y por lotes. */
final class RegistroPdoConsultasTest extends TestCase
{
    use ConRegistroPdo;

    public function testPorIdDevuelveLaSolicitudEnCualquierEstado(): void
    {
        $this->registro->insertar($this->pendiente('s-7', 7, Motivo::PrivacidadPersonal));

        self::assertSame(7, $this->registro->porId('s-7')?->personaId());
        self::assertNull($this->registro->porId('no-existe'));
    }

    public function testConExclusionActivaConsultaPorLotes(): void
    {
        // 1.200 personas (más que un lote de 500); excluidas: una de cada lote y una repetida.
        $ids = range(1, 1200);
        foreach ([10, 600, 1199] as $n => $persona) {
            $this->registro->insertar(
                $this->activa("s-{$n}", $persona, Motivo::PrivacidadPersonal)
            );
        }
        $this->registro->insertar($this->pendiente('s-pend', 20, Motivo::PrivacidadPersonal));

        $excluidas = $this->registro->conExclusionActiva([...$ids, 10]);
        sort($excluidas);

        self::assertSame([10, 600, 1199], $excluidas);
        self::assertSame([], $this->registro->conExclusionActiva([]));
    }

    public function testFiltrarConservaElOrdenEnVariosLotes(): void
    {
        $this->registro->insertar(
            $this->activa('s-1', 3, Motivo::PrivacidadPersonal)
        );
        $ids = range(1, 700);

        $visibles = (new Visibilidad($this->registro))->filtrar($ids);

        self::assertCount(699, $visibles);
        self::assertSame([1, 2, 4], array_slice($visibles, 0, 3));
    }
}
