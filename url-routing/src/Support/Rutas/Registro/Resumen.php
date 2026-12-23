<?php

declare(strict_types=1);

namespace App\Support\Rutas\Registro;

use App\Support\Nucleo\Tiempo;

/**
 * What the URL log says: the lines of the last days, counted and sorted. It only reads.
 *
 * Part of App\Support\Rutas\RegistroDeUrls (its $dir, archivo() and hoy()): it only holds the method.
 */
trait Resumen
{
    /**
     * What happened in the last $dias days (today included), most frequent first.
     *
     * @return list<array{estado: int, forma: string, destino: string, total: int}>
     */
    public function resumen(int $dias): array
    {
        $cuentas = [];
        for ($atras = 0; $atras < $dias; $atras++) {
            $lineas = $this->dir === null ? false : @file($this->archivo($this->hoy() - $atras * Tiempo::DIA), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lineas ?: [] as $linea) {
                if (substr_count($linea, "\t") !== 2) {
                    continue; // half-written line: ignore it
                }
                $cuentas[$linea] = ($cuentas[$linea] ?? 0) + 1;
            }
        }

        $filas = [];
        foreach ($cuentas as $linea => $total) {
            [$estado, $forma, $destino] = explode("\t", (string)$linea);
            $filas[] = ['estado' => (int)$estado, 'forma' => $forma, 'destino' => $destino, 'total' => $total];
        }
        usort($filas, static fn(array $a, array $b): int => [$b['total'], $a['forma']] <=> [$a['total'], $b['forma']]);

        return $filas;
    }
}
