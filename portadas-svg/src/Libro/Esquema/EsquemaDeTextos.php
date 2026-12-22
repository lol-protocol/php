<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Esquema;

use PortadasSvg\Libro\Lectura\LectorDeTextos;

/** Las propiedades de texto del esquema del libro: títulos, autores, ISBN, ISSN, idioma, imágenes… */
final class EsquemaDeTextos
{
    /** @return array<string, array<string, mixed>> */
    public static function propiedades(): array
    {
        $propiedades = [];
        foreach (LectorDeTextos::MAXIMOS as $campo => $maximo) {
            $propiedades[$campo] = ['type' => 'string', 'maxLength' => $maximo];
        }
        $propiedades['titulo']['minLength'] = 1;
        $propiedades['autor']['minLength'] = 1;
        foreach (['volumen', 'imagen', 'logo'] as $campo) {
            $propiedades[$campo] = ['type' => 'string', 'maxLength' => LectorDeTextos::MAXIMO_POR_DEFECTO];
        }
        $propiedades['imagen']['description'] = 'Ruta de un SVG, PNG, JPG, GIF o WebP (de hasta 2 MB), respecto a la carpeta de este archivo.';
        $propiedades['logo']['description'] = 'Logo de la editorial: igual que `imagen`.';
        $propiedades['issn']['description'] = 'Sin ISBN válido, se dibuja su EAN-13 (prefijo 977).';
        $propiedades['complemento']['description'] = 'Complemento de las barras: 5 dígitos (precio) o 2 (número de la revista).';
        $propiedades['complemento']['pattern'] = '^(\\d{2}|\\d{5})?$';
        $propiedades['idioma'] = ['type' => 'string', 'pattern' => '^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$', 'default' => 'es', 'description' => 'Código BCP 47 del texto de la cubierta: es, en, pt-BR…'];

        return $propiedades;
    }
}
