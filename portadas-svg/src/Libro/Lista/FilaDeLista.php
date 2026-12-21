<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lista;

use PortadasSvg\Apoyo\Numeros;

/**
 * Una fila de la lista de libros: sus celdas pasadas a los datos que espera `Libro::desdeArray` (con el formato, los
 * colores y el degradado agrupados) y cómo nombrar la fila en un error.
 */
final class FilaDeLista
{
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
                $datos['id'] = preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $valor) === 1 && strlen($valor) <= IdDeLibro::MAXIMO
                    ? $valor
                    : throw new \InvalidArgumentException("'id' debe llevar solo letras minúsculas sin tilde, cifras y guiones (hasta " . IdDeLibro::MAXIMO . " caracteres), no «{$valor}».");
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
            $datos['degradado'] = DegradadoDeFila::de($degradado);
        }

        return $datos === [] ? null : $datos;
    }

    /** Un número de mm, con punto o coma decimal. */
    private static function numero(string $columna, string $valor): float
    {
        return Numeros::decimal($valor) ?? throw new \InvalidArgumentException("'$columna' debe ser un número en milímetros, no «{$valor}».");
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
