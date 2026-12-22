<?php

declare(strict_types=1);

// Registro JSON Lines: rotación y lectura desde el final (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\RegistroJsonl;


$reg = new RegistroJsonl($tmp . '/rj.jsonl', 300); // límite pequeño para probar la rotación
for ($k = 1; $k <= 40; $k++) {
    $reg->anotar(['n' => $k, 'relleno' => str_repeat('x', 40)]);
}
$ult = $reg->ultimas(3);
comprobar('ultimas devuelve los últimos eventos, el más nuevo primero', ($ult[0]['n'] ?? 0) === 40 && ($ult[2]['n'] ?? 0) === 38);
comprobar('al pasar el límite el archivo se aparta', count(glob($tmp . '/rj-*.jsonl') ?: []) >= 1);
comprobar('el archivo actual no crece sin límite', filesize($tmp . '/rj.jsonl') < 300 + 200);

$pequeno = new RegistroJsonl($tmp . '/pequeno.jsonl');
$pequeno->anotar(['n' => 1]);
$pequeno->anotar(['n' => 2]);
comprobar('dos anotar seguidos en el mismo proceso se ven los dos', count($pequeno->ultimas(10)) === 2);

$grande = new RegistroJsonl($tmp . '/grande.jsonl', PHP_INT_MAX);
for ($k = 1; $k <= 3000; $k++) {
    $grande->anotar(['n' => $k, 'relleno' => str_repeat('y', 60)]);
}
$ult = $grande->ultimas(500);
comprobar('ultimas(500) sobre 3000 eventos (varios bloques) da 3000..2501 en orden',
    count($ult) === 500 && $ult[0]['n'] === 3000 && $ult[499]['n'] === 2501);
comprobar('ultimas(n) con n mayor que el archivo devuelve todo', count($grande->ultimas(10000)) === 3000);
comprobar('ultimas(0) no devuelve nada', $grande->ultimas(0) === []);
