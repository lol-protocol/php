<?php

declare(strict_types=1);

/**
 * Carga todos los módulos de src/, en el orden en que dependen unos de otros. Cada script de bin/ empieza con:
 *
 *   require_once __DIR__ . '/../src/cargar.php';
 *
 * No hay Composer ni cargador automático: el proyecto no tiene dependencias, y son pocos archivos.
 */

foreach ([
    'rutas',
    'base/json', 'base/consola', 'base/texto', 'base/fechas', 'base/idiomas', 'base/proceso',
    'fuentes/dominios', 'fuentes/urls', 'fuentes/descarga',
    'revisiones/filas', 'revisiones/registro', 'revisiones/validacion',
    'revisiones/extractos', 'revisiones/etiquetas', 'revisiones/automatica', 'revisiones/etiquetador-externo', 'revisiones/segundo', 'revisiones/segundo-archivo',
    'paleta/categorias', 'paleta/css', 'paleta/colorimetria', 'paleta/comparacion', 'paleta/validacion', 'frases/palabras', 'frases/ejemplos',
    'render/frases', 'render/hoja', 'render/piezas', 'render/juego', 'render/canales', 'render/generar', 'render/archivos',
    'prototipo/plantilla', 'prototipo/pagina',
    'citas/reglas', 'citas/verificada', 'citas/validacion', 'citas/lista',
] as $modulo) {
    require_once __DIR__ . '/' . $modulo . '.php';
}
