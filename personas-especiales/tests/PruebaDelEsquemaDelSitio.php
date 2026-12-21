<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas que comparan las tablas de este módulo con las del sitio (`url-routing/`): la base del
 * módulo y, en un esquema aparte de la misma base, las migraciones 016, 017 y 018 del sitio; y lo necesario para
 * leer columnas, listas cerradas y filas aceptadas de cada una.
 */
abstract class PruebaDelEsquemaDelSitio extends TestCase
{
    use PostgresDePrueba;

    protected const MIGRACIONES_DEL_SITIO = [
        __DIR__ . '/../../url-routing/database/genealogy/migrations/016_exclusion.sql',
        __DIR__ . '/../../url-routing/database/genealogy/migrations/017_exclusion_evento.sql',
        __DIR__ . '/../../url-routing/database/genealogy/migrations/018_exclusion_una_abierta.sql',
    ];
    protected const ESQUEMA = 'pe_sitio_prueba';

    protected PDO $sitio;

    protected function setUp(): void
    {

        // Una conexión propia con su propio search_path: la tabla del sitio nace en un esquema aparte y la del módulo
        // se queda donde está.
        $this->sitio = $this->abrir();
        $this->sitio->exec('DROP SCHEMA IF EXISTS ' . self::ESQUEMA . ' CASCADE');
        $this->sitio->exec('CREATE SCHEMA ' . self::ESQUEMA);
        $this->sitio->exec('SET search_path TO ' . self::ESQUEMA);
        foreach (self::MIGRACIONES_DEL_SITIO as $migracion) {
            $this->assertFileExists($migracion, 'La migración del sitio no está donde esta prueba la espera.');
            foreach (self::sentencias((string)file_get_contents($migracion)) as $sql) {
                $this->sitio->exec($sql);
            }
        }
    }

    #[After]
    protected function borrarElEsquemaDelSitio(): void
    {
        if (isset($this->sitio)) {
            $this->sitio->exec('SET search_path TO public');
            $this->sitio->exec('DROP SCHEMA IF EXISTS ' . self::ESQUEMA . ' CASCADE');
        }
    }

    /** Lo mismo que hace Support/Datos/Migrator::statements() del sitio: sin comentarios, una sentencia por `;` al final de línea. */
    protected static function sentencias(string $script): array
    {
        $lineas = array_filter(preg_split('/\R/', $script) ?: [], static fn(string $l): bool => !str_starts_with(ltrim($l), '--'));
        $partes = preg_split('/;\s*$/m', implode("\n", $lineas)) ?: [];

        return array_values(array_filter(array_map('trim', $partes), static fn(string $s): bool => $s !== ''));
    }

    /**
     * @param list<string>|null $solo si se da, solo esas columnas
     * @return array<string, array{string, string}> columna => [tipo, nulable]
     */
    protected function columnas(PDO $pdo, string $esquema, string $tabla = 'exclusion', ?array $solo = null): array
    {
        $consulta = $pdo->prepare(
            'SELECT column_name, data_type, is_nullable FROM information_schema.columns
              WHERE table_schema = ? AND table_name = ? ORDER BY column_name'
        );
        $consulta->execute([$esquema, $tabla]);

        $columnas = [];
        foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            if ($solo !== null && !in_array($fila['column_name'], $solo, true)) {
                continue;
            }
            // La hora es lo único que cambia a propósito: el sitio guarda `timestamp` (como el resto de sus tablas).
            $tipo = str_starts_with((string)$fila['data_type'], 'timestamp') ? 'timestamp' : (string)$fila['data_type'];
            $columnas[(string)$fila['column_name']] = [$tipo, (string)$fila['is_nullable']];
        }

        return $columnas;
    }

    /**
     * @param class-string<\BackedEnum> $enum
     * @return list<string>
     */
    protected static function valores(string $enum): array
    {
        $valores = array_map(static fn(\BackedEnum $caso): string => (string)$caso->value, $enum::cases());
        sort($valores);

        return $valores;
    }

    /** Lo que una base acepta en una columna de lista cerrada: prueba cada valor del enum y uno que no es de la lista. */
    protected function aceptados(PDO $pdo, string $tabla, string $columna, array $candidatos): array
    {
        $aceptados = [];
        foreach ($candidatos as $valor) {
            $fila = ['motivo' => 'otro', 'solicitante' => 'persona', 'razon' => null, 'prueba' => null, 'estado' => 'pendiente'];
            $fila[$columna] = $valor;
            // Para que la fila sea coherente con su estado: una razón solo existe en una rechazada, y una rechazada la exige.
            if ($columna === 'razon') {
                $fila['estado'] = 'rechazada';
            } elseif ($columna === 'estado') {
                [$fila['prueba'], $fila['razon']] = match ($valor) {
                    'activa', 'revocada' => ['una prueba', null],
                    'rechazada' => [null, 'otra'],
                    default => [null, null],
                };
            }
            if ($this->entra($pdo, $tabla, $fila)) {
                $aceptados[] = (string)$valor;
            }
        }
        sort($aceptados);

        return $aceptados;
    }

    /** @param array<string, string|null> $fila */
    protected function entra(PDO $pdo, string $tabla, array $fila, int $persona = 7): bool
    {
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                "INSERT INTO {$tabla} (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
                 VALUES ('x', :persona, :solicitante, :motivo, :prueba, :razon, :estado, '2026-01-10 10:00:00', '2026-01-10 10:00:00')"
            )->execute(['persona' => $persona] + $fila);

            return true;
        } catch (PDOException) {
            return false;
        } finally {
            $pdo->rollBack();
        }
    }

    /**
     * Los valores que el CHECK de una columna admite, leídos del catálogo de la base: los literales de los CHECK que
     * miran solo esa columna. Complementa a aceptados(), que solo prueba los valores que se le dan: un valor de más en
     * la lista de una de las bases no estaría entre ellos.
     *
     * @return list<string>
     */
    protected function permitidos(PDO $pdo, string $esquema, string $columna, string $tabla = 'exclusion'): array
    {
        $consulta = $pdo->prepare(
            "SELECT pg_get_constraintdef(c.oid) FROM pg_constraint c
               JOIN pg_class t ON t.oid = c.conrelid JOIN pg_namespace n ON n.oid = t.relnamespace
               JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = c.conkey[1]
              WHERE c.contype = 'c' AND n.nspname = ? AND t.relname = ?
                AND array_length(c.conkey, 1) = 1 AND a.attname = ?"
        );
        $consulta->execute([$esquema, $tabla, $columna]);

        $valores = [];
        foreach ($consulta->fetchAll(PDO::FETCH_COLUMN) as $definicion) {
            if (preg_match_all("/'((?:[^']|'')*)'::text/", (string)$definicion, $literales) > 0) {
                array_push($valores, ...$literales[1]);
            }
        }
        $valores = array_values(array_unique($valores));
        sort($valores);

        return $valores;
    }
}
