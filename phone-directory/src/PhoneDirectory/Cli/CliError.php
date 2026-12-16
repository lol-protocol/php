<?php

namespace PhoneDirectory\Cli;

/** Un error que el usuario del CLI puede corregir: se muestra como «Error: …» y sale con código 1. */
final class CliError extends \RuntimeException
{
}
