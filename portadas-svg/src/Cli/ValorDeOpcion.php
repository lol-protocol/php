<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

/** El valor de una opción con valor, como `--salida=carpeta`. */
final class ValorDeOpcion
{
    /**
     * El valor de una opción con valor (`--salida=carpeta`), o null si el argumento es otro. Una opción sin su valor
     * (vacía, o sin el «=») no es una desconocida: es una que existe y se escribió mal.
     *
     * @param string $que qué espera la opción («una carpeta»), para el mensaje
     * @param string $ejemplo cómo se escribe bien, para el mensaje
     * @throws UsoIncorrecto
     */
    public static function de(string $argumento, string $opcion, string $que, string $ejemplo): ?string
    {
        if ($argumento === $opcion) {
            throw new UsoIncorrecto("$opcion necesita su valor pegado con «=»: $opcion=…");
        }
        if (!str_starts_with($argumento, "$opcion=")) {
            return null;
        }
        $valor = substr($argumento, strlen($opcion) + 1);
        if ($valor === '') {
            throw new UsoIncorrecto("$opcion necesita $que: $ejemplo");
        }

        return $valor;
    }
}
