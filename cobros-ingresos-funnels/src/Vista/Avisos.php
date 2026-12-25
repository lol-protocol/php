<?php

declare(strict_types=1);

namespace App\Vista;

use App\Repositories\Clientes\AnonimizacionRepository;
use App\Consulta\Filtros;
use App\Dominio\Validacion;

/**
 * Los mensajes cortos que una pantalla muestra arriba (views/_avisos.php):
 * un aviso cuando lo pedido por URL no se pudo respetar (un periodo que no
 * existe, un rango al reves) y, en las pantallas de destino de un alta, una
 * edicion o una anulacion, la confirmacion de que se hizo. Cada aviso es
 * ['tipo' => ..., 'texto' => ...]: el tipo solo decide el color.
 */
final class Avisos
{
    public const OK = 'ok';
    public const ATENCION = 'atencion';

    /**
     * Las redirecciones de las altas, ediciones y anulaciones llevan el id de lo
     * que acaban de hacer (?creada=ID para una boleta, ?creado=ID para un pago,
     * ?creado=1 para un cliente, que ya va con su ?id=): hasta ahora ninguna
     * pantalla las leia y no habia confirmacion en ningun lado. Por pantalla de
     * destino, parametro => mensaje (%d es el id).
     */
    private const CONFIRMACIONES = [
        'cobros' => ['creada' => 'Boleta #%d creada.', 'editada' => 'Boleta #%d actualizada.', 'anulada' => 'Boleta #%d anulada.'],
        'pagos' => ['creado' => 'Pago #%d registrado.', 'editado' => 'Pago #%d actualizado.', 'anulado' => 'Pago #%d anulado.'],
        'cliente' => [
            'creado' => 'Cliente creado.',
            'anonimizado' => 'Cliente #%d anonimizado: ya no tiene nombre, email ni ciudad. Se puede deshacer durante '
                . AnonimizacionRepository::PLAZO_DIAS . ' días.',
            'restaurado' => 'Cliente #%d restaurado: volvieron su nombre, email y ciudad.',
            'rango' => 'Rango de edad del cliente #%d actualizado.',
        ],
        'notas' => ['devuelta' => 'Devolución de la nota de crédito #%d registrada.'],
    ];

    /**
     * La confirmacion que corresponde a $pagina segun lo que pide la URL, o
     * nada. Solo vale un id entero positivo: cualquier otra cosa en esos
     * parametros se ignora, y el mensaje nunca repite texto de la URL.
     * @return list<array{tipo: string, texto: string}>
     */
    public static function confirmaciones(string $pagina): array
    {
        foreach (self::CONFIRMACIONES[$pagina] ?? [] as $parametro => $mensaje) {
            $id = Validacion::idDesdeTexto(Filtros::texto($parametro));
            if ($id !== null) {
                return [self::ok(sprintf($mensaje, $id))];
            }
        }

        return [];
    }

    /**
     * Los parametros de la URL sin los que muestran una confirmacion (?creada=5): los enlaces de la pantalla no los llevan, o
     * «Boleta #5 creada» se repetia en cada pagina de la lista.
     *
     * @param array<string, mixed> $parametros
     * @return array<string, mixed>
     */
    public static function sinConfirmaciones(array $parametros): array
    {
        return array_diff_key($parametros, ...array_values(self::CONFIRMACIONES));
    }

    /** @return array{tipo: string, texto: string} */
    public static function ok(string $texto): array
    {
        return ['tipo' => self::OK, 'texto' => $texto];
    }

    /** @return array{tipo: string, texto: string} */
    public static function atencion(string $texto): array
    {
        return ['tipo' => self::ATENCION, 'texto' => $texto];
    }
}
