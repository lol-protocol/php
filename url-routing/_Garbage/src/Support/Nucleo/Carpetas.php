<?php

declare(strict_types=1);

namespace App\Support\Nucleo;

/** The method retired from Carpetas: only Assets/Versionado.php (also in _Garbage/) called it. */
trait RetiradoDeCarpetas
{
    public static function publica(): string
    {
        return self::raiz() . '/public';
    }
}
