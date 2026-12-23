<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/** A PostgreSQL database: dumped with pg_dump -Fc and checked with pg_restore, and restored into a scratch database to count its rows. */
final class CopiaPostgres
{
    public static function copiar(string $dsn, string $usuario, string $clave, string $final): void
    {
        $partes = [];
        foreach (explode(';', substr($dsn, strlen('pgsql:'))) as $par) {
            if (str_contains($par, '=')) {
                [$nombre, $valor] = explode('=', $par, 2);
                $partes[trim($nombre)] = trim($valor);
            }
        }
        if (($partes['dbname'] ?? '') === '') {
            throw new \RuntimeException('El DSN de PostgreSQL no dice dbname.');
        }

        $comando = ['pg_dump', '-Fc'];
        foreach (['host' => '-h', 'port' => '-p'] as $parte => $opcion) {
            if (($partes[$parte] ?? '') !== '') {
                array_push($comando, $opcion, $partes[$parte]);
            }
        }
        if ($usuario !== '') {
            array_push($comando, '-U', $usuario);
        }
        $comando[] = $partes['dbname'];

        // The password goes by environment, not on the command line (where `ps` shows it to everyone).
        $entorno = Procesos::entorno($clave !== '' ? ['PGPASSWORD' => $clave] : []);

        Archivos::conParcial($final, static function (string $parcial) use ($comando, $entorno): void {
            // The option goes right after the program: the last word of $comando is the database.
            array_splice($comando, 1, 0, ['--file=' . $parcial]);
            Procesos::exigir($comando, $entorno, 'pg_dump falló (código {codigo})');
            if (!is_file($parcial) || filesize($parcial) === 0) {
                throw new \RuntimeException('pg_dump no dejó ningún archivo.');
            }
            Procesos::exigir(['pg_restore', '--list', $parcial], $entorno, 'pg_restore no puede leer la copia');
        });
    }

    /**
     * Restores the dump into a scratch database (dropped afterwards) and counts the rows of every table.
     *
     * @param array<string, string> $entornoPg
     * @return array<string, int>
     */
    public static function contar(string $volcado, array $entornoPg): array
    {
        $entorno = Procesos::entorno($entornoPg);
        $base = 'copias_verificar_' . bin2hex(random_bytes(4));
        [$codigo, $error] = Procesos::correr(['createdb', $base], $entorno);
        if ($codigo !== 0) {
            throw new \RuntimeException('No se pudo crear la base temporal (createdb' . ($error !== '' ? ": {$error}" : '') . '): hace falta un rol que pueda crear bases.');
        }
        try {
            Procesos::exigir(['pg_restore', '--no-owner', '--exit-on-error', '-d', $base, $volcado], $entorno, 'pg_restore no pudo restaurar la copia');
            $consulta = "SELECT table_name || '|' || (xpath('/row/c/text()', query_to_xml(format('SELECT count(*) AS c FROM %I.%I', table_schema, table_name), false, true, '')))[1]::text"
                . " FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE' ORDER BY 1";
            $salida = Procesos::exigir(['psql', '-X', '-A', '-t', '-d', $base, '-c', $consulta], $entorno, 'psql no pudo contar las filas');
        } finally {
            Procesos::correr(['dropdb', '--if-exists', $base], $entorno);
        }
        $tablas = [];
        foreach (explode("\n", trim($salida)) as $linea) {
            if (str_contains($linea, '|')) {
                [$nombre, $cuenta] = explode('|', $linea, 2);
                $tablas[$nombre] = (int)$cuenta;
            }
        }

        return $tablas;
    }
}
