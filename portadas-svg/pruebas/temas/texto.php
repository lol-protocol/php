<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\MedidorFijo;
use PortadasSvg\Texto\TamanoDeLetra;
use PortadasSvg\Texto\Texto;

/** Pruebas de Texto: envolver, ajustar, una línea, el reparto parejo y el japonés. */

return [
    'Una línea mide lo que suman sus letras y su kerning, y ningún par de kerning lleva espacio' => function (): void {
        $medida = Anchos::de('serif', 'normal', 400);
        $texto = 'AVATAR  Tú y yo, To. ¿Átomo? — ВАТА, Γάτα y 日本';
        $suma = 0.0;
        $anterior = '';
        foreach (mb_str_split($texto) as $letra) {
            $suma += $medida->em($letra) + $medida->ajuste($anterior, $letra) / 1000;
            $anterior = $letra;
        }
        verdadero(abs($suma - $medida->em($texto)) < 1e-9, "la línea mide {$medida->em($texto)} y sus letras suman $suma");
        verdadero($medida->ajuste('A', 'V') < 0, 'AV no lleva kerning: la prueba no prueba nada');
        // MedidorConFuente suma palabra por palabra: con un par que llevara espacio, mediría de menos o de más.
        $kerning = (string) gzdecode((string) file_get_contents(Rutas::tabla('kerning.json.gz')));
        verdadero(json_validate($kerning), 'el kerning no es JSON');
        igual(0, preg_match_all('/"[^"]* [^"]*"/', $kerning));
    },

    'Texto::envolver con un máximo devuelve lo mismo si cabe, y si no, deja de partir al pasarse' => function (): void {
        $medida = new MedidorFijo(1.0);
        $texto = "uno dos tres cuatro\n\ncinco seis abcdefghijklmnop siete";
        $todas = Texto::envolver($texto, 6.0, 1.0, $medida);
        for ($maximo = 0; $maximo <= count($todas) + 1; $maximo++) {
            $lineas = Texto::envolver($texto, 6.0, 1.0, $medida, $maximo);
            if (count($todas) <= $maximo) {
                igual($todas, $lineas);
            } else {
                verdadero(count($lineas) > $maximo, "con máximo $maximo dice que cabe en " . count($lineas) . ' líneas');
            }
        }
    },

    'Texto::envolver parte por palabras y respeta los párrafos' => function (): void {
        igual(['uno', 'dos', 'tres'], Texto::envolver('uno dos tres', 5.0, 1.0, new MedidorFijo(1.0)));
        igual(['a b', '', 'c'], Texto::envolver("a b\n\nc", 20.0, 1.0, new MedidorFijo(1.0)));
        igual([], Texto::envolver('', 20.0, 1.0, new MedidorFijo(1.0)));
    },

    'Texto::envolver corta las palabras más largas que la línea' => function (): void {
        igual(['abc', 'def', 'gh'], Texto::envolver('abcdefgh', 3.0, 1.0, new MedidorFijo(1.0)));
    },

    'Texto::ajustar baja el tamaño hasta que el texto cabe' => function (): void {
        // Una línea de «hola» a 7,4 mm ocupa 7,4 × 1,35 = 9,99 mm; a 7,6 mm ocuparía 10,26 mm.
        $ajuste = Texto::ajustar('hola', 100.0, 10.0, new TamanoDeLetra(10.0, 5.0), new MedidorFijo(0.5), 1.35);
        aproximado(7.4, $ajuste->tamano);
        igual(['hola'], $ajuste->lineas);
    },

    'Texto::ajustar recorta con «…» si ni al mínimo cabe' => function (): void {
        $ajuste = Texto::ajustar('uno dos tres cuatro cinco seis', 5.0, 1.0, new TamanoDeLetra(1.0, 1.0), new MedidorFijo(1.0), 1.35);
        aproximado(1.0, $ajuste->tamano);
        igual(['uno…'], $ajuste->lineas);
    },

    'Texto::unaLinea reduce el tamaño o recorta' => function (): void {
        aproximado(4.0, Texto::unaLinea('Ana', 100.0, new TamanoDeLetra(4.0, 2.0), new MedidorFijo(0.5))->tamano);

        $largo = Texto::unaLinea(str_repeat('a', 100), 10.0, new TamanoDeLetra(4.0, 2.0), new MedidorFijo(0.5));
        aproximado(2.0, $largo->tamano);
        igual(str_repeat('a', 9) . '…', $largo->texto);
    },

    'Texto::unaLinea descuenta el espaciado entre letras' => function (): void {
        // Cuatro letras con 1 mm de espaciado en 10 mm: a tamaño 1,5 cada letra ocupa 1,5 + 1 = 2,5 mm.
        aproximado(1.5, Texto::unaLinea('ABCD', 10.0, new TamanoDeLetra(4.0, 1.0), new MedidorFijo(1.0), 1.0)->tamano);
    },

    'El título se reparte en líneas parejas sin cambiar cuántas son' => function (): void {
        // Llenando cada línea hasta el borde saldría «El arte de la» y «guerra».
        $medida = new MedidorFijo(1.0);
        igual(['El arte de la', 'guerra'], Texto::envolver('El arte de la guerra', 14.0, 1.0, $medida));
        igual(['El arte de', 'la guerra'], Texto::ajustar('El arte de la guerra', 14.0, 10.0, new TamanoDeLetra(1.0, 1.0), $medida, 1.35, true)->lineas);
        // Con una sola línea, o sin pedir el reparto, no cambia nada.
        igual(['Hola'], Texto::ajustar('Hola', 14.0, 10.0, new TamanoDeLetra(1.0, 1.0), $medida, 1.35, true)->lineas);
        igual(['El arte de la', 'guerra'], Texto::ajustar('El arte de la guerra', 14.0, 10.0, new TamanoDeLetra(1.0, 1.0), $medida, 1.35)->lineas);
    },

    'Una palabra larga sin espacios (japonés) no deja un signo de cierre solo al principio de la línea' => function (): void {
        $cabe = static fn (string $linea): bool => mb_strlen($linea) <= 5;
        $lineas = PortadasSvg\Texto\PartidorDeLineas::lineasDeParrafo('月日は百代の過客にして、行きかふ。', $cabe);
        igual('月日は百代の過客にして、行きかふ。', implode('', $lineas));
        foreach ($lineas as $linea) {
            verdadero(mb_strlen($linea) <= 5, "«{$linea}» no cabe");
            verdadero(preg_match('/^[、。]/u', $linea) !== 1, "«{$linea}» empieza con un signo de cierre");
        }
    },
];
