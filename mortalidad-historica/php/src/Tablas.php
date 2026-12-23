<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Csv.php';

/**
 * Los CSV de datos/ que usa Mortalidad, leídos una sola vez, y los índices que se arman de tres de ellos (esperanza de
 * vida, muertes de Londres y tasas de Inglaterra).
 */
final class Tablas
{
    /** @var array<string, list<array<string, string>>> */
    private array $csv = [];

    /** @var array<string, mixed> Lo que se arma una sola vez a partir de los CSV (ver memorizar()). */
    private array $derivados = [];

    public function __construct(public readonly string $carpetaDeDatos)
    {
    }

    /**
     * Los períodos de esperanza de vida por «país|sexo|edad»: [desde, hasta, esperanza, supervivencia, banda].
     *
     * @return array<string, list<array{int, int, float, float|null, array{float, float}|null}>>
     */
    public function periodosDeEsperanza(): array
    {
        /** @var array<string, list<array{int, int, float, float|null, array{float, float}|null}>> */
        return $this->memorizar('periodosDeEsperanza', function (): array {
            $periodos = [];
            foreach ($this->filas('esperanza_vida') as $fila) {
                $clave = $fila['codigo'] . '|' . $fila['sexo'] . '|' . (int) $fila['edad'];
                $periodos[$clave][] = [
                    (int) $fila['desde'], (int) $fila['hasta'], (float) $fila['esperanza_restante'],
                    $fila['supervivencia_hasta_edad'] === '' ? null : (float) $fila['supervivencia_hasta_edad'],
                    $fila['incertidumbre_baja'] === '' ? null : [(float) $fila['incertidumbre_baja'], (float) $fila['incertidumbre_alta']],
                ];
            }

            return $periodos;
        });
    }

    /** @return array<int, array{0: int, 1: int}> [totales, viruela] por año */
    public function londres(): array
    {
        /** @var array<int, array{0: int, 1: int}> */
        return $this->memorizar('londres', function (): array {
            $muertes = [];
            foreach ($this->filas('londres_muertes') as $fila) {
                $muertes[(int) $fila['anio']] = [(int) $fila['muertes_totales'], (int) $fila['muertes_viruela']];
            }

            return $muertes;
        });
    }

    /** @return list<array{int, float, float}> [año, natalidad, mortalidad] de Inglaterra, en orden */
    public function inglaterra(): array
    {
        /** @var list<array{int, float, float}> */
        return $this->memorizar('inglaterra', fn (): array => array_map(
            fn (array $fila): array => [(int) $fila['anio'], (float) $fila['natalidad'], (float) $fila['mortalidad']],
            $this->filas('inglaterra_tasas'),
        ));
    }

    /** @return array<string, string> La región de cada país de paises.csv, por su ISO alfa-2. */
    public function regionesPorPais(): array
    {
        /** @var array<string, string> */
        return $this->memorizar('regionesPorPais', fn (): array => array_column($this->filas('paises'), 'region', 'codigo'));
    }

    /** @return array<string, array<string, string>> Las filas de causas_modernas.csv, por su id. */
    public function causasModernasPorId(): array
    {
        /** @var array<string, array<string, string>> */
        return $this->memorizar('causasModernasPorId', fn (): array => array_column($this->filas('causas_modernas'), null, 'id'));
    }

    /** @return list<array<string, string>> Las filas de datos/<nombre>.csv, como arrays asociativos. */
    public function filas(string $nombre): array
    {
        if (isset($this->csv[$nombre])) {
            return $this->csv[$nombre];
        }
        $filas = Csv::filas("{$this->carpetaDeDatos}/$nombre.csv");

        return $this->csv[$nombre] = $filas;
    }

    /** Arma $armar() la primera vez que se pide $nombre y devuelve siempre lo mismo. */
    private function memorizar(string $nombre, callable $armar): mixed
    {
        return $this->derivados[$nombre] ??= $armar();
    }
}
