<?php

declare(strict_types=1);

namespace ParsingFbInMas;

use RuntimeException;

/** Lo que comparten los programas de `bin/`, para no copiarlo en cada uno. */
final class Cli
{
    /**
     * Carga la lista de exclusión que se pasó con `--excluir=`. Si no se puede leer, o una línea está mal escrita,
     * lo dice por la salida de errores y termina con código 2. Si la lista no tiene ninguna entrada (todo comentado,
     * o vacía) avisa: casi seguro es un error y no se estaría excluyendo a nadie.
     */
    public static function exclusiones(string $ruta): Exclusiones
    {
        try {
            $lista = Exclusiones::desdeArchivo($ruta);
        } catch (RuntimeException $e) {
            self::fallar($e->getMessage());
        }
        if ($lista->estaVacia()) {
            fwrite(STDERR, "Aviso: la lista de exclusión $ruta no tiene ninguna entrada, así que no se excluye a nadie.\n");
        }
        return $lista;
    }

    /**
     * Escribe el mensaje por la salida de errores y termina: con 2 si el error es de uso (argumentos que no sirven),
     * con 1 si falló el trabajo (un archivo que no se pudo leer o escribir).
     */
    public static function fallar(string $mensaje, int $codigo = 2): never
    {
        fwrite(STDERR, rtrim($mensaje, "\n") . "\n");
        exit($codigo);
    }

    /** Un error de uso (argumentos que no sirven): escribe el uso por la salida de errores y termina con código 2. */
    public static function usoIncorrecto(string $uso): never
    {
        self::fallar($uso);
    }

    /**
     * Los programas no descargan nada: si una de las rutas es una URL, lo dice y termina con código 2 (error de uso).
     *
     * @param list<string> $rutas
     */
    public static function sinUrls(array $rutas): void
    {
        foreach ($rutas as $ruta) {
            if (Lote::esUrl($ruta)) {
                self::fallar("$ruta: esto no descarga nada; guarda el archivo y pásame la ruta.");
            }
        }
    }

    /** Un archivo de entrada que no existe o no se pudo abrir: lo dice y termina con código 1. */
    public static function noSePudoLeer(string $ruta): never
    {
        self::fallar("$ruta: no se pudo leer", 1);
    }

    /**
     * Abre un archivo de entrada para leerlo; si no existe o no se puede abrir, lo dice y termina con código 1.
     *
     * @return resource
     */
    public static function abrirLectura(string $ruta)
    {
        $f = Lote::abrir($ruta);
        return $f === false ? self::noSePudoLeer($ruta) : $f;
    }

    /**
     * Revisa los argumentos ANTES de interpretarlos. Una opción desconocida o mal escrita no se toma por un archivo
     * de entrada: `--excluir lista.txt` (con espacio en vez de `=`) o `--sin-revison` no deben dejar que el programa siga
     * sin la exclusión que se quería. Termina con código 2 y el uso; `-h` y `--help` escriben el uso y terminan con 0.
     *
     * @param list<string> $argumentos los de la línea de comandos, sin el nombre del programa
     * @param list<string> $conocidas `--jsonl` (sin valor) o `--excluir=` (con valor)
     */
    public static function validar(array $argumentos, array $conocidas, string $uso): void
    {
        foreach ($argumentos as $arg) {
            if ($arg === '-h' || $arg === '--help') {
                fwrite(STDOUT, $uso);
                exit(0);
            }
            if (!str_starts_with($arg, '--')) {
                continue;
            }
            foreach ($conocidas as $conocida) {
                if (str_ends_with($conocida, '=')) {
                    if (str_starts_with($arg, $conocida)) {
                        continue 2;
                    }
                    if ($arg === rtrim($conocida, '=')) {
                        self::fallar("$arg pide un valor y se escribe junto, sin espacio: $conocida" . "valor\n$uso");
                    }
                } elseif ($arg === $conocida) {
                    continue 2;
                }
            }
            self::fallar('Opción desconocida «' . explode('=', $arg, 2)[0] . "».\n$uso");
        }
    }

    /** El valor de una opción `--nombre=valor` (puede ser vacío), o null si `$arg` no es esa opción. */
    public static function valor(string $arg, string $nombre): ?string
    {
        return str_starts_with($arg, $nombre . '=') ? substr($arg, strlen($nombre) + 1) : null;
    }

    /** Un entero de `$minimo` en adelante; si el valor no lo es, lo dice y termina con código 2. */
    public static function entero(string $opcion, string $valor, int $minimo): int
    {
        if (preg_match('/^\d+\z/', $valor) !== 1 || (int) $valor < $minimo) {
            self::fallar("$opcion pide un número entero de $minimo en adelante (llegó «{$valor}»)");
        }
        return (int) $valor;
    }

    /** Un número (con punto decimal); si el valor no lo es, lo dice y termina con código 2. */
    public static function decimal(string $opcion, string $valor): float
    {
        if (!is_numeric($valor)) {
            self::fallar("$opcion pide un número, como 0.6 (llegó «{$valor}»)");
        }
        return (float) $valor;
    }

    /** Una fecha AAAA-MM-DD que existe; si el valor no lo es, lo dice y termina con código 2. */
    public static function fecha(string $opcion, string $valor): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})\z/', $valor, $m) !== 1 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            self::fallar("$opcion pide una fecha real AAAA-MM-DD (llegó «{$valor}»)");
        }
        return $valor;
    }
}
