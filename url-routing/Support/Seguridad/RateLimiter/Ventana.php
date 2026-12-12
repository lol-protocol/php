<?php

declare(strict_types=1);

namespace App\Support\Seguridad\RateLimiter;

/**
 * La ventana deslizante de un cliente: su archivo guarda las marcas de tiempo de las peticiones que caben en ella.
 * Todo se hace con el archivo bloqueado, para que dos peticiones del mismo cliente no se pisen.
 */
final class Ventana
{
    /**
     * Anota la petición si cabe, y si no, dice cuánto falta para que quepa.
     *
     * @return int|null null si la petición entra (y queda anotada); si no, los segundos que debe esperar (al menos 1).
     *                  Si el archivo no se puede abrir o bloquear entra igual: un almacén ilegible no debe cerrar el sitio.
     */
    public static function intentar(string $archivo, int $maxPeticiones, int $ventana, int $ahora): ?int
    {
        $inicio = $ahora - $ventana;

        $handle = fopen($archivo, 'c+');
        if ($handle === false) {
            // Fail open: an unreadable store must not block legitimate traffic.
            return null;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return null;
            }

            $datos = stream_get_contents($handle);
            $peticiones = array_filter(
                $datos !== false ? (json_decode($datos, true) ?: []) : [],
                fn($marca) => $marca > $inicio
            );

            if (count($peticiones) >= $maxPeticiones) {
                // The window frees a place when its oldest request falls out of it. With a limit of 0 (or less) there is no
                // oldest request and no place ever frees: nobody gets in, and the wait is the whole window.
                return $peticiones === [] ? max(1, $ventana) : max(1, (int)(min($peticiones) + $ventana - $ahora));
            }

            $peticiones[] = $ahora;

            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode(array_values($peticiones)) ?: '[]');
            fflush($handle);

            return null;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
