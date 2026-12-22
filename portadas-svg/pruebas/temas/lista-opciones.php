<?php

declare(strict_types=1);

use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;

/** Pruebas de las columnas de opciones de la lista CSV y de los ids de los títulos sin letras latinas. */

return [
    'La lista admite formato, sangrado, grosor, sentido del lomo, idioma y degradado' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirArchivo("$dir/lista.csv", implode("\n", [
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
                escribirArchivo("$dir/mala.csv", "titulo,autor,paginas,$columna\nUno,Ana,100,$valor\n");
                lanza(InvalidArgumentException::class, fn () => Lista::leer("$dir/mala.csv"));
            }
        });
    },

    'Los títulos sin letras latinas no chocan de id, y una fila rota no se queda con el suyo' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirArchivo("$dir/lista.csv", "titulo,autor,paginas\n道德經,Lao Tsé,96\n莊子,Lao Tsé,120\n論語,Anónimo,80\n");
            $libros = Lista::leer("$dir/lista.csv", true);
            igual(3, count($libros));
            $ids = array_map(static fn (Libro $libro): string => $libro->id, $libros);
            igual(3, count(array_unique($ids)));
            verdadero(preg_match('/^lao-tse-[0-9a-f]{6}$/', $ids[0]) === 1, $ids[0]);
            verdadero(preg_match('/^anonimo-[0-9a-f]{6}$/', $ids[2]) === 1, $ids[2]);
            // El nombre sale del texto, no de la posición: cambiar el orden no lo cambia.
            escribirArchivo("$dir/otra.csv", "titulo,autor,paginas\n莊子,Lao Tsé,120\n道德經,Lao Tsé,96\n");
            $otra = Lista::leer("$dir/otra.csv");
            igual($ids[1], $otra[0]->id);

            // Una fila con un error no reserva su nombre: la buena que viene después no es «duplicada» de ella.
            escribirArchivo("$dir/rota.csv", "titulo,autor,paginas,tradicion,id\nMala,Ana,100,marciana,libro\nBuena,Beto,100,,libro\n");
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
