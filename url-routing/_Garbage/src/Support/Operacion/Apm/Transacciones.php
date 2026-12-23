<?php

declare(strict_types=1);

namespace App\Support\Operacion\Apm;

/**
 * Opening, closing and annotating a transaction.
 *
 * Part of App\Support\Operacion\APM (its constants and state): it only holds the methods.
 */
trait Transacciones
{
    public function startTransaction(string $name): void
    {
        if (!$this->enabled || !$this->shouldSample()) {
            return;
        }

        $this->transactions[$name] = [
            'start' => microtime(true),
            'name' => $name,
            'duration' => 0,
            'status' => 'ongoing',
            'metadata' => [],
        ];
    }

    public function endTransaction(string $name, string $status = 'success'): void
    {
        if (!$this->enabled || !isset($this->transactions[$name])) {
            return;
        }

        $this->transactions[$name]['duration'] = (microtime(true) - $this->transactions[$name]['start']) * 1000;
        $this->transactions[$name]['status'] = $status;
    }

    public function addMetadata(string $transaction, string $key, mixed $value): void
    {
        if (!$this->enabled || !isset($this->transactions[$transaction])) {
            return;
        }

        $this->transactions[$transaction]['metadata'][$key] = $value;
    }
}
