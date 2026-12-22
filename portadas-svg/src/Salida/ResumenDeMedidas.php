<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Apoyo\Partes;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Libro\Libro;

/** El `medidas.txt` de un libro: las medidas de corte, sangrado y lomo, y el tamaño de cada archivo, para la imprenta. */
final class ResumenDeMedidas
{
    public static function de(Libro $libro, Disposicion $medidas, bool $textoATrazos): string
    {
        $formato = $libro->formato;
        $lineas = [
            "Libro: {$libro->textos->titulo} — {$libro->textos->autor}",
            "Plantilla: {$libro->plantilla}; idioma: {$libro->idioma}",
            ...self::clasificacion($libro),
            'Texto: ' . ($textoATrazos ? 'a trazos (sin fuentes)' : 'con las fuentes incrustadas'),
            'Corte: ' . Numeros::mm($formato->ancho) . ' × ' . Numeros::mm($formato->alto) . ' mm',
            'Sangrado: ' . Numeros::mm($formato->sangrado) . ' mm en cada borde exterior',
            'Lomo: ' . Numeros::mm($formato->lomo) . ' mm (confírmalo con la imprenta: depende del papel)',
            $formato->solapas > 0 ? 'Solapas: ' . Numeros::mm($formato->solapas) . ' mm' : 'Sin solapas',
            ...($libro->degradado === null ? [] : ['Fondo: ' . $libro->degradado->descripcion()]),
            '',
            'Tamaño de cada archivo, con sangrado (ancho × alto):',
        ];
        foreach (Piezas::de($libro) as $archivo => [$vista]) {
            $zona = $medidas->vista($vista);
            $lineas[] = "  $archivo: " . Numeros::mm($zona->ancho) . ' × ' . Numeros::mm($zona->alto) . ' mm';
        }

        return implode("\n", $lineas) . "\n";
    }

    /**
     * La línea «Clasificación: tradición … · categoría …», o nada si el libro no tiene ni una ni otra.
     *
     * @return list<string>
     */
    private static function clasificacion(Libro $libro): array
    {
        $partes = Partes::unir([
            $libro->tradicion === null ? '' : "tradición {$libro->tradicion}",
            $libro->categoria === null ? '' : "categoría {$libro->categoria}",
        ]);

        return $partes === '' ? [] : ["Clasificación: $partes"];
    }
}
