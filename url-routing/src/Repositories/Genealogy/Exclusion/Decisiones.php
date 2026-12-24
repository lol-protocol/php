<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

/**
 * Verifying, rejecting and revoking an exclusion, each with its event.
 *
 * Part of App\Repositories\Genealogy\ExclusionRepository (its constants and state): it only holds the methods.
 */
trait Decisiones
{
    /**
     * Like solicitar(), but only if the persona has no request open (pendiente or activa): false when she has. The check
     * is the unique index of migration 018, not a read before the write, so two sends at once cannot both get in. A
     * failure that is not that index (the persona has none open) is not hidden: it is thrown again.
     *
     * @throws \InvalidArgumentException before writing anything, when an argument is not valid
     */
    public function solicitarSiLibre(string $id, int $persona, string $solicitante, string $motivo, string $actor, ?int $ahora = null, ?string $contacto = null, bool $pideBloqueo = false): bool
    {
        try {
            $this->solicitar($id, $persona, $solicitante, $motivo, $actor, $ahora, $contacto, $pideBloqueo);

            return true;
        } catch (\PDOException $e) {
            if ($this->abiertaPara($persona)) {
                return false;
            }
            throw $e;
        }
    }

    /**
     * pendiente -> activa, with the proof that was checked (what was seen, not a copy of the document). From this
     * moment the person is hidden. False when the request does not exist or is not pendiente.
     *
     * @throws \InvalidArgumentException
     */
    public function verificar(string $id, string $prueba, string $actor, ?int $ahora = null): bool
    {
        $prueba = self::limpio($prueba, 'prueba', self::PRUEBA_MAX, true);

        return $this->cambiar($id, 'pendiente', 'activa', 'verificada', $actor, $ahora, 'prueba = ?', [$prueba]);
    }

    /**
     * pendiente -> rechazada, with a reason from RAZONES. Nothing is hidden. False when the request does not exist or
     * is not pendiente.
     *
     * @throws \InvalidArgumentException
     */
    public function rechazar(string $id, string $razon, string $actor, ?int $ahora = null): bool
    {
        self::deLaLista($razon, self::RAZONES, 'razón');

        return $this->cambiar($id, 'pendiente', 'rechazada', 'rechazada', $actor, $ahora, 'razon = ?', [$razon]);
    }

    /**
     * activa -> revocada: the person is shown again. The proof stays (the record of what was verified). False when
     * the request does not exist or is not activa.
     *
     * @throws \InvalidArgumentException
     */
    public function revocar(string $id, string $actor, ?int $ahora = null): bool
    {
        return $this->cambiar($id, 'activa', 'revocada', 'revocada', $actor, $ahora, null, []);
    }
}
