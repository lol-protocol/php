<?php

declare(strict_types=1);

// Casos del índice, las diferencias y la carga de documentos.

use LolProtocol\NewsletterPlugin\Docs\Diferencias;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
// Índice y ubicaciones
$indice = new Indice(base());
prueba('índice: filas de docs/00', $indice->filasDe00() === [1, 2, 3]);
prueba('índice: decisiones y pendientes', $indice->decisiones() === [1, 2] && $indice->pendientes() === [1]);
prueba('índice: puntos y preguntas', $indice->puntos() === [1, 2] && $indice->preguntas() === [1]);
prueba('ubicación', base()->ubicacion('docs/x.md', "a\nb", 2) === 'docs/x.md:2' && Documentos::enLinea('docs/x.md', 7) === 'docs/x.md:7');

prueba('índice: tablas', $indice->tablasDelModelo() === ['send_log'] && $indice->tablasConPlazo() === ['send_log'] && $indice->tablasEnRegistro() === ['send_log']);
prueba('índice: filas abiertas y citadas', $indice->filasAbiertas() === [2] && $indice->filasCitadasComoAbiertas() === [2]);
prueba('índice: sin nota de abiertas', (new Indice(base(['docs/00-inconsistencias.md' => "| 1 | a | Resuelta |\n"])))->filasCitadasComoAbiertas() === null);
prueba('diferencias', Diferencias::faltantes([1, 2, 3], [2], 'falta %s') === ['falta 1', 'falta 3'] && Diferencias::faltantes(['a'], ['a'], 'x %s') === []);
prueba('desdeCarpeta carga los .md de la raíz y de docs', Documentos::desdeCarpeta(dirname(__DIR__, 2))->existe('00-LEEME.md') && Documentos::desdeCarpeta(dirname(__DIR__, 2))->existe('docs/00-inconsistencias.md'));
