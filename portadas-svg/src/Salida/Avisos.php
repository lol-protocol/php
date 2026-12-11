<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\MuestraDeImagen;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Isbn;
use PortadasSvg\Libro\Libro;

/**
 * Cosas que conviene mirar de un libro antes de publicarlo: letras que las fuentes no tienen, el derecho de autor de una
 * traducción, un ISBN que no cuadra, un lomo muy estrecho, texto que no se lee sobre el fondo o sobre la marca de agua,
 * y textos que no caben. Un aviso no detiene nada: el libro se escribe igual.
 */
final class Avisos
{
    /** Contraste mínimo del texto con su fondo (WCAG AA para texto normal). */
    private const CONTRASTE_MINIMO = 4.5;
    /** Fracción de la portada que puede quedar por debajo del contraste mínimo sobre la marca de agua. */
    private const MARCA_DE_AGUA_TOLERANCIA = 0.1;

    /**
     * @return list<string> un aviso por cada cosa que mirar, en el orden en que se leen mejor
     */
    public static function de(Libro $libro, bool $textoATrazos = false): array
    {
        $plantilla = Plantilla::crear($libro->plantilla);

        return [
            ...self::imagenSinUso($libro, $plantilla),
            ...self::contrasteConLaMarcaDeAgua($libro, $plantilla),
            ...self::letrasSinContorno($libro, $plantilla, $textoATrazos),
            ...self::traductor($libro),
            ...self::isbn($libro),
            ...self::lomoEstrecho($libro),
            ...self::contrasteConElFondo($libro),
            ...self::textosRecortados($libro),
        ];
    }

    /** @return list<string> */
    private static function imagenSinUso(Libro $libro, Plantilla $plantilla): array
    {
        if ($libro->imagen === null || $plantilla->dibujaImagen()) {
            return [];
        }

        return ["la imagen no se usa: la plantilla '{$libro->plantilla}' es solo de letra (usa 'ilustrada' para una ilustración, o una plantilla con marca de agua)."];
    }

    /**
     * Cuando la imagen es marca de agua (ver `Plantilla::dibujaImagen`), si el texto se lee sobre ella. Se mezcla cada celda
     * de una muestra de la imagen con el fondo, con la opacidad del libro, y se mide el contraste del texto con el
     * resultado. La ilustración de `ilustrada` no lleva texto encima, y un SVG no se puede muestrear.
     *
     * @return list<string>
     */
    private static function contrasteConLaMarcaDeAgua(Libro $libro, Plantilla $plantilla): array
    {
        if ($libro->imagen === null || !$plantilla->dibujaImagen() || $plantilla->imagenEsIlustracion()) {
            return [];
        }
        $muestra = MuestraDeImagen::colores($libro->imagen);
        if ($muestra === null) {
            return ['No se pudo medir el contraste del texto sobre la marca de agua (un SVG, o falta la extensión gd de PHP): revisa a ojo que el título se lea.'];
        }
        $mal = 0;
        foreach ($muestra as $color) {
            if (Color::contraste($libro->colores['texto'], Color::mezclar($libro->colores['fondo'], $color, $libro->imagenOpacidad)) < self::CONTRASTE_MINIMO) {
                $mal++;
            }
        }
        if ($mal / count($muestra) <= self::MARCA_DE_AGUA_TOLERANCIA) {
            return [];
        }

        return [sprintf('El texto casi no se lee sobre la marca de agua en el %d %% de la portada (contraste menor de 4,5:1): baja la imagen_opacidad (hoy %s) o usa una imagen más clara u oscura según el fondo.', (int) round(100 * $mal / count($muestra)), Numeros::mm($libro->imagenOpacidad))];
    }

    /**
     * Letras de los textos que las fuentes incrustadas no tienen (ver Fuentes: en el visor se dibujan con otra fuente, y
     * el ajuste del texto las mide con un ancho medio). Con las letras de las fuentes extra el libro sale a trazos solo:
     * aquí falta lo que ni ellas tienen.
     *
     * @return list<string>
     */
    private static function letrasSinContorno(Libro $libro, Plantilla $plantilla, bool $textoATrazos): array
    {
        $medida = $plantilla->medidaDe();
        $t = $libro->textos;
        $textos = [
            'El título' => $t->titulo, 'El subtítulo' => $t->subtitulo, 'El autor' => Mayusculas::de($t->autor, $libro->idioma), 'El traductor' => $t->traductor,
            'La editorial' => $t->editorial, 'La colección' => $t->coleccion, 'La contratapa' => $t->contratapa,
            'La solapa de la contratapa' => $t->solapaContratapa, 'La solapa de la portada' => $t->solapaPortada,
        ];
        $aTrazos = $textoATrazos || Generador::necesitaTrazos($libro);
        $avisos = [];
        foreach ($textos as $nombre => $texto) {
            $sin = $medida->sinContorno($texto);
            if ($sin !== '') {
                $avisos[] = "$nombre lleva letras que ni las fuentes ni las fuentes extra tienen ($sin); " . ($aTrazos ? 'no se dibujan' : 'se verán con otra fuente') . '. Ver herramientas/glifos-extra.py.';
            }
        }

        return $avisos;
    }

    /** @return list<string> */
    private static function traductor(Libro $libro): array
    {
        $traductor = $libro->textos->traductor;

        return $traductor === '' ? [] : ["El traductor «{$traductor}» figura en la cubierta: una traducción moderna puede no ser de dominio público; comprueba su licencia."];
    }

    /** @return list<string> */
    private static function isbn(Libro $libro): array
    {
        $isbn = $libro->textos->isbn;

        return $isbn !== '' && !Isbn::valido($isbn) ? ["El ISBN «{$isbn}» no es válido (el dígito de control no cuadra): revísalo antes de imprimirlo."] : [];
    }

    /** @return list<string> */
    private static function lomoEstrecho(Libro $libro): array
    {
        if ($libro->formato->lomo >= Plantilla::LOMO_MINIMO) {
            return [];
        }

        return ['El lomo mide ' . Numeros::mm($libro->formato->lomo) . ' mm y con menos de ' . Numeros::mm(Plantilla::LOMO_MINIMO) . ' mm no se escribe su texto: da más páginas, un papel más grueso o un `lomo_mm` propio.'];
    }

    /**
     * El color del texto contra el fondo y contra cada color del degradado. Avisa una sola vez, con el primer fondo que
     * no llega al contraste mínimo.
     *
     * @return list<string>
     */
    private static function contrasteConElFondo(Libro $libro): array
    {
        $texto = $libro->colores['texto'];
        foreach ([$libro->colores['fondo'], ...($libro->degradado === null ? [] : $libro->degradado->colores)] as $fondo) {
            $contraste = Color::contraste($texto, $fondo);
            if ($contraste < self::CONTRASTE_MINIMO) {
                return ["El texto ($texto) casi no se lee sobre el fondo $fondo (contraste " . number_format($contraste, 1, ',', '') . ':1, mínimo 4,5:1).'];
            }
        }

        return [];
    }

    /**
     * Las piezas donde un texto se recortó con «…» al dibujarlo y el libro no lo trae: es lo que pasa cuando un texto no
     * cabe ni con la letra al tamaño mínimo.
     *
     * @return list<string>
     */
    private static function textosRecortados(Libro $libro): array
    {
        $t = $libro->textos;
        $propios = mb_substr_count(implode(' ', [$t->titulo, $t->subtitulo, $t->autor, $t->traductor, $t->editorial, $t->coleccion, $t->cita, $t->contratapa, $t->solapaContratapa, $t->solapaPortada]), '…');
        $medidas = new Disposicion($libro);
        $plantilla = Plantilla::crear($libro->plantilla);
        $avisos = [];
        foreach (Generador::piezas($libro) as [$vista, $nombre]) {
            // Las piezas que contienen a otras (la cubierta) no se miran dos veces.
            if (in_array($vista, ['cubierta', 'sobrelomo'], true)) {
                continue;
            }
            if (mb_substr_count(strip_tags($plantilla->dibujar($libro, $medidas, $vista)), '…') > $propios) {
                $avisos[] = 'La ' . mb_strtolower($nombre) . ' recorta un texto con «…» porque no cabe: acórtalo.';
            }
        }

        return $avisos;
    }
}
