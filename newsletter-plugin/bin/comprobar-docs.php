<?php

declare(strict_types=1);

// Comprueba que los documentos de newsletter-plugin/ son coherentes entre sí.
// Uso: php bin/comprobar-docs.php   (sale con 1 si alguna comprobación falla)

require __DIR__ . '/../src/cargar.php';

use LolProtocol\NewsletterPlugin\Docs\Comprobador;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Informe;

$resultados = Comprobador::correr(Documentos::desdeCarpeta(dirname(__DIR__)));
echo Informe::texto($resultados);
exit(Informe::fallos($resultados) === 0 ? 0 : 1);
