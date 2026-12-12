<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/** Runs the external tools a copy needs (pg_dump, pg_restore, psql, createdb, dropdb, age) without going through a shell. */
final class Procesos
{
    /**
     * @param list<string> $comando
     * @param array<string, string> $entorno
     * @return array{0: int, 1: string, 2: string} exit code, what the command wrote to stderr and to stdout
     */
    public static function correr(array $comando, array $entorno): array
    {
        $proceso = @proc_open($comando, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $entorno);
        if (!is_resource($proceso)) {
            throw new \RuntimeException("No se pudo ejecutar {$comando[0]} (¿está instalado y en el PATH?).");
        }
        $salida = (string)stream_get_contents($pipes[1]);
        $error = trim((string)stream_get_contents($pipes[2]));
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($proceso), $error, $salida];
    }

    /**
     * The environment a tool runs with: the PATH to find it, and nothing else of ours, plus what the tool needs.
     *
     * @param array<string, string> $extra
     * @return array<string, string>
     */
    public static function entorno(array $extra = []): array
    {
        return ['PATH' => (string)getenv('PATH')] + $extra;
    }
}
