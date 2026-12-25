<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Privacidad\Causas;
use App\Support\Privacidad\Eventos;
use App\Support\Privacidad\Ocultas;
use App\Support\Privacidad\SinFechas;
use App\Support\Privacidad\Textos;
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
 * A persona nothing dates is hidden too, as one who may be alive, unless a descendant's dates say she is old enough: see
 * SinFechas (until December 2026 she was shown, not to hollow out the catalog).
 *
 * A persona who died less than ANIOS_DEFUNCION years ago is hidden too, for her family's sake: see Causas::sqlReciente(),
 * which also says what counts as recent when it is not known when she died.
 *
 * Only the owner (see AccessPolicy) sees everything; what anyone else sees, and who counts as private, is in Privacidad\Vistas.
 */
final class Privacidad
{
    use Causas;
    use Ocultas;
    use SinFechas;
    use Textos;
    use Vistas;
    use VistasDeSucesos;
    use Eventos;

    /** A persona born less than this many years ago, with no death recorded, is presumed alive. */
    public const ANIOS_VIVA = 110;

    /** A persona who died less than this many years ago is not shown. The law sets no number: it was decided on 24 December 2026. */
    public const ANIOS_DEFUNCION = 50;

    /** What a living persona's name reads as. */
    public const NOMBRE_OCULTO = 'Persona viva';

    /** What the name of any other hidden persona reads as: only in private collections, died recently, with no dates, withdrawn or excluded. */
    public const NOMBRE_PRIVADO = 'Persona privada';

    /** The role of the persona an event is about: the one who is born or who dies, not a parent, a witness or a declarant. */
    public const ROL_PRINCIPAL = 'principal';

    private function __construct(
        private readonly bool $ocultaVivas,
        private readonly string $umbral,
        private readonly string $umbralDefuncion,
        private readonly bool $porFila = false,
    ) {
    }

    /** What a visitor sees. $hoy exists so tests don't depend on today's date. */
    public static function publica(?\DateTimeImmutable $hoy = null): self
    {
        $hoy ??= new \DateTimeImmutable('today');
        $hace = static fn(int $anios): string => $hoy->modify("-{$anios} years")->format('Y-m-d');
        return new self(true, $hace(self::ANIOS_VIVA), $hace(self::ANIOS_DEFUNCION));
    }

    /** What the owner sees: everything. */
    public static function propietario(): self
    {
        return new self(false, '', '');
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
        return new self($this->ocultaVivas, $this->umbral, $this->umbralDefuncion, true);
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
