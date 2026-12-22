<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Texto\Fuentes;

/**
 * Línea de comandos del generador. `bin/generar.php` solo la llama: así se puede probar sin lanzar
 * procesos.
 */
final class Cli
{
    /**
     * @param list<string> $argumentos los argumentos, sin el nombre del script
     * @param callable(string): void $salida recibe lo que se imprime
     * @param callable(string): void $errores recibe los mensajes de error
     * @return int código de salida: 0 bien, 1 error al escribir, 2 uso incorrecto, 3 datos no válidos
     */
    public static function ejecutar(array $argumentos, string $raiz, callable $salida, callable $errores): int
    {
        try {
            $opciones = Opciones::desdeArgumentos($argumentos, $raiz);
            if ($opciones->ayuda) {
                $salida(Ayuda::USO . "\n");

                return 0;
            }
            Fuentes::usarExtras($opciones->extra ?? Rutas::extras());
            if ($opciones->comprobar) {
                return ComprobarEjemplos::ejecutar($raiz, $salida, $errores);
            }

            // Las piezas ocultas se calculan antes de escribir nada: un interruptor ilegible no deja la salida a medias.
            return Generacion::ejecutar($opciones, self::piezasOcultas($opciones->interruptores), $salida, $errores);
        } catch (UsoIncorrecto $error) {
            return self::uso($errores, $error->getMessage());
        } catch (\InvalidArgumentException $error) {
            // Datos que no valen (un libro, una lista, una opción): se pueden corregir sin tocar el programa.
            $errores('Error: ' . $error->getMessage() . "\n");

            return 3;
        } catch (\Throwable $error) {
            $errores('Error: ' . $error->getMessage() . "\n");

            return 1;
        }
    }

    /**
     * Los archivos de pieza que apagan los interruptores, o nada si no se pidió leerlos.
     *
     * @return list<string>
     * @throws UsoIncorrecto si el interruptor no se puede leer
     */
    private static function piezasOcultas(?string $carpeta): array
    {
        if ($carpeta === null) {
            return [];
        }
        try {
            return PiezasSegunInterruptores::ocultas($carpeta);
        } catch (\Throwable $error) {
            throw new UsoIncorrecto('--interruptores: ' . $error->getMessage());
        }
    }

    /** @param callable(string): void $errores */
    private static function uso(callable $errores, string $motivo): int
    {
        $errores("$motivo\n\n" . Ayuda::USO . "\n");

        return 2;
    }
}
