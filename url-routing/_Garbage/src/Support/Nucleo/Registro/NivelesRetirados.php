<?php

declare(strict_types=1);

namespace App\Support\Nucleo\Registro;

/** Logger::debug() y Logger::critical(): nadie los llamaba fuera de las pruebas. */
trait RetiradoDeNiveles
{
    /**
     * @param array<string, mixed> $context
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('DEBUG', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function critical(string $message, array $context = []): void
    {
        $this->log('CRITICAL', $message, $context);
    }
}
