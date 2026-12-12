<?php

declare(strict_types=1);

namespace App\Support\Seguridad;

use App\Support\Seguridad\RateLimiter\Barrido;
use App\Support\Seguridad\RateLimiter\IpCliente;
use App\Support\Seguridad\RateLimiter\Ventana;

class RateLimiter
{
    /**
     * The longest window isAllowed() accepts. A client's file keeps the requests of its window and is swept
     * (STALE_AFTER) when nothing has touched it for this long, so a longer window would lose requests the
     * sweep deleted along with the file and the limit would silently stop holding: asking for one is an error.
     * The pedidos de retiro use all of it (one hour); the rest of the site, a minute.
     */
    public const VENTANA_MAXIMA = 3600;

    /** A client's file this old belongs to a window that closed long ago: not even the longest one reaches back this far. */
    private const STALE_AFTER = self::VENTANA_MAXIMA;

    private static ?RateLimiter $instance = null;
    private string $storePath;
    private Barrido $barrido;
    private int $retryAfter = 0;

    private function __construct()
    {
        $this->storePath = sys_get_temp_dir() . '/rate_limit_';
        // The marker is not "rate_limit_...": the sweep must never take its own marker for a client's file.
        $this->barrido = new Barrido($this->storePath, sys_get_temp_dir() . '/rate_limit-sweep');
    }

    public static function getInstance(): RateLimiter
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * @throws \InvalidArgumentException when the window is negative or longer than VENTANA_MAXIMA (a window of
     *         0 s is allowed: it remembers nothing, so it never limits)
     */
    public function isAllowed(string $ip, int $maxRequests = 100, int $windowSeconds = 60): bool
    {
        if ($windowSeconds < 0 || $windowSeconds > self::VENTANA_MAXIMA) {
            throw new \InvalidArgumentException(
                "La ventana de {$windowSeconds} s no cabe en lo que RateLimiter recuerda (0 a " . self::VENTANA_MAXIMA . ' s).'
            );
        }

        $espera = Ventana::intentar($this->storePath . hash('sha256', $ip), $maxRequests, $windowSeconds, time());
        if ($espera === null) {
            return true;
        }

        $this->retryAfter = $espera;
        return false;
    }

    /** La IP del cliente, sin fiarse de cabeceras que no vengan de un proxy de TRUSTED_PROXIES (ver IpCliente). */
    public function getClientIp(): string
    {
        return IpCliente::obtener();
    }

    /** Seconds until the client that was just refused may try again (0 if it was not refused). */
    public function retryAfter(): int
    {
        return $this->retryAfter;
    }

    public function checkLimit(int $maxRequests = 100, int $windowSeconds = 60): bool
    {
        $this->barrido->siToca(self::STALE_AFTER);

        $ip = $this->getClientIp();
        $this->retryAfter = 0;
        if (!$this->isAllowed($ip, $maxRequests, $windowSeconds)) {
            http_response_code(429);
            if (!headers_sent()) {
                header('Retry-After: ' . $this->retryAfter);
            }
            return false;
        }
        return true;
    }

    /**
     * Deletes the files of clients that have not asked for an hour (ver Barrido).
     *
     * @return int how many files it deleted
     */
    public function sweep(int $olderThanSeconds = self::STALE_AFTER): int
    {
        return $this->barrido->barrer($olderThanSeconds);
    }
}
