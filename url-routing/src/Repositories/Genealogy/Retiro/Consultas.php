<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Retiro;

/**
 * Whether a page may be reported, is withheld, or already has a pedido waiting.
 *
 * Part of App\Repositories\Genealogy\RetiroRepository (its constants and $this->db): it only holds the methods.
 */
trait Consultas
{
    /**
     * Whether a visitor would reach the page if it had no pedido de retiro, as the rest of the site decides
     * it (Privacidad): an event or a record that would give a living person away and a private colección
     * are not there for a visitor, so they can't be reported, and a pedido on one doesn't turn its 404 into
     * a 410 that confirms it exists. A living persona's page is there (it shows only «Persona viva»).
     */
    public function existe(string $tipo, int $id): bool
    {
        $desde = match ($tipo) {
            'suceso' => 'sucesos x WHERE ' . $this->privacidad->sqlSucesoVisible('x'),
            'registro' => 'registros x WHERE ' . $this->privacidad->sqlRegistroVisible('x'),
            'coleccion' => 'colecciones x WHERE x.publica',
            default => isset(self::TABLAS[$tipo]) ? self::TABLAS[$tipo] . ' x WHERE TRUE' : null,
        };

        return $desde !== null && $this->db->fetchValue("SELECT 1 FROM {$desde} AND x.id = ?", [$id]) !== null;
    }

    public function retirado(string $tipo, int $id): bool
    {
        return $this->db->fetchValue(
            'SELECT 1 FROM pedidos_retiro WHERE tipo = ? AND recurso_id = ? AND estado IN ' . self::QUE_OCULTAN,
            [$tipo, $id]
        ) !== null;
    }

    /** How many pedidos on this page are waiting for a decision: a page with many is not asked about again (see RetiroController). */
    public function pendientesDe(string $tipo, int $id): int
    {
        return (int)$this->db->fetchValue(
            "SELECT COUNT(*) FROM pedidos_retiro WHERE tipo = ? AND recurso_id = ? AND estado = 'pendiente'",
            [$tipo, $id]
        );
    }
}
