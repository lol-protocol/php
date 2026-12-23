<?php

declare(strict_types=1);

// Casos de POS: el perfil de contenido y la ventana mensual, con datos inventados.

use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Patron;
use LolProtocol\NewsletterPlugin\Docs\Rutas;
use LolProtocol\NewsletterPlugin\Perfil\PerfilPos;
use LolProtocol\NewsletterPlugin\Ventana\VentanaPos;

// Perfil: [títulos, con actividad, esperado].
foreach ([
    [40, false, PerfilPos::Coleccionista], [41, true, PerfilPos::Coleccionista],
    [39, true, PerfilPos::Explorador], [1, false, PerfilPos::Explorador], [0, true, PerfilPos::Explorador],
    [0, false, null],
] as [$titulos, $conActividad, $esperado]) {
    igual("perfil POS: $titulos títulos, " . ($conActividad ? 'con' : 'sin') . ' actividad', $esperado, PerfilPos::segun($titulos, $conActividad));
}
$rechazado = false;
try {
    PerfilPos::segun(-1, true);
} catch (InvalidArgumentException) {
    $rechazado = true;
}
prueba('perfil POS: rechaza una cantidad negativa', $rechazado);

// Ventana: Santiago está en -03:00 en enero y en -04:00 en julio.
foreach ([
    '2027-01-15T11:59:59Z' => false, '2027-01-15T12:00:00Z' => true,
    '2027-07-15T12:59:59Z' => false, '2027-07-15T13:00:00Z' => true,
    '2027-01-15T23:59:59-03:00' => true, '2027-01-16T00:00:00-03:00' => false,
    '2027-01-14T15:00:00-03:00' => false, '2027-01-16T02:00:00Z' => true,
] as $momento => $esperado) {
    igual("POS puede enviar: $momento", $esperado, VentanaPos::puedeEnviar(new DateTimeImmutable($momento)));
}
igual('POS: id del mes', '2027-01', VentanaPos::id(new DateTimeImmutable('2027-01-15T12:00:00Z')));
igual('POS: el mes es el de Santiago', '2027-01', VentanaPos::id(new DateTimeImmutable('2027-02-01T01:00:00Z')));

// El documento manda: los números del código son los de docs/01.
$politicas = Documentos::desdeCarpeta(dirname(__DIR__, 2))->texto(Rutas::D01);
igual('docs/01: M', [PerfilPos::MINIMO_DE_TITULOS], Patron::numeros('/Valor inicial: M = (\d+)/', $politicas));
igual('docs/01: día de envío', [VentanaPos::DIA_DE_ENVIO], Patron::numeros('/^\| Modo de programación \| Fecha fija: día (\d+) de cada mes \|/m', $politicas));
igual('docs/01: hora de envío', [VentanaPos::HORA_DE_ENVIO], Patron::numeros('/^- POS: envío el día 15 a las (\d+):00, hora de Santiago/m', $politicas));
