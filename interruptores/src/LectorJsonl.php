<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Lee un registro JSON Lines desde el final: el coste no depende del tamaño del archivo. */
final class LectorJsonl
{
    private const BLOQUE = 8192;

    /**
     * Los últimos $n eventos del archivo, el más nuevo primero. Las líneas que no son JSON se saltan.
     *
     * @return list<array<string, mixed>>
     */
    public static function ultimas(string $ruta, int $n): array
    {
        // PHP guarda en caché el tamaño que vio al último stat(): sin esto, un anotar() previo
        // en el mismo proceso hace que se pierda la última línea.
        clearstatcache(true, $ruta);
        if ($n <= 0 || !is_file($ruta)) {
            return [];
        }
        $fh = fopen($ruta, 'rb');
        if ($fh === false) {
            return [];
        }
        $pos = (int) filesize($ruta);
        $buf = '';
        $lineas = [];
        try {
            while ($pos > 0 && count($lineas) <= $n + 1) {
                $leer = min(self::BLOQUE, $pos);
                $pos -= $leer;
                fseek($fh, $pos);
                $buf = (string) fread($fh, $leer) . $buf;
                $lineas = explode("\n", $buf);
            }
        } finally {
            fclose($fh);
        }
        if ($pos > 0) {
            array_shift($lineas); // el primer trozo puede empezar a mitad de una línea
        }

        $salida = [];
        for ($k = count($lineas) - 1; $k >= 0 && count($salida) < $n; $k--) {
            $linea = trim($lineas[$k]);
            if ($linea === '') {
                continue;
            }
            $evento = json_decode($linea, true);
            if (is_array($evento)) {
                $salida[] = $evento;
            }
        }
        return $salida;
    }
}
