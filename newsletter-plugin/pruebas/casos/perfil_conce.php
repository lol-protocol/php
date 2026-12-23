<?php

declare(strict_types=1);

// Casos del perfil de frecuencia de Conce, con fechas inventadas.

use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Patron;
use LolProtocol\NewsletterPlugin\Docs\Rutas;
use LolProtocol\NewsletterPlugin\Perfil\PerfilConce;

$ahora = new DateTimeImmutable('2027-03-01T12:00:00Z');
$perfil = static fn (string $antes): string => PerfilConce::segunUltimoLogin($ahora->modify($antes), $ahora)->value;

// Los bordes de cada corte.
foreach ([
    '-0 days' => 'activo', '-14 days' => 'activo', '-14 days -23 hours' => 'activo',
    '-15 days' => 'ocasional', '-90 days' => 'ocasional', '-90 days -23 hours' => 'ocasional',
    '-91 days' => 'latente', '-5 years' => 'latente', '+1 hour' => 'activo',
] as $antes => $esperado) {
    igual("perfil con último login $antes", $esperado, $perfil($antes));
}
igual('perfil de quien nunca inició sesión', PerfilConce::Latente, PerfilConce::segunUltimoLogin(null, $ahora));

// Mismo instante en otra zona horaria, y un cambio de hora de por medio: solo cuenta el tiempo transcurrido.
$santiago = new DateTimeZone('America/Santiago');
igual('perfil: no depende de la zona', PerfilConce::Ocasional, PerfilConce::segunUltimoLogin($ahora->modify('-15 days')->setTimezone($santiago), $ahora));
$trasCambio = new DateTimeImmutable('2027-04-10T12:00:00Z');
igual('perfil: cambio de hora', PerfilConce::Activo, PerfilConce::segunUltimoLogin($trasCambio->modify('-15 days +1 second')->setTimezone($santiago), $trasCambio));

// El documento manda: los números del código son los de las tablas de docs/01.
$politicas = Documentos::desdeCarpeta(dirname(__DIR__, 2))->texto(Rutas::D01);
$hasta = Patron::numeros('/^\| Activo \| Hasta (\d+) días \|/m', $politicas)[0] ?? null;
$desde = Patron::numeros('/^\| Ocasional \| Entre (\d+) y \d+ días \|/m', $politicas)[0] ?? null;
$tope = Patron::numeros('/^\| Ocasional \| Entre \d+ y (\d+) días \|/m', $politicas)[0] ?? null;
$masDe = Patron::numeros('/^\| Latente \| Más de (\d+) días \|/m', $politicas)[0] ?? null;
igual('docs/01: cortes', [14, 15, 90, 90], [$hasta, $desde, $tope, $masDe]);
foreach (PerfilConce::cases() as $caso) {
    $enDocumento = Patron::numeros("/^\\| {$caso->name} \\|.*\\| (\\d+) días \\|$/m", $politicas);
    igual("docs/01: intervalo de {$caso->value}", $enDocumento, [$caso->intervaloDias()]);
    igual("intervalo efectivo de {$caso->value}", max($caso->intervaloDias(), PerfilConce::INTERVALO_MINIMO_DIAS), $caso->intervaloEfectivoDias());
}
igual('docs/01: intervalo mínimo', [PerfilConce::INTERVALO_MINIMO_DIAS], Patron::numeros('/^\| Intervalo mínimo entre envíos \|.*\| (\d+) días \|$/m', $politicas));
