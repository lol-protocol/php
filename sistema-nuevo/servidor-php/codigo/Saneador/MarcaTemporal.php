<?php

declare(strict_types=1);

namespace SistemaNuevo\Saneador;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Saneamiento de fecha/hora y duración. Formato canónico de salida: Y-m-d H:i:s
 * (ej. "2026-09-03 19:47:10", siempre UTC) — mismo orden que ISO-8601, así que
 * sigue ordenando bien como texto aunque no lleve T/Z.
 */
final class MarcaTemporal
{
    public const FORMATO_FECHA = 'Y-m-d H:i:s';

    public static function normalizar(mixed $valor): ?string
    {
        if (is_int($valor) || is_float($valor) || (is_string($valor) && is_numeric($valor))) {
            $numero = (float) $valor;
            // Heurística estándar para distinguir epoch en segundos de epoch en milisegundos.
            $segundos = $numero > 10_000_000_000 ? (int) round($numero / 1000) : (int) round($numero);
            return $segundos > 0 ? gmdate(self::FORMATO_FECHA, $segundos) : null;
        }

        if (!is_string($valor) || trim($valor) === '') {
            return null;
        }

        $utc = new DateTimeZone('UTC');
        // Con milisegundos también («2026-09-03T19:47:10.123Z» es lo que da Date.toISOString() de JavaScript): se descartan.
        foreach (['Y-m-d\TH:i:s\Z', 'Y-m-d\TH:i:s.u\Z', DateTimeInterface::ATOM, 'Y-m-d\TH:i:s.uP', 'Y-m-d H:i:s'] as $formato) {
            $fecha = DateTimeImmutable::createFromFormat($formato, trim($valor), $utc);
            if ($fecha !== false && !self::desbordo()) {
                return $fecha->setTimezone($utc)->format(self::FORMATO_FECHA);
            }
        }

        return null;
    }

    /**
     * Si la última lectura de una fecha tuvo que «arreglar» algo: createFromFormat() no falla con un mes 13, un 30 de
     * febrero o las 25 h, las desborda al mes, día u hora siguiente («2026-02-30» pasa a ser el 2 de marzo). Una fecha
     * así no es la que mandaron: se rechaza. getLastErrors() da false (PHP 8.2 o más) o un arreglo en cero si no hubo avisos.
     */
    private static function desbordo(): bool
    {
        $errores = DateTimeImmutable::getLastErrors();
        return $errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0);
    }

    public static function duracionMs(mixed $valor): ?int
    {
        $numero = Primitivas::numero($valor);
        if ($numero === null || $numero <= 0 || $numero > 3_600_000) {
            return null; // duración inválida, negativa o mayor a 1 hora: no es recuperable
        }
        return (int) round($numero);
    }
}
