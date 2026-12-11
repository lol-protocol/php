<?php

declare(strict_types=1);

// Comprueba que los documentos de newsletter-plugin/ son coherentes entre sí.
// Uso: php bin/comprobar-docs.php   (sale con 1 si alguna comprobación falla)

foreach (['Resultado', 'Documentos', 'Markdown', 'Comprobacion', 'Comprobador'] as $archivo) {
    require_once __DIR__ . '/../src/' . $archivo . '.php';
}
foreach (glob(__DIR__ . '/../src/Comprobaciones/*.php') ?: [] as $archivo) {
    require_once $archivo;
}

use LolProtocol\NewsletterPlugin\Docs\Comprobador;
use LolProtocol\NewsletterPlugin\Docs\Documentos;

$resultados = Comprobador::correr(Documentos::desdeCarpeta(dirname(__DIR__)));
$fallos = 0;
foreach ($resultados as $nombre => $resultado) {
    if ($resultado->esOk()) {
        echo "ok     $nombre\n";
        continue;
    }
    $fallos++;
    echo "ERROR  $nombre\n";
    foreach ($resultado->detalle as $problema) {
        echo "         $problema\n";
    }
}
echo $fallos === 0 ? "\nTodo en orden.\n" : "\n$fallos comprobación(es) con problemas.\n";
exit($fallos === 0 ? 0 : 1);
