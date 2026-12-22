<?php

declare(strict_types=1);

namespace MortalidadHistorica;

/**
 * Las consultas públicas de Mortalidad sobre la esperanza de vida y la supervivencia por país y década: cada una delega en la clase interna del tema. Las
 * instancias las arma el constructor de Mortalidad.
 */
trait ConsultasDeEsperanza
{
    private Esperanza $esperanza;

    /**
     * Años que le quedaban por vivir, en promedio, a quien tenía esa edad en ese país y ese año. Es una cifra de
     * período (la mortalidad de la década que contiene `$anio`) de toda la población, no de una generación ni de
     * una persona. Null si no hay dato: país sin serie, año fuera de 1800-2009, o una edad que no está (hoy 0, 5,
     * 15, 30, 45 y 60; todas menos la 0 solo para ambos sexos). No interpola entre edades. De los 15 años en adelante
     * la cifra es modelada, no medida.
     */
    public function esperanzaRestante(string $codigo, int $anio, int $edad = 0, string $sexo = 'T'): ?float
    {
        return $this->esperanza->esperanzaRestante($codigo, $anio, $edad, $sexo);
    }

    /**
     * (bajo, alto) de la esperanza restante de esperanzaRestante(), o null si no hay dato o no tiene banda. Desde 1950
     * la banda es la discrepancia entre fuentes (el percentil 80); antes de 1950 es un supuesto del proyecto, no una
     * medición. Mismas reglas y límites que esperanzaRestante().
     *
     * @return array{float, float}|null
     */
    public function bandaEsperanza(string $codigo, int $anio, int $edad = 0, string $sexo = 'T'): ?array
    {
        return $this->esperanza->bandaEsperanza($codigo, $anio, $edad, $sexo);
    }

    /** Probabilidad de llegar con vida a esa edad (de 0 a 1), en la década que contiene `$anio`; se guarda desde la edad 5. */
    public function supervivencia(string $codigo, int $anio, int $edad = 5, string $sexo = 'T'): ?float
    {
        return $this->esperanza->supervivencia($codigo, $anio, $edad, $sexo);
    }
}
