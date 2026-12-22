<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Rutas\RegistroDeUrls;
use PHPUnit\Framework\Attributes\DataProvider;

/** El registro de URLs: la forma de cada ruta, ningún texto de la ruta sobrevive y solo se registran 404 y 301. */
final class RegistroDeUrlsTest extends PruebaDeRegistroDeUrls
{

    /** @return array<string, array{string, string}> */
    public static function formas(): array
    {
        return [
            'inicio' => ['/', '/'],
            'una persona' => ['/6128473105/', '/#10/'],
            'una acción' => ['/6128473105/9/', '/#10/#1/'],
            'una cuenta' => ['/0/3/', '/0/#1/'],
            'un lugar' => ['/mx/jal/gdl/1/', '/aa/aaa/aaa/#1/'],
            'una búsqueda con un nombre' => ['/b/10/maria/', '/b/#2/a4+/'],
            'una búsqueda con tilde y espacio' => ['/b/10/mar%c3%ada%20garc%c3%ada/', '/b/#2/?/'],
            'un apellido con guion' => ['/maria-garcia/', '/?/'],
            'un nombre solo' => ['/wikipedia/', '/a4+/'],
            'un archivo que se escanea' => ['/wp-login.php', '/*.php'],
            'un archivo sin guion' => ['/shell.php', '/*.php'],
            'un dotfile que se escanea' => ['/.env', '/*.env'],
            'un apellido con punto no es una extensión' => ['/juan.perez/', '/?/'],
            'iniciales con punto' => ['/p.e.', '/?'],
            'un apellido que coincide con una extensión' => ['/maria.log', '/*.log'],
            'una palabra que el sitio enruta' => ['/cart/', '/cart/'],
            'un archivo que el sitio sirve' => ['/robots.txt', '/robots.txt'],
            'la query no cuenta' => ['/6128473105/?q=maria+garcia', '/#10/'],
            'mayúsculas' => ['/MX/JAL/', '/aa/aaa/'],
            'sin la barra final' => ['/6128473105', '/#10'],
            'dobles barras' => ['//6128473105//', '/#10/'],
            'la carga de un ataque' => ['/..%2f..%2fetc%2fpasswd', '/?'],
            'demasiados segmentos' => ['/1/2/3/4/5/6/7/8/', '/#1/#1/#1/#1/#1/#1/…/'],
            'una cadena con puntos y guiones' => ['/a.b-c.d', '/?'],
        ];
    }

    #[DataProvider('formas')]
    public function testForma(string $uri, string $esperada): void
    {
        $this->assertSame($esperada, RegistroDeUrls::forma($uri, self::CONOCIDAS));
    }

    /** The point of keeping only a shape: whatever somebody typed into a URL, none of it survives. */
    public function testNingunTextoDeLaRutaSobrevive(): void
    {
        foreach (['/maria-garcia/', '/b/10/maria%20garcia/', '/juan.perez/', '/b/10/rosa elena/', '/6128473105/', '/b/8/garcia/'] as $uri) {
            $forma = RegistroDeUrls::forma($uri, ['b']);

            $this->assertDoesNotMatchRegularExpression('/maria|garcia|juan|perez|rosa|elena|6128473105/i', $forma, $uri);
        }
    }

    public function testSoloSeRegistran404Y301(): void
    {
        $registro = $this->registro();
        foreach ([200, 302, 303, 400, 403, 410, 500] as $estado) {
            $registro->registrar($estado, '/x/');
        }

        $this->assertSame([], $registro->resumen(1));
        $this->assertFalse(is_dir($this->dir), 'nothing to record, nothing created');
    }
}
