<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Tablas.php';

use InvalidArgumentException;

/**
 * Esperanza de vida restante, su banda y la supervivencia por país, año, edad y sexo, de los períodos de esperanza_vida.csv.
 */
final class Esperanza
{
    public const SEXOS = ['M', 'F', 'T'];

    public function __construct(private readonly Tablas $tablas)
    {
    }

    /**
     * Ver Mortalidad::esperanzaRestante().
     */
    public function esperanzaRestante(string $codigo, int $anio, int $edad = 0, string $sexo = 'T'): ?float
    {
        return $this->periodoQueCubre($codigo, $anio, $edad, $sexo)[0] ?? null;
    }

    /**
     * Ver Mortalidad::bandaEsperanza().
     *
     * @return array{float, float}|null
     */
    public function bandaEsperanza(string $codigo, int $anio, int $edad = 0, string $sexo = 'T'): ?array
    {
        return $this->periodoQueCubre($codigo, $anio, $edad, $sexo)[2] ?? null;
    }

    /** Ver Mortalidad::supervivencia(). */
    public function supervivencia(string $codigo, int $anio, int $edad = 5, string $sexo = 'T'): ?float
    {
        return $this->periodoQueCubre($codigo, $anio, $edad, $sexo)[1] ?? null;
    }

    /** Lanza InvalidArgumentException si `$sexo` no es M, F ni T. */
    public static function comprobarSexo(string $sexo): void
    {
        if (!in_array($sexo, self::SEXOS, true)) {
            throw new InvalidArgumentException("sexo «{$sexo}»: debe ser uno de " . implode(', ', self::SEXOS));
        }
    }

    /** @return array{float, float|null, array{float, float}|null}|null */
    public function periodoQueCubre(string $codigo, int $anio, int $edad, string $sexo): ?array
    {
        self::comprobarSexo($sexo);
        $periodos = $this->tablas->periodosDeEsperanza();
        foreach ($periodos["$codigo|$sexo|$edad"] ?? [] as [$desde, $hasta, $esperanza, $supervivencia, $banda]) {
            if ($desde <= $anio && $anio <= $hasta) {
                return [$esperanza, $supervivencia, $banda];
            }
        }

        return null;
    }
}
