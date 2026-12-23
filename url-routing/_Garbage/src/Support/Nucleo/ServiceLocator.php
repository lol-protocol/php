<?php

declare(strict_types=1);

namespace App\Support\Nucleo;

/** Two methods of ServiceLocator. */
trait RetiradoDeServiceLocator
{
    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    public function getContainer(): Container
    {
        return $this->container;
    }
}
