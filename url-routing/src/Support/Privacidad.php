<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Privacidad\Causas;
use App\Support\Privacidad\Eventos;
use App\Support\Privacidad\Ocultas;
use App\Support\Privacidad\Vistas;
use App\Support\Privacidad\VistasDeSucesos;
use App\Support\Seguridad\AccessPolicy;

/**
 * What a request may see about people who may still be alive, or who belong
 * only to private collections.
 *
 * A persona is presumed alive when she has no 'defuncion' event of her own and
 * her birth is less than ANIOS_VIVA years old; personas.viva overrides that
 * either way (TRUE = alive, FALSE = dead, NULL = deduce). Her own event is one
 * where she is the ROL_PRINCIPAL: registering someone's death, or being a
 * parent or a godparent at a birth, is being there, not dying or being born.
 * A persona with no birth date and no death date is NOT presumed alive: nothing says so, and hiding every undated
 * ancestor would hollow out the catalog (mark the rare living one with personas.viva instead).
 *
 * A persona is excluded when she has an exclusion in estado 'activa', or a pending one blocked while it is decided (see Ocultas::sqlExcluida()): it hides her
 * like the other causes, with the same mask.
 *
 * A persona is private when she is in at least one colección and in none that is public (colecciones.publica):
 * a private tree hides its collection, and this hides the people only it holds, or anyone with a persona's id
 * could read what it was meant to keep. A persona in no colección at all is not private.
 *
 * Only the owner (see AccessPolicy) sees everything; what anyone else sees is described in Privacidad\Vistas.
 */
final class Privacidad
{
    use Causas;
    use Ocultas;
    use Vistas;
    use VistasDeSucesos;
    use Eventos;

    /** A persona born less than this many years ago, with no death recorded, is presumed alive. */
    public const ANIOS_VIVA = 110;

    /** What a living persona's name reads as. */
    public const NOMBRE_OCULTO = 'Persona viva';

    /** What the name of a persona who is only in private collections reads as. */
    public const NOMBRE_PRIVADO = 'Persona privada';

    /** The role of the persona an event is about: the one who is born or who dies, not a parent, a witness or a declarant. */
    public const ROL_PRINCIPAL = 'principal';

    private function __construct(
        private readonly bool $ocultaVivas,
        private readonly string $umbral,
        private readonly bool $porFila = false,
    ) {
    }

    /** What a visitor sees. $hoy exists so tests don't depend on today's date. */
    public static function publica(?\DateTimeImmutable $hoy = null): self
    {
        $hoy ??= new \DateTimeImmutable('today');

        return new self(true, $hoy->modify('-' . self::ANIOS_VIVA . ' years')->format('Y-m-d'));
    }

    /** What the owner sees: everything. */
    public static function propietario(): self
    {
        return new self(false, '');
    }

    public static function paraSolicitud(): self
    {
        return AccessPolicy::esPropietario() ? self::propietario() : self::publica();
    }

    /**
     * The same view, with the per-persona checks written as one lookup each instead of EXISTS: cheaper when
     * only a page of personas is checked (see Causas::existePersona() and PersonaRepository::buscar()).
     */
    public function porFila(): self
    {
        return new self($this->ocultaVivas, $this->umbral, true);
    }

    public function ocultaVivas(): bool
    {
        return $this->ocultaVivas;
    }

    /** First day that counts as "born recently enough to be alive": births after it are presumed alive. */
    public function umbral(): string
    {
        return $this->umbral;
    }
}
