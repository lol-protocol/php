<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Cola;

/**
 * Lo pendiente de una persona, reunido para un solo correo (docs/01, §3): qué se envía y qué se retira de la cola.
 * Quien llama entrega solo los ítems pendientes de esa persona: nunca hay envío conjunto.
 */
final class Agrupacion
{
    /**
     * @param list<ItemPendiente> $enviar de la más antigua a la más nueva
     * @param list<ItemPendiente> $retirar las que ya no son válidas y las repetidas
     */
    private function __construct(
        public readonly array $enviar,
        public readonly array $retirar,
    ) {
    }

    /**
     * De una novedad encolada varias veces se envía la más antigua.
     * @param list<ItemPendiente> $pendientes en cualquier orden
     * @param callable(string):bool $sigueValido ¿el contenido de esta referencia todavía existe? Si falla con una
     *                                           excepción, se deja pasar: sin proveedor no se envía (docs/01, §9)
     */
    public static function de(array $pendientes, callable $sigueValido): self
    {
        usort($pendientes, static fn (ItemPendiente $a, ItemPendiente $b): int
            => [$a->creadoAt, $a->id] <=> [$b->creadoAt, $b->id]);
        $vistas = [];
        $enviar = [];
        $retirar = [];
        foreach ($pendientes as $item) {
            if (!isset($vistas[$item->refContenido]) && $sigueValido($item->refContenido)) {
                $enviar[] = $item;
            } else {
                $retirar[] = $item;
            }
            $vistas[$item->refContenido] = true;
        }
        return new self($enviar, $retirar);
    }

    /** Sin contenido no se envía nada. */
    public function hayEnvio(): bool
    {
        return $this->enviar !== [];
    }
}
