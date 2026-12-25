<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/**
 * Lo que comparten todos los archivos de var/: crear la carpeta, escribir de forma atómica y trabajar con el archivo
 * bloqueado. Antes cada clase (Interruptores, Escenas, Programados, Usuarios y RegistroJsonl) llevaba su propia copia.
 */
final class Archivos
{
    /** Permisos: carpeta de var/, archivos de var/, archivos solo del dueño (claves) y archivos que lee otra aplicación. */
    public const MODO_CARPETA = 0770;
    public const MODO_ARCHIVO = 0660;
    public const MODO_PRIVADO = 0600;
    public const MODO_LEGIBLE = 0644;

    /** Largo máximo de lo que se guarda en un registro: quién cambió y el motivo. */
    public const LARGO_QUIEN = 64;
    public const LARGO_MOTIVO = 80;

    /** La carpeta var/: la de INTERRUPTORES_VAR si está puesta (las pruebas la cambian) o la del proyecto, sin barra final. */
    public static function carpetaVar(): string
    {
        return rtrim((string) (getenv('INTERRUPTORES_VAR') ?: dirname(__DIR__) . '/var'), '/');
    }

    /** Crea la carpeta (con permisos MODO_CARPETA) si no existe. */
    public static function crearCarpeta(string $dir): void
    {
        if (!is_dir($dir) && !mkdir($dir, self::MODO_CARPETA, true) && !is_dir($dir)) {
            throw new \RuntimeException("No se puede crear {$dir}");
        }
    }

    /** Escribe a un temporal con los permisos pedidos y lo renombra: nadie ve nunca un archivo a medias. */
    public static function escribirAtomico(string $ruta, string $contenido, int $modo = self::MODO_ARCHIVO): void
    {
        $temp = $ruta . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temp, $contenido, LOCK_EX) === false || !chmod($temp, $modo) || !rename($temp, $ruta)) {
            @unlink($temp);
            throw new \RuntimeException("No se pudo guardar {$ruta}");
        }
    }

    /**
     * Un texto libre listo para guardar en un registro: sin caracteres de control, UTF-8 válido y de $largo bytes como
     * máximo. Se corta en el límite de un carácter: partir una tilde a la mitad dejaba un texto que json_encode rechaza.
     */
    public static function limpiarTexto(string $texto, int $largo): string
    {
        $limpio = mb_scrub((string) preg_replace('/[[:cntrl:]]/', '', $texto), 'UTF-8');
        return mb_strcut($limpio, 0, $largo, 'UTF-8');
    }

    /**
     * Lee un archivo JSON cuya raíz es un arreglo. Si no existe, devuelve [] (todavía no se escribió nada).
     *
     * @param string $que lo que contiene, para el mensaje de error («usuarios», «cambios programados»…)
     * @return array<mixed>
     * @throws \RuntimeException si el archivo existe pero no es un JSON válido de ese tipo
     */
    public static function leerJson(string $ruta, string $que): array
    {
        if (!is_file($ruta)) {
            return [];
        }
        $datos = json_decode((string) file_get_contents($ruta), true);
        if (!is_array($datos)) {
            throw new \RuntimeException("El archivo de {$que} está dañado: {$ruta}");
        }
        return $datos;
    }

    /**
     * Lee un archivo de configuración que tiene que existir (el catálogo, las escenas) y lo decodifica.
     *
     * @param string $que lo que es, con su artículo, para el mensaje de error («el catálogo», «las escenas»)
     * @throws \RuntimeException si no se puede leer
     * @throws \JsonException si no es JSON
     */
    public static function leerJsonExigido(string $ruta, string $que): mixed
    {
        $crudo = @file_get_contents($ruta);
        if ($crudo === false) {
            throw new \RuntimeException("No se puede leer {$que}: {$ruta}");
        }
        return json_decode($crudo, true, 512, JSON_THROW_ON_ERROR);
    }

    /** JSON legible y con el último salto de línea, listo para escribirAtomico(). */
    public static function aJson(mixed $datos): string
    {
        return json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    }

    /**
     * Corre $accion con un bloqueo exclusivo, en un archivo `.lock` al lado de $ruta. Devuelve lo que devuelva $accion.
     *
     * @template T
     * @param callable(): T $accion
     * @param string $que lo que se bloquea, para el mensaje de error («el estado», «los usuarios»…)
     * @return T
     */
    public static function conBloqueo(string $ruta, string $que, callable $accion, int $modo = self::MODO_ARCHIVO): mixed
    {
        self::crearCarpeta(dirname($ruta));
        $fh = fopen($ruta . '.lock', 'c');
        if ($fh !== false) {
            @chmod($ruta . '.lock', $modo);
        }
        if ($fh === false || !flock($fh, LOCK_EX)) {
            if ($fh !== false) {
                fclose($fh);
            }
            throw new \RuntimeException("No se pudo bloquear {$que}.");
        }
        try {
            return $accion();
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }
}
