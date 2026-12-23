<?php

declare(strict_types=1);

// Casos de la agrupación de novedades, con referencias inventadas.

use LolProtocol\NewsletterPlugin\Cola\Agrupacion;
use LolProtocol\NewsletterPlugin\Cola\ItemPendiente;

$item = static fn (int $id, string $ref, string $creado): ItemPendiente => new ItemPendiente($id, $ref, new DateTimeImmutable($creado));
$todoVale = static fn (string $ref): bool => true;
$ids = static fn (Agrupacion $a): array => [
    array_map(static fn (ItemPendiente $i): int => $i->id, $a->enviar),
    array_map(static fn (ItemPendiente $i): int => $i->id, $a->retirar),
];

$vacia = Agrupacion::de([], $todoVale);
igual('agrupación vacía', [[], []], $ids($vacia));
igual('sin novedades no hay envío', false, $vacia->hayEnvio());

$a = Agrupacion::de([$item(3, 'c', '2027-01-03'), $item(1, 'a', '2027-01-01'), $item(2, 'b', '2027-01-02')], $todoVale);
igual('van todas, de la más antigua a la más nueva', [[1, 2, 3], []], $ids($a));
igual('con novedades hay envío', true, $a->hayEnvio());
igual('misma fecha: por id', [[4, 9], []], $ids(Agrupacion::de([$item(9, 'x', '2027-01-01'), $item(4, 'y', '2027-01-01')], $todoVale)));

igual('repetidas: queda la más antigua', [[1, 2], [5, 7]], $ids(Agrupacion::de(
    [$item(5, 'a', '2027-01-05'), $item(1, 'a', '2027-01-01'), $item(2, 'b', '2027-01-02'), $item(7, 'a', '2027-01-07')],
    $todoVale,
)));
igual('referencias parecidas no son la misma', [[1, 2, 3], []], $ids(Agrupacion::de(
    [$item(1, '12', '2027-01-01'), $item(2, '012', '2027-01-02'), $item(3, '12.0', '2027-01-03')],
    $todoVale,
)));

$sinB = static fn (string $ref): bool => $ref !== 'b';
igual('las que ya no son válidas se retiran', [[1], [2]], $ids(Agrupacion::de([$item(1, 'a', '2027-01-01'), $item(2, 'b', '2027-01-02')], $sinB)));
$soloInvalidas = Agrupacion::de([$item(1, 'b', '2027-01-01'), $item(2, 'b', '2027-01-02')], $sinB);
igual('inválida y repetida: se retiran las dos', [[], [1, 2]], $ids($soloInvalidas));
igual('si no queda ninguna válida no hay envío', false, $soloInvalidas->hayEnvio());

$fallo = false;
try {
    Agrupacion::de([$item(1, 'a', '2027-01-01')], static fn (string $ref): bool => throw new RuntimeException('proveedor caído'));
} catch (RuntimeException) {
    $fallo = true;
}
prueba('si falla el proveedor no se arma ningún envío', $fallo);
