<?php

declare(strict_types=1);

namespace App\Support\Nucleo\Registro;

/**
 * The batch size, the flush interval and where the log is written.
 *
 * Part of App\Support\Nucleo\Logger (its constants and state): it only holds the methods.
 */
trait Ajustes
{
    public function setBatchSize(int $size): void
    {
        $this->batchSize = max(1, $size);
    }

    public function setFlushInterval(float $seconds): void
    {
        $this->flushInterval = max(0.1, $seconds);
    }

    public function getLogFile(): string
    {
        return $this->logFile;
    }
}
