<?php

declare(strict_types=1);

namespace App\Nucleo;

use DateTimeZone;
use RuntimeException;

final class Config
{
    public const MONEDA = '$';
    public const NOMBRE_SISTEMA = 'Panel de Cobros, Ingresos y Funnel';

    /**
     * Formatea un monto ya consolidado a USD (los agregados/KPIs siempre lo
     * estan). El signo va antes del simbolo ("-$58.00", no "$-58.00"): los
     * cobros netos pueden dar negativo cuando hay devoluciones.
     */
    public static function dinero(float $monto): string
    {
        $monto = round($monto, 2);   // el resto de una resta de decimales (-0.00000001) no es "-$0.00"

        return ($monto < 0 ? '-' : '') . self::MONEDA . number_format(abs($monto), 2);
    }

    /**
     * true solo con APP_ENV=dev. Cualquier otro valor, o ninguno, es
     * produccion: la opcion segura es la que no hay que acordarse de activar.
     */
    public static function esDesarrollo(): bool
    {
        return getenv('APP_ENV') === 'dev';
    }

    /**
     * Las variables de entorno sin las cuales la app no deberia arrancar (las
     * credenciales de la base). En desarrollo, las que falten caen en su
     * valor de $valoresDesarrollo; en produccion, que falte alguna es un
     * error que las nombra a todas juntas, para no tener que descubrirlas de
     * a una.
     *
     * Antes todas las DB_* caian en silencio a valores de desarrollo, asi que
     * un error de tipeo (DB_PASS en vez de DB_PASSWORD) no fallaba: se
     * conectaba con la clave de desarrollo, o daba un error de autenticacion
     * que no decia que variable faltaba.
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

    /**
     * Con que base se conecta la app: host y puerto (con un valor estandar que sirve en cualquier entorno) y
     * nombre, usuario y clave (obligatorios fuera de desarrollo; ver variablesObligatorias()). Es el unico lugar
     * que sabe las DB_* y sus valores de desarrollo: Database la usa para conectarse y RespaldoDeLaBase para
     * el pg_dump, asi que no pueden desviarse.
     *
     * @return array{host: string, port: string, nombre: string, usuario: string, clave: string, sslmode?: string}
     */
    public static function credencialesDeLaBase(): array
    {
        ['DB_NAME' => $nombre, 'DB_USER' => $usuario, 'DB_PASSWORD' => $clave] = self::variablesObligatorias([
            'DB_NAME' => 'cobros_ingresos_funnels',
            'DB_USER' => 'cobros_app',
            'DB_PASSWORD' => 'cobros_app_dev',
        ]);

        $base = [
            'host' => self::variable('DB_HOST', '127.0.0.1'),
            'port' => self::variable('DB_PORT', '5432'),
            'nombre' => $nombre,
            'usuario' => $usuario,
            'clave' => $clave,
        ];

        // Sin definir, no se manda nada: libpq sigue mirando PGSSLMODE. Lista cerrada porque va dentro del DSN.
        $sslmode = self::variable('DB_SSLMODE', '');
        if ($sslmode === '') {
            return $base;
        }
        if (!in_array($sslmode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
            throw new RuntimeException('DB_SSLMODE (o el sslmode de DATABASE_URL) debe ser disable, allow, prefer, require, verify-ca o verify-full.');
        }

        return $base + ['sslmode' => $sslmode];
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
     * El valor de una variable de configuracion, en este orden: la del entorno del proceso, la del archivo .env (ver ArchivoDeEntorno) y, para DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD y DB_SSLMODE, la que sale de DATABASE_URL. Lo que se define de verdad
     * en el entorno (el pool de PHP-FPM, `export`) siempre gana al archivo, y una DB_* suelta gana a la URL.
     */
    private static function leer(string $nombre): ?string
    {
        $valor = getenv($nombre);
        if ($valor !== false && $valor !== '') {
            return $valor;
        }

        return ArchivoDeEntorno::valor($nombre) ?? self::delUrlDeLaBase($nombre);
    }

    /** El dato de la base que trae DATABASE_URL (del entorno o del .env), o null si no hay URL o no es una de las DB_*. */
    private static function delUrlDeLaBase(string $nombre): ?string
    {
        if (!in_array($nombre, ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_SSLMODE'], true)) {
            return null;
        }
        $url = getenv('DATABASE_URL');
        $url = $url !== false && $url !== '' ? $url : ArchivoDeEntorno::valor('DATABASE_URL');

        return $url === null ? null : UrlDeLaBase::componente($url, $nombre);
    }
}
