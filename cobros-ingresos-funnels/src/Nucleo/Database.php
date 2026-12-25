<?php

declare(strict_types=1);

namespace App\Nucleo;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;

    /** La conexion compartida del request (o del proceso de CLI). */
    public static function connection(): PDO
    {
        return self::$connection ??= self::conectar(self::debeSerPersistente());
    }

    /** Persistente solo en la web (se reutiliza entre peticiones); nunca en CLI. DB_PERSISTENT=0 la apaga. Ver docs/CONEXION-A-LA-BASE.md. */
    private static function debeSerPersistente(): bool
    {
        return PHP_SAPI !== 'cli' && Config::variable('DB_PERSISTENT', '1') !== '0';
    }

    /**
     * Una conexion nueva, independiente de la compartida; con $persistente queda en el proceso y se reintenta una vez si estaba muerta.
     * Tambien fija la zona horaria de PHP y de la sesion de Postgres. El porque de cada cosa: docs/CONEXION-A-LA-BASE.md.
     */
    public static function conectar(bool $persistente = false): PDO
    {
        $zona = Config::zonaHoraria();
        date_default_timezone_set($zona);

        $base = Config::credencialesDeLaBase();
        ['usuario' => $usuario, 'clave' => $clave] = $base;

        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $base['host'], $base['port'], $base['nombre']);
        $dsn .= isset($base['sslmode']) ? ';sslmode=' . $base['sslmode'] : '';

        try {
            return self::abrir($dsn, $usuario, $clave, $persistente, $zona);
        } catch (PDOException $e) {
            if (!$persistente) {
                throw $e;
            }

            // La guardada estaba muerta: el segundo intento abre una nueva (si la base no esta, falla igual).
            return self::abrir($dsn, $usuario, $clave, true, $zona);
        }
    }

    private static function abrir(string $dsn, string $usuario, string $clave, bool $persistente, string $zona): PDO
    {
        $pdo = new PDO($dsn, $usuario, $clave, [PDO::ATTR_PERSISTENT => $persistente]);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('SET TIME ZONE ' . $pdo->quote($zona));

        return $pdo;
    }

    /**
     * Corre $operacion en una transaccion de la conexion compartida: o quedan todas sus escrituras o ninguna (anidada, con SAVEPOINT).
     *
     * @template T
     * @param callable(): T $operacion
     * @return T
     */
    public static function transaccion(callable $operacion): mixed
    {
        return Transaccion::correr(self::connection(), $operacion);
    }

    /** true si $e es un valor repetido en una columna unica (SQLSTATE 23505, no el texto, que cambia con lc_messages). */
    public static function esValorRepetido(PDOException $e): bool
    {
        return $e->getCode() === '23505';
    }

    /**
     * La primera linea del mensaje de un error. En las siguientes PostgreSQL trae la fila («Key (email)=(...)», «Failing row
     * contains ...»), y los datos de un cliente no van a la consola ni al log. No se busca «DETAIL»: cambia con el idioma.
     */
    public static function mensajeSinDatos(\Throwable $e): string
    {
        return trim((string) preg_replace('/\s+/', ' ', explode("\n", trim($e->getMessage()), 2)[0]));
    }
}
