<?php

declare(strict_types=1);

namespace App\Support\Seguridad\RateLimiter;

/**
 * Limpia los archivos de los clientes que ya no piden. Each client leaves one small file in the temp
 * directory and nothing else removes it, so on a public site they would pile up for as long as the system
 * keeps /tmp. Only files named like the ones RateLimiter writes are touched.
 */
final class Barrido
{
    /** How often a request looks for stale files; the marker file keeps that from being a directory scan per request. */
    private const CADA = 600;

    public function __construct(private readonly string $prefijo, private readonly string $marcador)
    {
    }

    /** @return int how many files it deleted */
    public function barrer(int $masViejosQue): int
    {
        // PHP recuerda la fecha de cada archivo que ya miró: sin esto, un proceso que vive más de una petición
        // (las pruebas, un worker) vería la fecha vieja de un archivo que otro acaba de tocar y no lo barrería.
        clearstatcache();
        $limite = time() - $masViejosQue;
        $borrados = 0;

        foreach (glob($this->prefijo . '*') ?: [] as $archivo) {
            if (!preg_match('/^rate_limit_[0-9a-f]{64}$/', basename($archivo))) {
                continue;
            }
            $modificado = @filemtime($archivo);
            if ($modificado !== false && $modificado < $limite && @unlink($archivo)) {
                $borrados++;
            }
        }

        return $borrados;
    }

    /** At most once every CADA seconds, whichever request gets there first. */
    public function siToca(int $masViejosQue): void
    {
        $ultimo = @filemtime($this->marcador);
        if ($ultimo !== false && time() - $ultimo < self::CADA) {
            return;
        }

        // Claim the sweep before doing it, so the requests that arrive meanwhile skip it. If the marker cannot
        // be written the files cannot either, and there is nothing to sweep.
        if (@touch($this->marcador)) {
            $this->barrer($masViejosQue);
        }
    }
}
