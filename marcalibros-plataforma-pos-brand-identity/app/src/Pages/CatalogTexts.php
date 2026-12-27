<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\Catalog;
use MarcalibrosApp\Palette;
use MarcalibrosApp\View;

/** Cómo se nombran y describen los marcalibros del catálogo en las páginas. */
final class CatalogTexts
{
    public function __construct(private readonly Catalog $catalog, private readonly View $view)
    {
    }

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    public function presentEntry(array $entry): array
    {
        $motif = $this->catalog->motifName((string) $entry['motivo']);
        return [
            'id' => (string) $entry['id'],
            'motif' => $motif,
            'category' => (string) $entry['categoria'],
            'categorySlug' => (string) $entry['categoria_slug'],
            'family' => (string) $entry['familia'],
            'alt' => 'Marcalibro de ' . $entry['categoria'] . ': ' . mb_strtolower($motif),
        ];
    }

    /**
     * Título y bajada de una lista de marcalibros (una categoría, o el resultado de un filtro).
     *
     * @param array<string, mixed>|null $category
     * @return array{string, string}
     */
    public function listingText(?array $category, CatalogFilters $filters, int $count): array
    {
        $familySingular = ['movimiento literario' => 'de este movimiento literario', 'tipo de texto' => 'para este tipo de texto'];
        if (!$filters->filtering() && $category !== null) {
            $motifs = array_map(fn ($m): string => mb_strtolower($this->catalog->motifName((string) $m)), $category['motivos'] ?? []);
            return [(string) $category['nombre'], $count . ' marcalibros ' . ($familySingular[(string) $category['familia']] ?? '') . '. Motivos: ' . implode(', ', $motifs) . '.'];
        }
        $parts = [];
        if ($filters->motif !== null) {
            $parts[] = 'con el motivo «' . $this->catalog->motifName($filters->motif) . '»';
        }
        if (($hex = $filters->hex()) !== null) {
            $parts[] = 'que usan el color ' . mb_strtolower($this->view->colorName($hex));
        }
        if ($category !== null) {
            $parts[] = 'en ' . $category['nombre'];
        }
        $found = match ($count) {
            0 => 'No hay marcalibros',
            1 => 'Un marcalibro',
            default => $count . ' marcalibros',
        };
        return [$category === null ? 'Resultados' : (string) $category['nombre'], $found . ' ' . implode(' ', $parts) . '.'];
    }

    /**
     * Motivos para el filtro, agrupados por categoría y en el orden del catálogo.
     *
     * @return array<string, array<string, string>>
     */
    public function motifOptions(): array
    {
        $groups = [];
        foreach ($this->catalog->categories() as $category) {
            foreach ($category['motivos'] ?? [] as $motif) {
                $groups[(string) $category['nombre']][(string) $motif] = $this->catalog->motifName((string) $motif);
            }
        }
        return $groups;
    }

    /** @return array<string, string> Colores para el filtro: nombre en la dirección => nombre visible. */
    public function colorOptions(): array
    {
        return array_map(fn (string $hex): string => $this->view->colorName($hex), Palette::COLORS);
    }
}
