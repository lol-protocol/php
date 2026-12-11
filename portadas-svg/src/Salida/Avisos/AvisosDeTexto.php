<?php

declare(strict_types=1);

namespace PortadasSvg\Salida\Avisos;

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Generador;

/** Los avisos de los textos: letras que ninguna fuente tiene y textos que no caben y se recortan con «…». */
final class AvisosDeTexto
{
    /**
     * Letras de los textos que las fuentes incrustadas no tienen (ver Fuentes: en el visor se dibujan con otra fuente, y
     * el ajuste del texto las mide con un ancho medio). Con las letras de las fuentes extra el libro sale a trazos solo:
     * aquí falta lo que ni ellas tienen.
     *
     * @return list<string>
     */
    public static function letrasSinContorno(Libro $libro, Plantilla $plantilla, bool $textoATrazos): array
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

    /**
     * Las piezas donde un texto se recortó con «…» al dibujarlo y el libro no lo trae: es lo que pasa cuando un texto no
     * cabe ni con la letra al tamaño mínimo.
     *
     * @return list<string>
     */
    public static function textosRecortados(Libro $libro): array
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
