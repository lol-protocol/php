<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;

/** Pruebas de la lista CSV: encabezados, filas, errores, ids y columnas. Las funciones auxiliares están en ../ayudas/. */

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
        verdadero(str_contains($libros[1]->textos->contratapa, 'tradición china'), 'falta la tradición');
        verdadero(!str_contains($libros[1]->textos->contratapa, '«»'), 'cita vacía');
    },

    'La lista acepta ; o tabulador, BOM, encabezados con tilde y celdas con saltos de línea' => function (): void {
        conCarpeta(function (string $dir): void {
            $contenido = "\xEF\xBB\xBF" . "Título;Autor;Páginas;Época;Colección;Contratapa;Fondo\r\n"
                . "\"Uno; y dos\";Ana;100;;;\"Primer párrafo.\r\n\r\nSegundo.\";#112233\r\n"
                . "\r\n"
                . ";;;;;;\r\n"
                . "Dos;Beto;50;;;;\r\n";
            file_put_contents("$dir/lista.csv", $contenido);
            $libros = Lista::leer("$dir/lista.csv");
            igual(['ana-uno-y-dos', 'beto-dos'], array_map(static fn (Libro $libro): string => $libro->id, $libros));
            igual('Uno; y dos', $libros[0]->textos->titulo);
            igual("Primer párrafo.\n\nSegundo.", $libros[0]->textos->contratapa);
            igual('#112233', $libros[0]->colores['fondo']);
            aproximado(5.0, $libros[0]->formato->lomo); // 100 páginas: 50 hojas de 0,1 mm
            aproximado(2.5, $libros[1]->formato->lomo); // 50 páginas: 25 hojas
            file_put_contents("$dir/tab.csv", "titulo\tautor\tpaginas\nUno\tAna\t10\n");
            igual('Uno', Lista::leer("$dir/tab.csv")[0]->textos->titulo);
        });
    },

    'La lista da todos los errores juntos, con el número de fila' => function (): void {
        conCarpeta(function (string $dir): void {
            file_put_contents("$dir/lista.csv", implode("\n", [
                'titulo,autor,paginas,tradicion,categoria,id',
                'Bien,Ana,100,griega,poesia,',            // fila 2: bien
                'Sin autor,,100,,,',                      // fila 3
                'Mala tradición,Ana,100,marciana,,',      // fila 4
                'Páginas raras,Ana,cien,,,',              // fila 5
                'Mala categoría,Ana,100,,fantasia,',      // fila 6
                'Id con mayúscula,Ana,100,,,Mi Libro',    // fila 7
                'Bien,Ana,100,,,',                        // fila 8: mismo nombre que la fila 2
                'Demasiadas,Ana,100,,,,sobra',            // fila 9
            ]) . "\n");
            try {
                Lista::leer("$dir/lista.csv");
                throw new RuntimeException('no lanzó');
            } catch (InvalidArgumentException $error) {
                $mensaje = $error->getMessage();
                verdadero(str_contains($mensaje, '7 filas con errores'), $mensaje);
                foreach ([
                    "fila 3 («Sin autor»): 'titulo' y 'autor' son obligatorios",
                    "fila 4 («Mala tradición»): 'tradicion': la tradición «marciana» no existe",
                    "fila 5 («Páginas raras»): 'paginas' debe ser un número entero, no «cien»",
                    "fila 6 («Mala categoría»): 'categoria': la categoría «fantasia» no existe",
                    "fila 7 («Id con mayúscula»): 'id' debe llevar solo letras minúsculas",
                    "fila 8 («Bien»): el id 'ana-bien' ya lo usa la fila 2",
                    "fila 9 («Demasiadas»): tiene más celdas que columnas",
                ] as $esperado) {
                    verdadero(str_contains($mensaje, $esperado), "falta «{$esperado}» en:\n$mensaje");
                }
                verdadero(!str_contains($mensaje, 'fila 2 ('), 'la fila buena no debe salir como error');
            }
        });
    },

    'La lista rechaza un archivo que no sirve' => function (): void {
        conCarpeta(function (string $dir): void {
            $caso = static function (string $contenido, string $esperado) use ($dir): void {
                file_put_contents("$dir/lista.csv", $contenido);
                try {
                    Lista::leer("$dir/lista.csv");
                    throw new RuntimeException("no lanzó con «{$contenido}»");
                } catch (InvalidArgumentException $error) {
                    verdadero(str_contains($error->getMessage(), $esperado), "esperado «{$esperado}» en: " . $error->getMessage());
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

    'La lista admite formato, sangrado, grosor, sentido del lomo, idioma y degradado' => function (): void {
        conCarpeta(function (string $dir): void {
            file_put_contents("$dir/lista.csv", implode("\n", [
                'titulo,autor,paginas,ancho_mm,alto_mm,sangrado_mm,grosor_hoja_mm,lomo_direccion,idioma,degradado,degradado_tipo,degradado_angulo',
                'Uno,Ana,100,"148,5",210,5,0.2,abajo-arriba,en,#112233 #445566,radial,',
                'Dos,Beto,100,,,,,,,auto,,45',
                'Tres,Cleo,100,,,,,,,,,',
            ]) . "\n");
            $libros = Lista::leer("$dir/lista.csv");
            aproximado(148.5, $libros[0]->formato->ancho);
            aproximado(210.0, $libros[0]->formato->alto);
            aproximado(5.0, $libros[0]->formato->sangrado);
            aproximado(10.0, $libros[0]->formato->lomo); // 50 hojas de 0,2 mm
            igual('abajo-arriba', $libros[0]->lomoDireccion);
            igual('en', $libros[0]->idioma);
            igual(['#112233', '#445566'], $libros[0]->degradado?->colores);
            igual('radial', $libros[0]->degradado?->tipo);
            $auto = $libros[1]->degradado;
            if ($auto === null) {
                throw new RuntimeException('la segunda fila no tiene degradado');
            }
            aproximado(45.0, $auto->angulo);
            igual(2, count($auto->colores));
            igual(null, $libros[2]->degradado);
            aproximado(135.0, $libros[2]->formato->ancho);

            foreach ([["degradado_angulo", "girado"], ["degradado_tipo", "cónico"], ["ancho_mm", "ancho"]] as [$columna, $valor]) {
                file_put_contents("$dir/mala.csv", "titulo,autor,paginas,$columna\nUno,Ana,100,$valor\n");
                lanza(InvalidArgumentException::class, fn () => Lista::leer("$dir/mala.csv"));
            }
        });
    },

    'Con --omitir-errores la lista salta las filas malas y avisa de cada una' => function (): void {
        conCarpeta(function (string $dir): void {
            file_put_contents("$dir/lista.csv", "titulo,autor,paginas,tradicion\nBuena,Ana,100,griega\nMala,Beto,100,marciana\nOtra buena,Cleo,50,\nSin autor,,50,\n");

            $avisos = [];
            $libros = Lista::leer("$dir/lista.csv", true, static function (string $aviso) use (&$avisos): void {
                $avisos[] = $aviso;
            });
            igual(['ana-buena', 'cleo-otra-buena'], array_map(static fn (Libro $libro): string => $libro->id, $libros));
            igual(2, count($avisos));
            $todos = implode("\n", $avisos);
            verdadero(str_contains($todos, 'se omite la fila 3 («Mala»)') && str_contains($todos, 'se omite la fila 5 («Sin autor»)'), $todos);
            lanza(InvalidArgumentException::class, fn () => Lista::leer("$dir/lista.csv"));

            [$codigo, $salida, $errores] = correrCli(["--lista=$dir/lista.csv", '--omitir-errores', "--salida=$dir/salida"]);
            igual(0, $codigo);
            igual(['ana-buena', 'cleo-otra-buena'], array_map('basename', glob("$dir/salida/*") ?: []));
            verdadero(substr_count($errores, 'Aviso: ') === 2, $errores);
            [$codigo] = correrCli(["--lista=$dir/lista.csv", "--salida=$dir/otra"]);
            igual(3, $codigo);
            verdadero(!is_dir("$dir/otra"), 'escribió algo sin --omitir-errores');
        });
    },

    'Los títulos sin letras latinas no chocan de id, y una fila rota no se queda con el suyo' => function (): void {
        conCarpeta(function (string $dir): void {
            file_put_contents("$dir/lista.csv", "titulo,autor,paginas\n道德經,Lao Tsé,96\n莊子,Lao Tsé,120\n論語,Anónimo,80\n");
            $libros = Lista::leer("$dir/lista.csv", true);
            igual(3, count($libros));
            $ids = array_map(static fn (Libro $libro): string => $libro->id, $libros);
            igual(3, count(array_unique($ids)));
            verdadero(preg_match('/^lao-tse-[0-9a-f]{6}$/', $ids[0]) === 1, $ids[0]);
            verdadero(preg_match('/^anonimo-[0-9a-f]{6}$/', $ids[2]) === 1, $ids[2]);
            // El nombre sale del texto, no de la posición: cambiar el orden no lo cambia.
            file_put_contents("$dir/otra.csv", "titulo,autor,paginas\n莊子,Lao Tsé,120\n道德經,Lao Tsé,96\n");
            $otra = Lista::leer("$dir/otra.csv");
            igual($ids[1], $otra[0]->id);

            // Una fila con un error no reserva su nombre: la buena que viene después no es «duplicada» de ella.
            file_put_contents("$dir/rota.csv", "titulo,autor,paginas,tradicion,id\nMala,Ana,100,marciana,libro\nBuena,Beto,100,,libro\n");
            $avisos = [];
            $buenos = Lista::leer("$dir/rota.csv", true, static function (string $aviso) use (&$avisos): void {
                $avisos[] = $aviso;
            });
            igual(['libro'], array_map(static fn (Libro $libro): string => $libro->id, $buenos));
            igual('Buena', $buenos[0]->textos->titulo);
            igual(1, count($avisos));
        });
    },
];
