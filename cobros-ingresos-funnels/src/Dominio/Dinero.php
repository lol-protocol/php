<?php

declare(strict_types=1);

namespace App\Dominio;

use InvalidArgumentException;

/** Montos de dinero sin el ruido de la coma flotante: se comparan en milesimas enteras. El porque: docs/DINERO.md. */
final class Dinero
{
    /** Un centavo: un centavo o menos cuenta como cero (PHP, SQL y formularios usan esta constante). */
    public const UN_CENTAVO = 0.01;

    /** true si el monto es de un centavo o menos (un saldo en cero o negativo tambien). */
    public static function cuentaComoCero(float $monto): bool
    {
        return self::milesimas($monto) <= self::milesimas(self::UN_CENTAVO);
    }

    /**
     * El monto de un texto de formulario: solo digitos con punto decimal opcional; rechaza coma, miles, signo y exponente.
     *
     * @throws InvalidArgumentException si el texto no es un monto
     */
    public static function deTexto(string $texto, int $decimales = 2): float
    {
        $texto = trim($texto);
        // Con tres decimales de moneda, tres decimales son lo normal; en las demas, tres justos se rechazan.
        $patron = $decimales >= 3 ? '/^\d+(\.\d+)?$/D' : '/^\d+(\.\d{1,2}|\.\d{4,})?$/D';
        if (preg_match($patron, $texto) !== 1) {
            $permitidos = $decimales >= 3 ? 'con hasta tres decimales' : 'con uno o dos decimales';
            throw new InvalidArgumentException("«{$texto}» no es un monto: use solo dígitos y punto decimal, {$permitidos}.");
        }

        return (float) $texto;
    }

    /**
     * El monto en milesimas enteras: 602.85 -> 602850, 1.505 -> 1505.
     *
     * @throws InvalidArgumentException si el monto es INF o NAN
     */
    public static function milesimas(float|int|string $monto): int
    {
        $valor = (float) $monto;
        if (!is_finite($valor)) {
            throw new InvalidArgumentException('El monto no es un número finito.');
        }

        return (int) round($valor * 1000);
    }

    /** El monto como texto con sus tres decimales, para guardarlo: un float tal cual a PDO desbordaba la columna. */
    public static function paraLaBase(float|int|string $monto): string
    {
        return number_format((float) $monto, 3, '.', '');
    }

    /**
     * El monto en centavos enteros: 602.85 -> 60285.
     *
     * @deprecated Desde la migracion 019 los montos llevan hasta tres decimales y centavos() pierde el tercero:
     *             usar milesimas(). Se deja aqui, sin usos en src/, porque sus pruebas documentan la regla vieja.
     *
     * @throws InvalidArgumentException si el monto es INF o NAN
     */
    public static function centavos(float|int|string $monto): int
    {
        $valor = (float) $monto;
        if (!is_finite($valor)) {
            throw new InvalidArgumentException('El monto no es un número finito.');
        }

        return (int) round($valor * 100);
    }
}
