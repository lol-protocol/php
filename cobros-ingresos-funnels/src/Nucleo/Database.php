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

    /**
     * En la web (PHP-FPM, php -S) la conexion se reutiliza entre peticiones:
     * abrirla cuesta entre 10 y 20 ms con una base local (mas con una remota),
     * mas que todo lo demas que hace una pantalla liviana (Auditoria pasa de 14
     * a 3 ms). En CLI -migraciones, seed y tests- nunca: ahi cada conexion tiene
     * que ser propia. DB_PERSISTENT=0 la apaga, por ejemplo detras de un pooler
     * como PgBouncer, o si hay mas procesos de PHP que max_connections en
     * Postgres (cada uno guarda su conexion abierta).
     */
    private static function debeSerPersistente(): bool
    {
        return PHP_SAPI !== 'cli' && Config::variable('DB_PERSISTENT', '1') !== '0';
    }

    /**
     * Una conexion nueva, independiente de la compartida. La usa connection()
     * la primera vez, y los tests que necesitan hacer de segundo proceso (dos
     * anulaciones simultaneas, dos envios del mismo formulario): por eso, sin
     * pedirlo, no es persistente (una persistente devolveria la misma que ya
     * tienen).
     *
     * Con $persistente la conexion queda en el proceso y la siguiente peticion
     * la reutiliza. Lo que se podia temer -que una peticion que murio a mitad de
     * una transaccion le deje su estado a la siguiente- no pasa: PDO deshace sola
     * la transaccion pendiente cuando se la suelta. Lo que si pasa es que la
     * conexion guardada puede estar muerta (se reinicio Postgres, o corto las
     * inactivas): el primer comando falla con "SSL connection has been closed
     * unexpectedly", que sin reintento era un 500 para la primera peticion de
     * cada proceso. Por eso se reintenta una vez, ya con una conexion nueva
     * (DatabasePersistenteTest).
     *
     * Tambien fija la zona horaria, la de PHP y la de la sesion de Postgres a
     * la vez y desde el mismo valor: es el unico punto por el que pasan la
     * web, el seed, las migraciones y los tests de integracion. Antes no la
     * fijaba nadie y cada reloj usaba la suya: EstadoBoleta decide "vencida"
     * con date() de PHP y el grafico de antiguedad con CURRENT_DATE de
     * Postgres, asi que si php.ini y el servidor de base diferian, la misma
     * boleta figuraba vencida en un lado y al dia en el otro durante algunas
     * horas por dia.
     */
    public static function conectar(bool $persistente = false): PDO
    {
        $zona = Config::zonaHoraria();
        date_default_timezone_set($zona);

        $base = Config::credencialesDeLaBase();
        ['usuario' => $usuario, 'clave' => $clave] = $base;

        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $base['host'], $base['port'], $base['nombre']);

        try {
            return self::abrir($dsn, $usuario, $clave, $persistente, $zona);
        } catch (PDOException $e) {
            if (!$persistente) {
                throw $e;
            }

            // La conexion guardada estaba muerta: PDO la descarto al fallar, el segundo intento abre una nueva.
            // Si la base de verdad no esta, este tambien falla y el error sube igual.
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
     * Corre $operacion dentro de una transaccion de la conexion compartida y devuelve lo que ella devuelva: o quedan todas sus
     * escrituras o ninguna. Si ya hay una abierta, se anida con un SAVEPOINT. Los detalles, en Transaccion::correr().
     *
     * @template T
     * @param callable(): T $operacion
     * @return T
     */
    public static function transaccion(callable $operacion): mixed
    {
        return Transaccion::correr(self::connection(), $operacion);
    }

    /**
     * true si $e es un valor repetido en una columna unica. Se mira el codigo (SQLSTATE 23505) y no el texto, que cambia con el
     * idioma del servidor (lc_messages).
     */
    public static function esValorRepetido(PDOException $e): bool
    {
        return $e->getCode() === '23505';
    }
}
