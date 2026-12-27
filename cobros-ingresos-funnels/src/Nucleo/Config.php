<?php

declare(strict_types=1);

namespace App\Nucleo;

use DateTimeZone;
use RuntimeException;

/** La configuracion que sale del entorno: que variables hay, cuales son obligatorias y la zona horaria del negocio. */
final class Config
{
    public const NOMBRE_SISTEMA = 'Panel de Cobros, Ingresos y Funnel';

    /**
     * true solo con APP_ENV=dev. Cualquier otro valor, o ninguno, es
     * produccion: la opcion segura es la que no hay que acordarse de activar.
     */
    public static function esDesarrollo(): bool
    {
        return getenv('APP_ENV') === 'dev';
    }

    /**
     * Las variables sin las cuales la app no deberia arrancar (las credenciales de la base). En desarrollo, las que falten caen en su
     * valor de $valoresDesarrollo; en produccion, que falte alguna es un error que las nombra a todas juntas: caer en silencio a los
     * valores de desarrollo escondia un error de tipeo (DB_PASS en vez de DB_PASSWORD).
     *
     * @param array<string, string> $valoresDesarrollo nombre => valor por defecto en desarrollo
     * @return array<string, string> nombre => valor
     */
    public static function variablesObligatorias(array $valoresDesarrollo): array
    {
        $valores = [];
        $faltantes = [];
        foreach ($valoresDesarrollo as $nombre => $valorDesarrollo) {
            $valor = self::leer($nombre) ?? (self::esDesarrollo() ? $valorDesarrollo : null);
            if ($valor === null) {
                $faltantes[] = $nombre;
            } else {
                $valores[$nombre] = $valor;
            }
        }

        if ($faltantes !== []) {
            throw new RuntimeException(sprintf(
                'Faltan variables de entorno: %s. En producción definilas donde corre PHP '
                . '(ej. env[DB_PASSWORD] = ... en el pool de PHP-FPM); en desarrollo, exportá '
                . 'APP_ENV=dev para usar los valores por defecto.',
                implode(', ', $faltantes)
            ));
        }

        return $valores;
    }

    /** Una variable con un valor por defecto que sirve en cualquier entorno (ej. el puerto estandar de Postgres). */
    public static function variable(string $nombre, string $porDefecto): string
    {
        return self::leer($nombre) ?? $porDefecto;
    }

    /**
     * Zona horaria del negocio: define que dia es "hoy" para vencimientos,
     * rangos de fechas y notas de credito. APP_TIMEZONE con un nombre IANA
     * (ej. America/Argentina/Buenos_Aires); UTC si no se define.
     *
     * Solo se aceptan nombres IANA y no offsets sueltos como "-03:00": en un
     * SET TIME ZONE, Postgres lee los offsets con la convencion POSIX, con el
     * signo al reves, y PHP y la base terminarian 6 horas desfasados.
     */
    public static function zonaHoraria(): string
    {
        $zona = self::variable('APP_TIMEZONE', 'UTC');
        if (!in_array($zona, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            throw new RuntimeException(
                "APP_TIMEZONE={$zona} no es una zona horaria IANA válida (ej. America/Argentina/Buenos_Aires o UTC)."
            );
        }

        return $zona;
    }

    /**
     * El valor de una variable, en este orden: la del entorno del proceso, la del archivo .env (ver ArchivoDeEntorno) y, para las
     * DB_*, la que sale de DATABASE_URL (ver UrlDeLaBase). Lo que se define de verdad en el entorno (el pool de PHP-FPM, `export`)
     * siempre gana al archivo, y una DB_* suelta gana a la URL.
     */
    private static function leer(string $nombre): ?string
    {
        $valor = getenv($nombre);
        if ($valor !== false && $valor !== '') {
            return $valor;
        }

        return ArchivoDeEntorno::valor($nombre) ?? UrlDeLaBase::variable($nombre);
    }
}
