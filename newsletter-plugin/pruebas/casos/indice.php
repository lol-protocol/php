<?php

declare(strict_types=1);

// Casos del índice, el modelo, las filas abiertas y la carga de documentos.

use LolProtocol\NewsletterPlugin\Docs\Abiertas;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
use LolProtocol\NewsletterPlugin\Docs\Modelo;
use LolProtocol\NewsletterPlugin\Docs\Rutas;

$indice = new Indice(base());
igual('índice: filas de docs/00', [1, 2, 3], $indice->filasDe00());
igual('índice: decisiones', [1, 2], $indice->decisiones());
igual('índice: pendientes', [1], $indice->pendientes());
igual('índice: puntos', [1, 2], $indice->puntos());
igual('índice: preguntas', [1], $indice->preguntas());
igual('índice: series con nombre', 5, count($indice->series()));

igual('número de documento', ['06', ''], [Rutas::numero(Rutas::D06), Rutas::numero('README.md')]);

$modelo = new Modelo(base());
igual('modelo: tablas del modelo', ['send_log'], $modelo->tablasDelModelo());
igual('modelo: tablas con plazo', ['send_log'], $modelo->tablasConPlazo());
igual('modelo: tablas en el registro', ['send_log'], $modelo->tablasEnRegistro());

$abiertas = new Abiertas(base());
igual('abiertas: filas', [2], $abiertas->filas());
igual('abiertas: citadas', [2], $abiertas->citadas());
igual('abiertas: sin nota', null, (new Abiertas(base([Rutas::D00 => "| 1 | a | Resuelta |\n"])))->citadas());

igual('sección de un documento', "\n- `send_log(id, user_id)`\n", base()->seccion(Rutas::D02, '3.'));
igual('ubicación por posición', 'docs/x.md:2', Documentos::ubicacion('docs/x.md', "a\nb", 2));
igual('ubicación por línea', 'docs/x.md:7', Documentos::enLinea('docs/x.md', 7));
$real = Documentos::desdeCarpeta(dirname(__DIR__, 2));
prueba('desdeCarpeta: .md de la raíz', $real->existe('00-LEEME.md'));
prueba('desdeCarpeta: .md de docs', $real->existe(Rutas::D00));
