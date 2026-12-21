<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PDOException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PersonasEspeciales\TipoEvento;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;

/**
 * Las tablas `exclusion` y `exclusion_evento` están definidas dos veces: aquí (PostgreSQL, sus migraciones 001 a
 * 004) y en el sitio (`url-routing/database/genealogy/migrations/016_exclusion.sql` y `017_exclusion_evento.sql`,
 * portables a SQLite). Nada las ataba: un valor permitido o una regla de coherencia que cambiara en una y no en la
 * otra dejaba al sitio aceptando lo que el módulo rechaza, o al revés. Esta prueba aplica la 016 y la 017 en un
 * esquema aparte de la misma base y comprueba que
 *
 *  - tienen las mismas columnas, con el mismo tipo (salvo la hora: `timestamp` en el sitio, con zona aquí) y la
 *    misma nulabilidad;
 *  - los `enum` de este módulo son exactamente lo que las dos bases aceptan en cada columna de lista cerrada;
 *  - las dos aceptan y rechazan **las mismas filas**, sobre una matriz de combinaciones de estado, prueba y razón.
 *
 * Del historial se comparan las columnas que comparten (`exclusion_id`, `tipo`, `actor`, `ocurrido_en`), la lista
 * de `tipo` contra `TipoEvento` y las filas que aceptan. La clave cambia a propósito: aquí una identidad, en el
 * sitio `(exclusion_id, orden)`; y aquí un trigger impide editarlo, que el sitio no puede tener (su Migrator no
 * admite cuerpos procedurales).
 *
 * Si falla, cambia la otra mitad: una sola no basta.
 */
final class EsquemaDelSitioTest extends TestCase
{
    use ConBaseLimpia;

    private const MIGRACIONES_DEL_SITIO = [
        __DIR__ . '/../../url-routing/database/genealogy/migrations/016_exclusion.sql',
        __DIR__ . '/../../url-routing/database/genealogy/migrations/017_exclusion_evento.sql',
        __DIR__ . '/../../url-routing/database/genealogy/migrations/018_exclusion_una_abierta.sql',
    ];
    private const ESQUEMA = 'pe_sitio_prueba';

    private PDO $sitio;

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
    private static function sentencias(string $script): array
    {
        $lineas = array_filter(preg_split('/\R/', $script) ?: [], static fn(string $l): bool => !str_starts_with(ltrim($l), '--'));
        $partes = preg_split('/;\s*$/m', implode("\n", $lineas)) ?: [];

        return array_values(array_filter(array_map('trim', $partes), static fn(string $s): bool => $s !== ''));
    }

    /**
     * @param list<string>|null $solo si se da, solo esas columnas
     * @return array<string, array{string, string}> columna => [tipo, nulable]
     */
    private function columnas(PDO $pdo, string $esquema, string $tabla = 'exclusion', ?array $solo = null): array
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

    public function testTienenLasMismasColumnasConElMismoTipoYLaMismaNulabilidad(): void
    {
        $modulo = $this->columnas($this->pdo, 'public');
        $sitio = $this->columnas($this->sitio, self::ESQUEMA);

        $this->assertNotSame([], $modulo, 'El módulo debe tener su tabla.');
        $this->assertSame($modulo, $sitio);
    }

    /**
     * @param class-string<\BackedEnum> $enum
     * @return list<string>
     */
    private static function valores(string $enum): array
    {
        $valores = array_map(static fn(\BackedEnum $caso): string => (string)$caso->value, $enum::cases());
        sort($valores);

        return $valores;
    }

    /** Lo que una base acepta en una columna de lista cerrada: prueba cada valor del enum y uno que no es de la lista. */
    private function aceptados(PDO $pdo, string $tabla, string $columna, array $candidatos): array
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
    private function entra(PDO $pdo, string $tabla, array $fila, int $persona = 7): bool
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
    private function permitidos(PDO $pdo, string $esquema, string $columna, string $tabla = 'exclusion'): array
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

    public function testLasListasCerradasDeLasDosBasesSonExactamenteLosEnums(): void
    {
        foreach (['solicitante' => Solicitante::class, 'motivo' => Motivo::class, 'razon' => RazonRechazo::class, 'estado' => Estado::class] as $columna => $enum) {
            $esperados = self::valores($enum);

            $this->assertSame($esperados, $this->permitidos($this->pdo, 'public', $columna), "módulo, {$columna}");
            $this->assertSame($esperados, $this->permitidos($this->sitio, self::ESQUEMA, $columna), "sitio, {$columna}");
        }
    }

    public function testLosEnumsSonExactamenteLoQueAceptanLasDosBasesEnCadaListaCerrada(): void
    {
        $casos = [
            'solicitante' => [Solicitante::class, ['religion']],
            'motivo' => [Motivo::class, ['es judío', '']],
            'razon' => [RazonRechazo::class, ['No es de esa religión', '']],
            'estado' => [Estado::class, ['borrada', '']],
        ];
        foreach ($casos as $columna => [$enum, $malos]) {
            $esperados = self::valores($enum);
            $candidatos = [...$esperados, ...$malos];

            $this->assertSame($esperados, $this->aceptados($this->pdo, 'public.exclusion', $columna, $candidatos), "módulo, {$columna}");
            $this->assertSame($esperados, $this->aceptados($this->sitio, self::ESQUEMA . '.exclusion', $columna, $candidatos), "sitio, {$columna}");
        }
    }

    public function testLasDosAceptanYRechazanLasMismasFilas(): void
    {
        $filas = [];
        foreach (['pendiente', 'activa', 'rechazada', 'revocada'] as $estado) {
            foreach ([null, 'una prueba'] as $prueba) {
                foreach ([null, 'otra', 'texto libre'] as $razon) {
                    $filas[] = ['solicitante' => 'persona', 'motivo' => 'otro', 'prueba' => $prueba, 'razon' => $razon, 'estado' => $estado];
                }
            }
        }
        // Una prueba en blanco o demasiado larga, que cuenta igual que una vacía.
        foreach (['   ', str_repeat('x', 1001)] as $prueba) {
            $filas[] = ['solicitante' => 'persona', 'motivo' => 'otro', 'prueba' => $prueba, 'razon' => null, 'estado' => 'activa'];
        }
        $filas[] = ['solicitante' => 'persona', 'motivo' => 'otro', 'prueba' => str_repeat('x', 1000), 'razon' => null, 'estado' => 'activa'];

        $entran = 0;
        foreach ($filas as $i => $fila) {
            $enElModulo = $this->entra($this->pdo, 'public.exclusion', $fila);
            $enElSitio = $this->entra($this->sitio, self::ESQUEMA . '.exclusion', $fila);

            $this->assertSame($enElModulo, $enElSitio, "fila {$i}: " . json_encode($fila, JSON_UNESCAPED_UNICODE));
            $entran += (int)$enElModulo;
        }
        // Una matriz que no deja entrar nada, o que lo deja entrar todo, no prueba nada: entran las coherentes y no las demás.
        $this->assertGreaterThan(0, $entran);
        $this->assertLessThan(count($filas), $entran);

        foreach ([0, -1, 1, PHP_INT_MAX] as $persona) {
            $fila = ['solicitante' => 'persona', 'motivo' => 'otro', 'prueba' => null, 'razon' => null, 'estado' => 'pendiente'];
            $this->assertSame(
                $this->entra($this->pdo, 'public.exclusion', $fila, $persona),
                $this->entra($this->sitio, self::ESQUEMA . '.exclusion', $fila, $persona),
                "persona_id {$persona}"
            );
        }
    }

    /** Una fila coherente para cada estado (la prueba y la razón que ese estado exige). */
    private const FILA_POR_ESTADO = [
        'pendiente' => ['prueba' => null, 'razon' => null],
        'activa' => ['prueba' => 'una prueba', 'razon' => null],
        'rechazada' => ['prueba' => null, 'razon' => 'otra'],
        'revocada' => ['prueba' => 'una prueba', 'razon' => null],
    ];

    /** Si la base deja agregar una solicitud de $nueva a una persona que ya tiene una en $existente (0 o 1 por id). */
    private function segundaEntra(PDO $pdo, string $tabla, string $existente, string $nueva): bool
    {
        $pdo->beginTransaction();
        try {
            $insertar = $pdo->prepare(
                "INSERT INTO {$tabla} (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
                 VALUES (:id, 7, 'persona', 'otro', :prueba, :razon, :estado, '2026-01-10 10:00:00', '2026-01-10 10:00:00')"
            );
            $insertar->execute(['id' => 'a', 'estado' => $existente] + self::FILA_POR_ESTADO[$existente]);
            try {
                $insertar->execute(['id' => 'b', 'estado' => $nueva] + self::FILA_POR_ESTADO[$nueva]);

                return true;
            } catch (PDOException) {
                return false;
            }
        } finally {
            $pdo->rollBack();
        }
    }

    public function testLasDosAdmitenUnaSolaSolicitudAbiertaPorPersonaYLaMismaCombinacion(): void
    {
        $entran = [];
        foreach (array_keys(self::FILA_POR_ESTADO) as $existente) {
            foreach (array_keys(self::FILA_POR_ESTADO) as $nueva) {
                $enElModulo = $this->segundaEntra($this->pdo, 'public.exclusion', $existente, $nueva);
                $enElSitio = $this->segundaEntra($this->sitio, self::ESQUEMA . '.exclusion', $existente, $nueva);

                $this->assertSame($enElModulo, $enElSitio, "ya hay una {$existente}, se agrega una {$nueva}");
                $entran["{$existente}+{$nueva}"] = $enElModulo;
            }
        }
        // Solo choca una abierta con otra abierta: lo demás (rechazada, revocada) se puede volver a pedir.
        $this->assertFalse($entran['pendiente+pendiente']);
        $this->assertFalse($entran['pendiente+activa']);
        $this->assertFalse($entran['activa+pendiente']);
        $this->assertFalse($entran['activa+activa']);
        $this->assertTrue($entran['rechazada+pendiente']);
        $this->assertTrue($entran['revocada+pendiente']);
        $this->assertTrue($entran['pendiente+rechazada']);
        $this->assertTrue($entran['activa+revocada']);
    }

    private const COLUMNAS_DEL_HISTORIAL = ['exclusion_id', 'tipo', 'actor', 'ocurrido_en'];

    public function testElHistorialTieneLasMismasColumnasQueComparte(): void
    {
        $modulo = $this->columnas($this->pdo, 'public', 'exclusion_evento', self::COLUMNAS_DEL_HISTORIAL);
        $sitio = $this->columnas($this->sitio, self::ESQUEMA, 'exclusion_evento', self::COLUMNAS_DEL_HISTORIAL);

        $this->assertCount(count(self::COLUMNAS_DEL_HISTORIAL), $modulo, 'El módulo debe tener las cuatro columnas.');
        $this->assertSame($modulo, $sitio);
    }

    public function testLosTiposDelHistorialDeLasDosBasesSonExactamenteTipoEvento(): void
    {
        $esperados = self::valores(TipoEvento::class);

        $this->assertSame($esperados, $this->permitidos($this->pdo, 'public', 'tipo', 'exclusion_evento'), 'módulo');
        $this->assertSame($esperados, $this->permitidos($this->sitio, self::ESQUEMA, 'tipo', 'exclusion_evento'), 'sitio');
    }

    /** Un evento en la tabla dada, colgado de una solicitud que se crea en la misma transacción; todo se deshace. */
    private function entraEvento(PDO $pdo, string $esquema, array $evento, bool $conOrden): bool
    {
        $pdo->beginTransaction();
        try {
            $pdo->exec(
                "INSERT INTO {$esquema}.exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
                 VALUES ('s-1', 7, 'persona', 'otro', NULL, NULL, 'pendiente', '2026-01-10 10:00:00', '2026-01-10 10:00:00')"
            );
            $columnas = $conOrden ? 'exclusion_id, orden, tipo, actor, ocurrido_en' : 'exclusion_id, tipo, actor, ocurrido_en';
            $marcas = $conOrden ? ":exclusion, 1, :tipo, :actor, '2026-01-10 10:00:00'" : ":exclusion, :tipo, :actor, '2026-01-10 10:00:00'";
            $pdo->prepare("INSERT INTO {$esquema}.exclusion_evento ({$columnas}) VALUES ({$marcas})")->execute($evento);

            return true;
        } catch (PDOException) {
            return false;
        } finally {
            $pdo->rollBack();
        }
    }

    public function testLasDosAceptanYRechazanLosMismosEventos(): void
    {
        $eventos = [];
        foreach ([...self::valores(TipoEvento::class), 'es judío', ''] as $tipo) {
            $eventos[] = ['exclusion' => 's-1', 'tipo' => $tipo, 'actor' => 'a-1'];
        }
        foreach (['', '   ', 'a', str_repeat('a', 64), str_repeat('a', 65)] as $actor) {
            $eventos[] = ['exclusion' => 's-1', 'tipo' => 'solicitada', 'actor' => $actor];
        }
        $eventos[] = ['exclusion' => 'no-existe', 'tipo' => 'solicitada', 'actor' => 'a-1'];

        $entran = 0;
        foreach ($eventos as $i => $evento) {
            $enElModulo = $this->entraEvento($this->pdo, 'public', $evento, false);
            $enElSitio = $this->entraEvento($this->sitio, self::ESQUEMA, $evento, true);

            $this->assertSame($enElModulo, $enElSitio, "evento {$i}: " . json_encode($evento, JSON_UNESCAPED_UNICODE));
            $entran += (int)$enElModulo;
        }
        // Entran los cuatro tipos, un actor de 1 y uno de 64 caracteres; no entra nada más.
        $this->assertSame(count(TipoEvento::cases()) + 2, $entran);
    }

    public function testElCambioDeUnaHoraAnteriorAlAltaSeRechazaEnLasDos(): void
    {
        $sql = static fn(string $tabla): string => "INSERT INTO {$tabla} (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
             VALUES ('x', 7, 'persona', 'otro', NULL, NULL, 'pendiente', '2026-01-10 10:00:00', '2026-01-09 10:00:00')";

        foreach ([[$this->pdo, 'public.exclusion'], [$this->sitio, self::ESQUEMA . '.exclusion']] as [$pdo, $tabla]) {
            try {
                $pdo->exec($sql($tabla));
                $this->fail("{$tabla} aceptó un cambio anterior al alta");
            } catch (PDOException $e) {
                $this->assertStringContainsString('check', strtolower($e->getMessage()), $tabla);
            }
        }
    }
}
