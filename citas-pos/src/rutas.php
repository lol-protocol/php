<?php

declare(strict_types=1);

/**
 * Dónde está cada cosa del proyecto, contado desde src/: los scripts de bin/ y las pruebas (que corren sobre una copia
 * temporal del proyecto) leen siempre de aquí, así que ninguna ruta se escribe dos veces.
 *
 *   datos/estaticos/   lo que no cambia al verificar citas: idiomas, paleta y frases de prueba
 *   datos/dinamicos/   lo que cambia al verificar y revisar: citas, revisiones, extractos y segundo etiquetador
 *   web/               el JavaScript y el CSS del navegador, escritos a mano
 *   generado/          lo que producen los scripts (no se edita a mano)
 */

const RAIZ_PROYECTO = __DIR__ . '/..';

const DATOS_ESTATICOS = RAIZ_PROYECTO . '/datos/estaticos';
const DATOS_DINAMICOS = RAIZ_PROYECTO . '/datos/dinamicos';

const ARCHIVO_REVISIONES = DATOS_DINAMICOS . '/revisiones.csv';

const CARPETA_WEB = RAIZ_PROYECTO . '/web';

const CARPETA_PIEZAS = RAIZ_PROYECTO . '/generado/piezas';
const ARCHIVO_PROTOTIPO = RAIZ_PROYECTO . '/generado/prototipo.html';
