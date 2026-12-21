<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Estado;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PersonasEspeciales\TipoEvento;
use PDO;
use PDOException;

/**
 * Las tablas `exclusion` y `exclusion_evento` están definidas dos veces: aquí (PostgreSQL, sus migraciones 001 a
 * 004) y en el sitio (`url-routing/database/genealogy/migrations/016_exclusion.sql` y `017_exclusion_evento.sql`,
 * portables a SQLite). Nada las ataba: un valor permitido o una regla de coherencia que cambiara en una y no en la
 * otra dejaba al sitio aceptando lo que el módulo rechaza, o al revés. Esta prueba aplica la 016 y la 017 en un
 * esquema aparte de la misma base y comprueba que
 *
 *  - tienen las mismas columnas, con el mismo tipo (salvo la hora: `timestamp` en el sitio, con zona aquí) y la
 *    misma nulabilidad;
 *  - los `enum` de este módulo son exactamente lo que las dos bases aceptan en cada columna de lista cerrada;
 *  - las dos aceptan y rechazan **las mismas filas**, sobre una matriz de combinaciones de estado, prueba y razón.
 *
 * Del historial (EsquemaDelSitioHistorialTest) se comparan las columnas que comparten (`exclusion_id`, `tipo`, `actor`, `ocurrido_en`), la lista
 * de `tipo` contra `TipoEvento` y las filas que aceptan. La clave cambia a propósito: aquí una identidad, en el
 * sitio `(exclusion_id, orden)`; y aquí un trigger impide editarlo, que el sitio no puede tener (su Migrator no
 * admite cuerpos procedurales).
 *
 * Si falla, cambia la otra mitad: una sola no basta.
 */

final class EsquemaDelSitioTest extends PruebaDelEsquemaDelSitio
{
    use ConBaseLimpia;

    public function testTienenLasMismasColumnasConElMismoTipoYLaMismaNulabilidad(): void
    {
        $modulo = $this->columnas($this->pdo, 'public');
        $sitio = $this->columnas($this->sitio, self::ESQUEMA);

        $this->assertNotSame([], $modulo, 'El módulo debe tener su tabla.');
        $this->assertSame($modulo, $sitio);
    }

    public function testLasListasCerradasDeLasDosBasesSonExactamenteLosEnums(): void
    {
        foreach (['solicitante' => Solicitante::class, 'motivo' => Motivo::class, 'razon' => RazonRechazo::class, 'estado' => Estado::class] as $columna => $enum) {
            $esperados = self::valores($enum);

            $this->assertSame($esperados, $this->permitidos($this->pdo, 'public', $columna), "módulo, {$columna}");
            $this->assertSame($esperados, $this->permitidos($this->sitio, self::ESQUEMA, $columna), "sitio, {$columna}");
        }
    }

    public function testLosEnumsSonExactamenteLoQueAceptanLasDosBasesEnCadaListaCerrada(): void
    {
        $casos = [
            'solicitante' => [Solicitante::class, ['religion']],
            'motivo' => [Motivo::class, ['es judío', '']],
            'razon' => [RazonRechazo::class, ['No es de esa religión', '']],
            'estado' => [Estado::class, ['borrada', '']],
        ];
        foreach ($casos as $columna => [$enum, $malos]) {
            $esperados = self::valores($enum);
            $candidatos = [...$esperados, ...$malos];

            $this->assertSame($esperados, $this->aceptados($this->pdo, 'public.exclusion', $columna, $candidatos), "módulo, {$columna}");
            $this->assertSame($esperados, $this->aceptados($this->sitio, self::ESQUEMA . '.exclusion', $columna, $candidatos), "sitio, {$columna}");
        }
    }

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
