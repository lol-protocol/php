<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PDOException;

/** Las tablas `exclusion` del módulo y del sitio aceptan y rechazan las mismas filas (la matriz de estado, prueba y razón, y la solicitud abierta única por persona). Lo común está en PruebaDelEsquemaDelSitio. */
final class EsquemaDelSitioFilasTest extends PruebaDelEsquemaDelSitio
{
    use ConBaseLimpia;

    public function testLasDosAceptanYRechazanLasMismasFilas(): void
    {
        $filas = [];
        foreach (['pendiente', 'activa', 'rechazada', 'revocada'] as $estado) {
            foreach ([null, 'una prueba'] as $prueba) {
                foreach ([null, 'otra', 'texto libre'] as $razon) {
                    $filas[] = ['solicitante' => 'persona', 'motivo' => 'otro', 'prueba' => $prueba, 'razon' => $razon, 'estado' => $estado];
                }
            }
        }
        // Una prueba en blanco o demasiado larga, que cuenta igual que una vacía.
        foreach (['   ', str_repeat('x', 1001)] as $prueba) {
            $filas[] = ['solicitante' => 'persona', 'motivo' => 'otro', 'prueba' => $prueba, 'razon' => null, 'estado' => 'activa'];
        }
        $filas[] = ['solicitante' => 'persona', 'motivo' => 'otro', 'prueba' => str_repeat('x', 1000), 'razon' => null, 'estado' => 'activa'];

        $entran = 0;
        foreach ($filas as $i => $fila) {
            $enElModulo = $this->entra($this->pdo, 'public.exclusion', $fila);
            $enElSitio = $this->entra($this->sitio, self::ESQUEMA . '.exclusion', $fila);

            $this->assertSame($enElModulo, $enElSitio, "fila {$i}: " . json_encode($fila, JSON_UNESCAPED_UNICODE));
            $entran += (int)$enElModulo;
        }
        // Una matriz que no deja entrar nada, o que lo deja entrar todo, no prueba nada: entran las coherentes y no las demás.
        $this->assertGreaterThan(0, $entran);
        $this->assertLessThan(count($filas), $entran);

        foreach ([0, -1, 1, PHP_INT_MAX] as $persona) {
            $fila = ['solicitante' => 'persona', 'motivo' => 'otro', 'prueba' => null, 'razon' => null, 'estado' => 'pendiente'];
            $this->assertSame(
                $this->entra($this->pdo, 'public.exclusion', $fila, $persona),
                $this->entra($this->sitio, self::ESQUEMA . '.exclusion', $fila, $persona),
                "persona_id {$persona}"
            );
        }
    }

    /** Una fila coherente para cada estado (la prueba y la razón que ese estado exige). */
    private const FILA_POR_ESTADO = [
        'pendiente' => ['prueba' => null, 'razon' => null],
        'activa' => ['prueba' => 'una prueba', 'razon' => null],
        'rechazada' => ['prueba' => null, 'razon' => 'otra'],
        'revocada' => ['prueba' => 'una prueba', 'razon' => null],
    ];

    /** Si la base deja agregar una solicitud de $nueva a una persona que ya tiene una en $existente (0 o 1 por id). */
    private function segundaEntra(PDO $pdo, string $tabla, string $existente, string $nueva): bool
    {
        $pdo->beginTransaction();
        try {
            $insertar = $pdo->prepare(
                "INSERT INTO {$tabla} (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
                 VALUES (:id, 7, 'persona', 'otro', :prueba, :razon, :estado, '2026-01-10 10:00:00', '2026-01-10 10:00:00')"
            );
            $insertar->execute(['id' => 'a', 'estado' => $existente] + self::FILA_POR_ESTADO[$existente]);
            try {
                $insertar->execute(['id' => 'b', 'estado' => $nueva] + self::FILA_POR_ESTADO[$nueva]);

                return true;
            } catch (PDOException) {
                return false;
            }
        } finally {
            $pdo->rollBack();
        }
    }

    public function testLasDosAdmitenUnaSolaSolicitudAbiertaPorPersonaYLaMismaCombinacion(): void
    {
        $entran = [];
        foreach (array_keys(self::FILA_POR_ESTADO) as $existente) {
            foreach (array_keys(self::FILA_POR_ESTADO) as $nueva) {
                $enElModulo = $this->segundaEntra($this->pdo, 'public.exclusion', $existente, $nueva);
                $enElSitio = $this->segundaEntra($this->sitio, self::ESQUEMA . '.exclusion', $existente, $nueva);

                $this->assertSame($enElModulo, $enElSitio, "ya hay una {$existente}, se agrega una {$nueva}");
                $entran["{$existente}+{$nueva}"] = $enElModulo;
            }
        }
        // Solo choca una abierta con otra abierta: lo demás (rechazada, revocada) se puede volver a pedir.
        $this->assertFalse($entran['pendiente+pendiente']);
        $this->assertFalse($entran['pendiente+activa']);
        $this->assertFalse($entran['activa+pendiente']);
        $this->assertFalse($entran['activa+activa']);
        $this->assertTrue($entran['rechazada+pendiente']);
        $this->assertTrue($entran['revocada+pendiente']);
        $this->assertTrue($entran['pendiente+rechazada']);
        $this->assertTrue($entran['activa+revocada']);
    }
}
