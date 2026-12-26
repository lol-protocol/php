<?php

declare(strict_types=1);

namespace App\Support\Datos;

use App\Support\Datos\Conexion\Escrituras;
use App\Support\Datos\Conexion\Lecturas;
use App\Support\Datos\Conexion\Transacciones;
use App\Support\Datos\Database\Conexion;
use App\Support\Datos\Database\FuncionesSqlite;
use App\Support\Datos\Database\Transaccion;
use App\Support\Nucleo\Carpetas;

/**
 * Thin PDO wrapper shared by SQLite and PostgreSQL. All SQL in this project
 * is written to run unchanged on both engines; which one a site uses is a
 * deployment choice (see docs/DATABASE.md), not something the code knows.
 *
 * Errors are not swallowed: a failing query throws, the router logs it and
 * answers 500 — silently returning "no rows" would render a DB outage as
 * "not found".
 */
final class Database
{
    /** How many times a repository asks for a new number (siguienteNumero()) when someone else took the one it read. */
    public const INTENTOS_DE_NUMERO = 5;

    use Lecturas;
    use Escrituras;
    use Transacciones;

    private ?\PDO $pdo = null;

    private Transaccion $transaccion;

    public function __construct(
        private readonly string $dsn,
        private readonly string $user = '',
        private readonly string $password = '',
    ) {
        $this->transaccion = new Transaccion();
    }

    /**
     * Connection for a site: DB_DSN_<SITE> (with DB_USER_<SITE> and
     * DB_PASSWORD_<SITE>), or a local SQLite file under var/ for development.
     *
     * There is deliberately no shared DB_DSN fallback: both sites have tables
     * with the same names (usuarios, grupos, colecciones), so pointing them at
     * one database would mix their data.
     */
    public static function delSitio(string $site): self
    {
        return new self(...self::credenciales($site));
    }

    /**
     * How $site connects: DB_DSN_{SITE}, DB_USER_{SITE} and DB_PASSWORD_{SITE}; with no DSN, its SQLite file under var/.
     *
     * @return array{0: string, 1: string, 2: string} DSN, user and password
     */
    public static function credenciales(string $site): array
    {
        $env = static fn(string $name): string => (string)(getenv($name . '_' . strtoupper($site)) ?: '');

        return [$env('DB_DSN') ?: 'sqlite:' . Carpetas::datos() . "/{$site}.sqlite", $env('DB_USER'), $env('DB_PASSWORD')];
    }

    public function pdo(): \PDO
    {
        return $this->pdo ??= Conexion::abrir($this->dsn, $this->user, $this->password);
    }

    /** octet_length($texto): how many bytes the text takes (see FuncionesSqlite). */
    public static function bytes(?string $texto): ?int
    {
        return FuncionesSqlite::bytes($texto);
    }

    /** TRANSLATE($texto, $de, $a) as PostgreSQL does it, for SQLite (see FuncionesSqlite). */
    public static function traducir(?string $texto, string $de, string $a): ?string
    {
        return FuncionesSqlite::traducir($texto, $de, $a);
    }

    public function driver(?\PDO $pdo = null): string
    {
        return (string)($pdo ?? $this->pdo())->getAttribute(\PDO::ATTR_DRIVER_NAME);
    }
}
