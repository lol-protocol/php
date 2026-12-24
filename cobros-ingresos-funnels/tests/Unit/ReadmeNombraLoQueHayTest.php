<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Nucleo\ArchivoDeEntorno;
use PHPUnit\Framework\TestCase;

/**
 * El README describe el árbol del proyecto, y cada vez que alguien agregó un archivo, una carpeta o una migración
 * sin tocarlo, quedó desfasado (pasó con CeldaNumerica, Busqueda, ClienteMenorDeEdad y las migraciones 002 a 004).
 * Esta guarda no revisa lo que el README dice de cada cosa, solo que la nombre.
 */
final class ReadmeNombraLoQueHayTest extends TestCase
{
    private static function raiz(): string
    {
        return dirname(__DIR__, 2);
    }

    private static function readme(): string
    {
        return (string) file_get_contents(self::raiz() . '/README.md');
    }

    /** @return list<string> */
    private static function nombresDe(string $patron): array
    {
        $archivos = glob(self::raiz() . '/' . $patron, GLOB_BRACE) ?: [];
        sort($archivos);

        return array_map('basename', $archivos);
    }

    public function testCadaArchivoDeSrcNombradoPorSuNombreApareceEnElReadme(): void
    {
        $readme = self::readme();
        $sinNombrar = array_values(array_filter(
            self::nombresDe('src/{Nucleo,Http,Vista,Dominio,Consulta}/*.php'),
            static fn (string $archivo): bool => !str_contains($readme, $archivo),
        ));

        self::assertSame([], $sinNombrar, 'archivos de src/ que el README no nombra: agregales su fila al árbol de «src/»');
    }

    /** Las clases de Repositories/ van por su nombre, sin .php, bajo la carpeta de su entidad. */
    public function testCadaClaseDeRepositoriesApareceEnElReadmeBajoSuCarpeta(): void
    {
        $readme = self::readme();
        $sinNombrar = [];
        foreach (glob(self::raiz() . '/src/Repositories/*', GLOB_ONLYDIR) ?: [] as $carpeta) {
            $entidad = basename($carpeta);
            // Lo que el arbol dice de esa carpeta: desde su nombre hasta la carpeta siguiente o el final del bloque.
            $suyo = preg_match('#^ +' . $entidad . '/ .*?(?=^ +[A-Z]\w+/ |^ +Sueltos)#ms', $readme, $m) === 1 ? $m[0] : '';
            foreach (self::nombresDe("src/Repositories/{$entidad}/*.php") as $archivo) {
                if (preg_match('/\b' . basename($archivo, '.php') . '\b/', $suyo) !== 1) {
                    $sinNombrar[] = "{$entidad}/{$archivo}";
                }
            }
        }

        self::assertSame([], $sinNombrar, 'clases de Repositories/ que el README no nombra bajo su carpeta');
    }

    public function testCadaCarpetaDeSrcApareceEnElReadme(): void
    {
        $readme = self::readme();
        $carpetas = array_map('basename', glob(self::raiz() . '/src/*', GLOB_ONLYDIR) ?: []);
        sort($carpetas);
        $sinNombrar = array_values(array_filter(
            $carpetas,
            static fn (string $carpeta): bool => !str_contains($readme, $carpeta . '/'),
        ));

        self::assertSame([], $sinNombrar, 'carpetas de src/ que el README no nombra');
    }

    public function testCadaComandoDeBinApareceEnElReadme(): void
    {
        $readme = self::readme();
        $sinNombrar = array_values(array_filter(
            self::nombresDe('bin/*.php'),
            static fn (string $archivo): bool => !str_contains($readme, $archivo),
        ));

        self::assertSame([], $sinNombrar, 'comandos de bin/ que el README no nombra');
    }

    public function testCadaMigracionApareceEnElReadmeConSuNumero(): void
    {
        $readme = self::readme();
        $sinNombrar = [];
        foreach (self::nombresDe('datos/estaticos/migraciones/*.sql') as $archivo) {
            $numero = substr($archivo, 0, 3);
            if (preg_match('/(?<!\d)' . $numero . '(?!\d)/', $readme) !== 1) {
                $sinNombrar[] = $archivo;
            }
        }

        self::assertSame([], $sinNombrar, 'migraciones que el README no menciona: sumala al resumen de «datos/»');
    }

    public function testCadaVariableDelArchivoDeEntornoEstaEnLaTablaDelReadmeYEnElEjemplo(): void
    {
        $readme = self::readme();
        $ejemplo = (string) file_get_contents(self::raiz() . '/.env.ejemplo');
        $faltan = [];
        foreach (ArchivoDeEntorno::VARIABLES as $variable) {
            if (preg_match('/^\|[^|]*`' . $variable . '`/m', $readme) !== 1) {
                $faltan[] = "{$variable} en la tabla de «Configuración» del README";
            }
            if (preg_match('/^#? ?' . $variable . '=/m', $ejemplo) !== 1) {
                $faltan[] = "{$variable} en .env.ejemplo";
            }
        }

        self::assertSame([], $faltan);
    }

    public function testElReadmeNoNombraArchivosDeSrcQueYaNoExisten(): void
    {
        $existentes = array_merge(
            self::nombresDe('src/*/*.php'),
            self::nombresDe('src/*/*/*.php'),
            self::nombresDe('public/*.php'),
            self::nombresDe('bin/*.php'),
            self::nombresDe('views/*.php'),
            self::nombresDe('views/*/*.php'),
            self::nombresDe('tests/*/*.php'),
            self::nombresDe('tests/*/*/*.php'),
            self::nombresDe('_Garbage/*.php'),
            self::nombresDe('_Garbage/*/*.php'),
            self::nombresDe('_Garbage/*/*/*.php'),
        );
        preg_match_all('/\b([A-Z][A-Za-z]+\.php)\b/', self::readme(), $coincidencias);
        $inexistentes = array_values(array_diff(array_unique($coincidencias[1]), $existentes));
        sort($inexistentes);

        self::assertSame([], $inexistentes, 'archivos que el README nombra y ya no existen');
    }
}
