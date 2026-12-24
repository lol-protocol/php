<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

use App\Repositories\Base\AvisoUnico;

/**
 * Lo que un cron puede contar de las solicitudes de exclusión: cuántas hay y si alguna espera respuesta a su bloqueo
 * temporal. Nada de quién es la persona, ni siquiera su número: ese correo viaja sin cifrar, y saber que alguien pidió no
 * aparecer ya dice algo de esa persona. El detalle está en el panel `/x/`.
 *
 * Es parte de App\Repositories\Genealogy\ExclusionRepository (su base): solo tiene los métodos.
 */
trait Avisos
{
    use AvisoUnico;

    /**
     * Las pendientes de las que nadie avisó todavía, y las deja marcadas: ninguna se anuncia dos veces (ver AvisoUnico).
     *
     * @return array{total: int, bloqueos: int, desde: string} `desde` es la fecha de la más antigua, o ''
     */
    public function avisarNuevas(?int $ahora = null): array
    {
        return self::cuenta($this->reclamarSinAvisar('exclusion', 'avisada_en', self::EN_ESPERA . ' AND e.avisada_en IS NULL ORDER BY e.creada_en, e.id', $ahora));
    }

    /**
     * Todas las que esperan una decisión: el recordatorio.
     *
     * @return array{total: int, bloqueos: int, desde: string}
     */
    public function enEspera(): array
    {
        return self::cuenta($this->db->fetchAll(self::EN_ESPERA . ' ORDER BY e.creada_en, e.id'));
    }

    /**
     * @param list<array<string, mixed>> $filas de EN_ESPERA, de la más antigua a la más nueva
     * @return array{total: int, bloqueos: int, desde: string}
     */
    private static function cuenta(array $filas): array
    {
        return [
            'total' => count($filas),
            'bloqueos' => count(array_filter(array_column($filas, 'bloqueo_pedido'))),
            'desde' => substr((string)($filas[0]['creada_en'] ?? ''), 0, 10),
        ];
    }
}
