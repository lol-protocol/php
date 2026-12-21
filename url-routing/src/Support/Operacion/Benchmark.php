<?php

declare(strict_types=1);

namespace App\Support\Operacion;

use App\Support\Operacion\Medicion\Resultados;

/**
 * @deprecated Sin uso desde que se comprobó (2026-11-07): ningún código del repositorio llama a esta clase,
 *             ni siquiera una prueba. Se conserva como referencia, no se borra.
 */
class Benchmark
{
    use Resultados;

    /** @var array<string, array{time: float, memory: int}> */
    private static array $marks = [];
    /** @var array<string, array<string, mixed>> */
    private static array $results = [];

    public static function start(string $label): void
    {
        self::$marks[$label] = [
            'time' => microtime(true),
            'memory' => memory_get_usage(true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function end(string $label): array
    {
        if (!isset(self::$marks[$label])) {
            return [];
        }

        $startTime = self::$marks[$label]['time'];
        $startMemory = self::$marks[$label]['memory'];
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);

        $result = [
            'label' => $label,
            'duration_ms' => round(($endTime - $startTime) * 1000, 3),
            'memory_used_kb' => round(($endMemory - $startMemory) / 1024, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
        ];

        self::$results[$label] = $result;
        unset(self::$marks[$label]);

        return $result;
    }

    public static function measure(string $label, callable $callback): mixed
    {
        self::start($label);
        $result = $callback();
        self::end($label);
        return $result;
    }
}
