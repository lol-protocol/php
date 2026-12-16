<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

use PortadasSvg\Libro\Libro;

/**
 * Medidas de la cubierta, en milímetros. La cubierta completa, de izquierda a derecha, es:
 *
 *   sangrado | solapa | contratapa | lomo | portada | solapa | sangrado
 *
 * Sin solapas, esas dos no existen y el sangrado de cada lado pega con la contratapa o con la portada.
 * El alto es el corte más un sangrado arriba y otro abajo.
 */
final class Disposicion
{
    public readonly float $anchoTotal;
    public readonly float $altoTotal;

    public function __construct(private readonly Libro $libro)
    {
        $this->anchoTotal = 2 * $libro->formato->sangrado + 2 * $libro->formato->solapas + 2 * $libro->formato->ancho + $libro->formato->lomo;
        $this->altoTotal = $libro->formato->alto + 2 * $libro->formato->sangrado;
    }

    /** Todo el lienzo de la cubierta completa, con sangrado. */
    public function lienzo(): Rectangulo
    {
        return new Rectangulo(0.0, 0.0, $this->anchoTotal, $this->altoTotal);
    }

    /** Área de corte de un panel, sin sangrado. */
    public function pieza(string $nombre): Rectangulo
    {
        $formato = $this->libro->formato;
        $sangrado = $formato->sangrado;
        $solapa = $formato->solapas;
        $ancho = $formato->ancho;
        $lomo = $formato->lomo;
        $alto = $formato->alto;

        // De izquierda a derecha: solapa de la contratapa, contratapa, lomo, portada y solapa de la portada.
        return match ($nombre) {
            'solapa-contratapa' => new Rectangulo($sangrado, $sangrado, $solapa, $alto),
            'contratapa' => new Rectangulo($sangrado + $solapa, $sangrado, $ancho, $alto),
            'lomo' => new Rectangulo($sangrado + $solapa + $ancho, $sangrado, $lomo, $alto),
            'portada' => new Rectangulo($sangrado + $solapa + $ancho + $lomo, $sangrado, $ancho, $alto),
            'solapa-portada' => new Rectangulo($sangrado + $solapa + 2 * $ancho + $lomo, $sangrado, $solapa, $alto),
            default => throw new \InvalidArgumentException("Pieza desconocida: '$nombre'."),
        };
    }

    /**
     * Paneles que dibuja cada vista. El sobrelomo lleva también las solapas si el libro las tiene.
     *
     * @return list<string>
     */
    public function paneles(string $vista): array
    {
        return match ($vista) {
            'portada' => ['portada'],
            'contratapa' => ['contratapa'],
            'lomo' => ['lomo'],
            'cubierta' => ['contratapa', 'lomo', 'portada'],
            'sobrelomo' => $this->libro->formato->solapas > 0
                ? ['solapa-contratapa', 'contratapa', 'lomo', 'portada', 'solapa-portada']
                : ['contratapa', 'lomo', 'portada'],
            default => throw new \InvalidArgumentException("Vista desconocida: '$vista'."),
        };
    }

    /**
     * Zona que muestra cada archivo: el panel, más el sangrado de los bordes que quedan al aire.
     * `cubierta` es contratapa, lomo y portada; `sobrelomo` es la cubierta completa con solapas.
     */
    public function vista(string $nombre): Rectangulo
    {
        $sinSolapas = $this->libro->formato->solapas === 0.0;
        $sangrado = $this->libro->formato->sangrado;
        $ancho = $this->libro->formato->ancho;
        $contratapa = $this->pieza('contratapa')->x;
        $lomo = $this->pieza('lomo')->x;
        $portada = $this->pieza('portada')->x;

        [$desde, $hasta] = match ($nombre) {
            'portada' => [$portada, $portada + $ancho + ($sinSolapas ? $sangrado : 0.0)],
            'contratapa' => [$sinSolapas ? 0.0 : $contratapa, $lomo],
            'lomo' => [$lomo, $portada],
            'cubierta' => [$sinSolapas ? 0.0 : $contratapa, $sinSolapas ? $this->anchoTotal : $portada + $ancho],
            'sobrelomo' => [0.0, $this->anchoTotal],
            default => throw new \InvalidArgumentException("Vista desconocida: '$nombre'."),
        };

        return new Rectangulo($desde, 0.0, $hasta - $desde, $this->altoTotal);
    }
}
