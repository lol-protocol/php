<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Perfil;

use InvalidArgumentException;

/** El perfil de contenido de POS (docs/01, §2.2): qué bloque recibe la persona. Nunca cambia la fecha de envío. */
enum PerfilPos: string
{
    case Coleccionista = 'coleccionista';
    case Explorador = 'explorador';

    /** El umbral M: títulos guardados desde los que alguien es coleccionista. Valor inicial, por calibrar (docs/05, decisión 32). */
    public const MINIMO_DE_TITULOS = 40;

    /**
     * @param int $titulos cuántos títulos tiene guardados en su colección propia (0 si no tiene colección)
     * @param bool $conActividad si etiquetó o registró lecturas
     * @return self|null null si docs/01 no le asigna perfil: de 1 a 39 títulos, o sin colección ni actividad (docs/05, pendiente 10)
     */
    public static function segun(int $titulos, bool $conActividad): ?self
    {
        if ($titulos < 0) {
            throw new InvalidArgumentException('La cantidad de títulos no puede ser negativa.');
        }
        return match (true) {
            $titulos >= self::MINIMO_DE_TITULOS => self::Coleccionista,
            $titulos === 0 && $conActividad => self::Explorador,
            default => null,
        };
    }
}
