<?php

declare(strict_types=1);

// Casos del índice, las diferencias y la carga de documentos.

use LolProtocol\NewsletterPlugin\Docs\Diferencias;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
use LolProtocol\NewsletterPlugin\Docs\Informe;
use LolProtocol\NewsletterPlugin\Docs\Modelo;
use LolProtocol\NewsletterPlugin\Docs\Resultado;
// Índice y ubicaciones
$indice = new Indice(base());
prueba('índice: filas de docs/00', $indice->filasDe00() === [1, 2, 3]);
prueba('índice: decisiones y pendientes', $indice->decisiones() === [1, 2] && $indice->pendientes() === [1]);
prueba('índice: puntos y preguntas', $indice->puntos() === [1, 2] && $indice->preguntas() === [1]);
prueba('ubicación', base()->ubicacion('docs/x.md', "a\nb", 2) === 'docs/x.md:2' && Documentos::enLinea('docs/x.md', 7) === 'docs/x.md:7');

$modelo = new Modelo(base());
prueba('modelo: tablas', $modelo->tablasDelModelo() === ['send_log'] && $modelo->tablasConPlazo() === ['send_log'] && $modelo->tablasEnRegistro() === ['send_log']);
prueba('índice: filas abiertas y citadas', $indice->filasAbiertas() === [2] && $indice->filasCitadasComoAbiertas() === [2]);
prueba('índice: sin nota de abiertas', (new Indice(base(['docs/00-inconsistencias.md' => "| 1 | a | Resuelta |\n"])))->filasCitadasComoAbiertas() === null);
prueba('diferencias', Diferencias::faltantes([1, 2, 3], [2], 'falta %s') === ['falta 1', 'falta 3'] && Diferencias::faltantes(['a'], ['a'], 'x %s') === []);
prueba('desdeCarpeta carga los .md de la raíz y de docs', Documentos::desdeCarpeta(dirname(__DIR__, 2))->existe('00-LEEME.md') && Documentos::desdeCarpeta(dirname(__DIR__, 2))->existe('docs/00-inconsistencias.md'));

// Informe
$mixto = ['uno' => Resultado::ok(), 'dos' => Resultado::error('x', ['mal aquí'])];
prueba('informe: cuenta los fallos', Informe::fallos($mixto) === 1 && Informe::fallos(['a' => Resultado::ok()]) === 0);
prueba('informe: texto', str_contains(Informe::texto($mixto), "ERROR  dos\n         mal aquí\n") && str_contains(Informe::texto($mixto), '1 comprobación(es) con problemas'));
prueba('informe: todo bien', str_contains(Informe::texto(['a' => Resultado::ok()]), 'Todo en orden.'));
