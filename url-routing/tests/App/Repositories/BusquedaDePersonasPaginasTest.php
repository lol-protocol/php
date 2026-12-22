<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabases;

/** La búsqueda de personas: da las mismas filas que la consulta de antes y una página no lee todo el catálogo. */
final class BusquedaDePersonasPaginasTest extends PruebaDeBusquedaDePersonas
{

    /**
     * The same rows buscar() answered when it went through personas() for the whole catalog: the old
     * query, row by row (with the birth and death dates), against the current one.
     */
    #[DataProvider('drivers')]
    public function testDaLasMismasFilasQueLaConsultaDeAntes(string $driver): void
    {
        $db = $this->catalogo($driver);

        foreach ([Privacidad::publica(self::hoy()), Privacidad::propietario()] as $privacidad) {
            $repo = new PersonaRepository($db, $privacidad);
            foreach (self::paginas() as $nombre => [$texto, $limite, $desplazamiento]) {
                $antes = $db->fetchAll(
                    'SELECT p.id, p.nombres, p.apellidos, p.sexo, p.oculta, '
                        . $privacidad->siVisible($privacidad->sqlEventoDe('p', 'nacimiento', 'fecha')) . ' AS nacimiento, '
                        . $privacidad->siVisible($privacidad->sqlEventoDe('p', 'defuncion', 'fecha')) . " AS defuncion
                       FROM {$privacidad->personas()} p
                      WHERE LOWER(p.nombres || ' ' || p.apellidos) LIKE ? AND NOT p.oculta
                      ORDER BY p.apellidos, p.nombres, p.id LIMIT {$limite} OFFSET {$desplazamiento}",
                    ['%' . strtolower($texto) . '%']
                );
                foreach ($antes as &$fila) {
                    $fila['oculta'] = (bool)$fila['oculta'];
                }
                unset($fila);

                $this->assertSame($antes, $repo->buscar($texto, $limite, $desplazamiento), "{$driver}: {$nombre}");
            }
        }
    }

    /**
     * What this fixes: answering a page meant asking, for every persona of the catalog, whether she may be
     * seen, before sorting and cutting. The search that ignores accents (Repository::sinAcentos()) asks
     * octet_length() once per row it looks at, so counting its calls counts the rows a search reads: a page
     * reads about as many as it returns, not the whole table. (TRANSLATE() can't be the probe: it is skipped
     * for a text that is all ASCII, as these are.)
     */
    public function testUnaPaginaNoLeeToDoElCatalogo(): void
    {
        $db = TestDatabases::fresh('sqlite', 'genealogy');
        $pdo = $db->pdo();
        $pdo->beginTransaction();
        $persona = $pdo->prepare('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)');
        $suceso = $pdo->prepare("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')");
        $participa = $pdo->prepare("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')");
        $total = 1500;
        for ($i = 1; $i <= $total; $i++) {
            $persona->execute([self::idDe($i), 'Nombre' . str_pad((string)$i, 4, '0', STR_PAD_LEFT), 'Apellido' . str_pad((string)($i % 7), 2, '0', STR_PAD_LEFT)]);
            $suceso->execute([100_000_000 + $i]);
            $participa->execute([100_000_000 + $i, self::idDe($i)]);
        }
        $pdo->commit();

        $llamadas = 0;
        \App\Support\Datos\Database\FuncionesSqlite::registrar($pdo, 'octet_length', static function (?string $texto) use (&$llamadas): ?int {
            $llamadas++;

            return Database::bytes($texto);
        }, 1);

        foreach ([Privacidad::publica(self::hoy()), Privacidad::propietario()] as $quien => $privacidad) {
            $llamadas = 0;
            $filas = (new PersonaRepository($db, $privacidad))->buscar('', 50);

            $this->assertCount(50, $filas);
            $this->assertGreaterThanOrEqual(50, $llamadas, "quien {$quien}: the probe counts nothing, the bound below proves nothing");
            $this->assertLessThan(120, $llamadas, "quien {$quien}: read {$llamadas} rows of {$total} to return 50");
        }
    }
}
