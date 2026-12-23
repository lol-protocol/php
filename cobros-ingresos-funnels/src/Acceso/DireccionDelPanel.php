<?php

declare(strict_types=1);

namespace App\Acceso;

use InvalidArgumentException;

/**
 * La direccion del panel que se comprueba, validada y en una sola forma. Salio de ComprobadorDeAcceso, que conserva
 * normalizar() delegando aca (bin/comprobar_acceso.php la usa para mostrar a que direccion pregunta).
 */
final class DireccionDelPanel
{
    /**
     * La direccion sin barra final, con esquema y servidor. Puede llevar una ruta (el panel
     * colgado de /panel) pero no una consulta ni un fragmento: las pantallas la agregan ellas.
     *
     * @throws InvalidArgumentException
     */
    public static function normalizar(string $base): string
    {
        $partes = parse_url(trim($base));
        $esquema = strtolower((string) ($partes['scheme'] ?? ''));
        if ($partes === false || !in_array($esquema, ['http', 'https'], true) || ($partes['host'] ?? '') === '') {
            throw new InvalidArgumentException('La dirección tiene que empezar con http:// o https:// y llevar el servidor (ej. https://panel.ejemplo.com).');
        }
        if (isset($partes['query']) || isset($partes['fragment'])) {
            throw new InvalidArgumentException('La dirección no lleva consulta ni fragmento: se agregan solas las pantallas.');
        }
        if (isset($partes['user']) || isset($partes['pass'])) {
            throw new InvalidArgumentException('La dirección no lleva usuario ni clave: la idea es comprobar qué pasa sin credenciales.');
        }

        return $esquema . '://' . $partes['host'] . (isset($partes['port']) ? ':' . $partes['port'] : '') . rtrim((string) ($partes['path'] ?? ''), '/');
    }
}
