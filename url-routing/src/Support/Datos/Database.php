<?php

declare(strict_types=1);

namespace App\Support\Datos;

use App\Support\Nucleo\Carpetas;
use App\Support\Datos\Database\Conexion;
use App\Support\Datos\Database\FuncionesSqlite;
use App\Support\Datos\Database\Reintento;
use App\Support\Datos\Database\Sentencias;
use App\Support\Datos\Database\Transaccion;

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
    public static function forSite(string $site): self
    {
        $suffix = strtoupper($site);
        $env = static fn(string $name): string => (string)(getenv("{$name}_{$suffix}") ?: '');

        $dsn = $env('DB_DSN') ?: 'sqlite:' . Carpetas::datos() . "/{$site}.sqlite";

        return new self($dsn, $env('DB_USER'), $env('DB_PASSWORD'));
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

    /**
     * @return list<array<string, mixed>>
     * @param array<int|string, mixed> $params
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        /** @var list<array<string, mixed>> $filas */
        $filas = $this->run($sql, $params)->fetchAll();

        return $filas;
    }

    /**
     * @return array<string, mixed>|null
     * @param array<int|string, mixed> $params
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function fetchValue(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * Runs a statement and returns the number of affected rows.
     *
     * @param array<int|string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    /**
     * Runs $work in a transaction: it commits if $work returns and rolls everything back if it throws,
     * and the exception goes on.
     *
     * It can be nested. A call inside another one (or inside a transaction somebody opened on the PDO
     * itself) does not begin a second transaction, which both engines refuse; it opens a SAVEPOINT. If the
     * inner $work throws, only what it did is undone, and the outer one can catch that and go on, or let it
     * through and undo everything. So a repository method that opens its own transaction can be called from
     * another that already did.
     *
     * @template T
     * @param callable(self): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        return $this->transaccion->correr($this->pdo(), $this, $work);
    }

    /**
     * The next number of $columna in $tabla (MAX + 1, 1 for an empty table), among the rows where every
     * $donde column (column => value) matches. Two people asking at the same moment read the same maximum:
     * call it inside transaccionConReintento(), so the one that loses the race tries again.
     *
     * @param array<string, int|string> $donde
     */
    public function siguienteNumero(string $tabla, string $columna, array $donde = []): int
    {
        [$sql, $params] = Sentencias::siguienteNumero($tabla, $columna, $donde);

        return (int)$this->fetchValue($sql, $params);
    }

    /** Whether the database refused a write because the row already exists (see Reintento). */
    public static function esChoqueDeUnicidad(\PDOException $e): bool
    {
        return Reintento::esChoqueDeUnicidad($e);
    }

    /**
     * transaction(), tried again (the whole of it, so it reads the numbers the winner left) when it loses a
     * race for a unique value (see esChoqueDeUnicidad()); any other error, or the last attempt's, is thrown.
     *
     * @template T
     * @param callable(self): T $work
     * @return T
     */
    public function transaccionConReintento(callable $work, int $intentos = 3): mixed
    {
        return Reintento::conReintento(fn() => $this->transaction($work), $intentos);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(string $table, array $data): void
    {
        $this->execute(...Sentencias::insert($table, $data));
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $where
     */
    public function update(string $table, array $data, array $where): int
    {
        return $this->execute(...Sentencias::update($table, $data, $where));
    }

    /**
     * @param array<string, mixed> $where
     */
    public function delete(string $table, array $where): int
    {
        return $this->execute(...Sentencias::delete($table, $where));
    }

    /**
     * @param array<int|string, mixed> $params
     */
    private function run(string $sql, array $params): \PDOStatement
    {
        $stmt = $this->pdo()->prepare($sql);
        foreach (array_values($params) as $i => $value) {
            $stmt->bindValue($i + 1, $value, match (true) {
                is_int($value) => \PDO::PARAM_INT,
                is_bool($value) => \PDO::PARAM_BOOL,
                $value === null => \PDO::PARAM_NULL,
                default => \PDO::PARAM_STR,
            });
        }
        $stmt->execute();
        return $stmt;
    }
}
