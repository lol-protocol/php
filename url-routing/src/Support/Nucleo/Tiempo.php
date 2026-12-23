<?php

declare(strict_types=1);

namespace App\Support\Nucleo;

/**
 * El tiempo tal como lo guarda y lo cuenta el sitio: las columnas TIMESTAMP son texto «Y-m-d H:i:s» (en la zona de
 * Config), y los plazos se cuentan en meses, días u horas desde un instante `$ahora` que las pruebas fijan y el resto
 * deja en null (= ahora). Todo lo que escribía `date('Y-m-d H:i:s', $ahora ?? time())` a mano pasa por aquí.
 */
final class Tiempo
{
    public const FORMATO = 'Y-m-d H:i:s';

    /** Segundos en una hora y en un día: para quien suma o resta a un instante o fija un plazo. */
    public const HORA = 3600;
    public const DIA = 86400;

    /** Un instante (`$ahora`, o ahora si es null) como el texto de una columna TIMESTAMP. */
    public static function marca(?int $ahora = null): string
    {
        return date(self::FORMATO, $ahora ?? time());
    }

    /** Lo mismo, solo con el día: «2026-12-22». */
    public static function dia(?int $ahora = null): string
    {
        return date('Y-m-d', $ahora ?? time());
    }

    /** Un instante en UTC, como lo pide un sitemap: «2026-12-22T10:30:00Z». */
    public static function utcIso(int $instante): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $instante);
    }

    /** Un instante en UTC, como lo pide una cabecera HTTP (Last-Modified): «Tue, 22 Dec 2026 10:30:00 GMT». */
    public static function utcHttp(int $instante): string
    {
        return gmdate('D, d M Y H:i:s', $instante) . ' GMT';
    }

    /** El día de un instante en UTC: «2026-12-22». */
    public static function utcDia(int $instante): string
    {
        return gmdate('Y-m-d', $instante);
    }

    /** El instante de hace `$meses` meses (o `$dias` días, con haceDias()) contados desde `$ahora`: el corte de un plazo de conservación. */
    public static function haceMeses(int $meses, ?int $ahora = null): int
    {
        return self::atras("-{$meses} months", "No se puede calcular el plazo de {$meses} meses.", $ahora);
    }

    public static function haceDias(int $dias, ?int $ahora = null): int
    {
        return self::atras("-{$dias} days", "No se puede calcular el plazo de {$dias} días.", $ahora);
    }

    /** Las horas enteras que pasaron desde una marca TIMESTAMP hasta `$ahora`; nunca negativas. */
    public static function horasDesde(string $marca, ?int $ahora = null): int
    {
        return self::transcurrido($marca, self::HORA, $ahora);
    }

    /** Los días enteros que pasaron desde una marca TIMESTAMP hasta `$ahora`; nunca negativos. */
    public static function diasDesde(string $marca, ?int $ahora = null): int
    {
        return self::transcurrido($marca, self::DIA, $ahora);
    }

    /** Unas horas como se leen: «5 h», y desde un día «2 d 12 h». */
    public static function duracion(int $horas): string
    {
        return $horas < 24 ? "{$horas} h" : intdiv($horas, 24) . ' d ' . ($horas % 24) . ' h';
    }

    private static function atras(string $desplazamiento, string $error, ?int $ahora): int
    {
        // Con un entero strtotime() no devuelve false; la comprobación es para que nadie reciba un false como instante.
        return strtotime($desplazamiento, $ahora ?? time()) ?: throw new \InvalidArgumentException($error);
    }

    private static function transcurrido(string $marca, int $segundos, ?int $ahora): int
    {
        return max(0, intdiv(($ahora ?? time()) - (int)strtotime($marca), $segundos));
    }
}
