<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Nombres;
use PortadasSvg\Libro\Catalogo;

/** Pruebas de los nombres, el catálogo y la ficha de contratapa y solapas. */

return [
    'Nombres compara sin tildes ni mayúsculas y saca nombres de carpeta' => function (): void {
        igual('filosofia y ensayo', Nombres::plegar("  Filosofía   Y\tEnsayo "));
        igual('lukasz', Nombres::plegar('Łukasz'));
        igual('e', Nombres::plegar("e\u{0301}")); // e + tilde suelta, como lo escribe Excel en Mac
        igual('gustavo-adolfo-becquer-rimas-y-leyendas', Nombres::slug('Gustavo Adolfo Bécquer — Rimas y leyendas'));
        igual('', Nombres::slug('道德經'));
        igual('', Nombres::slug(' ¿¡ '));
        // Largo máximo: se corta en un guion, no a media palabra.
        $largo = Nombres::slug(str_repeat('palabra ', 30), 20);
        igual('palabra-palabra', $largo);
        igual('abcdefghij', Nombres::slug('abcdefghijklmnop', 10));
    },

    'El catálogo encuentra una categoría o tradición por slug o por nombre' => function (): void {
        igual('filosofia', Catalogo::categoria('Filosofía y ensayo')['slug']);
        igual('filosofia', Catalogo::categoria('FILOSOFIA')['slug']);
        igual('tipo de texto', Catalogo::categoria('filosofia')['familia']);
        igual('movimiento literario', Catalogo::categoria('Realismo mágico')['familia']);
        igual('arabe', Catalogo::tradicion('Árabe')['slug']);
        igual('medieval europea', Catalogo::tradicion('medieval')['nombre']);
        igual(27, count(Catalogo::categorias()));
        igual(count(Catalogo::tradiciones()), count(array_unique(array_column(Catalogo::tradiciones(), 'slug'))));

        try {
            Catalogo::tradicion('marciana');
            throw new RuntimeException('no lanzó');
        } catch (InvalidArgumentException $error) {
            verdadero(str_contains($error->getMessage(), '«marciana»') && str_contains($error->getMessage(), 'griega, romana'), 'el error no nombra lo que falló ni da opciones: ' . $error->getMessage());
        }
    },

    'Sin época, tradición, categoría ni cita no se arma ficha' => function (): void {
        $libro = libroDeEjemplo();
        igual('', $libro->textos->contratapa);
        igual('', $libro->textos->solapaPortada);
        igual('', $libro->textos->solapaContratapa);
        igual(null, $libro->tradicion);
        igual(null, $libro->categoria);
    },

    'Con tradición y categoría, la contratapa y las solapas se arman con los datos' => function (): void {
        $libro = libroDeEjemplo([
            'titulo' => '¿Qué es la filosofía?', 'subtitulo' => 'Una introducción', 'autor' => 'Autor de prueba', 'traductor' => 'Traductora X',
            'epoca' => 'siglo II', 'tradicion' => 'Romana', 'categoria' => 'Filosofía y ensayo', 'cita' => 'Una frase.', 'paginas' => 224,
        ]);
        igual('romana', $libro->tradicion);
        igual('filosofia', $libro->categoria);
        igual('Una frase.', $libro->textos->cita); // la cita no entra en el texto de la ficha: la contratapa la compone aparte
        igual(
            "«¿Qué es la filosofía?: Una introducción» es una obra de Autor de prueba (siglo II), de la tradición romana.\n\nTipo de texto: Filosofía y ensayo.\n\nTraducción de Traductora X. 224\u{00A0}páginas.",
            $libro->textos->contratapa,
        );
        igual("Tipo de texto: Filosofía y ensayo.\n\nTraducción de Traductora X. 224\u{00A0}páginas.", $libro->textos->solapaPortada);
        igual("Autor de prueba (siglo II).\n\nTradición romana.", $libro->textos->solapaContratapa);

        // Sin nada más que la tradición, solo lo que se sabe.
        $minimo = libroDeEjemplo(['tradicion' => 'china']);
        igual('«Título de prueba» es una obra de Autor de prueba, de la tradición china.' . "\n\n112\u{00A0}páginas.", $minimo->textos->contratapa);
    },
];
