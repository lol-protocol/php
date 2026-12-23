<?php

declare(strict_types=1);

namespace App\Support\Operacion\Apm;

use App\Support\Nucleo\ServiceLocator;

/**
 * Errors and custom metrics.
 *
 * Part of App\Support\Operacion\APM (its constants and state): it only holds the methods.
 */
trait Registros
{
    /**
     * @param array<string, mixed> $context
     */
    public function recordError(\Throwable $exception, array $context = []): void
    {
        if (!$this->enabled) {
            return;
        }

        $this->errors[] = [
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'context' => $context,
            'timestamp' => microtime(true),
        ];

        ServiceLocator::getInstance()->getLogger()->error('APM Error recorded', [
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
        ]);
    }

    /**
     * @param array<string, string> $tags
     */
    public function recordCustomMetric(string $name, float $value, array $tags = []): void
    {
        if (!$this->enabled) {
            return;
        }

        $metric = [
            'name' => $name,
            'value' => $value,
            'tags' => $tags,
            'timestamp' => microtime(true),
        ];

        if (count($this->transactions) > 0) {
            $lastTransaction = array_key_last($this->transactions);
            $this->transactions[$lastTransaction]['metadata']['metrics'][$name] = $value;
        }
    }
}
