<?php

declare(strict_types=1);

namespace App\Respaldo;

/**
 * Los programas del cliente de PostgreSQL que usa un respaldo: pg_dump para hacerlo y pg_restore --list para
 * comprobar que se puede leer. Los corre sin pasar por el shell, con la clave en el entorno del proceso hijo
 * (nunca en la linea de comandos) y sin repetirla en ningun mensaje.
 */
final class ClienteDePostgres
{
    /**
     * @param array{host: string, port: string, nombre: string, usuario: string, clave: string, sslmode?: string} $conexion
     */
    public function __construct(
        private readonly array $conexion,
        private readonly string $pgDump = 'pg_dump',
        private readonly string $pgRestore = 'pg_restore',
    ) {
    }

    /** @throws RespaldoFallido */
    public function volcar(string $destino): void
    {
        [$codigo, , $errores] = $this->ejecutar([
            $this->pgDump,
            '--format=custom',
            '--no-owner',
            '--no-privileges',
            '--host=' . $this->conexion['host'],
            '--port=' . $this->conexion['port'],
            '--username=' . $this->conexion['usuario'],
            '--dbname=' . $this->conexion['nombre'],
            '--file=' . $destino,
        ], false);

        if ($codigo === 127 || $codigo === null) {
            throw new RespaldoFallido("No se pudo ejecutar {$this->pgDump}: ¿está instalado el cliente de PostgreSQL? (la variable PG_DUMP puede apuntar a otro lugar).");
        }
        if ($codigo !== 0) {
            throw new RespaldoFallido("pg_dump terminó con el código {$codigo}: " . $this->resumen($errores));
        }
    }

    /** @throws RespaldoFallido */
    public function comprobar(string $archivo): void
    {
        clearstatcache(true, $archivo);
        if (!is_file($archivo) || filesize($archivo) === 0) {
            throw new RespaldoFallido('pg_dump no dejó ningún archivo, o lo dejó vacío.');
        }

        [$codigo, $listado, $errores] = $this->ejecutar([$this->pgRestore, '--list', $archivo], true);
        if ($codigo === 127 || $codigo === null) {
            throw new RespaldoFallido("No se pudo ejecutar {$this->pgRestore}: sin él no se puede comprobar el respaldo.");
        }
        if ($codigo !== 0) {
            throw new RespaldoFallido('El respaldo se generó pero pg_restore no puede leerlo: ' . $this->resumen($errores));
        }
        if (!str_contains($listado, ' TABLE DATA ')) {
            throw new RespaldoFallido('El respaldo no trae los datos de ninguna tabla: la base está vacía o el volcado quedó incompleto.');
        }
    }

    /**
     * Corre un programa sin pasar por el shell. La clave va en el entorno del proceso hijo.
     *
     * @param list<string> $comando
     * @return array{0: ?int, 1: string, 2: string} codigo de salida (null si no arranco), salida, errores
     */
    private function ejecutar(array $comando, bool $capturarSalida): array
    {
        $proceso = @proc_open(
            $comando,
            [
                0 => ['file', '/dev/null', 'r'],
                1 => $capturarSalida ? ['pipe', 'w'] : ['file', '/dev/null', 'w'],
                2 => ['pipe', 'w'],
            ],
            $tuberias,
            null,
            array_merge(
                getenv(),
                ['PGPASSWORD' => $this->conexion['clave'], 'PGCONNECT_TIMEOUT' => '15'],
                isset($this->conexion['sslmode']) ? ['PGSSLMODE' => $this->conexion['sslmode']] : [],
            )
        );
        if ($proceso === false) {
            return [null, '', ''];
        }

        $salida = $capturarSalida ? (string) stream_get_contents($tuberias[1]) : '';
        $errores = (string) stream_get_contents($tuberias[2]);
        foreach ($tuberias as $tuberia) {
            fclose($tuberia);
        }

        return [proc_close($proceso), $salida, $errores];
    }

    /** Lo que dijo el programa, sin la clave por si la repitiera, en una linea y sin pasarse de largo. */
    private function resumen(string $errores): string
    {
        $clave = $this->conexion['clave'];
        $limpio = $clave === '' ? $errores : str_replace($clave, '********', $errores);
        $limpio = trim((string) preg_replace('/\s+/', ' ', $limpio));

        return $limpio === '' ? '(sin detalle)' : mb_strimwidth($limpio, 0, 400, '…');
    }
}
