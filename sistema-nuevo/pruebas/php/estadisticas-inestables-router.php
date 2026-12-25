<?php

declare(strict_types=1);

/**
 * Servicio de estadísticas que falla a propósito, para cliente-estadisticas-reintento-test.php:
 * - type=cortado: el primer pedido promete más bytes de los que manda; los siguientes responden bien.
 * - type=colgado: tarda más que el timeout del cliente.
 * - cualquier otro: responde bien.
 * Anota cada pedido (un tipo por línea) en el archivo de la variable REGISTRO.
 */
$tipo = (string) ($_GET['type'] ?? '');
$registro = (string) getenv('REGISTRO');
$previos = array_count_values(file($registro, FILE_IGNORE_NEW_LINES) ?: [])[$tipo] ?? 0;
file_put_contents($registro, "$tipo\n", FILE_APPEND | LOCK_EX);

$cuerpo = json_encode(['type' => $tipo, 'count' => 7]);
if ($tipo === 'colgado') {
    sleep(4);
}
if ($tipo === 'cortado' && $previos === 0) {
    header('Content-Length: ' . (strlen($cuerpo) + 50));
    $cuerpo = substr($cuerpo, 0, 10);
}
echo $cuerpo;
