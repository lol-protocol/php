<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\Catalog;
use MarcalibrosApp\Request;

/** Los filtros del catálogo que llegan en la dirección (categoría, motivo y color), ya validados. */
final class CatalogFilters
{
    /** Colores de la paleta por los que se puede filtrar el catálogo (brand-tokens.md). */
    public const PALETTE = ['tinta' => '#1E2A38', 'papel' => '#F4EEE1', 'ocre' => '#C98B3A', 'verde' => '#3E5C4A', 'niebla' => '#7A9CB0'];

    private function __construct(
        public readonly ?string $slug,
        public readonly ?string $motif,
        public readonly ?string $color,
    ) {
    }

    /** Los filtros de la petición, o el mensaje de error si alguno no es válido. */
    public static function fromRequest(Request $request, Catalog $catalog): self|string
    {
        $slug = $request->param('categoria');
        if (isset($request->query['categoria']) && ($slug === null || !$catalog->hasCategory($slug))) {
            return 'No encontramos esa categoría.';
        }
        foreach (['motivo', 'color'] as $name) {
            if (isset($request->query[$name]) && !is_string($request->query[$name])) {
                return 'Ese filtro no es válido.';
            }
        }
        // Los filtros de motivo y color vienen de un formulario: "Todos" llega como valor vacío y no filtra.
        // La categoría no: va en el enlace, o se omite.
        $motif = self::optionalParam($request, 'motivo');
        if ($motif !== null && !$catalog->hasMotif($motif)) {
            return 'No encontramos ese motivo.';
        }
        $color = self::optionalParam($request, 'color');
        if ($color !== null && !isset(self::PALETTE[$color])) {
            return 'No encontramos ese color.';
        }
        return new self($slug, $motif, $color);
    }

    /** Hay filtro de motivo o de color (la categoría es una página, no un filtro). */
    public function filtering(): bool
    {
        return $this->motif !== null || $this->color !== null;
    }

    public function isEmpty(): bool
    {
        return $this->slug === null && !$this->filtering();
    }

    /** Color de la paleta en hexadecimal, como lo guarda el catálogo. */
    public function hex(): ?string
    {
        return $this->color === null ? null : self::PALETTE[$this->color];
    }

    /** @return array{categoria: ?string, motivo: ?string, color: ?string} Los mismos filtros, para armar otra dirección. */
    public function query(): array
    {
        return ['categoria' => $this->slug, 'motivo' => $this->motif, 'color' => $this->color];
    }

    private static function optionalParam(Request $request, string $name): ?string
    {
        $value = $request->param($name);
        return $value === null || $value === '' ? null : $value;
    }
}
