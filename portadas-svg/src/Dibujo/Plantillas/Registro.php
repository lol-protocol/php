<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

use PortadasSvg\Dibujo\Plantilla;

/** Las plantillas que existen, por el nombre con que se piden en un libro. */
final class Registro
{
    /** @var array<string, class-string<Plantilla>> */
    public const CLASES = [
        'clasica' => Clasica::class,
        'sobria' => Sobria::class,
        'tipografica' => Tipografica::class,
        'ilustrada' => Ilustrada::class,
        'cartel' => Cartel::class,
        'geometrica' => Geometrica::class,
        'monograma' => Monograma::class,
    ];

    public static function crear(string $nombre): Plantilla
    {
        $clase = self::CLASES[$nombre] ?? null;
        if ($clase === null) {
            throw new \InvalidArgumentException("Plantilla desconocida: '$nombre'. Disponibles: " . implode(', ', array_keys(self::CLASES)) . '.');
        }

        return new $clase();
    }
}
