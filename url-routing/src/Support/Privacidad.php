<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Privacidad\EventosVisibles;
use App\Support\Privacidad\Presuncion;
use App\Support\Privacidad\Sql;
use App\Support\Privacidad\VistasEnmascaradas;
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
 * A persona with no birth date and no death date is NOT presumed alive: nothing
 * says so, and hiding every undated ancestor would hollow out the catalog (mark
 * the rare living one with personas.viva instead).
 *
 * A persona is excluded when she has an exclusion in estado 'activa' (see sqlExcluida()): she, a direct relative if
 * she has died, or her apoderado asked not to be connected or shown. It hides her like the other causes, with the same
 * mask; a pending, a rejected and a revoked exclusion hide nobody.
 *
 * A persona is private when she is in at least one colección and in none that
 * is public (colecciones.publica). A private tree hides its collection, and
 * this hides the people only it holds: otherwise anyone with a persona's id
 * could read what a private tree was meant to keep. A persona who is in no
 * colección at all is not private: nothing says she belongs to anyone.
 *
 * Only the owner (see AccessPolicy) sees everything. For anyone else:
 *  - personas() hides a hidden persona's name, sex, surname group and who
 *    contributed it (the name reads NOMBRE_OCULTO if she may be alive,
 *    NOMBRE_PRIVADO if she is only private), but keeps its id and its
 *    parents' ids so family trees keep their shape;
 *  - a hidden persona is also left out of everything that is derived from
 *    names or events and could be searched, sorted or counted: the search,
 *    surname groups, birthplace lists and organization members;
 *  - sucesos() leaves out any event that has a hidden participant, and
 *    registros() any record that documents one, because their dates, places and
 *    descriptions would otherwise give the person away. What a persona who is
 *    visible shows of such an event is only its year (sqlEventoDe()): her own
 *    birth or death is still hers to state, but not the day or the place, which
 *    would point at the living person who was there. Lists of births by place
 *    leave it out altogether, since the place is what they list.
 *
 * The methods return SQL table expressions that REPLACE the tables, so a query
 * cannot forget to hide something: it only ever sees the hidden version. For
 * the owner they are the tables themselves. Everything interpolated here comes
 * from this class (a date it formats, constants), never from a request.
 *
 * This class keeps the public interface and the constants; the SQL is built in Privacidad/ (Presuncion, VistasEnmascaradas,
 * EventosVisibles, Sql).
 */
final class Privacidad
{
    /** A persona born less than this many years ago, with no death recorded, is presumed alive. */
    public const ANIOS_VIVA = 110;

    /** What a living persona's name reads as. */
    public const NOMBRE_OCULTO = 'Persona viva';

    /** What the name of a persona who is only in private collections reads as. */
    public const NOMBRE_PRIVADO = 'Persona privada';

    /** The role of the persona an event is about: the one who is born or who dies, not a parent, a witness or a declarant. */
    public const ROL_PRINCIPAL = 'principal';

    private readonly Presuncion $presuncion;
    private readonly VistasEnmascaradas $vistas;
    private readonly EventosVisibles $eventos;

    private function __construct(
        private readonly bool $ocultaVivas,
        private readonly string $umbral,
        private readonly bool $porFila = false,
    ) {
        $this->presuncion = new Presuncion($umbral, $porFila);
        $this->vistas = new VistasEnmascaradas($this);
        $this->eventos = new EventosVisibles($this);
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
     * The same view, with the "does this persona have such a row" checks of sqlViva() and sqlPrivada()
     * written as one lookup per persona, `(SELECT 1 ... LIMIT 1) IS NOT NULL`, instead of EXISTS.
     * PostgreSQL turns an EXISTS into a hash of the whole table behind it, built every time the query
     * runs: that pays off when thousands of personas are checked and costs the size of the table when
     * only a page of them is, which is what a search for the first 50 does. SQLite runs both forms the
     * same way. Both answer exactly the same; the choice is only the cost, so only the queries that
     * check few personas should ask for this one (see PersonaRepository::buscar()).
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

    /** SQL boolean: the persona aliased $q is presumed alive (see Presuncion). */
    public function sqlViva(string $q): string
    {
        return $this->presuncion->sqlViva($q);
    }

    /** SQL boolean: the persona aliased $q is in some colección and in none that is public (see Presuncion). */
    public function sqlPrivada(string $q): string
    {
        return $this->presuncion->sqlPrivada($q);
    }

    /**
     * SQL boolean: the persona aliased $q is hidden from a visitor, whether she may be alive, is only
     * private, was withdrawn after a pedido de retiro (see sqlRetirada()), or has an active exclusion (see sqlExcluida()).
     */
    public function sqlOculta(string $q): string
    {
        return '(' . $this->sqlViva($q) . ' OR ' . $this->sqlPrivada($q) . ' OR ' . self::sqlRetirada($q) . ' OR ' . self::sqlExcluida($q) . ')';
    }

    /**
     * SQL boolean: the persona aliased $q has an active exclusion. Only 'activa' counts: the request is not
     * decided while it is pendiente, and a rechazada or revocada one no longer applies. It reads no other
     * column, so nothing about why she asked, or who did, can reach a query that uses it.
     */
    public static function sqlExcluida(string $q): string
    {
        Sql::alias($q);

        return "EXISTS (SELECT 1 FROM exclusion {$q}_ex WHERE {$q}_ex.persona_id = {$q}.id AND {$q}_ex.estado = 'activa')";
    }

    /** SQL boolean: the persona aliased $q has a pedido de retiro that hides or withdraws her. */
    public static function sqlRetirada(string $q): string
    {
        Sql::alias($q);

        return RetiroRepository::sqlRetirado('persona', "{$q}.id");
    }

    /**
     * SQL boolean: the persona aliased $q may be seen by this request, which is exactly `NOT oculta` of
     * personas(). For the owner nobody is hidden and it is a plain TRUE. It is meant to be asked of the
     * real table (personas q), to pick which rows a query returns before personas() masks them: a query
     * that asks it of the real table and then reads personas() for those rows cannot show more than
     * personas() allows, and it computes `oculta` for the rows it looks at instead of for the whole table.
     */
    public function sqlVisible(string $q): string
    {
        return $this->ocultaVivas ? 'NOT ' . $this->sqlOculta($q) : 'TRUE';
    }

    /** personas, as this request may see them, with the hidden ones masked (see VistasEnmascaradas). */
    public function personas(): string
    {
        return $this->vistas->personas();
    }

    /** sucesos, without any event that has a hidden participant. */
    public function sucesos(): string
    {
        return $this->vistas->sucesos();
    }

    /** SQL boolean: the event aliased $q has no hidden participant, so all of it may be seen. */
    public function sqlSucesoVisible(string $q): string
    {
        return $this->vistas->sqlSucesoVisible($q);
    }

    /** registros, without any record that documents an event with a hidden participant. */
    public function registros(): string
    {
        return $this->vistas->registros();
    }

    /** SQL boolean: the record aliased $q documents no event with a hidden participant. */
    public function sqlRegistroVisible(string $q): string
    {
        return $this->vistas->sqlRegistroVisible($q);
    }

    /** $expresion (a scalar subquery about the persona aliased $alias) when she may be seen, NULL when she is hidden. */
    public function siVisible(string $expresion, string $alias = 'p'): string
    {
        return $this->eventos->siVisible($expresion, $alias);
    }

    /** Scalar subquery: $campo of the earliest $tipo event of the persona aliased $alias (see EventosVisibles). */
    public function sqlEventoDe(string $alias, string $tipo, string $campo): string
    {
        return $this->eventos->sqlEventoDe($alias, $tipo, $campo);
    }
}
