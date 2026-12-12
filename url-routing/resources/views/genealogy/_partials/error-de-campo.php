<?php
/* Defines $error(campo): the <p> with the error of a form field, or '' if it has none. Expects $errores (field => message). */
$error = static fn(string $campo): string => isset($errores[$campo])
    ? '<p class="meta" id="error-' . esc($campo) . '" role="alert">' . esc($errores[$campo]) . '</p>' : '';
