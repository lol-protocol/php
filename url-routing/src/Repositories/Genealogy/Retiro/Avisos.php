<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Retiro;

use App\Repositories\Base\AvisoUnico;

/**
 * What bin/pedidos-retiro.php runs to announce the new pedidos: claim the ones nobody has been told about.
 *
 * Part of App\Repositories\Genealogy\RetiroRepository (its $this->db): it only holds the method.
 */
trait Avisos
{
    use AvisoUnico;

    /**
     * Claims the pedidos nobody has been told about yet (still pending or hidden: one the owner already decided needs
     * no alert) and stamps each with avisado_en, oldest first, so that none is announced twice (see AvisoUnico). Nothing
     * about who asked or what they wrote: this is what a cron job mails.
     *
     * @return list<array{id: int, tipo: string, recurso_id: int, motivo: string, estado: string, creado_en: string}>
     */
    public function avisarNuevos(?int $ahora = null): array
    {
        return array_map(static fn(array $f): array => self::resumen($f) + ['estado' => (string)$f['estado'], 'creado_en' => (string)$f['creado_en']], $this->reclamarSinAvisar(
            'pedidos_retiro',
            'avisado_en',
            "SELECT id, tipo, recurso_id, motivo, estado, creado_en FROM pedidos_retiro
              WHERE avisado_en IS NULL AND estado IN ('pendiente', 'oculto') ORDER BY creado_en, id",
            $ahora
        ));
    }
}
