<?php

declare(strict_types=1);

namespace SistemaNuevo\Saneador;

/**
 * Primitivas de saneamiento: cada una limpia/valida un valor suelto (texto, id,
 * tipo, número, moneda, código HTTP). Sin conocimiento del esquema de "acción".
 */
final class Primitivas
{
    public static function texto(mixed $valor, int $maxLargo = 500): ?string
    {
        if (!is_string($valor)) {
            return null;
        }
        // Decodifica entidades primero, así "&lt;script&gt;" también queda expuesto
        // como una etiqueta real antes de quitarla (evita una vía simple de evasión).
        $decodificado = html_entity_decode($valor, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $sinEtiquetas = strip_tags($decodificado);
        $colapsado = preg_replace('/\s+/u', ' ', $sinEtiquetas) ?? '';
        $limpio = trim($colapsado);

        return $limpio === '' ? null : mb_substr($limpio, 0, $maxLargo);
    }

    public static function idUsuario(mixed $valor): ?string
    {
        if (!is_string($valor)) {
            return null;
        }
        $limpio = trim($valor);
        return preg_match('/^u\d{3}$/', $limpio) === 1 ? $limpio : null;
    }

    public static function tipoAccion(mixed $valor): ?string
    {
        return self::deCatalogo($valor, Accion::TIPOS_VALIDOS, strtolower(...));
    }

    public static function numero(mixed $valor): ?float
    {
        if (is_int($valor) || is_float($valor)) {
            return (float) $valor;
        }
        if (!is_string($valor)) {
            return null;
        }
        // "$1,234.56" -> "1234.56"; deja pasar el signo para poder rechazar negativos después.
        $limpio = preg_replace('/[^\d.\-]/u', '', str_replace(',', '', trim($valor))) ?? '';
        return ($limpio !== '' && is_numeric($limpio)) ? (float) $limpio : null;
    }

    /** @param string[] $monedasValidas */
    public static function moneda(mixed $valor, array $monedasValidas): ?string
    {
        return self::deCatalogo($valor, $monedasValidas, strtoupper(...));
    }

    public static function codigoHttp(mixed $valor): ?int
    {
        $numero = self::numero($valor);
        if ($numero === null) {
            return null;
        }
        $codigo = (int) $numero;
        return ($codigo >= 100 && $codigo <= 599) ? $codigo : null;
    }

    public static function ip(mixed $valor): ?string
    {
        if (!is_string($valor)) {
            return null;
        }
        $limpio = trim($valor);
        if (filter_var($limpio, FILTER_VALIDATE_IP) !== false) {
            return $limpio;
        }
        // No es una IP válida tal cual: puede traer un ":puerto" colado (p. ej.
        // "203.45.12.9:54321"). Recién acá tiene sentido probar a sacarlo, porque
        // ":" también es el separador propio de IPv6 (ej. "::1" no debe tocarse).
        $sinPuerto = preg_replace('/:\d+$/', '', $limpio) ?? '';
        return filter_var($sinPuerto, FILTER_VALIDATE_IP) !== false ? $sinPuerto : null;
    }

    /** @param string[] $paisesValidos */
    public static function codigoPais(mixed $valor, array $paisesValidos): ?string
    {
        return self::deCatalogo($valor, $paisesValidos, strtoupper(...));
    }

    /**
     * Un valor de una lista cerrada, sin espacios y con las mayúsculas del catálogo; null si no está en ella.
     *
     * @param string[] $validos
     * @param callable(string): string $mayusculas
     */
    private static function deCatalogo(mixed $valor, array $validos, callable $mayusculas): ?string
    {
        if (!is_string($valor)) {
            return null;
        }
        $limpio = $mayusculas(trim($valor));

        return in_array($limpio, $validos, true) ? $limpio : null;
    }
}
