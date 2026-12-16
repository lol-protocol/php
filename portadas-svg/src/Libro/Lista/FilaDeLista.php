<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lista;

use PortadasSvg\Apoyo\Nombres;
use PortadasSvg\Apoyo\Numeros;

/**
 * Una fila de la lista de libros: sus celdas pasadas a los datos que espera `Libro::desdeArray` (con el formato, los
 * colores y el degradado agrupados), el nombre de carpeta del libro y cómo nombrar la fila en un error.
 */
final class FilaDeLista
{
    /** Cuántos caracteres puede tener el nombre de carpeta de un libro. */
    public const ID_MAXIMO = 80;

    /**
     * Los datos de una fila como los espera `Libro::desdeArray` (más el `id`, si lo trae). Null si la
     * fila está en blanco.
     *
     * @param list<string> $encabezados
     * @param list<string|null> $celdas
     * @return array<string, mixed>|null
     */
    public static function datos(array $encabezados, array $celdas): ?array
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
            if (in_array($columna, ColumnasDeLista::TEXTO, true)) {
                $datos[$columna] = $valor;
            } elseif (in_array($columna, ColumnasDeLista::COLORES, true)) {
                $colores[$columna] = $valor;
            } elseif (in_array($columna, ColumnasDeLista::MEDIDAS, true)) {
                $datos[$columna] = self::numero($columna, $valor);
            } elseif (in_array($columna, ColumnasDeLista::FORMATO, true)) {
                $formato[$columna] = self::numero($columna, $valor);
            } elseif (in_array($columna, ColumnasDeLista::DEGRADADO, true)) {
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
    public static function idDe(array $datos): string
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
    public static function nombreDe(array $celdas, array $encabezados): string
    {
        $posicion = array_search('titulo', $encabezados, true);
        $titulo = $posicion === false ? '' : trim((string) ($celdas[$posicion] ?? ''));

        return $titulo === '' ? '' : ' («' . (mb_strlen($titulo) > 40 ? mb_substr($titulo, 0, 39) . '…' : $titulo) . '»)';
    }
}
