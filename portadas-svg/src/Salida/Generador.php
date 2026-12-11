<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;

/**
 * Escribe las piezas de un libro en una carpeta: un SVG por pieza y un resumen de medidas para la imprenta. Es la
 * puerta de entrada de lo que rodea a esa escritura: los avisos (`Avisos`), la huella para `--incremental` (`Huella`) y el
 * resumen de medidas (`ResumenDeMedidas`) viven en sus propias clases.
 */
final class Generador
{
    /** El resumen de medidas para la imprenta. */
    public const RESUMEN = 'medidas.txt';

    /**
     * Archivo => [vista, nombre legible]. Cada libro lleva cuatro SVG: portada, contratapa, lomo y la
     * cubierta, que es el sobrelomo si tiene solapas y la cubierta completa si no.
     */
    private const PIEZAS = [
        'portada.svg' => ['portada', 'Portada'],
        'contratapa.svg' => ['contratapa', 'Contratapa'],
        'lomo.svg' => ['lomo', 'Lomo'],
        'cubierta-completa.svg' => ['cubierta', 'Cubierta completa'],
        'sobrelomo.svg' => ['sobrelomo', 'Sobrelomo'],
    ];

    /**
     * Con `$textoATrazos`, el texto sale como contornos en vez de con la fuente incrustada (ver Plantilla).
     * Con `$ocultas` (archivos de pieza, p. ej. `lomo.svg`), esas piezas no se escriben; sin ellas, sale todo.
     *
     * @param list<string> $ocultas
     * @return list<string> nombres de los archivos escritos
     */
    public static function escribir(Libro $libro, string $directorio, bool $textoATrazos = false, array $ocultas = []): array
    {
        // Todo se calcula antes de tocar el disco: si algo falla al dibujar, ni la carpeta cambia ni se crea.
        $medidas = new Disposicion($libro);
        $plantilla = Plantilla::crear($libro->plantilla);
        // Las letras de las fuentes extra y las palabras compuestas de antemano no se pueden incrustar como fuente:
        // si el libro las usa, sale a trazos aunque no se haya pedido.
        $textoATrazos = $textoATrazos || self::necesitaTrazos($libro);
        $plantilla->textoATrazos = $textoATrazos;
        $contenidos = [];
        foreach (self::piezas($libro) as $archivo => [$vista, $nombre]) {
            if (in_array($archivo, $ocultas, true)) {
                continue;
            }
            $cuerpo = $plantilla->dibujar($libro, $medidas, $vista);
            $contenidos[$archivo] = Svg::documento($medidas->vista($vista), "{$libro->textos->titulo} · $nombre", self::descripcion($libro, $vista, $nombre), $libro->idioma, $cuerpo);
        }
        $contenidos[self::RESUMEN] = ResumenDeMedidas::de($libro, $medidas, $textoATrazos);

        Archivos::crearCarpeta($directorio);
        // Se quitan las piezas de una escritura anterior: si el libro cambió de solapas, el sobrelomo viejo
        // no puede quedarse junto a la cubierta nueva.
        foreach ([...array_keys(self::PIEZAS), self::RESUMEN] as $archivo) {
            Archivos::borrar("$directorio/$archivo");
        }
        foreach ($contenidos as $archivo => $contenido) {
            Archivos::guardar("$directorio/$archivo", $contenido);
        }
        Archivos::guardar("$directorio/" . Huella::ARCHIVO, Huella::de($libro, $textoATrazos, $ocultas));

        return array_keys($contenidos);
    }

    /**
     * El sobrelomo ya incluye la cubierta completa y sus solapas, así que con solapas no se escribe la
     * cubierta completa, y sin solapas no hay sobrelomo.
     *
     * @return array<string, array{0: string, 1: string}> archivo => [vista, nombre legible]
     */
    public static function piezas(Libro $libro): array
    {
        $excluida = $libro->formato->solapas > 0 ? 'cubierta-completa.svg' : 'sobrelomo.svg';

        return array_diff_key(self::PIEZAS, [$excluida => true]);
    }

    /**
     * Cosas que conviene mirar de un libro antes de publicarlo (ver `Avisos`).
     *
     * @return list<string> un aviso por cosa que mirar
     */
    public static function avisos(Libro $libro, bool $textoATrazos = false): array
    {
        return Avisos::de($libro, $textoATrazos);
    }

    /**
     * Una huella de todo lo que decide cómo sale un libro (ver `Huella`). Sirve para no volver a escribir un libro que no
     * cambió.
     *
     * @param list<string> $ocultas archivos de pieza que no se escriben (los apagados por interruptor)
     */
    public static function huella(Libro $libro, bool $textoATrazos, array $ocultas = []): string
    {
        return Huella::de($libro, $textoATrazos, $ocultas);
    }

    /**
     * Si la carpeta del libro ya tiene todas sus piezas y fueron escritas con esta misma huella.
     *
     * @param list<string> $ocultas
     */
    public static function sinCambios(Libro $libro, string $directorio, bool $textoATrazos, array $ocultas = []): bool
    {
        return Huella::vigente($libro, $directorio, $textoATrazos, $ocultas);
    }

    /** Si algún texto del libro usa letras que solo tienen las fuentes extra o las palabras compuestas de antemano. */
    public static function necesitaTrazos(Libro $libro): bool
    {
        $medida = Plantilla::crear($libro->plantilla)->medidaDe();
        $t = $libro->textos;
        foreach ([$t->titulo, $t->subtitulo, $t->autor, Mayusculas::de($t->autor, $libro->idioma), $t->traductor, $t->editorial, $t->coleccion, $t->cita, $t->contratapa, $t->solapaContratapa, $t->solapaPortada] as $texto) {
            if ($medida->noCubiertas($texto) !== $medida->sinContorno($texto)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lo que dice una pieza, para quien no la ve: qué pieza es, de qué libro y, en la contratapa, su texto.
     * Se recorta a 500 letras.
     */
    private static function descripcion(Libro $libro, string $vista, string $nombre): string
    {
        $t = $libro->textos;
        $libroDe = '«' . $t->titulo . '»' . ($t->subtitulo === '' ? '' : ": {$t->subtitulo}") . ', de ' . $t->autor . '.';
        $texto = match ($vista) {
            'contratapa', 'cubierta', 'sobrelomo' => ($t->cita === '' ? '' : "«{$t->cita}» ") . $t->contratapa,
            default => '',
        };
        $texto = trim((string) preg_replace('/\s+/u', ' ', $texto));
        if (mb_strlen($texto) > 500) {
            $texto = rtrim(mb_substr($texto, 0, 499)) . '…';
        }

        return trim("$nombre del libro $libroDe $texto");
    }
}
