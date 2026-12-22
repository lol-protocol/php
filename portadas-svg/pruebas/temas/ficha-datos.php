<?php

declare(strict_types=1);

use PortadasSvg\Libro\Catalogo;
use PortadasSvg\Salida\Generador;

/** Pruebas de lo que manda sobre la ficha: texto propio, clasificaciones inexistentes, traductor y categorías copiadas. */

return [
    'Un texto escrito a mano manda sobre la ficha' => function (): void {
        $libro = libroDeEjemplo(['tradicion' => 'china', 'contratapa' => 'Mi sinopsis.', 'solapa_portada' => 'Mi solapa.']);
        igual('Mi sinopsis.', $libro->textos->contratapa);
        igual('Mi solapa.', $libro->textos->solapaPortada);
        contiene($libro->textos->solapaContratapa, 'Tradición china.', 'lo que no se escribió sí se arma');
        // Aunque sea vacío: quien escribe "contratapa": "" no quiere texto.
        igual('', libroDeEjemplo(['tradicion' => 'china', 'contratapa' => ''])->textos->contratapa);
    },

    'Una tradición o una categoría que no existe se rechaza nombrando el campo' => function (): void {
        foreach (['tradicion', 'categoria'] as $campo) {
            try {
                libroDeEjemplo([$campo => 'inventada']);
                throw new RuntimeException('no lanzó');
            } catch (InvalidArgumentException $error) {
                verdadero(str_contains($error->getMessage(), "'$campo'") && str_contains($error->getMessage(), 'prueba') && str_contains($error->getMessage(), '«inventada»'), $error->getMessage());
            }
        }
        rechazaLibro(['tradicion' => 5]);
    },

    'Un libro con traductor avisa de los derechos de la traducción' => function (): void {
        igual([], Generador::avisos(libroDeEjemplo()));
        $avisos = Generador::avisos(libroDeEjemplo(['traductor' => 'Patricio de Azcárate']));
        igual(1, count($avisos));
        verdadero(str_contains($avisos[0], 'Patricio de Azcárate') && str_contains($avisos[0], 'dominio público'), $avisos[0]);
    },

    'Las categorías copiadas siguen siendo las de Marcalibros' => function (): void {
        // Si esa carpeta cambia sus categorías, este archivo hay que actualizarlo a mano (ver README).
        $ruta = __DIR__ . '/../../../marcalibros-plataforma-pos-brand-identity/catalog/manifest.json';
        if (!is_file($ruta)) {
            return; // el proyecto se usa suelto, sin el resto del repositorio
        }
        $manifiesto = json_decode(leer($ruta), true);
        $categorias = is_array($manifiesto) ? ($manifiesto['categorias'] ?? null) : null;
        if (!is_array($categorias)) {
            throw new RuntimeException('el manifiesto de Marcalibros no tiene categorías');
        }
        $origen = [];
        foreach ($categorias as $categoria) {
            $origen[] = is_array($categoria) ? [$categoria['slug'] ?? null, $categoria['nombre'] ?? null, $categoria['familia'] ?? null] : null;
        }
        $copia = array_map(static fn (array $categoria): array => [$categoria['slug'], $categoria['nombre'], $categoria['familia']], Catalogo::categorias());
        igual($origen, $copia);
    },
];
