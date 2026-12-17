<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

/**
 * Una solicitud para que una persona no sea conectada ni mostrada en la
 * plataforma. Inmutable: cada transición devuelve una instancia nueva.
 *
 * Las entradas inválidas lanzan InvalidArgumentException; una transición que
 * no corresponde al estado actual lanza DomainException.
 */
final class Exclusion
{
    /** Largo máximo del id de la solicitud; es también el del CHECK de la base. */
    public const ID_MAX = 64;

    /** Largo máximo de la prueba. */
    public const PRUEBA_MAX = 1000;

    private function __construct(
        private string $id,
        private int $personaId,
        private Solicitante $solicitante,
        private Motivo $motivo,
        private ?string $prueba,
        private ?RazonRechazo $razon,
        private Estado $estado,
        private DateTimeImmutable $creadaEn,
        private DateTimeImmutable $cambiadaEn,
    ) {
    }

    public static function solicitar(
        string $id,
        int $personaId,
        Solicitante $solicitante,
        Motivo $motivo,
        DateTimeImmutable $ahora,
    ): self {
        return new self(
            self::identificador($id, 'id'),
            self::persona($personaId),
            $solicitante,
            $motivo,
            null,
            null,
            Estado::Pendiente,
            $ahora,
            $ahora,
        );
    }

    /** Reconstruye una solicitud guardada. Valida lo mismo que solicitar() y el estado. */
    public static function desde(
        string $id,
        int $personaId,
        string $solicitante,
        string $motivo,
        ?string $prueba,
        string $estado,
        DateTimeImmutable $creadaEn,
        DateTimeImmutable $cambiadaEn,
        ?string $razon = null,
    ): self {
        $sol = self::deLaLista(Solicitante::class, $solicitante, 'Solicitante');
        $mot = self::deLaLista(Motivo::class, $motivo, 'Motivo');
        $est = self::deLaLista(Estado::class, $estado, 'Estado');
        if ($cambiadaEn < $creadaEn) {
            throw new InvalidArgumentException('cambiadaEn es anterior a creadaEn.');
        }
        $prueba = $prueba === null ? null : self::textoLibre($prueba, 'prueba');
        $raz = $razon === null ? null : self::deLaLista(RazonRechazo::class, $razon, 'Razón de rechazo');
        self::exigirCoherente($est, $prueba, $raz);

        return new self(
            self::identificador($id, 'id'),
            self::persona($personaId),
            $sol,
            $mot,
            $prueba,
            $raz,
            $est,
            $creadaEn,
            $cambiadaEn,
        );
    }

    /** Pendiente -> activa. Sin prueba de quien pide, no se activa. */
    public function verificar(string $prueba, DateTimeImmutable $ahora): self
    {
        $this->exigir(Estado::Pendiente, 'verificar');
        $prueba = self::textoLibre($prueba, 'prueba');

        return $this->con(Estado::Activa, $prueba, null, $ahora);
    }

    /** Pendiente -> rechazada. La razón es de una lista cerrada y queda en su propia columna para que se pueda revisar. */
    public function rechazar(RazonRechazo $razon, DateTimeImmutable $ahora): self
    {
        $this->exigir(Estado::Pendiente, 'rechazar');

        return $this->con(Estado::Rechazada, null, $razon, $ahora);
    }

    /** Activa -> revocada: la persona o su familia pide que se deje de aplicar. */
    public function revocar(DateTimeImmutable $ahora): self
    {
        $this->exigir(Estado::Activa, 'revocar');

        return $this->con(Estado::Revocada, $this->prueba, null, $ahora);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function personaId(): int
    {
        return $this->personaId;
    }

    public function solicitante(): Solicitante
    {
        return $this->solicitante;
    }

    public function motivo(): Motivo
    {
        return $this->motivo;
    }

    /** La prueba con la que se verificó a quien pide (activa y revocada); null en los demás estados. */
    public function prueba(): ?string
    {
        return $this->prueba;
    }

    /** La razón del rechazo (solo en una rechazada); null en los demás estados. */
    public function razon(): ?RazonRechazo
    {
        return $this->razon;
    }

    public function estado(): Estado
    {
        return $this->estado;
    }

    /**
     * Esta misma solicitud con lo único que una transición cambia, tomado de $otra: el estado, la prueba o la
     * razón, y cuándo. La persona, quién pide, el motivo y la fecha de alta no se tocan. Lo usa un registro
     * al guardar el resultado de una transición; el de PostgreSQL lo hace con las columnas CAMBIABLES.
     */
    public function conLoQueCambiaDe(self $otra): self
    {
        return $this->copiaCon($otra->estado, $otra->prueba, $otra->razon, $otra->cambiadaEn);
    }

    /** Solo una exclusión activa le quita visibilidad a la persona. */
    public function estaActiva(): bool
    {
        return $this->estado === Estado::Activa;
    }

    public function creadaEn(): DateTimeImmutable
    {
        return $this->creadaEn;
    }

    public function cambiadaEn(): DateTimeImmutable
    {
        return $this->cambiadaEn;
    }

    /** Lo mismo que exige el CHECK `exclusion_estado_coherente` de la base: cada estado, lo que le corresponde. */
    private static function exigirCoherente(Estado $estado, ?string $prueba, ?RazonRechazo $razon): void
    {
        match ($estado) {
            Estado::Pendiente => ($prueba === null && $razon === null)
                || throw new InvalidArgumentException('Una solicitud pendiente no lleva prueba ni razón.'),
            Estado::Activa, Estado::Revocada => ($prueba !== null && $razon === null)
                || throw new InvalidArgumentException('Una exclusión activa o revocada lleva la prueba de quien pide, y no una razón de rechazo.'),
            Estado::Rechazada => ($prueba === null && $razon !== null)
                || throw new InvalidArgumentException('Una solicitud rechazada lleva la razón del rechazo, y no una prueba.'),
        };
    }

    private function exigir(Estado $esperado, string $accion): void
    {
        if ($this->estado !== $esperado) {
            throw new DomainException(
                "No se puede {$accion} una exclusión en estado {$this->estado->value}."
            );
        }
    }

    private function con(Estado $estado, ?string $prueba, ?RazonRechazo $razon, DateTimeImmutable $ahora): self
    {
        if ($ahora < $this->cambiadaEn) {
            throw new InvalidArgumentException('La transición es anterior al último cambio.');
        }

        return $this->copiaCon($estado, $prueba, $razon, $ahora);
    }

    /** La única manera de armar la siguiente versión de esta solicitud: todo igual, salvo lo que una transición cambia. */
    private function copiaCon(Estado $estado, ?string $prueba, ?RazonRechazo $razon, DateTimeImmutable $cambiadaEn): self
    {
        return new self(
            $this->id,
            $this->personaId,
            $this->solicitante,
            $this->motivo,
            $prueba,
            $razon,
            $estado,
            $this->creadaEn,
            $cambiadaEn,
        );
    }

    /**
     * El caso de una lista cerrada que guarda $valor. El mensaje no repite el valor: lo que ya estuviera guardado como
     * texto libre no se copia a un log.
     *
     * @template T of \BackedEnum
     * @param class-string<T> $lista
     * @return T
     */
    private static function deLaLista(string $lista, string $valor, string $que): \BackedEnum
    {
        return $lista::tryFrom($valor)
            ?? throw new InvalidArgumentException("{$que} desconocido: no está en la lista cerrada.");
    }

    /** El id de la solicitud: de una línea, sin caracteres de control. */
    private static function identificador(string $valor, string $campo): string
    {
        return Texto::limpio($valor, $campo, self::ID_MAX);
    }

    /** El id de la persona: un entero positivo, como el BIGINT de la base y el de personas.id de url-routing/. */
    private static function persona(int $valor): int
    {
        if ($valor < 1) {
            throw new InvalidArgumentException('El id de la persona debe ser un entero positivo.');
        }

        return $valor;
    }

    /** La prueba: un texto libre corto, que puede tener varias líneas. */
    private static function textoLibre(string $valor, string $campo): string
    {
        return Texto::limpio($valor, $campo, self::PRUEBA_MAX, true);
    }
}
