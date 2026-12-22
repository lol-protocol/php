<?php

declare(strict_types=1);

namespace PortadasSvg\Salida\Avisos;

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Piezas;
use PortadasSvg\Salida\RequiereTrazos;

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
        $textos = $libro->textos;
        $textos = [
            'El título' => $textos->titulo, 'El subtítulo' => $textos->subtitulo, 'El autor' => Mayusculas::de($textos->autor, $libro->idioma), 'El traductor' => $textos->traductor,
            'La editorial' => $textos->editorial, 'La colección' => $textos->coleccion, 'La contratapa' => $textos->contratapa,
            'La solapa de la contratapa' => $textos->solapaContratapa, 'La solapa de la portada' => $textos->solapaPortada,
        ];
        $aTrazos = $textoATrazos || RequiereTrazos::de($libro);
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
        $propios = mb_substr_count(implode(' ', $libro->textos->todos()), '…');
        $medidas = new Disposicion($libro);
        $plantilla = Plantilla::crear($libro->plantilla);
        $avisos = [];
        foreach (Piezas::de($libro) as [$vista, $nombre]) {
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
