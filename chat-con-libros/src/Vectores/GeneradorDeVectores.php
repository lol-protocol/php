<?php
declare(strict_types=1);

namespace ChatLibros\Vectores;

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Busqueda\Indice;
use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;
use ChatLibros\Texto\Sinonimos;

/**
 * Los vectores de paridad con Java: para cada consulta de pruebas/datos/, el pasaje que queda primero y su puntaje.
 * bin/vectores.php los escribe o comprueba que los guardados estén al día.
 */
final class GeneradorDeVectores
{
    /** @return array<string,string> ruta relativa → contenido de cada archivo de vectores */
    public static function archivos(string $raiz): array
    {
        return [
            'pruebas/datos/vectores.tsv' => self::vectoresEspanol($raiz),
            'pruebas/datos/vectores-idiomas.tsv' => self::vectoresIdiomas($raiz),
            'pruebas/datos/vectores-libros.tsv' => self::vectoresLibros($raiz),
            'pruebas/datos/vectores-cruzados.tsv' => self::vectoresCruzados($raiz),
            'pruebas/datos/vectores-largo.tsv' => self::vectoresLargo($raiz),
        ];
    }

    /** @return list<string> las líneas de un archivo de pruebas, sin las vacías ni los comentarios */
    public static function lineas(string $ruta): array
    {
        return Lineas::delArchivo($ruta);
    }

    /** @param list<string> $filas el encabezado y las filas de un archivo de vectores */
    public static function tsv(array $filas): string
    {
        return implode("\n", $filas) . "\n";
    }

    /**
     * Los cuentos de ejemplo (muestra*.txt), por orden de nombre: la ruta relativa a la raíz (la que se escribe en los archivos de
     * vectores) y el archivo.
     *
     * @return array<string,string>
     */
    private static function cuentosDeMuestra(string $raiz): array
    {
        $archivos = glob("$raiz/" . Rutas::EJEMPLOS . '/muestra*.txt') ?: [];
        sort($archivos);
        $cuentos = [];
        foreach ($archivos as $archivo) {
            $cuentos[Rutas::EJEMPLOS . '/' . basename($archivo)] = $archivo;
        }
        return $cuentos;
    }

    public static function vectoresEspanol(string $raiz): string
    {
        $libro = Libro::desdeArchivo("$raiz/" . Rutas::LIBRO_DE_MUESTRA);
        $terminos = [];
        foreach ($libro->pasajes as $pasaje) {
            $terminos[] = Normalizador::terminos($pasaje['texto']);
        }
        $indice = new Indice($terminos);
        $sinonimos = Sinonimos::desdeArchivos("$raiz/datos/estaticos/sinonimos/es.tsv");

        $salida = ["# consulta\tpasaje_primero\tpuntaje"];
        foreach (self::lineas("$raiz/pruebas/datos/consultas.txt") as $consulta) {
            $mejor = $indice->buscar($sinonimos->expandir(Normalizador::terminos($consulta)), 1)[0];
            $salida[] = sprintf("%s\t%d\t%.6f", $consulta, $mejor['pasaje'], $mejor['puntaje']);
        }
        return self::tsv($salida);
    }

    public static function vectoresIdiomas(string $raiz): string
    {
        $salida = ["# código\tfrase\ttérminos (separados por un espacio)"];
        foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/frases-idiomas.tsv", 2) as [$codigo, $frase]) {
            $salida[] = "$codigo\t$frase\t" . implode(' ', Idioma::cargar($codigo)->terminos($frase));
        }
        return self::tsv($salida);
    }

    public static function vectoresLibros(string $raiz): string
    {
        $salida = ["# @libro\truta\tidioma\ttítulo\tautor\tpasajes   |   pregunta\truta\tpregunta\tpasaje_primero\tpuntaje"];
        $libros = [];
        foreach (self::cuentosDeMuestra($raiz) as $ruta => $archivo) {
            $libros[$ruta] = Libro::desdeArchivo($archivo);
            $l = $libros[$ruta];
            $salida[] = "@libro\t$ruta\t{$l->idioma}\t{$l->titulo}\t{$l->autor}\t" . count($l->pasajes);
        }
        foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/evaluacion-idiomas.tsv") as [$ruta, $pregunta]) {
            $libro = $libros[$ruta];
            $idioma = Idioma::cargar($libro->idioma);
            $indice = new Indice(array_map(static fn (array $p): array => $idioma->terminos($p['texto']), $libro->pasajes));
            $sinonimos = Biblioteca::sinonimosDeRuta($raiz, "$raiz/$ruta", $libro);
            $mejor = $indice->buscar($sinonimos->expandir($idioma->terminos($pregunta)), 1)[0];
            $salida[] = sprintf("pregunta\t%s\t%s\t%d\t%.6f", $ruta, $pregunta, $mejor['pasaje'], $mejor['puntaje']);
        }
        // Las preguntas fuera de tema: si el chat calla (1) o cita algo (0). Las acertadas de arriba, además, no deben callar.
        $conversadores = [];
        $filasSilencio = array_merge(
            array_map(static fn (array $f): array => [$f[0], $f[1]], Lineas::filasDelArchivo("$raiz/pruebas/datos/evaluacion-idiomas.tsv")),
            Lineas::filasDelArchivo("$raiz/pruebas/datos/preguntas-fuera-de-tema.tsv"),
        );
        foreach ($filasSilencio as [$ruta, $pregunta]) {
            $conversadores[$ruta] ??= Biblioteca::conversadorDeRuta($raiz, "$raiz/$ruta");
            $salida[] = sprintf("silencio\t%s\t%s\t%d", $ruta, $pregunta, (int) ($conversadores[$ruta]->pasajesPara($pregunta, 2) === []));
        }
        return self::tsv($salida);
    }

    public static function vectoresCruzados(string $raiz): string
    {
        $salida = ["# libro\tpregunta\ttérminos con que se busca (separados por un espacio)\tpasaje_primero (-1 si ninguno pasa el umbral)\tpuntaje"];
        foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/evaluacion-cruzada.tsv") as [, $ruta, $pregunta]) {
            $conversador = Biblioteca::conversadorDeRuta($raiz, "$raiz/$ruta");
            $libro = $conversador->libro();
            $primero = $conversador->pasajesPara($pregunta, 1)[0] ?? null;
            $indice = $primero === null ? -1 : (int) array_search($primero['texto'], array_column($libro->pasajes, 'texto'), true);
            $salida[] = sprintf("%s\t%s\t%s\t%d\t%.6f", $ruta, $pregunta, implode(' ', $conversador->terminosParaBuscar($pregunta)), $indice, $primero['puntaje'] ?? 0.0);
        }
        return self::tsv($salida);
    }

    /**
     * La búsqueda de libro largo (ventanas, título del capítulo, dos pasos y cobertura) sobre los libros de muestra, forzada:
     * cuántas unidades salen y las dos citas de cada pregunta, con la huella de su texto. Más cómo se parten las oraciones.
     * Los libros de muestra son cortos, así que se arman con un solo párrafo por capítulo (ver unirPorCapitulo).
     */
    public static function vectoresLargo(string $raiz): string
    {
        $salida = ["# @oraciones\ttexto\toraciones (separadas por ‖)   |   @libro\truta\tunidades\thuella   |   pregunta\truta\tpregunta\tcitas: capítulo, puntaje y huella del texto de cada una"];
        foreach (self::lineas("$raiz/pruebas/datos/frases-oraciones.txt") as $texto) {
            $salida[] = "@oraciones\t$texto\t" . implode('‖', Ventanas::oraciones($texto));
        }
        $conversadores = [];
        foreach (self::cuentosDeMuestra($raiz) as $ruta => $archivo) {
            $libro = self::unirPorCapitulo(Libro::desdeArchivo($archivo));
            $ajustes = AjustesDeBusqueda::largo(Idioma::cargar($libro->idioma)->escritura === 'cjk');
            $unidades = Ventanas::partir($libro->pasajes, $ajustes->ventana, $ajustes->solape, $ajustes->corto);
            $conversadores[$ruta] = new Conversador($libro, Biblioteca::sinonimosDeRuta($raiz, $archivo, $libro), $ajustes);
            $salida[] = "@libro\t$ruta\t" . count($unidades) . "\t" . md5(implode("\n", array_column($unidades, 'texto')));
        }
        foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/evaluacion-idiomas.tsv") as [$ruta, $pregunta]) {
            $citas = [];
            foreach ($conversadores[$ruta]->pasajesPara($pregunta, Conversador::MAX_CITAS) as $c) {
                $citas[] = sprintf("%s\t%.6f\t%s", $c['capitulo'], $c['puntaje'], md5($c['texto']));
            }
            $salida[] = "pregunta\t$ruta\t$pregunta\t" . count($citas) . ($citas === [] ? '' : "\t" . implode("\t", $citas));
        }
        return self::tsv($salida);
    }

    /** El mismo libro con todos los párrafos de cada capítulo en uno solo, para que las ventanas y los dos pasos tengan qué hacer. */
    private static function unirPorCapitulo(Libro $libro): Libro
    {
        $porCapitulo = [];
        foreach ($libro->pasajes as $p) {
            $porCapitulo[$p['capitulo']] = isset($porCapitulo[$p['capitulo']]) ? $porCapitulo[$p['capitulo']] . ' ' . $p['texto'] : $p['texto'];
        }
        $pasajes = [];
        foreach ($porCapitulo as $capitulo => $texto) {
            $pasajes[] = ['capitulo' => (string) $capitulo, 'texto' => $texto];
        }
        return new Libro($libro->titulo, $libro->autor, $pasajes, $libro->obras, $libro->idioma);
    }
}
