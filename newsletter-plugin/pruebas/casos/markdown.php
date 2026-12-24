<?php

declare(strict_types=1);

// Casos de los helpers de texto: Patron, Markdown, Tabla y Citas.

use LolProtocol\NewsletterPlugin\Docs\Citas;
use LolProtocol\NewsletterPlugin\Docs\Markdown;
use LolProtocol\NewsletterPlugin\Docs\Patron;
use LolProtocol\NewsletterPlugin\Docs\Tabla;

// Patron
igual('primera', ['1', null], [Patron::primera('/x(\d)/', 'x1 x2'), Patron::primera('/z(\d)/', 'x1')]);
igual('números, con repetidos', [1, 1], Patron::numeros('/x(\d)/', 'x1 x1'));
igual('únicos', ['1', '2'], Patron::unicos('/x(\d)/', 'x1 x2 x1'));

// Markdown y coincidencias
igual('coincidencias con grupo', [['1', 2], ['2', 6]], Patron::coincidencias('/x(\\d)/', 'ax1 bx2', 1));
igual('coincidencias sin resultados', [], Patron::coincidencias('/z/', 'a'));
igual('línea de una posición', 3, Markdown::lineaDe("a\nb\nc", 4));
igual('lineas numeradas', [1 => 'a', 2 => 'b'], Markdown::lineas("a\nb"));
igual('lineas de un texto vacío', [1 => ''], Markdown::lineas(''));
igual('sección hasta la siguiente', "x\ny", Markdown::seccion("## 1. Uno\nx\ny\n## 2. Dos\nz", '1.'));
igual('sección que no existe', '', Markdown::seccion("## 1. Uno\nx", '9.'));
igual('items numerados', [1, 2], Markdown::itemsNumerados("1. **a**\n2. **b**\n3. sin negrita"));
igual('antes: con margen, desde el inicio y en la posición 0', ['bc', 'abc', ''], [Markdown::antes('abcd', 3, 2), Markdown::antes('abcd', 3, 9), Markdown::antes('abcd', 0, 9)]);
prueba('antesMenciona dentro del margen', Markdown::antesMenciona('ver docs/06 punto 5', 14, 'docs/06'));
prueba('antesMenciona fuera del margen', !Markdown::antesMenciona(str_repeat('x', 200) . 'docs/06' . str_repeat('y', 100), 310, 'docs/06'));

// Tabla
igual('celdas', ['a', '`b`', 'c'], Tabla::celdas('| a | `b` | c |'));
igual('última celda', 'c', Tabla::ultimaCelda('| a | b | c |'));
igual('filas numeradas', [1 => '| 1 | a |', 12 => '| 12 | b |'], Tabla::filasNumeradas("| # | x |\n| 1 | a |\n| 12 | b |"));
igual('números de fila, con repetidos', [1, 1, 2], Tabla::numerosDeFila("| 1 | a |\n| 1 | b |\n| 2 | c |"));
igual('primeras celdas con código', ['`a_b`'], Tabla::primerasCeldasConCodigo("| Dato | x |\n| `a_b` | 1 |\n| otro | 2 |"));
igual('nombres de tabla', ['send_log', 'subscriptions'], Tabla::nombres('`send_log` y `subscriptions` y `x` y `send_log`'));

// Citas
igual('citas simples', [['decisión', 12, 4]], Citas::deNumeros('ver decisión 12.'));
igual('citas con dos números', [['decisión', 21, 4], ['decisión', 22, 4]], Citas::deNumeros('ver decisiones 21 y 22.'));
igual('citas en plural', [['pendiente', 2, 0], ['pendiente', 3, 0]], Citas::deNumeros('pendientes 2 y 3'));
igual('citas: lista de tres', [1, 2, 9], array_column(Citas::deNumeros('decisiones 1, 2 y 9'), 1));
igual('citas en mayúscula', [['pregunta', 6, 0]], Citas::deNumeros('Pregunta 6'));
igual('citas: las de CUMPLIMIENTO no cuentan', [], Citas::deNumeros('Pregunta 12 de `CUMPLIMIENTO-LEY-21719.md`'));
igual('documento justo antes', '06', Citas::documentoAntesDe('ver docs/06, filas 12', 13));
igual('documento con nombre de archivo', '00', Citas::documentoAntesDe('docs/00-inconsistencias.md, fila 1', 28));
igual('sin documento justo antes', null, Citas::documentoAntesDe('docs/06 y la fila 1', 13));
igual('sin citas', [], Citas::deNumeros('nada que ver'));
