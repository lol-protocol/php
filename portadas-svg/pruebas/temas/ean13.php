<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Complemento;
use PortadasSvg\Dibujo\Ean13;
use PortadasSvg\Libro\Issn;
use PortadasSvg\Salida\Avisos;
use PortadasSvg\Salida\Generador;

/** Pruebas del código de barras EAN-13 del ISBN. Las funciones auxiliares están en ../ayudas/. */


/** Lee los dígitos de unos módulos con las tablas inversas (L, G y R), para comprobar la codificación sin repetirla. */
function decodificarEan(string $modulos): string
{
    $l = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
    $g = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
    $r = array_map(static fn (string $codigo): string => strtr($codigo, '01', '10'), $l);
    $paridades = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];
    $digitos = '';
    $paridad = '';
    for ($i = 0; $i < 6; $i++) {
        $siete = substr($modulos, 3 + 7 * $i, 7);
        if (($d = array_search($siete, $l, true)) !== false) {
            $paridad .= 'L';
        } elseif (($d = array_search($siete, $g, true)) !== false) {
            $paridad .= 'G';
        } else {
            throw new RuntimeException("módulos {$siete} no son un dígito");
        }
        $digitos .= $d;
    }
    for ($i = 0; $i < 6; $i++) {
        $d = array_search(substr($modulos, 50 + 7 * $i, 7), $r, true);
        if ($d === false) {
            throw new RuntimeException('módulos de la derecha que no son un dígito');
        }
        $digitos .= $d;
    }
    $primero = array_search($paridad, $paridades, true);
    if ($primero === false) {
        throw new RuntimeException("paridad {$paridad} desconocida");
    }

    return $primero . $digitos;
}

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
        foreach (Ean13::franjas($modulos) as [$desde, $cuantos]) {
            igual(str_repeat('1', $cuantos), substr($modulos, $desde, $cuantos));
            $negros += $cuantos;
        }
        igual(substr_count($modulos, '1'), $negros);
        verdadero(Ean13::esGuarda(0) && Ean13::esGuarda(46) && Ean13::esGuarda(94) && !Ean13::esGuarda(10), 'guardas');
    },

    'La contratapa dibuja el código de barras con un ISBN válido y deja el hueco en blanco si no' => function (): void {
        conCarpeta(static function (string $dir): void {
            Generador::escribir(libroDeEjemplo(['isbn' => '978-0-306-40615-7']), "$dir/bien");
            Generador::escribir(libroDeEjemplo(['isbn' => '978-0-306-40615-8']), "$dir/malo");
            Generador::escribir(libroDeEjemplo(), "$dir/sin");
            $bien = leer("$dir/bien/contratapa.svg");
            verdadero(str_contains($bien, 'fill="#000000"'), 'las barras van en negro');
            verdadero(str_contains($bien, '780306') && str_contains($bien, '406157'), 'los dígitos van bajo las barras');
            foreach (['malo', 'sin'] as $caso) {
                verdadero(!str_contains(leer("$dir/$caso/contratapa.svg"), 'fill="#000000"'), "$caso: el hueco queda en blanco");
            }
        });
    },

    'El ISSN se valida con su dígito de control y se pasa a un EAN-13 con prefijo 977' => function (): void {
        verdadero(Issn::valido('0317-8471') && Issn::valido('ISSN 0378-5955') && Issn::valido('2434-561X'), 'ISSN válidos');
        verdadero(!Issn::valido('0317-8472') && !Issn::valido('0317847') && !Issn::valido(''), 'ISSN que no valen');
        igual('9770317847001', Ean13::desdeIssn('0317-8471'));
        igual('9772434561006', Ean13::desdeIssn('2434-561X'));
        igual('9770317847018', Ean13::desdeIssn('0317-8471', '01'));
        igual(null, Ean13::desdeIssn('0317-8472'));
        igual(null, Ean13::desdeIssn('0317-8471', '1'));
        igual('9770317847001', decodificarEan(Ean13::modulos('9770317847001')));
    },

    'El complemento EAN-5 y EAN-2 tiene sus módulos y rechaza lo que no son 2 o 5 dígitos' => function (): void {
        $cinco = Complemento::modulos('52495');
        igual(47, strlen($cinco));
        igual('1011' . '0111001' . '01' . '0010011' . '01' . '0011101' . '01' . '0001011' . '01' . '0110001', $cinco);
        $dos = Complemento::modulos('07');
        igual(20, strlen($dos));
        igual('1011' . '0100111' . '01' . '0010001', $dos, 'EAN-2 de 07: 7 mod 4 = 3, los dos en G');
        foreach (['', '1', '123', '1234', '123456', 'abcde', '5249x'] as $malo) {
            verdadero(!Complemento::valido($malo), "«{$malo}» no vale");
        }
        lanza(InvalidArgumentException::class, static fn () => Complemento::modulos('123'));
    },

    'La contratapa dibuja el ISSN con su complemento y lo ensancha; un complemento malo avisa y no se dibuja' => function (): void {
        conCarpeta(static function (string $dir): void {
            Generador::escribir(libroDeEjemplo(['issn' => '0317-8471']), "$dir/issn");
            Generador::escribir(libroDeEjemplo(['issn' => '0317-8471', 'complemento' => '52495']), "$dir/con");
            Generador::escribir(libroDeEjemplo(['isbn' => '978-0-306-40615-7', 'complemento' => '07']), "$dir/dos");
            Generador::escribir(libroDeEjemplo(['complemento' => '52495']), "$dir/solo");
            $issn = leer("$dir/issn/contratapa.svg");
            verdadero(str_contains($issn, 'ISSN 0317-8471') && str_contains($issn, "770317") && str_contains($issn, "847001"), 'ISSN: rótulo y dígitos');
            $con = leer("$dir/con/contratapa.svg");
            verdadero(str_contains($con, '>52495<'), 'los dígitos del complemento van sobre sus barras');
            verdadero(substr_count($con, 'fill="#000000"') >= 1 && strlen($con) > strlen($issn), 'el complemento agrega barras');
            verdadero(str_contains(leer("$dir/dos/contratapa.svg"), '>07<'), 'EAN-2 de un ISBN');
            verdadero(!str_contains(leer("$dir/solo/contratapa.svg"), '52495'), 'sin ISBN ni ISSN no hay barras que complementar');
        });
        $avisos = Avisos::de(libroDeEjemplo(['issn' => '0317-8472', 'complemento' => '123']));
        verdadero(count(array_filter($avisos, static fn (string $a): bool => str_contains($a, 'ISSN'))) === 1, 'aviso del ISSN');
        verdadero(count(array_filter($avisos, static fn (string $a): bool => str_contains($a, 'complemento'))) === 1, 'aviso del complemento');
    },
];
