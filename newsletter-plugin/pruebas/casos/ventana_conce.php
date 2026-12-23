<?php

declare(strict_types=1);

// Casos de la ventana de envío de Conce, con fechas inventadas.

use LolProtocol\NewsletterPlugin\Perfil\PerfilConce;
use LolProtocol\NewsletterPlugin\Ventana\VentanaConce;

$ventana = static fn (string $inicio, PerfilConce $perfil = PerfilConce::Activo, string $zona = 'America/Santiago'): VentanaConce
    => new VentanaConce(new DateTimeImmutable($inicio), $perfil, new DateTimeZone($zona));
$vence = static fn (VentanaConce $v): string => $v->vence()->format('Y-m-d H:i P');

// Cada perfil con su intervalo.
igual('ventana activa: 7 días, a las 9 locales', '2027-01-11 09:00 -03:00', $vence($ventana('2027-01-04T12:00:00Z')));
igual('ventana ocasional: 14 días', '2027-01-18 09:00 -03:00', $vence($ventana('2027-01-04T12:00:00Z', PerfilConce::Ocasional)));
igual('ventana latente: 30 días', '2027-02-03 09:00 -03:00', $vence($ventana('2027-01-04T12:00:00Z', PerfilConce::Latente)));

// El borde exacto.
$v = $ventana('2027-01-04T12:00:00Z');
igual('no vencida un segundo antes', false, $v->vencida(new DateTimeImmutable('2027-01-11T11:59:59Z')));
igual('vencida a la hora justa', true, $v->vencida(new DateTimeImmutable('2027-01-11T12:00:00Z')));

// Con la ventana vencida desde el 11, una novedad de madrugada espera a las 9 locales; de día sale enseguida.
foreach ([
    '2027-01-11T08:59:59-03:00' => false, '2027-01-11T09:00:00-03:00' => true, '2027-01-13T00:00:00-03:00' => false,
    '2027-01-13T06:00:00Z' => false, '2027-01-13T12:00:00Z' => true, '2027-01-13T17:30:00-03:00' => true,
    '2027-01-08T15:00:00-03:00' => false,
] as $momento => $esperado) {
    igual("puede enviar: $momento", $esperado, $v->puedeEnviar(new DateTimeImmutable($momento)));
}

// La hora no se corre: un envío con retraso no atrasa el siguiente.
igual('envío con retraso', '2027-01-11 09:00 -03:00', $vence($ventana('2027-01-04T15:40:00Z')));

// El día es el de la persona: a las 02:00 UTC del 5 todavía es el 4 en Santiago, y ya es el 5 en Tokio.
igual('día local en Santiago', '2027-01-11 09:00 -03:00', $vence($ventana('2027-01-05T02:00:00Z')));
igual('día local en Tokio', '2027-01-12 09:00 +09:00', $vence($ventana('2027-01-05T02:00:00Z', zona: 'Asia/Tokyo')));

// Un cambio de horario dentro de la ventana: sigue siendo a las 9 locales.
igual('cambio de horario', '2027-04-07 09:00 -04:00', $vence($ventana('2027-03-31T12:00:00Z')));

// El identificador es la fecha UTC de inicio, y no cambia si la persona se muda o cambia de perfil.
igual('id en UTC', '2027-01-05', $ventana('2027-01-04T23:30:00-03:00')->id());
igual('id estable', '2027-01-05', $ventana('2027-01-05T02:30:00Z', PerfilConce::Latente, 'Asia/Tokyo')->id());
