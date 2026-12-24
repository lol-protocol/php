<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

use App\Support\Nucleo\Tiempo;

/**
 * El correo de quien pide, para responderle (tabla `exclusion_contacto`, migración 019). Va aparte de la solicitud y se
 * borra antes que ella: ni la solicitud ni su historial lo llevan.
 *
 * Es parte de App\Repositories\Genealogy\ExclusionRepository (su base): solo tiene los métodos. El correo se guarda al
 * crear la solicitud, en la misma transacción (ExclusionRepository::solicitar()).
 */
trait Contacto
{
    /** El correo que dejó quien pidió; null si no dejó (una solicitud anterior a la migración 019) o ya se borró. */
    public function contactoDe(string $id): ?string
    {
        $correo = $this->db->fetchValue('SELECT correo FROM exclusion_contacto WHERE exclusion_id = ?', [$id]);

        return $correo === null ? null : (string)$correo;
    }

    /**
     * Borra los correos de las solicitudes que se verificaron o rechazaron hace más de $meses. Cuenta desde esa decisión,
     * que cierra la solicitud: revocarla después no alarga el plazo. El de una pendiente no se borra nunca.
     *
     * @return int cuántos se borraron
     */
    public function depurarContactos(int $meses, ?int $ahora = null): int
    {
        return $this->db->execute(
            "DELETE FROM exclusion_contacto WHERE exclusion_id IN (
                SELECT exclusion_id FROM exclusion_evento WHERE tipo IN ('verificada', 'rechazada') AND ocurrido_en < ?)",
            [Tiempo::marca(Tiempo::haceMeses($meses, $ahora ?? time()))]
        );
    }
}
