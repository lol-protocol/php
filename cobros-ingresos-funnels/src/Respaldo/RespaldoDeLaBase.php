<?php

declare(strict_types=1);

namespace App\Respaldo;

use App\Nucleo\Config;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Un respaldo de la base con pg_dump, listo para correr por cron (bin/respaldar.php).
 *
 * La base tiene boletas, pagos y datos de clientes: perderla no se arregla despues. Esto
 * hace un volcado en el formato propio de Postgres (-Fc: comprimido, se restaura con
 * pg_restore, y permite restaurar solo una tabla), y se cuida de lo que sale mal en
 * silencio:
 *
 * - Se escribe a un archivo ".parcial" y recien cuando pg_dump termino bien y pg_restore
 *   --list lo puede leer (y trae datos de tablas) se lo renombra a su nombre definitivo.
 *   Un fallo no deja un archivo a medio hacer que parezca un respaldo.
 * - Los respaldos viejos se borran SOLO despues de un respaldo nuevo bueno: si pg_dump
 *   falla durante semanas, no se va comiendo los anteriores.
 * - Solo se borran archivos de esta misma base con este mismo nombre (nombre-AAAAMMDD-HHMMSS.dump,
 *   hora UTC); nunca un enlace, nunca un archivo de otra base, nunca algo que no se llame asi.
 * - La clave viaja en PGPASSWORD y no en la linea de comandos (que cualquier usuario del
 *   servidor puede ver con ps), y no aparece en ningun mensaje.
 * - Carpeta 0700 y archivos 0600: el respaldo tiene todos los datos.
 * - Un respaldo que pesa mucho menos que el anterior pide atencion: puede ser una base
 *   vacia o rota que esta "respaldando" bien lo que no tiene.
 *
 * Esto no sustituye una copia en OTRA maquina o disco: un respaldo en el mismo servidor no
 * sirve si el servidor se pierde. Ver el README.
 */
final class RespaldoDeLaBase
{
    public const DIAS_POR_DEFECTO = 14;

    /** Un respaldo que pesa menos de esta parte del anterior pide atencion. */
    public const FRACCION_MINIMA = 0.5;

    private readonly string $nombreDeLaBase;
    private readonly ClienteDePostgres $postgres;
    private readonly CarpetaDeRespaldos $carpeta;

    /**
     * @param array{host: string, port: string, nombre: string, usuario: string, clave: string} $conexion
     * @throws InvalidArgumentException si los dias a conservar no son al menos 1
     */
    public function __construct(
        array $conexion,
        string $carpeta,
        int $diasAConservar = self::DIAS_POR_DEFECTO,
        string $pgDump = 'pg_dump',
        string $pgRestore = 'pg_restore',
    ) {
        if ($diasAConservar < 1) {
            throw new InvalidArgumentException('Hay que conservar los respaldos al menos 1 día.');
        }
        if (preg_match('/^[A-Za-z0-9_]+$/', $conexion['nombre']) !== 1) {
            throw new InvalidArgumentException('El nombre de la base solo puede llevar letras, números y guion bajo para usarse en el nombre del archivo.');
        }

        $this->nombreDeLaBase = $conexion['nombre'];
        $this->postgres = new ClienteDePostgres($conexion, $pgDump, $pgRestore);
        $this->carpeta = new CarpetaDeRespaldos($carpeta, $conexion['nombre'], $diasAConservar);
    }

    /**
     * Un respaldo de la base de la app (las DB_* del entorno, las mismas que usa Database) con los programas de
     * PG_DUMP y PG_RESTORE. Lo usan los dos comandos que lo miran, bin/respaldar.php y bin/estado.php, para no
     * repetir cada uno el armado de la conexion.
     *
     * @throws InvalidArgumentException si faltan variables de la base (fuera de desarrollo) o los dias no son al menos 1
     */
    public static function desdeElEntorno(string $carpeta, int $diasAConservar = self::DIAS_POR_DEFECTO): self
    {
        return new self(
            Config::credencialesDeLaBase(),
            $carpeta,
            $diasAConservar,
            Config::variable('PG_DUMP', 'pg_dump'),
            Config::variable('PG_RESTORE', 'pg_restore'),
        );
    }

    /**
     * El respaldo mas reciente de esta base que hay en la carpeta, o null si no hay ninguno (o la carpeta no
     * existe: aqui solo se mira, no se crea). El momento sale del nombre del archivo, que es la hora UTC en que
     * se hizo, no de la fecha del archivo, que cambia si se lo copia.
     *
     * @return array{nombre: string, momento: DateTimeImmutable, bytes: int}|null
     */
    public function masReciente(): ?array
    {
        return is_dir($this->carpeta->ruta()) ? ($this->carpeta->existentes()[0] ?? null) : null;
    }

    /**
     * @return array{archivo: string, bytes: int, eliminados: list<string>, advertencias: list<string>}
     * @throws RespaldoFallido
     */
    public function respaldar(?DateTimeImmutable $ahora = null): array
    {
        $ahora = ($ahora ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('UTC'));

        $this->carpeta->preparar();
        $anterior = $this->carpeta->ultimo();

        $definitivo = $this->carpeta->ruta() . '/' . self::nombreDelArchivo($this->nombreDeLaBase, $ahora);
        $parcial = $definitivo . '.parcial';
        if (file_exists($definitivo) || file_exists($parcial)) {
            throw new RespaldoFallido('Ya existe un respaldo de este mismo segundo (' . basename($definitivo) . '): no se pisa.');
        }

        $umaskAnterior = umask(0077);
        try {
            $this->postgres->volcar($parcial);
            $this->postgres->comprobar($parcial);
        } catch (RespaldoFallido $e) {
            @unlink($parcial);
            throw $e;
        } finally {
            umask($umaskAnterior);
        }

        if (!@rename($parcial, $definitivo)) {
            @unlink($parcial);
            throw new RespaldoFallido('No se pudo dejar el respaldo en su lugar definitivo: ' . $definitivo);
        }
        @chmod($definitivo, 0600);
        $bytes = (int) filesize($definitivo);

        $advertencias = [];
        if ($anterior !== null && $bytes < self::FRACCION_MINIMA * $anterior['bytes']) {
            $advertencias[] = sprintf(
                'Este respaldo pesa %s y el anterior (%s) pesaba %s: menos de la mitad. Revisá que la base no esté vacía o dañada.',
                self::tamanio($bytes),
                $anterior['nombre'],
                self::tamanio($anterior['bytes'])
            );
        }

        return [
            'archivo' => $definitivo,
            'bytes' => $bytes,
            'eliminados' => $this->carpeta->borrarLosViejos($ahora, basename($definitivo)),
            'advertencias' => $advertencias,
        ];
    }

    /** El nombre de un respaldo: base-AAAAMMDD-HHMMSS.dump, en UTC. */
    public static function nombreDelArchivo(string $base, DateTimeImmutable $cuando): string
    {
        return $base . '-' . $cuando->setTimezone(new DateTimeZone('UTC'))->format('Ymd-His') . '.dump';
    }

    public static function tamanio(int $bytes): string
    {
        return match (true) {
            $bytes >= 1_048_576 => sprintf('%.1f MB', $bytes / 1_048_576),
            $bytes >= 1024 => sprintf('%.1f KB', $bytes / 1024),
            default => "{$bytes} bytes",
        };
    }
}
