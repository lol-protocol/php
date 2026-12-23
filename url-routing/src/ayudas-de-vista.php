<?php

declare(strict_types=1);

/*
 * Las funciones que usan las vistas y los controladores (view, enlace, esc, t, et, fecha, campo_csrf…), una carpeta
 * por tema en src/ayudas/. Las carga public/index.php: fuera de una petición (un script de la línea de comandos, una
 * prueba de unidad) no existen, y ErrorPage lo sabe.
 */

foreach (['vista', 'enlaces', 'textos', 'formato', 'peticion', 'elementos', 'tablas', 'secciones', 'formularios'] as $tema) {
    require __DIR__ . "/ayudas/{$tema}.php";
}
