<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/**
 * Lo que devuelve cada comprobación: la misma forma que `classify()` de
 * `privacy-laws/scripts/check-links.js` (estado, código y detalle), no una excepción.
 */
final class Resultado
{
    /** @param list<string> $detalle un texto por problema, con archivo y línea cuando se sabe */
    private function __construct(
        public readonly string $estado,
        public readonly string $codigo,
        public readonly array $detalle,
    ) {
    }

    public static function ok(string $codigo = 'ok'): self
    {
        return new self('ok', $codigo, []);
    }

    /** @param list<string> $problemas */
    public static function error(string $codigo, array $problemas): self
    {
        return new self('error', $codigo, $problemas);
    }

    /**
     * Resultado según haya o no problemas: el atajo de casi todas las comprobaciones.
     * @param list<string> $problemas
     */
    public static function segun(string $codigo, array $problemas): self
    {
        return $problemas === [] ? self::ok($codigo) : self::error($codigo, $problemas);
    }

    public function esOk(): bool
    {
        return $this->estado === 'ok';
    }
}
