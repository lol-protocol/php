<?php

declare(strict_types=1);

namespace App\Nucleo;

use RuntimeException;

/**
 * El archivo .env del servidor: solo las variables de VARIABLES, con el formato mas simple. Lo lee Config despues de
 * mirar el entorno del proceso, que siempre gana.
 */
final class ArchivoDeEntorno
{
    /**
     * Las unicas variables que se leen del .env. Una lista cerrada a proposito: APP_ENV tiene que quedar fuera (un `APP_ENV=dev` en el archivo
     * convertiria produccion en desarrollo, con sus valores por defecto y el seed), y no hay razon para que el archivo toque nada mas.
     */
    public const VARIABLES = [
        'DATABASE_URL', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_SSLMODE', 'DB_PERSISTENT',
        'APP_TIMEZONE', 'TASAS_URL', 'TASAS_FUENTE', 'RESPALDOS_CARPETA',
    ];

    /** @var array<string, string>|null los valores del .env ya leido (null: todavia no se leyo) */
    private static ?array $leidos = null;
    private static ?string $archivoForzado = null;

    /**
     * Para las pruebas: lee ESTE archivo en vez de buscar el .env, o ninguno con `false`, y olvida lo ya leido. Con null vuelve a buscarlo.
     */
    public static function usar(string|false|null $ruta): void
    {
        self::$archivoForzado = $ruta === false ? '' : $ruta;
        self::$leidos = null;
    }

    /** Donde buscar el .env: APP_ENV_FILE si esta, o la carpeta del proyecto, o la de arriba (el proyecto en una subcarpeta del repositorio). */
    private static function ruta(): ?string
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
    private static function valores(): array
    {
        if (self::$leidos !== null) {
            return self::$leidos;
        }

        $valores = [];
        $ruta = self::ruta();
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
                if (in_array($m[1], self::VARIABLES, true) && $valor !== '') {
                    $valores[$m[1]] = $valor;
                }
            }
        }

        return self::$leidos = $valores;
    }

    /** El valor de $nombre en el .env, o null si el archivo no esta o no lo trae (o si no es una de VARIABLES). */
    public static function valor(string $nombre): ?string
    {
        return self::valores()[$nombre] ?? null;
    }
}
