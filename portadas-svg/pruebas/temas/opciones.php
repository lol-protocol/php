<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Cli\Opciones;
use PortadasSvg\Cli\UsoIncorrecto;
use PortadasSvg\Salida\Generador;

/** Pruebas de la lectura de las opciones del CLI y de los ayudantes de archivos y números. Las funciones auxiliares están en ../ayudas/. */


/**
 * El mensaje con que Opciones rechaza estos argumentos, o '' si los acepta.
 *
 * @param list<string> $argumentos
 */
function mensajeDeUso(array $argumentos): string
{
    try {
        Opciones::desdeArgumentos($argumentos, '/raiz');
    } catch (UsoIncorrecto $error) {
        return $error->getMessage();
    }

    return '';
}

return [
    'Opciones lee libros, listas, banderas y valores, con la salida por defecto' => function (): void {
        $o = Opciones::desdeArgumentos(['uno.json', '--lista=a.csv', '--lista=b.csv', '--trazos', '--incremental', '--json', 'dos.json', '--salida=fuera'], '/raiz');
        igual(['uno.json', 'dos.json'], $o->rutas);
        igual(['a.csv', 'b.csv'], $o->listas);
        igual('fuera', $o->carpeta);
        verdadero($o->trazos && $o->incremental && $o->json && !$o->indice && !$o->manifiesto && !$o->omitirErrores && !$o->comprobar && !$o->ayuda, 'las banderas pedidas, y solo ellas');
        igual('/raiz/salida', Opciones::desdeArgumentos(['x.json'], '/raiz')->carpeta);
        igual(null, Opciones::desdeArgumentos(['x.json'], '/raiz')->extra);
        verdadero(Opciones::desdeArgumentos(['--comprobar'], '/raiz')->comprobar, '--comprobar sin libros vale');
    },

    'La ayuda manda sobre el resto y no pide libros' => function (): void {
        verdadero(Opciones::desdeArgumentos(['--help'], '/raiz')->ayuda, '--help');
        verdadero(Opciones::desdeArgumentos(['-h', '--rara'], '/raiz')->ayuda, 'lo que va después no se mira');
    },

    'Opciones dice qué está mal: sin libros, desconocida, sin valor, combinaciones y carpetas que no existen' => function (): void {
        verdadero(str_contains(mensajeDeUso([]), 'Falta el archivo JSON'), 'sin libros');
        verdadero(str_contains(mensajeDeUso(['--rara', 'x.json']), 'Opción desconocida: --rara'), 'desconocida');
        verdadero(str_contains(mensajeDeUso(['--salida']), '--salida necesita su valor pegado con «=»'), 'sin el «=»');
        verdadero(str_contains(mensajeDeUso(['--lista=']), '--lista necesita un archivo'), 'valor vacío');
        verdadero(str_contains(mensajeDeUso(['--salida=', 'x.json']), '--salida necesita una carpeta'), 'salida vacía');
        verdadero(str_contains(mensajeDeUso(['--comprobar', 'x.json']), '--comprobar no admite archivos'), 'comprobar con libros');
        verdadero(str_contains(mensajeDeUso(['--comprobar', '--interruptores=../i']), '--comprobar no admite --interruptores'), 'comprobar con interruptores');
        verdadero(str_contains(mensajeDeUso(['--extra=/no/existe', 'x.json']), 'que exista'), 'extra que no existe');
        lanza(InvalidArgumentException::class, static fn () => Opciones::desdeArgumentos([], '/raiz'));
    },

    'Numeros::mm y Numeros::sinCeros quitan los ceros sobrantes' => function (): void {
        igual('461,6', Numeros::mm(461.6));
        igual('135', Numeros::mm(135.0));
        igual('0', Numeros::mm(0.0));
        igual('4.8', Numeros::sinCeros(4.8, 3));
        igual('100', Numeros::sinCeros(100.0, 3));
        igual('0.333333', Numeros::sinCeros(1 / 3, 6));
    },

    'Archivos crea carpetas, escribe, lee y borra, y dice en español lo que falla' => function (): void {
        conCarpeta(static function (string $dir): void {
            Archivos::crearCarpeta("$dir/a/b");
            Archivos::guardar("$dir/a/b/x.txt", 'hola');
            igual('hola', Archivos::leerONulo("$dir/a/b/x.txt"));
            igual(null, Archivos::leerONulo("$dir/a/b/no-existe.txt"));
            Archivos::borrar("$dir/a/b/x.txt");
            verdadero(!is_file("$dir/a/b/x.txt"), 'borrado');
            Archivos::borrar("$dir/a/b/x.txt"); // borrar lo que no existe no es un error
            file_put_contents("$dir/archivo", 'x');
            lanza(RuntimeException::class, static fn () => Archivos::crearCarpeta("$dir/archivo/dentro"));
            lanza(RuntimeException::class, static fn () => Archivos::guardar("$dir/no-existe/x.txt", 'x'));
        });
    },

    'Generador no crea la carpeta ni toca la que hay si algo falla al dibujar' => function (): void {
        conCarpeta(static function (string $dir): void {
            $imagen = "$dir/foto.svg";
            file_put_contents($imagen, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
            $libro = libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $imagen]);
            $archivos = Generador::escribir($libro, "$dir/escrito");
            verdadero(in_array(Generador::RESUMEN, $archivos, true) && is_file("$dir/escrito/" . Generador::RESUMEN), 'el resumen va con las piezas');
            $antes = (string) file_get_contents("$dir/escrito/portada.svg");

            // Con la imagen borrada, el libro ya no se puede dibujar: la carpeta nueva no aparece y la vieja no cambia.
            unlink($imagen);
            lanza(RuntimeException::class, static fn () => Generador::escribir($libro, "$dir/nuevo"));
            verdadero(!is_dir("$dir/nuevo"), 'no se creó la carpeta');
            lanza(RuntimeException::class, static fn () => Generador::escribir($libro, "$dir/escrito"));
            igual($antes, (string) file_get_contents("$dir/escrito/portada.svg"));
        });
    },

    'Libro rechaza un formato que no es objeto ni nombre, y todo error dice de qué libro habla' => function (): void {
        foreach ([[1, 2], 5, true] as $malo) {
            lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['formato' => $malo]));
        }
        foreach ([['titulo' => ['a']], ['paginas' => 'x'], ['sangrado_mm' => -1], ['formato' => 'gigante'], ['idioma' => 'Español'], ['colores' => ['fondo' => 'rojo']]] as $cambios) {
            try {
                libroDeEjemplo($cambios);
                verdadero(false, 'debía fallar: ' . json_encode($cambios));
            } catch (InvalidArgumentException $error) {
                verdadero(str_starts_with($error->getMessage(), 'prueba: '), 'el error no empieza por el id del libro: ' . $error->getMessage());
            }
        }
        // Un objeto vacío de formato sigue valiendo: son las medidas por defecto.
        aproximado(135.0, libroDeEjemplo(['formato' => []])->formato->ancho);
    },

    'Un SVG no se incrusta si carga algo de fuera o trae scripts, de cualquier forma' => function (): void {
        conCarpeta(static function (string $dir): void {
            $svg = static fn (string $dentro): string => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10">' . $dentro . '</svg>';
            $malos = [
                'script' => '<script>alert(1)</script>',
                'manejador' => '<rect width="1" height="1" onload="alert(1)"/>',
                'enlace' => '<image xlink:href="http://example.com/x.png"/>',
                'url en el estilo' => '<rect width="1" height="1" style="fill:url(http://example.com/x.svg#a)"/>',
                'import' => '<style>@import "http://example.com/x.css";</style>',
                'entidad' => '<!ENTITY x SYSTEM "file:///etc/passwd">',
                'javascript' => '<a xlink:href="javascript:alert(1)"><rect width="1" height="1"/></a>',
            ];
            foreach ($malos as $nombre => $dentro) {
                file_put_contents("$dir/$nombre.svg", $svg($dentro));
                lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['imagen' => "$dir/$nombre.svg"]));
            }
            // Lo que no carga nada de fuera sí vale: referencias internas y datos incrustados.
            file_put_contents("$dir/bien.svg", $svg('<defs><linearGradient id="g"><stop offset="0"/></linearGradient></defs><rect width="10" height="10" fill="url(#g)"/><use xlink:href="#g"/>'));
            verdadero(libroDeEjemplo(['imagen' => "$dir/bien.svg"])->imagen !== null, 'un SVG con referencias internas vale');
        });
    },

    'Numeros lee decimales con punto o coma y rechaza todo lo demás' => function (): void {
        igual(5.6, Numeros::decimal('5,6'));
        igual(5.6, Numeros::decimal('5.6'));
        igual(0.0, Numeros::decimal('0'));
        igual(null, Numeros::decimal('-5')); // sin signo, salvo que se pida
        igual(-45.5, Numeros::decimal('-45,5', true));
        foreach (['', 'abc', '1.000,5', '1e3', ' 5', '5 ', '5,', ',5', '--5'] as $malo) {
            igual(null, Numeros::decimal($malo, true));
        }
    },

    'Numeros::redondear redondea la mitad hacia afuera con las 15 cifras de siempre, en cualquier versión de PHP' => function (): void {
        // Estos son los casos en que round() y number_format() de PHP 8.4 dan otra cosa que los de 8.3.
        aproximado(1.001, Numeros::redondear(1.0005, 3));
        aproximado(5.06, Numeros::redondear(5.055, 2));
        aproximado(-5.06, Numeros::redondear(-5.055, 2));
        aproximado(2.0, Numeros::redondear(1.5, 0));
        aproximado(0.0, Numeros::redondear(-0.0001, 3));
        igual('1.001', Numeros::sinCeros(1.0005, 3));
        igual('5,06', Numeros::sinCeros(5.055, 2, ','));
        igual('0', Numeros::sinCeros(-0.0001, 3));
        igual('135', Numeros::sinCeros(135.0, 3));
    },
];
