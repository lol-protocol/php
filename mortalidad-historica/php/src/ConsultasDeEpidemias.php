<?php

declare(strict_types=1);

namespace MortalidadHistorica;

/**
 * Las consultas públicas de Mortalidad sobre las epidemias y los hitos del registro civil: cada una delega en la clase interna del tema. Las
 * instancias las arma el constructor de Mortalidad.
 */
trait ConsultasDeEpidemias
{
    private Epidemias $epidemias;

    /** Región (África, América, Asia, Europa u Oceanía) de un país por su ISO alfa-2, o null si no está. */
    public function regionDe(string $pais): ?string
    {
        return $this->epidemias->regionDe($pais);
    }

    /**
     * Epidemias que cubren un año, filtradas por región y/o por país. Una epidemia sin `hasta` sigue abierta.
     * Con `$pais`, salen las que lo nombran en `paises` y las que no nombran ningún país pero cubren su región.
     * Cada resultado es la fila del CSV, con `regiones` y `paises` como listas.
     *
     * @return list<array<string, mixed>>
     */
    public function epidemiasEn(int $anio, ?string $region = null, ?string $pais = null): array
    {
        return $this->epidemias->epidemiasEn($anio, $region, $pais);
    }

    /**
     * Hitos de registro (civil o parroquial) de un país (ISO alfa-2), del más antiguo al más reciente.
     *
     * @return list<array<string, string>>
     */
    public function hitosDe(string $codigo): array
    {
        return $this->epidemias->hitosDe($codigo);
    }
}
