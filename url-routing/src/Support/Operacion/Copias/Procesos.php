<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/**
 * Runs the external tools a copy needs: pg_dump, pg_restore, psql, createdb, dropdb and age as a list, without going through
 * a shell, and the owner's own command to send it (Envio) as the line it is.
 */
final class Procesos
{
    /**
     * @param list<string>|string $comando a list goes straight to the program; a string, through the shell
     * @param array<string, string>|null $entorno null: the environment of this process
     * @return array{0: int, 1: string, 2: string} exit code, what the command wrote to stderr and to stdout
     */
    public static function correr(array|string $comando, ?array $entorno): array
    {
        // stderr goes to a file, not to a second pipe: a command that writes more there than a pipe holds (64 KB) while
        // stdout is still being read would wait for this process, and this one for it, forever.
        $errores = tmpfile();
        if ($errores === false) {
            throw new \RuntimeException('No se pudo crear un archivo temporal para los errores del comando.');
        }
        $proceso = @proc_open($comando, [1 => ['pipe', 'w'], 2 => $errores], $pipes, null, $entorno);
        if (!is_resource($proceso)) {
            throw new \RuntimeException('No se pudo ejecutar ' . (is_array($comando) ? $comando[0] : 'el comando') . ' (¿está instalado y en el PATH?).');
        }
        $salida = (string)stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $codigo = proc_close($proceso);
        rewind($errores);

        return [$codigo, trim((string)stream_get_contents($errores)), $salida];
    }

    /**
     * The same, for a command that has to work.
     *
     * @param list<string>|string $comando
     * @param array<string, string>|null $entorno
     * @param string $fallo what to say when it does not, before what the command wrote to stderr; «{codigo}» is its exit code
     * @return string what the command wrote to stdout
     * @throws \RuntimeException when it ends with another code than 0
     */
    public static function exigir(array|string $comando, ?array $entorno, string $fallo): string
    {
        [$codigo, $error, $salida] = self::correr($comando, $entorno);
        if ($codigo !== 0) {
            throw new \RuntimeException(str_replace('{codigo}', (string)$codigo, $fallo) . ($error !== '' ? ": {$error}" : '.'));
        }

        return $salida;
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
