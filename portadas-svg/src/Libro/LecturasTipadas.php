<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

/**
 * Las lecturas de un campo con su tipo comprobado: texto, número y objeto.
 *
 * Es parte de `Campos` (se usa desde ella) y usa sus datos y su `error()`.
 */
trait LecturasTipadas
{
    /** Texto recortado de espacios, de a lo sumo `$maximo` caracteres. */
    public function cadena(string $campo, string $defecto = '', int $maximo = 200): string
    {
        $valor = $this->datos[$campo] ?? $defecto;
        if (!is_string($valor)) {
            throw $this->error("'$campo' debe ser texto.");
        }
        if (!mb_check_encoding($valor, 'UTF-8')) {
            throw $this->error("'$campo' no está en UTF-8.");
        }
        $valor = trim($valor);
        if (mb_strlen($valor) > $maximo) {
            throw $this->error("'$campo' tiene " . mb_strlen($valor) . " caracteres y el máximo es $maximo: casi seguro se pegó otro texto en esa celda.");
        }

        return $valor;
    }

    /**
     * Número entre `$minimo` y `$maximo` (sin tope si es null; `NAN` nunca vale). Con `$defecto` null, el campo es obligatorio.
     */
    public function numero(string $campo, ?float $defecto, float $minimo, ?float $maximo = null): float
    {
        $valor = $this->datos[$campo] ?? $defecto;
        if ((!is_int($valor) && !is_float($valor)) || is_nan($valor) || $valor < $minimo || ($maximo !== null && $valor > $maximo)) {
            throw $this->error($maximo === null
                ? "'$campo' debe ser un número mayor o igual que $minimo."
                : "'$campo' debe ser un número entre $minimo y $maximo.");
        }

        return (float) $valor;
    }

    /**
     * Un campo que es un objeto JSON (con claves), no una lista ni un valor suelto. Sin el campo, un objeto vacío.
     *
     * @return array<string, mixed>
     */
    public function objeto(string $campo): array
    {
        $valor = $this->datos[$campo] ?? [];
        // Un objeto vacío ({}) también sale como [], así que solo se rechazan las listas con algo dentro.
        if (!is_array($valor) || ($valor !== [] && array_is_list($valor))) {
            throw $this->error("'$campo' debe ser un objeto JSON.");
        }

        return self::conClavesDeTexto($valor);
    }
}
