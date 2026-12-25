<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Tradiciones;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Generico;

/** Los adornos que existen, por la tradición que los pide (ver datos/catalogos/tradiciones.json). */
final class Registro
{
    /** @var array<string, class-string<Adorno>> */
    public const CLASES = [
        'griega' => Griega::class,
        'romana' => Romana::class,
        'egipcia' => Egipcia::class,
        'mesopotamica' => Mesopotamica::class,
        'hebrea' => Hebrea::class,
        'persa' => Persa::class,
        'arabe' => Arabe::class,
        'india' => India::class,
        'china' => China::class,
        'japonesa' => Japonesa::class,
        'celta' => Celta::class,
        'nordica' => Nordica::class,
        'medieval' => Medieval::class,
        'renacentista' => Renacentista::class,
        'precolombina' => Precolombina::class,
        'moderna' => Moderna::class,
    ];

    /** El adorno de la tradición, o el genérico si no tiene o aún no hay uno. */
    public static function adornoDe(?string $tradicion): Adorno
    {
        $clase = self::CLASES[$tradicion ?? ''] ?? Generico::class;

        return new $clase();
    }
}
