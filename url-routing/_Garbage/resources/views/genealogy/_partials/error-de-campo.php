<?php
/* @deprecated desde dic 2026: las vistas llaman a error_de_campo() (src/ayudas/formularios.php). Se conserva como referencia.
   Defines $error(campo): the <p> with the error of a form field, or '' if it has none. Expects $errores (field => message). */
$error = static fn(string $campo): string => error_de_campo($errores, $campo);
