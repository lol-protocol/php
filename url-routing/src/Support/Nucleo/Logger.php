<?php

declare(strict_types=1);

namespace App\Support\Nucleo;

use App\Support\Nucleo\Registro\Ajustes;
use App\Support\Nucleo\Registro\Niveles;

class Logger
{
    use Niveles;
    use Ajustes;

    /** From the most to the least verbose: LOG_LEVEL keeps the entries at that level and above. */
    private const NIVELES = ['DEBUG' => 0, 'INFO' => 1, 'WARNING' => 2, 'ERROR' => 3, 'CRITICAL' => 4];

    private static ?Logger $instance = null;
    private string $logFile;
    private int $minimo;
    /** @var list<string> */
    private array $batch = [];
    private int $batchSize = 100;
    private float $lastFlush = 0;
    private float $flushInterval = 5.0;

    private function __construct()
    {
        $this->logFile = getenv('LOG_FILE') ?: sys_get_temp_dir() . '/app.log';
        // An unknown or empty LOG_LEVEL falls back to INFO instead of silencing the log.
        $this->minimo = self::NIVELES[strtoupper((string)getenv('LOG_LEVEL'))] ?? self::NIVELES['INFO'];
        $this->lastFlush = microtime(true);
        register_shutdown_function([$this, 'flush']);
    }

    public static function getInstance(): Logger
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function log(string $level, string $message, array $context = []): void
    {
        if (self::NIVELES[$level] < $this->minimo) {
            return;
        }

        $timestamp = Tiempo::marca();
        // A byte that is not UTF-8 (an error message with what a visitor typed) must not erase the whole context.
        $contextStr = !empty($context) ? ' | ' . json_encode($context, JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR) : '';
        $logMessage = "[{$timestamp}] [{$level}] {$message}{$contextStr}\n";

        $this->batch[] = $logMessage;

        if (count($this->batch) >= $this->batchSize) {
            $this->flush();
        } elseif (microtime(true) - $this->lastFlush >= $this->flushInterval) {
            $this->flush();
        }
    }

    public function flush(): void
    {
        if (empty($this->batch)) {
            return;
        }

        $content = implode('', $this->batch);
        error_log($content, 3, $this->logFile);

        $this->batch = [];
        $this->lastFlush = microtime(true);
    }
}
