<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Lo que `Interruptores` sabe del catálogo: qué existe, valores por defecto y cómo se leen las referencias. */
trait InterruptoresCatalogo
{
    /** @var array<string, array<string, mixed>> id de función => definición */
    private array $funciones = [];

    /** @var array<string, string> */
    private array $plataformas = [];

    /** @return array<string, array<string, mixed>> */
    public function catalogo(): array
    {
        return $this->funciones;
    }

    /** @return array<string, string> */
    public function plataformas(): array
    {
        return $this->plataformas;
    }

    /** Número de interruptores: funciones más opciones. */
    public function totalInterruptores(): int
    {
        return count($this->todasLasRefs());
    }

    /**
     * Qué hace el sitio con esta ref cuando está apagada: 'ocultar' o 'no_disponible'.
     * Una opción usa la política de su función.
     */
    public function alApagar(string $ref): string
    {
        [$id] = $this->partir($ref);
        return $this->funciones[$id]['al_apagar'];
    }

    private function cargarCatalogo(string $ruta): void
    {
        ['plataformas' => $this->plataformas, 'funciones' => $this->funciones] = CargadorCatalogo::cargar($ruta);
    }
}
