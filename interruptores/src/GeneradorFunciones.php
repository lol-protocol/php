<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Escribe FUNCIONES.md (el listado de funciones por plataforma) a partir de catalogo.json. */
final class GeneradorFunciones
{
    /**
     * @param array<string, mixed> $crudo contenido de catalogo.json
     * @param array<string, array<string, mixed>> $funciones el catálogo ya normalizado
     */
    public static function markdown(array $crudo, array $funciones, int $totalInterruptores): string
    {
        $o = "# Listado de funciones por plataforma\n\n";
        $o .= "> Generado desde [`catalogo.json`](catalogo.json) con `php interruptores/bin/generar.php`. **No lo edites a mano**: cambia el catálogo y vuelve a generar.\n\n";
        $o .= self::resumen($funciones, $totalInterruptores);
        $o .= TablasMarkdown::tabla('Tipos', 'Tipo', $crudo['tipos']) . TablasMarkdown::tabla('Orígenes', 'Origen', $crudo['origenes']);
        foreach ($crudo['plataformas'] as $clave => $titulo) {
            $o .= self::plataforma($titulo, array_filter($funciones, static fn (array $f): bool => $f['plataforma'] === $clave));
        }
        $o .= "## Fuera del interruptor\n\nCarpetas del repo que no son una función de ninguna plataforma, o que el interruptor no debe tocar.\n\n";
        $o .= "| Carpeta | Motivo |\n|---|---|\n";
        foreach ($crudo['fuera_del_interruptor'] as $f) {
            $o .= "| `{$f['carpeta']}/` | " . TablasMarkdown::escapar($f['motivo']) . " |\n";
        }
        return $o;
    }

    /** @param array<string, array<string, mixed>> $funciones */
    private static function resumen(array $funciones, int $total): string
    {
        $de = static fn (string $p): int => count(array_filter($funciones, static fn ($f) => $f['plataforma'] === $p));
        $opciones = array_sum(array_map(static fn ($f) => count($f['opciones']), $funciones));
        $supuestas = count(array_filter($funciones, static fn ($f) => $f['supuesto']));
        return '- **' . count($funciones) . ' funciones** (' . $de('genealogia') . ' de genealogía y ' . $de('pos') . " de POS).\n"
            . "- **$opciones opciones** (sub-interruptores), y **$total interruptores** en total.\n"
            . "- **$supuestas funciones supuestas**, marcadas con *(supuesto)*: no vienen de la lista de la persona, las propuse a partir de sus respuestas. Hay que confirmarlas o quitarlas.\n\n"
            . "Cada función tiene su interruptor. Si tiene opciones, cada una tiene el suyo: una opción está encendida solo si su función también lo está. «Mínimo de opciones» dice cuántas tienen que quedar encendidas mientras la función esté encendida.\n\n";
    }

    /** @param array<string, array<string, mixed>> $grupo */
    private static function plataforma(string $titulo, array $grupo): string
    {
        $o = "## $titulo\n\n| Id | Función | Opciones | Tipo | Origen | Por defecto | Depende de |\n|---|---|---|---|---|---|---|\n";
        foreach ($grupo as $id => $f) {
            $o .= sprintf(
                "| `%s` | %s | %s | %s | `%s` | %s | %s |\n",
                $id,
                TablasMarkdown::escapar((string) $f['nombre']) . ($f['supuesto'] ? ' *(supuesto)*' : ''),
                count($f['opciones']) === 0 ? '—' : (string) count($f['opciones']) . ($f['min_opciones'] > 0 ? " (mín. {$f['min_opciones']})" : ''),
                (string) $f['tipo'],
                (string) $f['origen'],
                $f['por_defecto'] ? 'encendida' : 'apagada',
                $f['depende_de'] === [] ? '—' : TablasMarkdown::refs($f['depende_de']),
            );
        }
        $o .= "\n";
        foreach ($grupo as $id => $f) {
            $o .= self::detalle($id, $f);
        }
        return $o;
    }

    /**
     * @param array<string, mixed> $f
     */
    private static function detalle(string $id, array $f): string
    {
        $o = "### `$id` · " . TablasMarkdown::escapar((string) $f['nombre']) . "\n\n" . TablasMarkdown::escapar((string) $f['descripcion']) . "\n\n";
        if (!empty($f['carpetas'])) {
            $o .= 'Carpetas: ' . implode(', ', array_map(static fn (string $c): string => "`$c/`", $f['carpetas'])) . ".\n\n";
        }
        if ($f['al_apagar'] !== 'ocultar') {
            $o .= 'Al apagar: `' . $f['al_apagar'] . "` (se muestra como no disponible en vez de ocultarse).\n\n";
        }
        if (isset($f['nota'])) {
            $o .= '*Nota:* ' . TablasMarkdown::escapar((string) $f['nota']) . "\n\n";
        }
        if ($f['opciones'] === []) {
            return $o;
        }
        $o .= "| Opción (ref) | Nombre | Por defecto |\n|---|---|---|\n";
        foreach ($f['opciones'] as $op) {
            $dep = $op['depende_de'] === [] ? '' : ' (depende de ' . TablasMarkdown::refs($op['depende_de']) . ')';
            $o .= sprintf("| `%s:%s` | %s | %s |\n", $id, $op['id'], TablasMarkdown::escapar((string) $op['nombre']) . $dep, $op['por_defecto'] ? 'encendida' : 'apagada');
        }
        return $o . "\n";
    }
}
