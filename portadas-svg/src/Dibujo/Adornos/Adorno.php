<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Arabe;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Celta;
use PortadasSvg\Dibujo\Adornos\Tradiciones\China;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Egipcia;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Griega;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Hebrea;
use PortadasSvg\Dibujo\Adornos\Tradiciones\India;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Japonesa;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Medieval;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Mesopotamica;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Moderna;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Nordica;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Persa;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Precolombina;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Renacentista;
use PortadasSvg\Dibujo\Adornos\Tradiciones\Romana;
use PortadasSvg\Dibujo\Rectangulo;

/**
 * Adorno de una tradición cultural para la cubierta: un friso (una franja que se repite) y un emblema
 * (un dibujo centrado). Todo son trazos de línea de un solo color, hechos solo con líneas y círculos, así
 * que cada adorno cabe exactamente en la zona que se le da.
 */
abstract class Adorno extends Trazos
{
    /** El adorno de una tradición (ver datos/catalogos/tradiciones.json), o el genérico si no tiene o aún no hay uno. */
    public static function de(?string $tradicion): self
    {
        return match ($tradicion) {
            'griega' => new Griega(),
            'romana' => new Romana(),
            'egipcia' => new Egipcia(),
            'mesopotamica' => new Mesopotamica(),
            'hebrea' => new Hebrea(),
            'persa' => new Persa(),
            'arabe' => new Arabe(),
            'india' => new India(),
            'china' => new China(),
            'japonesa' => new Japonesa(),
            'celta' => new Celta(),
            'nordica' => new Nordica(),
            'medieval' => new Medieval(),
            'renacentista' => new Renacentista(),
            'precolombina' => new Precolombina(),
            'moderna' => new Moderna(),
            default => new Generico(),
        };
    }

    /**
     * Franja que llena `zona` repitiendo un módulo. Devuelve '' si este adorno no tiene friso: la plantilla
     * pone entonces su adorno de siempre.
     */
    public function friso(Rectangulo $zona, string $color): string
    {
        return $this->trazarFriso($zona, Pluma::paraAlto($color, $zona->alto));
    }

    /** El friso de cada tradición, con el grosor de línea que sale del alto de la zona. */
    abstract protected function trazarFriso(Rectangulo $zona, Pluma $pluma): string;

    /**
     * Dibujo centrado en (cx, cy) que cabe en un cuadrado de `2 × $radio` mm de lado. El grosor de la línea
     * sale del radio; con `$trazo` se fija en mm, para un emblema grande de línea fina.
     */
    public function emblema(float $cx, float $cy, float $radio, string $color, ?float $trazo = null): string
    {
        return $this->trazarEmblema($cx, $cy, $radio, $trazo === null ? Pluma::paraAlto($color, $radio) : new Pluma($color, $trazo));
    }

    /** El emblema de cada tradición: el dibujo, con su trazo, no puede pasar de `$radio` (ver Pluma::dentro()). */
    abstract protected function trazarEmblema(float $cx, float $cy, float $radio, Pluma $pluma): string;

    /** Qué parte del radio ocupa de verdad el emblema, para colocar lo que va a su lado. */
    public function ocupa(): float
    {
        return 1.0;
    }

    /**
     * Repite `$modulo` a lo ancho de `$zona`: el número entero de módulos que más se acerca a `$ancho`,
     * estirados a lo ancho lo justo para llenarla sin sobras.
     *
     * @param callable(float, float): string $modulo recibe la x donde empieza y el ancho que tiene
     * @param (callable(float): string)|null $union lo que va entre un módulo y el siguiente, nunca en los bordes de la
     *                                              zona: recibe la x donde se tocan
     */
    protected static function repetir(Rectangulo $zona, float $ancho, callable $modulo, ?callable $union = null): string
    {
        $cuantos = max(1, (int) Numeros::redondear($zona->ancho / $ancho, 0));
        $paso = $zona->ancho / $cuantos;
        $svg = '';
        for ($i = 0; $i < $cuantos; $i++) {
            $x = $zona->x + $i * $paso;
            $svg .= $modulo($x, $paso);
            if ($union !== null && $i < $cuantos - 1) {
                $svg .= $union($x + $paso);
            }
        }

        return $svg;
    }
}
