<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

/** Los argumentos de la línea de comandos están mal (una opción que no existe, o sin su valor): el CLI sale con el código 2. */
final class UsoIncorrecto extends \InvalidArgumentException
{
}
