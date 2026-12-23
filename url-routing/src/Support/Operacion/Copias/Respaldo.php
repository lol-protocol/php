<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

use App\Support\Nucleo\Tiempo;

/** Makes one copy of one site's database: plain, or encrypted when there are recipients. */
final class Respaldo
{
    /**
     * @param list<string> $destinatarios age public keys; empty: not encrypted
     * @return string the path of the copy
     * @throws \RuntimeException when the copy could not be made or does not check out (nothing is left behind)
     */
    public static function hacer(string $destino, array $destinatarios, string $sitio, string $dsn, string $usuario, string $clave): string
    {
        if (preg_match('/^[a-z0-9_]+\z/', $sitio) !== 1) {
            throw new \InvalidArgumentException("«{$sitio}» no es un nombre de sitio.");
        }
        Archivos::prepararDestino($destino);
        Archivos::limpiarParciales($destino, $sitio);

        $viejoUmask = umask(0077);
        try {
            if (str_starts_with($dsn, 'sqlite:')) {
                $final = $destino . '/' . $sitio . '-' . Tiempo::dia() . '.sqlite';
                $copiar = static fn(string $a) => CopiaSqlite::copiar(substr($dsn, strlen('sqlite:')), $a);
            } elseif (str_starts_with($dsn, 'pgsql:')) {
                $final = $destino . '/' . $sitio . '-' . Tiempo::dia() . '.dump';
                $copiar = static fn(string $a) => CopiaPostgres::copiar($dsn, $usuario, $clave, $a);
            } else {
                throw new \RuntimeException("No sé copiar una base «{$dsn}»: solo sqlite: y pgsql:.");
            }

            if ($destinatarios === []) {
                $copiar($final);

                return $final;
            }

            // Encrypting: the plain copy is made under a name that ends in «.parcial» (never taken for a copy, and swept by
            // limpiarParciales() if the run is killed), encrypted, and only the «.age» takes the name of a copy.
            $plano = $final . '.sin-cifrar.parcial';
            try {
                $copiar($plano);
                Cifrado::cifrar($destinatarios, $plano, $final . '.age');
            } finally {
                @unlink($plano);
            }

            return $final . '.age';
        } finally {
            umask($viejoUmask);
        }
    }
}
