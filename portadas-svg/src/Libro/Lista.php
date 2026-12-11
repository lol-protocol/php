<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Apoyo\Nombres;
use PortadasSvg\Apoyo\Numeros;

/**
 * Lee una lista de libros en CSV: una fila por libro, con una fila de encabezados. Cada fila pasa por los
 * mismos controles que un JSON (`Libro::desdeArray`), y los errores de todas las filas se dan juntos para
 * corregir la lista de una vez.
 *
 * Los encabezados no distinguen mayúsculas ni tildes (`Título` es `titulo`) y el separador puede ser
 * coma, punto y coma o tabulador. Una celda vacía equivale a no dar el dato.
 */
final class Lista
{
    /** Columnas de texto que pasan tal cual al libro. */
    private const TEXTO = [
        'titulo', 'subtitulo', 'autor', 'traductor', 'epoca', 'tradicion', 'categoria', 'isbn',
        'editorial', 'coleccion', 'cita', 'contratapa', 'solapa_portada', 'solapa_contratapa', 'plantilla', 'idioma', 'lomo_direccion', 'tema', 'volumen', 'imagen', 'logo', 'formato',
    ];
    /** Columnas numéricas: medidas en mm y la opacidad de la imagen (0 a 1). */
    private const MEDIDAS = ['solapas_mm', 'lomo_mm', 'sangrado_mm', 'grosor_hoja_mm', 'imagen_opacidad'];
    /** Columnas de medidas en mm que van dentro de `formato`. */
    private const FORMATO = ['ancho_mm', 'alto_mm'];
    /** Columnas del degradado del fondo: la lista de colores (o «auto»), el tipo y el ángulo. */
    private const DEGRADADO = ['degradado', 'degradado_tipo', 'degradado_angulo'];
    /** Columnas de color, que van a `colores`. */
    private const COLORES = ['fondo', 'texto', 'acento'];
    /** Cuántos caracteres puede tener el nombre de carpeta de un libro. */
    private const ID_MAXIMO = 80;

    /**
     * Con `$omitirErrores`, una fila con errores no detiene la lectura: se salta y su error se da a `$aviso`.
     *
     * @param (callable(string): void)|null $aviso
     * @return list<Libro>
     * @throws \InvalidArgumentException si la lista no se puede leer o alguna fila tiene errores
     */
    public static function leer(string $ruta, bool $omitirErrores = false, ?callable $aviso = null): array
    {
        $contenido = Archivos::leerONulo($ruta);
        if ($contenido === null) {
            throw new \InvalidArgumentException("$ruta: no existe o no se puede leer.");
        }
        if (str_starts_with($contenido, "\xEF\xBB\xBF")) {
            $contenido = substr($contenido, 3);
        }
        if (!mb_check_encoding($contenido, 'UTF-8')) {
            throw new \InvalidArgumentException("$ruta: el archivo no está en UTF-8. En Excel o LibreOffice, guárdalo como «CSV UTF-8».");
        }

        $filas = self::filas($contenido, $ruta);
        $encabezados = self::encabezados(array_shift($filas) ?? [], $ruta);

        $libros = [];
        $errores = [];
        $ids = [];
        foreach ($filas as $indice => $celdas) {
            $numero = $indice + 2; // la fila 1 son los encabezados: así coincide con el número de fila de la hoja
            $id = null;
            try {
                $datos = self::datosDeFila($encabezados, $celdas);
                if ($datos === null) {
                    continue;
                }
                $id = is_string($datos['id'] ?? null) ? $datos['id'] : self::idDe($datos);
                unset($datos['id']);
                if (isset($ids[$id])) {
                    throw new \InvalidArgumentException("el id '$id' ya lo usa la fila {$ids[$id]}; da una columna 'id' distinta.");
                }
                $libro = Libro::desdeArray($id, Libro::rutasDesde(dirname($ruta), $datos));
                // El id se reserva cuando el libro es bueno: una fila con errores no le quita el nombre a otra.
                $ids[$id] = $numero;
                $libros[] = $libro;
            } catch (\InvalidArgumentException $error) {
                // Los errores de Libro empiezan por el id, que aquí es un nombre inventado: no aporta.
                $mensaje = $id !== null && str_starts_with($error->getMessage(), "$id: ") ? substr($error->getMessage(), strlen($id) + 2) : $error->getMessage();
                $errores[] = "fila $numero" . self::nombreDe($celdas, $encabezados) . ': ' . $mensaje;
            }
        }

        if ($errores !== [] && $omitirErrores) {
            foreach ($errores as $error) {
                if ($aviso !== null) {
                    $aviso("$ruta: se omite la $error");
                }
            }
        } elseif ($errores !== []) {
            throw new \InvalidArgumentException("$ruta: " . count($errores) . (count($errores) === 1 ? ' fila con errores' : ' filas con errores') . ":\n  " . implode("\n  ", $errores));
        }
        if ($libros === []) {
            throw new \InvalidArgumentException("$ruta: no tiene ningún libro (solo la fila de encabezados o nada).");
        }

        return $libros;
    }

    /** @return list<list<string|null>> */
    private static function filas(string $contenido, string $ruta): array
    {
        $primera = strtok($contenido, "\r\n");
        $primera = $primera === false ? '' : $primera;
        $separador = ',';
        foreach ([';', "\t"] as $candidato) {
            if (substr_count($primera, $candidato) > substr_count($primera, $separador)) {
                $separador = $candidato;
            }
        }

        $flujo = fopen('php://memory', 'r+');
        if ($flujo === false) {
            throw new \RuntimeException("No se pudo leer $ruta.");
        }
        fwrite($flujo, $contenido);
        rewind($flujo);
        $filas = [];
        while (($celdas = fgetcsv($flujo, null, $separador, '"', '')) !== false) {
            // fgetcsv da [null] para una línea en blanco.
            $filas[] = array_map(static fn (?string $celda): ?string => $celda === null ? null : str_replace(["\r\n", "\r"], "\n", $celda), $celdas);
        }
        fclose($flujo);

        return $filas;
    }

    /**
     * @param list<string|null> $celdas
     * @return list<string> el nombre de cada columna, normalizado
     */
    private static function encabezados(array $celdas, string $ruta): array
    {
        $validas = [...self::TEXTO, ...self::MEDIDAS, ...self::FORMATO, ...self::DEGRADADO, ...self::COLORES, 'id', 'paginas'];
        $nombres = [];
        $desconocidas = [];
        foreach ($celdas as $celda) {
            $nombre = str_replace(' ', '_', Nombres::plegar((string) $celda));
            if (!in_array($nombre, $validas, true)) {
                $desconocidas[] = (string) $celda;
            } elseif (in_array($nombre, $nombres, true)) {
                throw new \InvalidArgumentException("$ruta: la columna '$nombre' está repetida.");
            }
            $nombres[] = $nombre;
        }
        if ($desconocidas !== []) {
            throw new \InvalidArgumentException("$ruta: columnas que no conozco: " . implode(', ', array_map(static fn (string $nombre): string => "«{$nombre}»", $desconocidas)) . '. Las válidas son: ' . implode(', ', $validas) . '.');
        }
        foreach (['titulo', 'autor'] as $obligatoria) {
            if (!in_array($obligatoria, $nombres, true)) {
                throw new \InvalidArgumentException("$ruta: falta la columna '$obligatoria' en la fila de encabezados.");
            }
        }

        return $nombres;
    }

    /**
     * Los datos de una fila como los espera `Libro::desdeArray` (más el `id`, si lo trae). Null si la
     * fila está en blanco.
     *
     * @param list<string> $encabezados
     * @param list<string|null> $celdas
     * @return array<string, mixed>|null
     */
    private static function datosDeFila(array $encabezados, array $celdas): ?array
    {
        $datos = [];
        $colores = [];
        $formato = [];
        $degradado = [];
        foreach ($celdas as $posicion => $celda) {
            $valor = trim((string) $celda);
            if ($valor === '') {
                continue;
            }
            $columna = $encabezados[$posicion] ?? throw new \InvalidArgumentException('tiene más celdas que columnas; si un texto lleva comas, ponlo entre comillas.');
            if (in_array($columna, self::TEXTO, true)) {
                $datos[$columna] = $valor;
            } elseif (in_array($columna, self::COLORES, true)) {
                $colores[$columna] = $valor;
            } elseif (in_array($columna, self::MEDIDAS, true)) {
                $datos[$columna] = self::numero($columna, $valor);
            } elseif (in_array($columna, self::FORMATO, true)) {
                $formato[$columna] = self::numero($columna, $valor);
            } elseif (in_array($columna, self::DEGRADADO, true)) {
                $degradado[$columna] = $valor;
            } elseif ($columna === 'paginas') {
                $datos['paginas'] = ctype_digit($valor) ? (int) $valor : throw new \InvalidArgumentException("'paginas' debe ser un número entero, no «{$valor}».");
            } else {
                $datos['id'] = preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $valor) === 1 && strlen($valor) <= self::ID_MAXIMO
                    ? $valor
                    : throw new \InvalidArgumentException("'id' debe llevar solo letras minúsculas sin tilde, cifras y guiones (hasta " . self::ID_MAXIMO . " caracteres), no «{$valor}».");
            }
        }

        if ($colores !== []) {
            $datos['colores'] = $colores;
        }
        if ($formato !== []) {
            if (isset($datos['formato'])) {
                throw new \InvalidArgumentException("usa 'formato' (un nombre) o 'ancho_mm' y 'alto_mm', no los dos.");
            }
            $datos['formato'] = $formato;
        }
        if ($degradado !== []) {
            $datos['degradado'] = self::degradado($degradado);
        }

        return $datos === [] ? null : $datos;
    }

    /**
     * El objeto `degradado` de un libro a partir de sus tres columnas: `degradado` es «auto» o de 2 a 6
     * colores separados por espacios.
     *
     * @param array<string, string> $celdas
     * @return array<string, mixed>
     */
    private static function degradado(array $celdas): array
    {
        $degradado = [];
        if (isset($celdas['degradado_tipo'])) {
            $degradado['tipo'] = mb_strtolower($celdas['degradado_tipo']);
        }
        if (isset($celdas['degradado_angulo'])) {
            $degradado['angulo'] = Numeros::decimal($celdas['degradado_angulo'], true)
                ?? throw new \InvalidArgumentException("'degradado_angulo' debe ser un número de grados, no «{$celdas['degradado_angulo']}».");
        }
        $colores = $celdas['degradado'] ?? 'auto';
        if (mb_strtolower($colores) !== 'auto') {
            $degradado['colores'] = preg_split('/\s+/', $colores, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }

        return $degradado;
    }

    /** Un número de mm, con punto o coma decimal. */
    private static function numero(string $columna, string $valor): float
    {
        return Numeros::decimal($valor) ?? throw new \InvalidArgumentException("'$columna' debe ser un número en milímetros, no «{$valor}».");
    }

    /**
     * Nombre de carpeta a partir del autor y el título, para el libro que no trae `id`. Un texto sin letras
     * latinas (un título en chino, en árabe…) no aporta nada al nombre, así que se le añade un sufijo corto sacado
     * de él: dos libros del mismo autor con títulos así no chocan, y el nombre no cambia si cambia el orden de la lista.
     *
     * @param array<string, mixed> $datos
     */
    private static function idDe(array $datos): string
    {
        $texto = static fn (string $campo): string => is_string($datos[$campo] ?? null) ? $datos[$campo] : '';
        $autor = $texto('autor');
        $titulo = $texto('titulo');
        $base = Nombres::slug("$autor $titulo", self::ID_MAXIMO);
        $sinLetras = $texto('titulo') !== '' && Nombres::slug($titulo) === '';
        if ($base === '' || $sinLetras) {
            $sufijo = substr(md5("$autor\0$titulo"), 0, 6);
            $base = Nombres::slug($autor, self::ID_MAXIMO - 7) ?: 'libro';

            return "$base-$sufijo";
        }

        return $base;
    }

    /**
     * « («Título»)» para encabezar un error, o nada si la fila no tiene título.
     *
     * @param list<string|null> $celdas
     * @param list<string> $encabezados
     */
    private static function nombreDe(array $celdas, array $encabezados): string
    {
        $posicion = array_search('titulo', $encabezados, true);
        $titulo = $posicion === false ? '' : trim((string) ($celdas[$posicion] ?? ''));

        return $titulo === '' ? '' : ' («' . (mb_strlen($titulo) > 40 ? mb_substr($titulo, 0, 39) . '…' : $titulo) . '»)';
    }
}
