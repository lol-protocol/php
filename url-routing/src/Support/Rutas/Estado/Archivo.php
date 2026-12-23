<?php

declare(strict_types=1);

namespace App\Support\Rutas\Estado;

/**
 * Reading and writing the state file of one sitemap, and what happens when it cannot be written.
 *
 * Part of App\Support\Rutas\SitemapEstado (its constants and state): it only holds the methods.
 */
trait Archivo
{
    /** @return array{huella: string, desde: int}|null */
    private function leer(string $archivo): ?array
    {
        $json = @file_get_contents($this->ruta($archivo));
        $estado = $json === false ? null : json_decode($json, true);

        return is_array($estado) && is_string($estado['huella'] ?? null) && is_int($estado['desde'] ?? null) ? $estado : null;
    }

    /** @param array<string, string|int> $estado */
    private function escribir(string $archivo, array $estado): bool
    {
        if (!is_dir($this->dir) && !@mkdir($this->dir, 0700, true) && !is_dir($this->dir)) {
            return $this->fallo('no se pudo crear la carpeta');
        }
        // Written aside and renamed, so a request that reads at the same time never sees half a file.
        $temporal = @tempnam($this->dir, 'tmp');
        if ($temporal === false) {
            return $this->fallo('no se pudo escribir el archivo de estado');
        }
        $fallo = match (true) {
            @file_put_contents($temporal, json_encode($estado)) === false => 'no se pudo escribir el archivo de estado',
            !@rename($temporal, $this->ruta($archivo)) => 'no se pudo reemplazar el archivo de estado',
            default => null,
        };
        if ($fallo !== null) {
            // fallo() first: it reports PHP's last message, and unlink() could leave its own.
            $this->fallo($fallo);
            @unlink($temporal);

            return false;
        }

        return true;
    }

    /** Says once per process why the state cannot be kept (PHP's own message, no sitemap URL) and returns false. */
    private function fallo(string $que): bool
    {
        if (!$this->avisado && $this->avisar !== null) {
            $this->avisado = true;
            ($this->avisar)("sitemap sin fechas: {$que}", ['dir' => $this->dir, 'php' => error_get_last()['message'] ?? '']);
        }

        return false;
    }

    /** One file per sitemap URL: the site's address is part of it, so two sites (or a test copy) never share one. */
    private function ruta(string $archivo): string
    {
        return $this->dir . '/' . hash('sha256', $archivo) . '.json';
    }
}
