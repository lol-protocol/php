<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Datos\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionRepository;

/**
 * The closed lists of the repository against the CHECKs of both engines, and that nothing in the site edits or
 * deletes the history (`exclusion_evento` is only ever appended to).
 */
class ExclusionRepositoryListasTest extends PruebaDeExclusionRepository
{
    /**
     * Las listas del repositorio son exactamente lo que cada motor deja pasar en cada columna cerrada: leídas del
     * catálogo, no probadas valor por valor (un valor de más en la lista de la base no está entre los candidatos).
     */
    #[DataProvider('drivers')]
    public function testLasListasSonExactamenteLasDeLosCHECKDeLaBase(string $driver): void
    {
        $db = $this->sitio($driver);
        $casos = [
            ['exclusion', 'solicitante', ExclusionRepository::SOLICITANTES],
            ['exclusion', 'motivo', ExclusionRepository::MOTIVOS],
            ['exclusion', 'razon', ExclusionRepository::RAZONES],
            ['exclusion_evento', 'tipo', ExclusionRepository::EVENTOS],
        ];
        foreach ($casos as [$tabla, $columna, $lista]) {
            $esperados = $lista;
            sort($esperados);
            $this->assertSame($esperados, $this->permitidos($db, $driver, $tabla, $columna), "{$tabla}.{$columna}");
        }
    }

    /** @return list<string> */
    private function permitidos(Database $db, string $driver, string $tabla, string $columna): array
    {
        $definiciones = $driver === 'sqlite'
            // El CHECK de una columna está en el SQL de la tabla, en la línea de esa columna.
            ? array_filter(
                explode("\n", (string)$db->fetchValue('SELECT sql FROM sqlite_master WHERE name = ?', [$tabla])),
                static fn(string $linea): bool => preg_match('/^\s*' . $columna . '\s+TEXT.*CHECK/', $linea) === 1
            )
            : array_column($db->fetchAll(
                "SELECT pg_get_constraintdef(c.oid) AS def FROM pg_constraint c
                   JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = c.conkey[1]
                  WHERE c.conrelid = ?::regclass AND c.contype = 'c' AND array_length(c.conkey, 1) = 1 AND a.attname = ?",
                [$tabla, $columna]
            ), 'def');

        preg_match_all("/'([a-z_]+)'/", implode(' ', $definiciones), $m);
        $valores = array_values(array_unique($m[1]));
        sort($valores);

        return $valores;
    }

    /**
     * El historial solo se agrega. No hay trigger que lo garantice (el Migrator no admite cuerpos procedurales), así
     * que la garantía es que el repositorio no tiene ni un UPDATE, DELETE o TRUNCATE sobre exclusion_evento, y que
     * nada más del sitio los tiene.
     */
    public function testNadaDelSitioEditaNiBorraElHistorial(): void
    {
        $raiz = dirname(__DIR__, 3);
        $encontrados = [];
        $archivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz, \FilesystemIterator::SKIP_DOTS));
        foreach ($archivos as $archivo) {
            $ruta = substr($archivo->getPathname(), strlen($raiz) + 1);
            if (!in_array($archivo->getExtension(), ['php', 'sql'], true) || preg_match('#^(vendor|tests|var)/#', $ruta) === 1) {
                continue;
            }
            if (preg_match('/(UPDATE\s+exclusion_evento|DELETE\s+FROM\s+exclusion_evento|TRUNCATE\s+(TABLE\s+)?exclusion_evento|DROP\s+TABLE\s+exclusion_evento)/i', (string)file_get_contents($archivo->getPathname())) === 1) {
                $encontrados[] = $ruta;
            }
        }

        $this->assertSame([], $encontrados, 'exclusion_evento solo admite INSERT');
        $this->assertGreaterThan(0, preg_match_all('/INSERT INTO exclusion_evento/', (string)file_get_contents($raiz . '/src/Repositories/Genealogy/Exclusion/Historial.php')), 'la prueba mira el archivo que es');
    }
}
