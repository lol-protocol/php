<?php

declare(strict_types=1);

// Panel interno de interruptores. NO se publica: ver interruptores/README.md.
// El código vive en src/panel/ (fuera de la carpeta que sirve el servidor); aquí solo se arranca.

require_once __DIR__ . '/../src/cargar-todo.php';
require_once __DIR__ . '/../src/panel/panel.php';

\LolProtocol\Interruptores\Panel\atender();
