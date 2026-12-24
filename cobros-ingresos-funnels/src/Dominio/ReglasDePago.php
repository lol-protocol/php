<?php

declare(strict_types=1);

namespace App\Dominio;

use App\Repositories\Catalogos\MonedaRepository;
use App\Vista\Etiquetas;

/** Las reglas de negocio de un pago, como funciones puras que comparten el alta y la edicion. El porque de cada una: docs/REGLAS-DE-PAGO.md. */
final class ReglasDePago
{
    /** La boleta existe, es del cliente y no esta anulada. */
    public static function boletaEsValidaParaCliente(?array $boleta, int $clienteId): bool
    {
        return $boleta !== null && (int) $boleta['cliente_id'] === $clienteId && !$boleta['anulada'];
    }

    /** La fecha del pago no es anterior a la emision de la boleta. */
    public static function fechaPagoEsValida(string $fechaPago, array $boleta): bool
    {
        return $fechaPago >= $boleta['fecha_emision'];
    }

    /** Una boleta anulada deja congelados sus pagos: no se editan ni se anulan. */
    public static function boletaAnuladaCongelaElPago(?array $boleta): bool
    {
        return $boleta !== null && (bool) $boleta['anulada'];
    }

    /** El monto no pasa del saldo de la boleta, comparado en milesimas enteras (ver Dinero). */
    public static function montoNoSuperaElSaldo(float $monto, array $boleta): bool
    {
        return Dinero::milesimas($monto) <= Dinero::milesimas($boleta['saldo']);
    }

    /** Lo mismo al editar: el saldo ya descuenta el pago, asi que se le suma `$montoViejo`. */
    public static function montoNoSuperaElSaldoAlEditar(float $montoNuevo, array $boleta, float $montoViejo): bool
    {
        $viejo = Dinero::milesimas($montoViejo);

        return Dinero::milesimas($montoNuevo) <= max($viejo, Dinero::milesimas($boleta['saldo']) + $viejo);
    }

    /** El metodo es uno de los del formulario (la base tambien lo restringe, migracion 004). */
    public static function metodoEsValido(string $metodo): bool
    {
        return array_key_exists($metodo, Etiquetas::metodosPago());
    }

    /** El primer error de los campos sueltos (fecha, metodo, monto), o null: lo comparten el alta y la edicion. */
    public static function errorDeLosCampos(string $fechaPago, string $metodo, float $monto, ?string $moneda = null, ?string $hoy = null): ?string
    {
        if (Validacion::faltanCampos([$fechaPago, $metodo], $monto, $moneda !== null ? MonedaRepository::decimales($moneda) : 2)) {
            return 'Completá todos los campos con un monto válido.';
        }
        if ($moneda !== null && !Validacion::montoCabeEnLosDecimales($monto, MonedaRepository::decimales($moneda))) {
            return sprintf('En %s los montos van sin decimales.', $moneda);
        }
        if (!self::metodoEsValido($metodo)) {
            return 'Elegí un método de pago válido.';
        }
        if (!Validacion::fechaEsValida($fechaPago)) {
            return 'La fecha de pago no es válida.';
        }
        // Un pago ya ocurrió: con fecha futura entraría en los ingresos de un mes que no termina.
        if (!Validacion::fechaNoEsFutura($fechaPago, $hoy)) {
            return 'La fecha de pago no puede ser futura.';
        }

        return null;
    }

    /**
     * El primer error de un pago contra su boleta (fecha y saldo), o null; `$montoViejo` solo al editar.
     *
     * @param array<string, mixed> $boleta
     */
    public static function errorContraLaBoleta(string $fechaPago, float $monto, array $boleta, ?float $montoViejo = null): ?string
    {
        if (!self::fechaPagoEsValida($fechaPago, $boleta)) {
            return 'La fecha de pago no puede ser anterior a la emisión de la boleta.';
        }

        $cabe = $montoViejo === null
            ? self::montoNoSuperaElSaldo($monto, $boleta)
            : self::montoNoSuperaElSaldoAlEditar($monto, $boleta, $montoViejo);
        if (!$cabe) {
            return 'El monto supera el saldo pendiente de la boleta.';
        }

        return null;
    }
}
