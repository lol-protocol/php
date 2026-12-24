<?php

declare(strict_types=1);

namespace App\Support\Seguridad;

/** RateLimiter::sweep(): solo la llamaban las pruebas; el barrido real es Barrido::siToca(). */
trait RetiradoDeRateLimiter
{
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
