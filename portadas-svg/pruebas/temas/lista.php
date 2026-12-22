<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;

/** Pruebas de la lista CSV de libros: lectura, separadores y archivos que no sirven. */

return [
    'La lista de ejemplo se lee y cada fila sale con su ficha' => function (): void {
        $libros = Lista::leer(Rutas::ejemplos(dirname(__DIR__, 2)) . '/lista.csv');
        igual(
            ['marco-aurelio-meditaciones', 'lao-tse-tao-te-king', 'anonimo-cantar-de-mio-cid', 'anonimo-las-mil-y-una-noches', 'gustavo-adolfo-becquer-rimas-y-leyendas'],
            array_map(static fn (Libro $libro): string => $libro->id, $libros),
        );
        igual('romana', $libros[0]->tradicion);
        igual('filosofia', $libros[0]->categoria);
        igual('cuentos', $libros[3]->categoria); // escrita por su nombre, con mayúsculas y espacios
        igual('arabe', $libros[3]->tradicion); // escrita con tilde
        igual('Lo que no conviene a la colmena, no conviene a la abeja.', $libros[0]->textos->cita);
        contiene($libros[1]->textos->contratapa, 'tradición china', 'falta la tradición');
        noContiene($libros[1]->textos->contratapa, '«»', 'cita vacía');
    },

    'La lista acepta ; o tabulador, BOM, encabezados con tilde y celdas con saltos de línea' => function (): void {
        conCarpeta(function (string $dir): void {
            $contenido = "\xEF\xBB\xBF" . "Título;Autor;Páginas;Época;Colección;Contratapa;Fondo\r\n"
                . "\"Uno; y dos\";Ana;100;;;\"Primer párrafo.\r\n\r\nSegundo.\";#112233\r\n"
                . "\r\n"
                . ";;;;;;\r\n"
                . "Dos;Beto;50;;;;\r\n";
            escribirArchivo("$dir/lista.csv", $contenido);
            $libros = Lista::leer("$dir/lista.csv");
            igual(['ana-uno-y-dos', 'beto-dos'], array_map(static fn (Libro $libro): string => $libro->id, $libros));
            igual('Uno; y dos', $libros[0]->textos->titulo);
            igual("Primer párrafo.\n\nSegundo.", $libros[0]->textos->contratapa);
            igual('#112233', $libros[0]->colores['fondo']);
            aproximado(5.0, $libros[0]->formato->lomo); // 100 páginas: 50 hojas de 0,1 mm
            aproximado(2.5, $libros[1]->formato->lomo); // 50 páginas: 25 hojas
            escribirArchivo("$dir/tab.csv", "titulo\tautor\tpaginas\nUno\tAna\t10\n");
            igual('Uno', Lista::leer("$dir/tab.csv")[0]->textos->titulo);
        });
    },

    'La lista rechaza un archivo que no sirve' => function (): void {
        conCarpeta(function (string $dir): void {
            $caso = static function (string $contenido, string $esperado) use ($dir): void {
                escribirArchivo("$dir/lista.csv", $contenido);
                try {
                    Lista::leer("$dir/lista.csv");
                    throw new RuntimeException("no lanzó con «{$contenido}»");
                } catch (InvalidArgumentException $error) {
                    contiene($error->getMessage(), $esperado, "esperado «{$esperado}» en: " . $error->getMessage());
                }
            };
            $caso("titulo,autor,tradicioon\nA,B,griega\n", 'columnas que no conozco: «tradicioon»');
            $caso("titulo,titulo,autor\nA,B,C\n", "la columna 'titulo' está repetida");
            $caso("titulo,paginas\nA,10\n", "falta la columna 'autor'");
            $caso("titulo,autor,paginas\n", 'no tiene ningún libro');
            $caso('', "falta la columna 'titulo'");
            $caso("titulo,autor\nCaf\xE9,B\n", 'no está en UTF-8');
            lanza(InvalidArgumentException::class, fn () => Lista::leer("$dir/no-existe.csv"));
        });
    },
];
