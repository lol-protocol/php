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

    /** @var array<string, list<array{int, int, float, float|null, array{float, float}|null}>>|null [desde, hasta, esperanza, supervivencia, banda] por «país|sexo|edad» */
    private ?array $periodosDeEsperanza = null;

    /** @var array<int, array{int, int}>|null [totales, viruela] por año */
    private ?array $muertesDeLondres = null;

    /** @var list<array{int, float, float}>|null [año, natalidad, mortalidad] de Inglaterra, en orden */
    private ?array $tasasDeInglaterra = null;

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
        if ($this->periodosDeEsperanza === null) {
            $this->periodosDeEsperanza = [];
            foreach ($this->filas('esperanza_vida') as $f) {
                $clave = $f['codigo'] . '|' . $f['sexo'] . '|' . (int) $f['edad'];
                $this->periodosDeEsperanza[$clave][] = [
                    (int) $f['desde'], (int) $f['hasta'], (float) $f['esperanza_restante'],
                    $f['supervivencia_hasta_edad'] === '' ? null : (float) $f['supervivencia_hasta_edad'],
                    $f['incertidumbre_baja'] === '' ? null : [(float) $f['incertidumbre_baja'], (float) $f['incertidumbre_alta']],
                ];
            }
        }

        return $this->periodosDeEsperanza;
    }

    /** @return array<int, array{0: int, 1: int}> */
    public function londres(): array
    {
        if ($this->muertesDeLondres === null) {
            $this->muertesDeLondres = [];
            foreach ($this->filas('londres_muertes') as $f) {
                $this->muertesDeLondres[(int) $f['anio']] = [(int) $f['muertes_totales'], (int) $f['muertes_viruela']];
            }
        }

        return $this->muertesDeLondres;
    }

    /** @return list<array{int, float, float}> */
    public function inglaterra(): array
    {
        if ($this->tasasDeInglaterra === null) {
            $this->tasasDeInglaterra = [];
            foreach ($this->filas('inglaterra_tasas') as $f) {
                $this->tasasDeInglaterra[] = [(int) $f['anio'], (float) $f['natalidad'], (float) $f['mortalidad']];
            }
        }

        return $this->tasasDeInglaterra;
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
}
