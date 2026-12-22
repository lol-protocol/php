<?php

declare(strict_types=1);

namespace App\Cli\Respaldo;

/**
 * Qué combinaciones de opciones de bin/copias.php valen: `Argumentos` lee cada opción, y esta clase dice si juntas
 * tienen sentido (hacer la copia, `--vigilar` y `--verificar` son tres modos que no se mezclan).
 */
final class Combinacion
{
    /**
     * @param list<string> $sitios
     * @return string|null el motivo por el que la combinación no vale, o null si vale
     */
    public static function error(string $destino, int $dias, string $enviar, array $sitios, ?int $vigilar, string $verificar, string $identidad, bool $haciendoCopia): ?string
    {
        $sinDestino = "Falta la carpeta de destino (--destino o COPIAS_DESTINO).\n";
        if ($vigilar !== null || $verificar !== '') {
            if ($vigilar !== null && $verificar !== '') {
                return "--vigilar y --verificar van cada uno solo.\n";
            }
            if ($haciendoCopia) {
                return "--dias, --enviar y --cifrar-para son de hacer la copia: no van con --vigilar ni --verificar.\n";
            }
            if ($identidad !== '' && $verificar === '') {
                return "--identidad es de --verificar.\n";
            }

            return $verificar === '' && ($destino === '' || $sitios === []) ? $sinDestino : null;
        }
        if ($destino === '' || $sitios === []) {
            return $sinDestino;
        }
        if ($dias < 1 || $dias > 3650) {
            return "La conservación es un número de días de 1 a 3650.\n";
        }
        if ($enviar !== '' && !str_contains($enviar, '{archivo}')) {
            return "El comando de --enviar tiene que llevar {archivo}.\n";
        }

        return null;
    }
}
