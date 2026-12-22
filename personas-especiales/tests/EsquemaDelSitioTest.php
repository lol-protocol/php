<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Estado;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PersonasEspeciales\TipoEvento;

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
}
