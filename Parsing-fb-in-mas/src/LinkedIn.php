<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class LinkedIn extends Analizador
{
    public const string RED = 'linkedin';
    public const array DOMINIOS = ['linkedin.com'];
    protected const array PUBLICACIONES = ['^/(posts|feed/update|pulse)/'];

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo - Ingeniera - Acme | LinkedIn»
        $titulo = self::titulo($d);
        $nombre = $d['persona']['nombre'] ?? null;
        $titular = $d['persona']['titular'] ?? null;
        if ($titulo !== null) {
            $titulo = (string) preg_replace('/\s*\|\s*LinkedIn\s*$/iu', '', $titulo);
            $partes = preg_split('/\s+[-–]\s+/u', $titulo) ?: [];
            $nombre ??= $partes[0] ?? null;
            if ($titular === null && count($partes) > 1) {
                $titular = implode(' - ', array_slice($partes, 1));
            }
        }

        // «Ubicación: Santiago, Chile · 500+ contactos · …»
        $descripcion = $d['meta']['og:description'] ?? ($d['persona']['descripcion'] ?? null);
        $lugar = $d['persona']['lugar'] ?? null;
        if ($lugar === null && $descripcion !== null
            && preg_match('/(?:Ubicaci[oó]n|Location)\s*:\s*([^·|]+)/iu', $descripcion, $m) === 1) {
            $lugar = trim($m[1]);
        }

        return [
            'usuario' => self::deLaDireccion($url, '#/in/([^/?\#]+)#i'),
            'nombre' => $nombre,
            'titular' => $titular,
            'lugar' => $lugar,
            'descripcion' => $descripcion,
        ];
    }
}
