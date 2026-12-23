<?php

declare(strict_types=1);

namespace App\Support\Rutas\Registro;

use App\Support\Nucleo\Tiempo;

/**
 * The daily files the record is kept in and the erasing of the old ones.
 *
 * Part of App\Support\Rutas\RegistroDeUrls (its constants and state): it only holds the methods.
 */
trait Archivos
{
    private function hoy(): int
    {
        return $this->reloj !== null ? ($this->reloj)() : time();
    }

    private function archivo(int $momento): string
    {
        return $this->dir . '/' . self::PREFIJO . Tiempo::utcDia($momento) . '.tsv';
    }

    /** Removes this class's day files older than DIAS_QUE_SE_GUARDAN, and nothing else. */
    private function depurar(): void
    {
        $limite = Tiempo::utcDia($this->hoy() - self::DIAS_QUE_SE_GUARDAN * Tiempo::DIA);
        foreach (glob($this->dir . '/' . self::PREFIJO . '*.tsv') ?: [] as $archivo) {
            if (preg_match('/^' . self::PREFIJO . '(\d{4}-\d{2}-\d{2})\.tsv$/', basename($archivo), $m) === 1 && $m[1] < $limite) {
                @unlink($archivo);
            }
        }
    }
}
