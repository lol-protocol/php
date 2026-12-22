<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Ean13;
use PortadasSvg\Dibujo\FranjasDeBarras;

/** Pruebas del código de barras EAN-13 del ISBN. */

return [
    'El ISBN se pasa a EAN-13, con su dígito de control, y uno que no vale da null' => function (): void {
        igual('9780306406157', Ean13::desdeIsbn('978-0-306-40615-7'));
        igual('9780306406157', Ean13::desdeIsbn('ISBN 0-306-40615-2'));
        igual('9780306406157', Ean13::desdeIsbn('0306406152'));
        igual(null, Ean13::desdeIsbn('978-0-306-40615-8'));
        igual(null, Ean13::desdeIsbn(''));
        igual('7', Ean13::control('978030640615'));
        igual('1', Ean13::control('400638133393'));
    },

    'Los módulos del EAN-13 tienen las guardas y se leen de vuelta' => function (): void {
        foreach (['9780306406157', '4006381333931', '0012345678905', '9789992158104'] as $ean) {
            $modulos = Ean13::modulos($ean);
            igual(Ean13::MODULOS, strlen($modulos));
            igual('101', substr($modulos, 0, 3));
            igual('01010', substr($modulos, 45, 5));
            igual('101', substr($modulos, 92, 3));
            igual($ean, decodificarEan($modulos));
        }
        lanza(InvalidArgumentException::class, static fn () => Ean13::modulos('9780306406158'));
        lanza(InvalidArgumentException::class, static fn () => Ean13::modulos('97803064061'));
    },

    'Las franjas cubren exactamente los módulos negros, y las guardas se reconocen' => function (): void {
        $modulos = Ean13::modulos('9780306406157');
        $negros = 0;
        foreach (FranjasDeBarras::franjas($modulos) as [$desde, $cuantos]) {
            igual(str_repeat('1', $cuantos), substr($modulos, $desde, $cuantos));
            $negros += $cuantos;
        }
        igual(substr_count($modulos, '1'), $negros);
        verdadero(FranjasDeBarras::esGuarda(0) && FranjasDeBarras::esGuarda(46) && FranjasDeBarras::esGuarda(94) && !FranjasDeBarras::esGuarda(10), 'guardas');
    },

    'La contratapa dibuja el código de barras con un ISBN válido y deja el hueco en blanco si no' => function (): void {
        $bien = svgDeEjemplo(['isbn' => '978-0-306-40615-7'], 'contratapa');
        contiene($bien, 'fill="#000000"', 'las barras van en negro');
        verdadero(str_contains($bien, '780306') && str_contains($bien, '406157'), 'los dígitos van bajo las barras');
        foreach (['malo' => ['isbn' => '978-0-306-40615-8'], 'sin' => []] as $caso => $cambios) {
            noContiene(svgDeEjemplo($cambios, 'contratapa'), 'fill="#000000"', "$caso: el hueco queda en blanco");
        }
    },
];
