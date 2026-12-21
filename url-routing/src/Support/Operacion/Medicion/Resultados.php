<?php

declare(strict_types=1);

namespace App\Support\Operacion\Medicion;

/**
 * Reading, reporting and clearing what was measured.
 *
 * Part of App\Support\Operacion\Benchmark (its constants and state): it only holds the methods.
 */
trait Resultados
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function getResults(): array
    {
        return self::$results;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function getResult(string $label): array|null
    {
        return self::$results[$label] ?? null;
    }

    public static function report(): string
    {
        if (empty(self::$results)) {
            return 'No benchmarks recorded.';
        }

        $report = "Performance Benchmark Report\n";
        $report .= str_repeat('=', 60) . "\n\n";

        foreach (self::$results as $result) {
            $report .= "Benchmark: {$result['label']}\n";
            $report .= "  Duration: {$result['duration_ms']}ms\n";
            $report .= "  Memory Used: {$result['memory_used_kb']}KB\n";
            $report .= "  Peak Memory: {$result['peak_memory_mb']}MB\n";
            $report .= "\n";
        }

        return $report;
    }

    public static function reset(): void
    {
        self::$marks = [];
        self::$results = [];
    }

    public static function getMetric(string $label, string $metric): float|null
    {
        if (!isset(self::$results[$label])) {
            return null;
        }

        return match ($metric) {
            'duration' => self::$results[$label]['duration_ms'],
            'memory' => self::$results[$label]['memory_used_kb'],
            'peak' => self::$results[$label]['peak_memory_mb'],
            default => null,
        };
    }
}
