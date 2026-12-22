<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Complemento;
use PortadasSvg\Dibujo\Ean13;
use PortadasSvg\Libro\Issn;
use PortadasSvg\Salida\Avisos;

/** Pruebas del ISSN y del complemento EAN-5 y EAN-2 del código de barras. */

return [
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
        igual('1011' . '0100111' . '01' . '0010001', $dos); // 07: 7 mod 4 = 3, los dos en G
        foreach (['', '1', '123', '1234', '123456', 'abcde', '5249x'] as $malo) {
            verdadero(!Complemento::valido($malo), "«{$malo}» no vale");
        }
        lanza(InvalidArgumentException::class, static fn () => Complemento::modulos('123'));
    },

    'La contratapa dibuja el ISSN con su complemento y lo ensancha; un complemento malo avisa y no se dibuja' => function (): void {
        $issn = svgDeEjemplo(['issn' => '0317-8471'], 'contratapa');
        verdadero(str_contains($issn, 'ISSN 0317-8471') && str_contains($issn, '770317') && str_contains($issn, '847001'), 'ISSN: rótulo y dígitos');
        $con = svgDeEjemplo(['issn' => '0317-8471', 'complemento' => '52495'], 'contratapa');
        contiene($con, '>52495<', 'los dígitos del complemento van sobre sus barras');
        verdadero(strlen($con) > strlen($issn), 'el complemento agrega barras');
        contiene(svgDeEjemplo(['isbn' => '978-0-306-40615-7', 'complemento' => '07'], 'contratapa'), '>07<', 'EAN-2 de un ISBN');
        noContiene(svgDeEjemplo(['complemento' => '52495'], 'contratapa'), '52495', 'sin ISBN ni ISSN no hay barras que complementar');
        $avisos = Avisos::de(libroDeEjemplo(['issn' => '0317-8472', 'complemento' => '123']));
        verdadero(count(array_filter($avisos, static fn (string $a): bool => str_contains($a, 'ISSN'))) === 1, 'aviso del ISSN');
        verdadero(count(array_filter($avisos, static fn (string $a): bool => str_contains($a, 'complemento'))) === 1, 'aviso del complemento');
    },
];
