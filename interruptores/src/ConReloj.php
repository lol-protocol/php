<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** La hora de la clase, que las pruebas pueden fijar: sin reloj propio se usa `time()`. */
trait ConReloj
{
    /** @var (\Closure(): int)|null */
    private ?\Closure $reloj = null;

    private function ahora(): int
    {
        return $this->reloj !== null ? ($this->reloj)() : time();
    }
}
