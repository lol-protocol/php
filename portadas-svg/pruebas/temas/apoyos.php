<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Apoyo\Nombres;
use PortadasSvg\Libro\Catalogo;
use PortadasSvg\Libro\Frases;
use PortadasSvg\Libro\Isbn;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Texto\MedidorFijo;
use PortadasSvg\Texto\Texto;

/** Pruebas de los apoyos de texto: espacio de no ruptura, frases por idioma, nombres, ISBN y mayúsculas. */

return [
    'Un espacio de no ruptura une lo que tiene a los lados' => function (): void {
        $medida = new MedidorFijo(1.0);
        // Con un espacio normal, «siglo II» se parte; con uno de no ruptura, no.
        igual(['Obra del siglo', 'II a. C. y más'], Texto::envolver('Obra del siglo II a. C. y más', 14.0, 1.0, $medida));
        igual(['Obra del', "siglo\u{00A0}II a. C.", 'y más'], Texto::envolver("Obra del siglo\u{00A0}II a. C. y más", 14.0, 1.0, $medida));
    },

    'Frases escribe la ficha en el idioma del libro y vuelve al español si no lo tiene' => function (): void {
        $datos = ['titulo' => 'Meditations', 'autor' => 'Marcus Aurelius', 'paginas' => 200, 'tradicion' => 'romana', 'categoria' => 'filosofia', 'traductor' => 'T'];
        $ficha = static fn (string $idioma): string => str_replace("\u{00A0}", ' ', Libro::desdeArray('x', ['idioma' => $idioma] + $datos)->textos->contratapa);
        contiene($ficha('en'), 'is a work by Marcus Aurelius, in the Roman tradition.', $ficha('en'));
        verdadero(str_contains($ficha('en'), 'Text type: Philosophy and essay.') && str_contains($ficha('en'), 'Translated by T. 200 pages.'), $ficha('en'));
        verdadero(str_contains($ficha('pt-BR'), 'é uma obra de') && str_contains($ficha('fr'), 'est une œuvre de'), 'pt o fr');
        igual($ficha('es'), $ficha('nl')); // sin frases en neerlandés: español
        igual(['es', 'en', 'pt', 'fr', 'de', 'it', 'ca'], Frases::idiomas());
        verdadero(str_contains($ficha('de'), 'ist ein Werk von Marcus Aurelius, Tradition: römisch.') && str_contains($ficha('de'), 'Übersetzung von T. 200 Seiten.'), $ficha('de'));
        verdadero(str_contains($ficha('it'), 'è un\'opera di Marcus Aurelius, di tradizione romana.') && str_contains($ficha('it'), 'Tipo di testo: Filosofia e saggio.'), $ficha('it'));
        verdadero(str_contains($ficha('ca'), 'és una obra de Marcus Aurelius, de tradició romana.') && str_contains($ficha('ca'), 'Tipus de text: Filosofia i assaig.'), $ficha('ca'));
        // Cada idioma traduce las 16 tradiciones y las 27 categorías.
        foreach (Frases::idiomas() as $idioma) {
            foreach (Catalogo::tradiciones() as $tradicion) {
                verdadero(Frases::nombre($idioma, 'tradiciones', $tradicion['slug'], '') !== '' || $idioma === 'es', "$idioma no traduce la tradición {$tradicion['slug']}");
            }
            foreach (Catalogo::categorias() as $categoria) {
                verdadero(Frases::nombre($idioma, 'categorias', $categoria['slug'], '') !== '' || $idioma === 'es', "$idioma no traduce la categoría {$categoria['slug']}");
            }
        }
        // «Traducción de…» de la portada también sale en su idioma.
        contiene(svgDeEjemplo(['idioma' => 'en', 'traductor' => 'Ana']), 'Translated by Ana', 'la portada no dice «Translated by»');
    },

    'Nombres convierte el griego y el cirílico en letras latinas para los nombres de carpeta' => function (): void {
        igual('omega-athinai-voina-i-mir', Nombres::slug('Ωmega Ἀθῆναι Война и мир'));
        igual('platon-apologia-sokratous', Nombres::slug('Πλάτων Ἀπολογία Σωκράτους'));
        igual('', Nombres::slug('道德經'));
    },

    'Nombres::esSlug acepta minúsculas, cifras y guiones sueltos, y rechaza lo demás' => function (): void {
        foreach (['quijote', 'don-quijote-1605', 'a'] as $bueno) {
            verdadero(Nombres::esSlug($bueno), "$bueno debería ser un slug");
        }
        foreach (['', 'Quijote', '-quijote', 'quijote-', 'don--quijote', 'año', 'don quijote'] as $malo) {
            verdadero(!Nombres::esSlug($malo), "«{$malo}» no debería ser un slug");
        }
    },

    'Isbn comprueba el dígito de control' => function (): void {
        foreach (['978-84-376-0494-7', '9788437604947', 'ISBN 978-84-376-0494-7', '0-306-40615-2', '080442957X'] as $bueno) {
            verdadero(Isbn::valido($bueno), "$bueno debería ser válido");
        }
        foreach (['978-84-376-0494-8', '123', '', '0-306-40615-3', '9788437604947X', 'abcdefghijklm'] as $malo) {
            verdadero(!Isbn::valido($malo), "$malo no debería ser válido");
        }
    },

    'Mayusculas respeta el turco' => function (): void {
        igual('ISTANBUL', Mayusculas::de('istanbul'));
        igual('İSTANBUL', Mayusculas::de('istanbul', 'tr'));
        igual('İSTANBUL', Mayusculas::de('istanbul', 'tr-TR'));
        igual('DIYARBAKIR', Mayusculas::de('diyarbakır', 'es'));
    },
];
