<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Perfil;

use DateTimeImmutable;

/**
 * El perfil de frecuencia de Conce (docs/01, §1 y §2.1): cada cuánto llega el boletín según el último login.
 * Los cortes y los intervalos son valores iniciales, por calibrar con datos de uso (docs/05, decisión 5).
 */
enum PerfilConce: string
{
    case Activo = 'activo';
    case Ocasional = 'ocasional';
    case Latente = 'latente';

    /** Ningún envío sale antes de estos días, sea cual sea el perfil. */
    public const INTERVALO_MINIMO_DIAS = 7;

    private const SEGUNDOS_POR_DIA = 86400;

    /**
     * El perfil que toca en un momento dado. Cuenta días completos de 24 horas: con 14 días y 23 horas sigue activo.
     * Un login posterior a `$ahora` (relojes desfasados entre el host y el cron) cuenta como de hoy.
     * Quien nunca inició sesión (`null`) es latente (docs/05, decisión 56).
     */
    public static function segunUltimoLogin(?DateTimeImmutable $ultimoLogin, DateTimeImmutable $ahora): self
    {
        if ($ultimoLogin === null) {
            return self::Latente;
        }
        $dias = intdiv(max(0, $ahora->getTimestamp() - $ultimoLogin->getTimestamp()), self::SEGUNDOS_POR_DIA);
        return match (true) {
            $dias <= 14 => self::Activo,
            $dias <= 90 => self::Ocasional,
            default => self::Latente,
        };
    }

    /** Los días entre correos que pide el perfil. */
    public function intervaloDias(): int
    {
        return match ($this) {
            self::Activo => 7,
            self::Ocasional => 14,
            self::Latente => 30,
        };
    }

    /** Los días entre correos que se aplican: el intervalo del perfil, nunca por debajo del mínimo de la plataforma. */
    public function intervaloEfectivoDias(): int
    {
        return max($this->intervaloDias(), self::INTERVALO_MINIMO_DIAS);
    }
}
