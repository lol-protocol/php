<?php

declare(strict_types=1);

/** Pruebas de la lectura de las opciones del CLI y de los ayudantes de archivos y números. Las funciones auxiliares están en ../ayudas.php. */

use PortadasSvg\Archivos;
use PortadasSvg\Generador;
use PortadasSvg\Numeros;
use PortadasSvg\Opciones;
use PortadasSvg\UsoIncorrecto;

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
        /** @param list<string> $argumentos */
        $mensaje = static function (array $argumentos): string {
            try {
                Opciones::desdeArgumentos($argumentos, '/raiz');
            } catch (UsoIncorrecto $error) {
                return $error->getMessage();
            }

            return '';
        };
        verdadero(str_contains($mensaje([]), 'Falta el archivo JSON'), 'sin libros');
        verdadero(str_contains($mensaje(['--rara', 'x.json']), 'Opción desconocida: --rara'), 'desconocida');
        verdadero(str_contains($mensaje(['--salida']), '--salida necesita su valor pegado con «=»'), 'sin el «=»');
        verdadero(str_contains($mensaje(['--lista=']), '--lista necesita un archivo'), 'valor vacío');
        verdadero(str_contains($mensaje(['--salida=', 'x.json']), '--salida necesita una carpeta'), 'salida vacía');
        verdadero(str_contains($mensaje(['--comprobar', 'x.json']), '--comprobar no admite archivos'), 'comprobar con libros');
        verdadero(str_contains($mensaje(['--comprobar', '--interruptores=../i']), '--comprobar no admite --interruptores'), 'comprobar con interruptores');
        verdadero(str_contains($mensaje(['--extra=/no/existe', 'x.json']), 'que exista'), 'extra que no existe');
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
];
