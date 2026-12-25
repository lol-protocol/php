<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Repositories\Clientes\ClienteRepository;
use App\Dominio\FechaDeDevolucion;
use App\Nucleo\Database;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Notas\NotaCreditoRepository;
use InvalidArgumentException;

/**
 * Anotar el dia en que se le devolvio la plata al cliente por una nota de credito (NotasCreditoController::devolver). Atomico: la
 * devolucion y su auditoria juntas. La nota se lee adentro, como en EdicionDePago: la que leyo el controlador puede estar vieja,
 * y la auditoria escribiria el nombre de un cliente que se anonimizo mientras tanto.
 */
final class DevolucionDeNota
{
    /**
     * @param string $fecha lo que mando el formulario
     * @return string|null El mensaje para el formulario, o null si la nota quedo devuelta (ahora, o ya lo estaba)
     */
    public static function registrar(int $id, string $fecha, string $hoy): ?string
    {
        return Database::transaccion(static function () use ($id, $fecha, $hoy): ?string {
            $repo = new NotaCreditoRepository();
            $nota = $repo->porId($id);
            if ($nota === null) {
                return 'La nota de crédito ya no existe.';
            }
            // Con el cliente bloqueado se vuelve a leer: el nombre que va a la auditoria es el de ahora (porIdConCandado()).
            (new ClienteRepository())->porIdConCandado((int) $nota['cliente_id']);
            $nota = $repo->porId($id) ?? $nota;
            if ($nota['fecha_devolucion'] !== null) {
                return null;   // un doble clic, o un formulario viejo: no se registra ni se audita otra vez
            }

            try {
                $valida = FechaDeDevolucion::validar($fecha, $nota['fecha'], $hoy);
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }

            // Si dos envios llegan a la vez, el UPDATE deja pasar solo a uno y el otro no audita nada.
            if ($repo->registrarDevolucionSiEstabaPendiente($id, $valida)) {
                AuditoriaRepository::auditar('devolver', 'nota_credito', $id, sprintf(
                    'Nota de crédito #%d (boleta #%d): %s devueltos a %s el %s',
                    $id,
                    $nota['boleta_id'],
                    dinero_en_moneda((float) $nota['monto'], $nota['moneda_codigo']),
                    $nota['cliente'],
                    $valida
                ));
            }

            return null;
        });
    }
}
