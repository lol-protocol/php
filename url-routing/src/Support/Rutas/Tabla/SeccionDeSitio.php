<?php

declare(strict_types=1);

namespace App\Support\Rutas\Tabla;

/**
 * What docs/RUTAS.md says about one site: its entities, places, reserved routes, files and redirects.
 *
 * Part of App\Support\Rutas\TablaDeRutas: it only holds the static methods.
 */
trait SeccionDeSitio
{
    /**
     * @param array<string, mixed> $config
     */
    private static function sitio(string $nombre, array $config): string
    {
        $md = "## {$nombre}\n\n### Entidades (solo dígitos)\n\n| Dígitos | Tipo | Acciones | Filtros |\n|---|---|---|---|\n";
        $porLargo = $config['by_length'] ?? [];
        krsort($porLargo);
        foreach ($porLargo as $largo => $entrada) {
            $filtros = $entrada['filtros'] ?? [];
            $md .= "| {$largo} | {$entrada['type']} | " . self::acciones($entrada['actions'] ?? []) . ' | '
                . ($filtros === [] ? '—' : implode(' · ', $filtros) . ' (`/{id}/{filtro}/`)') . " |\n";
        }

        if (isset($config['place'])) {
            $md .= "\n### Lugares\n\n`/{país}/[{región}/[{ciudad}/]]` · acciones: "
                . self::acciones($config['place']['actions'] ?? []) . "\n";
        }

        $md .= "\n### Rutas reservadas\n\n| Ruta | Qué es | Acciones |\n|---|---|---|\n";
        foreach ($config['reserved'] ?? [] as $segmento => $entrada) {
            $ruta = $segmento === '' ? '/' : "/{$segmento}/";
            $acciones = isset($entrada['ruta'])
                ? "hasta {$entrada['ruta']} segmentos más"
                : self::acciones($entrada['actions'] ?? []);
            $md .= "| `{$ruta}` | " . self::destino($entrada) . " | {$acciones} |\n";
        }

        if (isset($config['archivos'])) {
            $md .= "\n### Archivos\n\n";
            foreach ($config['archivos'] as $archivo => $entrada) {
                $md .= '- `/' . (str_contains($archivo, '.') ? $archivo : "{$archivo}/…") . '` → ' . self::destino($entrada) . "\n";
            }
        }

        if (isset($config['redirect'])) {
            $md .= "\n### Redirecciones (301)\n\n";
            foreach ($config['redirect'] as $desde => $hacia) {
                $md .= "- `/{$desde}/` → `{$hacia}`\n";
            }
        }

        return $md;
    }

    /**
     * @param array<int, string> $acciones
     */
    private static function acciones(array $acciones): string
    {
        if ($acciones === []) {
            return '—';
        }

        return implode(' · ', array_map(static fn(int $c, string $m): string => "{$c} {$m}", array_keys($acciones), $acciones));
    }

    /**
     * @param array<string, mixed> $entrada
     */
    private static function destino(array $entrada): string
    {
        return '`' . $entrada['controller'] . '::' . ($entrada['method'] ?? 'index') . '`';
    }
}
