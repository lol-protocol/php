<?php

declare(strict_types=1);

// Casos de los helpers de Markdown.

use LolProtocol\NewsletterPlugin\Docs\Markdown;
// Markdown
prueba('celdas', Markdown::celdas('| a | `b` | c |') === ['a', '`b`', 'c']);
prueba('coincidencias', Markdown::coincidencias('/x(\\d)/', "ax1 bx2", 1) === [['1', 2], ['2', 6]] && Markdown::coincidencias('/z/', 'a') === []);
prueba('línea', Markdown::lineaDe("a\nb\nc", 4) === 3);
