<?php
declare(strict_types=1);

namespace ChatLibros\Manifiesto;

use ChatLibros\Consola\Consola;
use ChatLibros\Texto\Lineas;

/** El manifiesto entero: una fila por archivo y por carpeta, con las descripciones escritas a mano conservadas. */
final class TablaDelManifiesto
{
    public const COLUMNAS = [
        'ruta', 'emoji', 'tipo', 'nombre', 'descripcion', 'lenguaje', 'version_minima', 'lineas', 'loc', 'comentarios',
        'bytes', 'calidad', 'puntaje', 'tiene_comentarios', 'datos_en_duro', 'deprecated', 'usa_red', 'lee_archivos',
        'probado', 'contiene_emoji', 'pendientes', 'linea_mas_larga', 'marcas',
    ];

    /** @return list<string> los archivos que git sigue en esta carpeta, con ruta relativa a ella, sin el manifiesto mismo */
    public static function archivos(string $raiz): array
    {
        $salida = shell_exec('cd ' . escapeshellarg($raiz) . ' && git ls-files -z 2>/dev/null');
        if (!is_string($salida) || $salida === '') {
            Consola::fallar('No pude listar los archivos con git ls-files.');
        }
        $lista = array_values(array_filter(explode("\0", $salida), static fn (string $r): bool => $r !== '' && $r !== 'manifiesto.tsv'));
        sort($lista, SORT_STRING);
        return $lista;
    }

    /** @return array<string,string> ruta → descripción, de la tabla guardada */
    public static function descripcionesGuardadas(string $archivo): array
    {
        $descripciones = [];
        foreach (Lineas::filasDelArchivo($archivo, count(self::COLUMNAS)) as $i => $fila) {
            if ($i > 0 && count($fila) > 4) {
                $descripciones[$fila[0]] = $fila[4];
            }
        }
        return $descripciones;
    }

    /**
     * @param array<string,array<string,mixed>> $filas por ruta
     * @param array<string,string> $descripciones ruta → descripción guardada
     * @return list<array<string,mixed>> las filas de las carpetas, con lo que suman sus archivos
     */
    public static function carpetas(array $filas, array $descripciones): array
    {
        $acumulado = [];
        foreach ($filas as $ruta => $fila) {
            $partes = explode('/', $ruta);
            array_pop($partes);
            for ($n = 1; $n <= count($partes); $n++) {
                $dir = implode('/', array_slice($partes, 0, $n)) . '/';
                $acumulado[$dir][] = $fila;
            }
        }
        ksort($acumulado, SORT_STRING);
        $salida = [];
        foreach ($acumulado as $dir => $hijos) {
            $suma = static fn (string $c): int => array_sum(array_map(static fn (array $f): int => (int) $f[$c], $hijos));
            $codigo = array_filter($hijos, static fn (array $f): bool => in_array($f['lenguaje'], ['PHP', 'Java', 'JavaScript'], true));
            $notas = array_values(array_map(static fn (array $f): int => (int) $f['puntaje'], $codigo));
            $media = $notas === [] ? null : (int) round(array_sum($notas) / count($notas));
            $lenguajes = array_values(array_unique(array_map(static fn (array $f): string => (string) $f['lenguaje'], $hijos)));
            sort($lenguajes);
            $fila = [
                'ruta' => $dir, 'emoji' => str_starts_with($dir, '_Garbage') ? '🚧' : '📁', 'tipo' => 'carpeta',
                'nombre' => basename($dir), 'descripcion' => $descripciones[$dir] ?? AnalizadorDeArchivo::SIN_DESCRIPCION,
                'lenguaje' => implode('+', $lenguajes), 'version_minima' => '-',
                'lineas' => $suma('lineas'), 'loc' => $suma('loc'), 'comentarios' => $suma('comentarios'), 'bytes' => $suma('bytes'),
                'calidad' => $media === null ? '-' : AnalizadorDeArchivo::letra($media), 'puntaje' => $media ?? '-',
                'tiene_comentarios' => '-', 'datos_en_duro' => '-', 'deprecated' => '-', 'usa_red' => '-', 'lee_archivos' => '-',
                'probado' => '-', 'contiene_emoji' => '-', 'pendientes' => '-', 'linea_mas_larga' => max(array_map(static fn (array $f): int => (int) $f['linea_mas_larga'], $hijos)),
                'marcas' => '',
            ];
            $salida[] = $fila;
        }
        return $salida;
    }

    public static function tabla(string $raiz, string $guardado): string
    {
        $descripciones = is_file($guardado) ? self::descripcionesGuardadas($guardado) : [];
        $filas = [];
        foreach (self::archivos($raiz) as $ruta) {
            $filas[$ruta] = AnalizadorDeArchivo::analiza($raiz, $ruta, $descripciones);
        }
        $todas = array_merge(array_values($filas), self::carpetas($filas, $descripciones));
        // Cada carpeta va justo antes de su contenido: su ruta sin la barra final ordena antes que la de sus archivos.
        $clave = static fn (array $f): string => rtrim((string) $f['ruta'], '/') . ($f['tipo'] === 'carpeta' ? '' : "\0");
        usort($todas, static fn (array $a, array $b): int => strcmp($clave($a), $clave($b)));
        $texto = implode("\t", self::COLUMNAS) . "\n";
        foreach ($todas as $fila) {
            $texto .= implode("\t", array_map(static fn (string $c): string => str_replace(["\t", "\n"], ' ', (string) $fila[$c]), self::COLUMNAS)) . "\n";
        }
        return $texto;
    }
}
