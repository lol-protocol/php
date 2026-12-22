<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** La clase y la dirección de cada trozo de una línea, para ordenarla con `OrdenVisual`. */
final class DireccionDeTrozos
{
    /**
     * La clase de cada trozo: `R` o `L` (palabras fuertes), `N` (número) o `-` (espacio o signo).
     *
     * @param list<string> $trozos
     * @param array<string, array{int, bool, list<array{int, int, string}>}> $formas
     * @return list<string>
     */
    public static function clases(array $trozos, array $formas): array
    {
        $clases = [];
        foreach ($trozos as $trozo) {
            $clases[] = match (true) {
                ($formas[$trozo][1] ?? false) === true => 'R',
                preg_match('/\p{L}/u', $trozo) === 1 => 'L',
                preg_match('/^\p{Nd}[\p{Nd}.,:%\/-]*$/u', $trozo) === 1 => 'N',
                default => '-',
            };
        }

        return $clases;
    }

    /**
     * La dirección del párrafo: la de su primera palabra fuerte (`L` si no hay ninguna).
     *
     * @param list<string> $clases
     */
    public static function base(array $clases): string
    {
        foreach ($clases as $clase) {
            if ($clase === 'R' || $clase === 'L') {
                return $clase;
            }
        }

        return 'L';
    }

    /**
     * La dirección de cada trozo. Los números siguen a la palabra fuerte anterior (o al párrafo, si no hay); los
     * neutros entre dos trozos de la misma dirección la toman, y si no, toman la del párrafo.
     *
     * @param list<string> $clases
     * @return list<string>
     */
    public static function direcciones(array $clases, string $base): array
    {
        $direcciones = [];
        $anterior = $base;
        foreach ($clases as $i => $clase) {
            if ($clase === 'R' || $clase === 'L') {
                $anterior = $clase;
                $direcciones[$i] = $clase;
            } elseif ($clase === 'N') {
                $direcciones[$i] = $anterior;
            } else {
                $direcciones[$i] = null;
            }
        }
        $total = count($clases);
        foreach ($direcciones as $i => $direccion) {
            if ($direccion !== null) {
                continue;
            }
            $antes = null;
            for ($k = $i - 1; $k >= 0 && $antes === null; $k--) {
                $antes = $direcciones[$k];
            }
            $despues = null;
            for ($k = $i + 1; $k < $total && $despues === null; $k++) {
                $despues = $clases[$k] === '-' ? null : ($direcciones[$k] ?? $clases[$k]);
            }
            $direcciones[$i] = $antes !== null && $antes === $despues ? $antes : $base;
        }

        return array_values(array_map(static fn (?string $direccion): string => (string) $direccion, $direcciones));
    }
}
