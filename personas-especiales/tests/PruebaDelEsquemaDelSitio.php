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
    use ConLecturaDeEsquemas;
    use ConFilasDeEsquemas;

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

}
