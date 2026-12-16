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
    public static function dinero(float $amount): string
    {
        return ($amount < 0 ? '-' : '') . self::MONEDA . number_format(abs($amount), 2);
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
     * @return array{host: string, port: string, nombre: string, usuario: string, clave: string}
     */
    public static function credencialesDeLaBase(): array
    {
        ['DB_NAME' => $nombre, 'DB_USER' => $usuario, 'DB_PASSWORD' => $clave] = self::variablesObligatorias([
            'DB_NAME' => 'cobros_ingresos_funnels',
            'DB_USER' => 'cobros_app',
            'DB_PASSWORD' => 'cobros_app_dev',
        ]);

        return [
            'host' => self::variable('DB_HOST', '127.0.0.1'),
            'port' => self::variable('DB_PORT', '5432'),
            'nombre' => $nombre,
            'usuario' => $usuario,
            'clave' => $clave,
        ];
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
     * El valor de una variable de configuracion, en este orden: la del entorno del proceso, la del archivo .env (ver
     * valoresDelArchivo()) y, para DB_HOST, DB_PORT, DB_NAME, DB_USER y DB_PASSWORD, la que sale de DATABASE_URL. Lo que se define de verdad
     * en el entorno (el pool de PHP-FPM, `export`) siempre gana al archivo, y una DB_* suelta gana a la URL.
     */
    private static function leer(string $nombre): ?string
    {
        $valor = getenv($nombre);
        if ($valor !== false && $valor !== '') {
            return $valor;
        }

        return self::delArchivo($nombre) ?? self::delUrlDeLaBase($nombre);
    }

    /**
     * Las unicas variables que se leen del .env. Una lista cerrada a proposito: APP_ENV tiene que quedar fuera (un `APP_ENV=dev` en el archivo
     * convertiria produccion en desarrollo, con sus valores por defecto y el seed), y no hay razon para que el archivo toque nada mas.
     */
    public const VARIABLES_DEL_ARCHIVO = [
        'DATABASE_URL', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_PERSISTENT',
        'APP_TIMEZONE', 'TASAS_URL', 'TASAS_FUENTE', 'RESPALDOS_CARPETA',
    ];

    /** @var array<string, string>|null los valores del .env ya leido (null: todavia no se leyo) */
    private static ?array $delArchivo = null;
    private static ?string $archivoForzado = null;

    /**
     * Para las pruebas: lee ESTE archivo en vez de buscar el .env, o ninguno con `false`, y olvida lo ya leido. Con null vuelve a buscarlo.
     */
    public static function usarArchivoDeEntorno(string|false|null $ruta): void
    {
        self::$archivoForzado = $ruta === false ? '' : $ruta;
        self::$delArchivo = null;
    }

    /** Donde buscar el .env: APP_ENV_FILE si esta, o la carpeta del proyecto, o la de arriba (el proyecto en una subcarpeta del repositorio). */
    private static function archivoDeEntorno(): ?string
    {
        if (self::$archivoForzado !== null) {
            return self::$archivoForzado === '' ? null : self::$archivoForzado;
        }
        $explicito = getenv('APP_ENV_FILE');
        if ($explicito !== false && $explicito !== '') {
            return $explicito;
        }
        foreach ([dirname(__DIR__, 2) . '/.env', dirname(__DIR__, 3) . '/.env'] as $candidato) {
            if (is_file($candidato)) {
                return $candidato;
            }
        }

        return null;
    }

    /**
     * Las variables del .env que estan en VARIABLES_DEL_ARCHIVO. Es el formato mas simple: `NOMBRE=valor`, una por linea; las lineas vacias y
     * las que empiezan con # se ignoran; un valor puede ir entre comillas simples o dobles, que se sacan. No hay interpolacion, ni `export`, ni
     * ejecucion de nada. Es lo que deja vps-setup/06_A (DATABASE_URL, modo 600, del usuario de la app).
     *
     * @return array<string, string>
     */
    private static function valoresDelArchivo(): array
    {
        if (self::$delArchivo !== null) {
            return self::$delArchivo;
        }

        $valores = [];
        $ruta = self::archivoDeEntorno();
        if ($ruta !== null && is_file($ruta)) {
            $texto = is_readable($ruta) ? file_get_contents($ruta) : false;
            if ($texto === false) {
                // Callar aca daria «faltan variables de entorno»: la causa real (un permiso) quedaria escondida.
                throw new RuntimeException("No se puede leer el archivo de configuración {$ruta}: revisá que lo lea el usuario con el que corre PHP.");
            }
            foreach (preg_split('/\r\n|\n|\r/', $texto) ?: [] as $linea) {
                $linea = trim($linea);
                if ($linea === '' || $linea[0] === '#' || preg_match('/^([A-Z][A-Z0-9_]*)=(.*)$/s', $linea, $m) !== 1) {
                    continue;
                }
                $valor = trim($m[2]);
                if (preg_match('/^(["\'])(.*)\1$/s', $valor, $comillas) === 1) {
                    $valor = $comillas[2];
                }
                if (in_array($m[1], self::VARIABLES_DEL_ARCHIVO, true) && $valor !== '') {
                    $valores[$m[1]] = $valor;
                }
            }
        }

        return self::$delArchivo = $valores;
    }

    private static function delArchivo(string $nombre): ?string
    {
        return self::valoresDelArchivo()[$nombre] ?? null;
    }

    /**
     * DB_HOST, DB_PORT, DB_NAME, DB_USER y DB_PASSWORD a partir de DATABASE_URL (postgresql://usuario:clave@host:puerto/base), que es como vps-setup
     * entrega la base. Una URL mal armada es un error que NO repite la URL: lleva la clave.
     */
    private static function delUrlDeLaBase(string $nombre): ?string
    {
        if (!in_array($nombre, ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'], true)) {
            return null;
        }
        $url = getenv('DATABASE_URL');
        $url = $url !== false && $url !== '' ? $url : (self::valoresDelArchivo()['DATABASE_URL'] ?? null);
        if ($url === null) {
            return null;
        }

        $partes = parse_url($url);
        if (
            $partes === false
            || !in_array($partes['scheme'] ?? '', ['postgres', 'postgresql'], true)
            || ($partes['host'] ?? '') === ''
            || ($partes['user'] ?? '') === ''
            || trim($partes['path'] ?? '', '/') === ''
        ) {
            throw new RuntimeException(
                'DATABASE_URL no es una dirección de PostgreSQL válida (postgresql://usuario:clave@host:puerto/base). '
                . 'No se muestra su valor porque lleva la clave.'
            );
        }

        return match ($nombre) {
            'DB_HOST' => $partes['host'],
            'DB_PORT' => isset($partes['port']) ? (string) $partes['port'] : null,
            'DB_NAME' => rawurldecode(trim($partes['path'], '/')),
            'DB_USER' => rawurldecode($partes['user']),
            default => isset($partes['pass']) ? rawurldecode($partes['pass']) : null,
        };
    }
}
