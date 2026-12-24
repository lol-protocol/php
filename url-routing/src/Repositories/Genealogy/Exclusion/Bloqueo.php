<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

use App\Support\Nucleo\Tiempo;

/**
 * El bloqueo temporal: ocultar a la persona mientras su solicitud se resuelve (tabla `exclusion_bloqueo`, migración 020).
 * Quien pide lo marca en el formulario; lo aplica el revisor, cuando comprobó quién es. Termina solo, al decidirse la
 * solicitud: Privacidad::sqlExcluida() lo cuenta únicamente mientras está 'pendiente'.
 *
 * Es parte de App\Repositories\Genealogy\ExclusionRepository (su base y sus topes): solo tiene los métodos.
 */
trait Bloqueo
{
    /**
     * Oculta a la persona de una solicitud pendiente, con lo que se vio para comprobar quién pide (no una copia del
     * documento). Vale también si no lo marcó en el formulario: pudo pedirlo después, por correo. False si la solicitud no
     * existe, ya se decidió o ya estaba bloqueada.
     *
     * @throws \InvalidArgumentException
     */
    public function bloquear(string $id, string $prueba, string $actor, ?int $ahora = null): bool
    {
        $prueba = self::limpio($prueba, 'prueba', self::PRUEBA_MAX, true);
        $actor = self::limpio($actor, 'actor', self::ACTOR_MAX);
        $cuando = Tiempo::marca($ahora);

        return $this->db->transaction(fn(): bool => ($this->find($id)['estado'] ?? null) === 'pendiente'
            && $this->db->execute(
                'INSERT INTO exclusion_bloqueo (exclusion_id, pedido_en, aplicado_en, prueba, actor) VALUES (?, ?, ?, ?, ?)
                 ON CONFLICT (exclusion_id) DO UPDATE SET aplicado_en = excluded.aplicado_en, prueba = excluded.prueba, actor = excluded.actor
                  WHERE exclusion_bloqueo.aplicado_en IS NULL',
                [$id, $cuando, $cuando, $prueba, $actor]
            ) === 1);
    }

    /**
     * Si se pidió, si se aplicó y quién lo hizo; null si nadie lo pidió. Sin la prueba, como las demás listas.
     *
     * @return array<string, mixed>|null
     */
    public function bloqueoDe(string $id): ?array
    {
        return $this->db->fetchOne('SELECT pedido_en, aplicado_en, actor FROM exclusion_bloqueo WHERE exclusion_id = ?', [$id]);
    }
}
