<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/** Las páginas del sitio: contenido desde la base, errores, las listas de registros y la marca de la cabecera. Extremo a extremo, como PagesTest: ver PruebaDeSitio. */
final class PagesTest extends PruebaDeSitio
{

    /** @return array<string, array{string, string, int, list<string>}> */
    public static function paginas(): array
    {
        return [
            'persona' => [self::GENEALOGIA, '/6128473105/', 200, ['Juan García Hernández', '14 feb 1925', 'Elena Martínez Soto', 'Cónyuge']],
            'ascendencia' => [self::GENEALOGIA, '/6128473108/1/', 200, ['Abuelos', 'Antonio García Fernández', 'Bisabuelos', 'José García Álvarez']],
            'descendencia' => [self::GENEALOGIA, '/6128473101/2/', 200, ['Nietos', 'Juan García Hernández', 'Bisnietos', 'Lucía García Martínez']],
            'vinculos' => [self::GENEALOGIA, '/6128473106/3/', 200, ['Padrino/madrina', 'Carlos García Martínez']],
            'cronologia' => [self::GENEALOGIA, '/6128473103/4/', 200, ['Migración', 'Llega a Guadalajara desde Oviedo.']],
            'suceso' => [self::GENEALOGIA, '/412000006/', 200, ['Matrimonio', 'contrayente', 'Acta de matrimonio']],
            'registro fuente' => [self::GENEALOGIA, '/81372001/1/', 200, ['Parroquia de San José de Analco', 'foja 112']],
            'coleccion arbol' => [self::GENEALOGIA, '/1048293/1/', 200, ['class="arbol"', 'Carlos García Martínez']],
            'grupo dispersion' => [self::GENEALOGIA, '/582317/2/', 200, ['Guadalajara', '50.0']],
            'organizacion miembros' => [self::GENEALOGIA, '/10232/1/', 200, ['Elena Martínez Soto', 'feligrés']],
            'lugar' => [self::GENEALOGIA, '/mx/jal/', 200, ['Jalisco', 'Tlaquepaque']],
            'lugar personas' => [self::GENEALOGIA, '/mx/jal/tlq/1/', 200, ['Rosa García Hernández']],
            'listado personas' => [self::GENEALOGIA, '/b/10/mart%c3%adnez/', 200, ['Carlos García Martínez', 'Lucía García Martínez']],
            'producto' => [self::POS, '/81372047/', 200, ['Camiseta básica', '$199.00 MXN', 'Algodón orgánico', 'Agotado']],
            'producto descontinuado' => [self::POS, '/81372050/', 200, ['descontinuado']],
            'variantes' => [self::POS, '/81372048/1/', 200, ['$749.00 MXN', '$699.00 MXN']],
            'atributos' => [self::POS, '/81372047/2/', 200, ['Color', 'Talla', 'Azul marino']],
            'atributo productos' => [self::POS, '/48215/1/', 200, ['Sudadera con capucha']],
            'coleccion' => [self::POS, '/7300001/', 200, ['Primavera 2026', 'Sudadera con capucha']],
            'grupo' => [self::POS, '/1001/', 200, ['Camisetas', 'Sudaderas', 'Camiseta básica']],
            'listado productos' => [self::POS, '/b/8/', 200, ['Gorra de seis paneles']],
        ];
    }

    /** As the owner, who sees everything: what a visitor sees of living people is tested below. */
    #[DataProvider('paginas')]
    public function testPageRendersFromTheDatabase(string $host, string $uri, int $status, array $esperado): void
    {
        [$codigo, $body] = $this->getComoPropietario($host, $uri);

        $this->assertSame($status, $codigo, $body);
        foreach ($esperado as $texto) {
            $this->assertStringContainsString($texto, $body, "Missing «{$texto}» on {$uri}");
        }
    }

    /** @return array<string, array{string, string, int}> */
    public static function errores(): array
    {
        return [
            'persona inexistente' => [self::GENEALOGIA, '/6128473199/', 404],
            'accion inexistente' => [self::GENEALOGIA, '/6128473105/9/', 404],
            'lugar inexistente' => [self::GENEALOGIA, '/zz/', 404],
            'listado tipo invalido' => [self::GENEALOGIA, '/b/99/', 400],
            'producto inexistente' => [self::POS, '/99999999/', 404],
        ];
    }

    #[DataProvider('errores')]
    public function testErrorStatus(string $host, string $uri, int $status): void
    {
        [$codigo] = $this->get($host, $uri);

        $this->assertSame($status, $codigo);
    }

    /**
     * The three lists of registros (a suceso's, an organización's and "Mis aportes") share one partial: with rows
     * they link each registro, and without any each page says its own thing.
     */
    public function testTheListsOfRegistrosShareOnePartialAndEachSaysItsOwnEmptyMessage(): void
    {
        // Como propietario: un visitante no ve los registros que documentan a personas vivas o privadas.
        $paginas = [
            'suceso' => ['/412000006/', 'Ningún registro documenta este suceso todavía.'],
            'organizacion' => ['/10232/2/', 'No custodia registros cargados.'],
            'aportes' => ['/0/2/', 'No has aportado registros.'],
        ];
        $sinRegistros = self::$dir . '/sin-registros.sqlite';
        copy(self::$dir . '/genealogy.sqlite', $sinRegistros);
        $pdo = new \PDO('sqlite:' . $sinRegistros);
        $pdo->exec('DELETE FROM registro_sucesos; DELETE FROM registros;');

        foreach ($paginas as $nombre => [$uri, $vacio]) {
            $pedir = fn(array $entorno) => $this->get(
                self::GENEALOGIA,
                $uri,
                tokenConfigurado: self::TOKEN,
                autorizacion: self::basic(self::TOKEN),
                entorno: $entorno
            )[1];

            $con = $pedir([]);
            $this->assertStringContainsString('<ul class="lista">', $con, $nombre);
            $this->assertStringContainsString('<span class="meta">', $con, $nombre);
            $this->assertStringNotContainsString($vacio, $con, "{$nombre}: con registros no dice que no hay");

            $sin = $pedir(['DB_DSN_GENEALOGY' => 'sqlite:' . $sinRegistros]);
            $this->assertStringContainsString('<p class="vacio">' . htmlspecialchars($vacio) . '</p>', $sin, $nombre);
        }
    }
}
