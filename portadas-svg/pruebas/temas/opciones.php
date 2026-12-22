<?php

declare(strict_types=1);

use PortadasSvg\Cli\Opciones;

/** Pruebas de la lectura de las opciones del CLI. */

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
        contiene(mensajeDeUso([]), 'Falta el archivo JSON', 'sin libros');
        contiene(mensajeDeUso(['--rara', 'x.json']), 'Opción desconocida: --rara', 'desconocida');
        contiene(mensajeDeUso(['--salida']), '--salida necesita su valor pegado con «=»', 'sin el «=»');
        contiene(mensajeDeUso(['--lista=']), '--lista necesita un archivo', 'valor vacío');
        contiene(mensajeDeUso(['--salida=', 'x.json']), '--salida necesita una carpeta', 'salida vacía');
        contiene(mensajeDeUso(['--comprobar', 'x.json']), '--comprobar no admite archivos', 'comprobar con libros');
        contiene(mensajeDeUso(['--comprobar', '--interruptores=../i']), '--comprobar no admite --interruptores', 'comprobar con interruptores');
        contiene(mensajeDeUso(['--extra=/no/existe', 'x.json']), 'que exista', 'extra que no existe');
        lanza(InvalidArgumentException::class, static fn () => Opciones::desdeArgumentos([], '/raiz'));
    },

    'Libro rechaza un formato que no es objeto ni nombre, y todo error dice de qué libro habla' => function (): void {
        foreach ([[1, 2], 5, true] as $malo) {
            rechazaLibro(['formato' => $malo]);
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
];
