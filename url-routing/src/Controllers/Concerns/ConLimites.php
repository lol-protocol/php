<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Support\Nucleo\Config;
use App\Support\Nucleo\Tiempo;
use App\Support\Seguridad\RateLimiter;
use App\Support\Web\ErrorPage;

/** Los topes de un formulario público: cuántas veces por hora puede enviarlo una misma dirección, y la respuesta 429. */
trait ConLimites
{
    /**
     * Null si la dirección del visitante aún tiene cupo esta hora; si no, la respuesta 429.
     *
     * @param string $clave qué se cuenta («retiro»): cada formulario lleva su propia cuenta por dirección
     * @param string $variable la variable del .env que cambia el tope (RETIRO_MAX_POR_HORA)
     * @param int $porDefecto lo que vale el tope si el entorno no lo cambia
     */
    protected function sinCupoPorHora(string $clave, string $variable, int $porDefecto, string $mensaje, string $titulo = 'Demasiadas solicitudes'): ?string
    {
        $limitador = RateLimiter::getInstance();
        if ($limitador->permite("{$clave}:" . $limitador->ipDelCliente(), Config::getInt($variable, $porDefecto), RateLimiter::VENTANA_MAXIMA)) {
            return null;
        }

        return $this->demasiados($mensaje, $limitador->esperaEnSegundos(), $titulo);
    }

    /**
     * Null si la cola que espera a una persona aún admite más; si ya hay tantos esperando como su tope, la respuesta 429.
     *
     * @param string $variable la variable del .env que cambia el tope (RETIRO_MAX_PENDIENTES)
     * @param int $porDefecto lo que vale el tope si el entorno no lo cambia
     */
    protected function colaLlena(int $esperando, string $variable, int $porDefecto, string $mensaje, string $titulo = 'Demasiadas solicitudes'): ?string
    {
        return $esperando >= Config::getInt($variable, $porDefecto) ? $this->demasiados($mensaje, Tiempo::HORA, $titulo) : null;
    }

    /** Una 429 con el motivo en una frase y cuándo volver a intentar (Retry-After, al menos un segundo). */
    protected function demasiados(string $mensaje, int $segundos, string $titulo = 'Demasiadas solicitudes'): string
    {
        header('Retry-After: ' . max(1, $segundos));

        return ErrorPage::pagina(429, $titulo, htmlspecialchars($mensaje));
    }
}
