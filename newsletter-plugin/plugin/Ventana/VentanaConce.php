<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Ventana;

use DateTimeImmutable;
use DateTimeZone;
use LolProtocol\NewsletterPlugin\Perfil\PerfilConce;

/**
 * La ventana de envío de una persona en Conce (docs/01, §1 y §7): desde cuándo cuenta y cuándo vence.
 * Vence a la hora de envío del día que toca, en la zona de la persona. Cuenta días de calendario y no bloques
 * de 24 horas: así la hora no se corre con cada envío ni con los cambios de horario.
 */
final class VentanaConce
{
    /** La hora local a la que vence la ventana, y antes de la cual no se envía nada (docs/05, decisión 57). */
    public const HORA_DE_ENVIO = 9;

    /**
     * @param DateTimeImmutable $inicio el último envío o, si no hubo ninguno, la confirmación del alta (`opt_in_at`)
     * @param PerfilConce $perfil el que se calculó al empezar la ventana: un cambio posterior aplica desde la siguiente
     * @param DateTimeZone $zona la zona horaria actual de la suscripción
     */
    public function __construct(
        private readonly DateTimeImmutable $inicio,
        private readonly PerfilConce $perfil,
        private readonly DateTimeZone $zona,
    ) {
    }

    /** El `ventana_id` de `send_log`: la fecha UTC de inicio (docs/05, decisión 30). No depende de la zona ni del perfil. */
    public function id(): string
    {
        return $this->inicio->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
    }

    public function vence(): DateTimeImmutable
    {
        return $this->inicio
            ->setTimezone($this->zona)
            ->modify("+{$this->perfil->intervaloEfectivoDias()} days")
            ->setTime(self::HORA_DE_ENVIO, 0);
    }

    /** ¿Ya pasó el plazo? */
    public function vencida(DateTimeImmutable $ahora): bool
    {
        return $ahora >= $this->vence();
    }

    /**
     * ¿Se puede enviar en este momento? Venció, y para la persona no es de madrugada: una novedad que llega
     * a las 3 espera a la hora de envío. Que haya contenido y que la suscripción esté activa se mira aparte.
     */
    public function puedeEnviar(DateTimeImmutable $ahora): bool
    {
        return $this->vencida($ahora) && (int) $ahora->setTimezone($this->zona)->format('G') >= self::HORA_DE_ENVIO;
    }
}
