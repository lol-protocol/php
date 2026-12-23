<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\LetraDeTrazos;
use PortadasSvg\Texto\MedidorConFuente;
use PortadasSvg\Texto\TextoATrazos;

/**
 * Cómo escribe una plantilla: con qué cara mide el texto (la misma que se incrusta), qué caras ha usado la pieza en curso y si el texto sale con la fuente o a trazos.
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus demás ayudas.
 */
trait Escritura
{
    /**
     * Caras tipográficas que ha dibujado la pieza en curso, con todo el texto escrito con cada una. Se vacía
     * en cada `dibujar`.
     *
     * @var array<string, array{familia: string, estilo: string, peso: int, texto: string}>
     */
    private array $usadas = [];

    /**
     * Con `true`, el texto no se escribe con la fuente sino como contornos: cada letra es un trazado, y la
     * pieza no depende de ninguna fuente. Se ve igual en cualquier visor, pero el texto ya no se puede
     * seleccionar ni buscar.
     */
    public bool $textoATrazos = false;

    private ?TextoATrazos $trazos = null;

    private function trazos(): TextoATrazos
    {
        return $this->trazos ??= new TextoATrazos();
    }

    /**
     * Medida de la cara con la que se escribe un texto, según sus atributos `font-style` y `font-weight`.
     * Es la misma cara que se incrusta y que se pinta, así que lo que se mide es lo que se ve.
     *
     * @param array<string, float|int|string> $extra
     */
    public function medidaDe(array $extra = []): MedidorConFuente
    {
        return Anchos::de($this->familia(), self::estiloDe($extra), self::pesoDe($extra));
    }

    /**
     * @param array<string, float|int|string> $extra atributos del texto: `font-style` y `font-weight` eligen la cara
     */
    protected function letraDe(array $extra = []): LetraDeTrazos
    {
        return new LetraDeTrazos($this->familia(), self::estiloDe($extra), self::pesoDe($extra), $this->medidaDe($extra));
    }

    /** @param array<string, float|int|string> $extra */
    private static function estiloDe(array $extra): string
    {
        return ($extra['font-style'] ?? 'normal') === 'italic' ? 'italic' : 'normal';
    }

    /**
     * Peso de la letra de `font-weight`: las palabras de CSS (`normal`, `bold`, `lighter`, `bolder`) o un número de
     * 1 a 1000. `lighter` y `bolder` no dependen del texto de alrededor, así que valen 400 y 700.
     *
     * @param array<string, float|int|string> $extra
     */
    private static function pesoDe(array $extra): int
    {
        $peso = $extra['font-weight'] ?? 400;
        $palabras = ['normal' => 400, 'lighter' => 400, 'bold' => 700, 'bolder' => 700];
        if (is_string($peso) && isset($palabras[$peso])) {
            return $palabras[$peso];
        }
        if (is_numeric($peso) && $peso >= 1 && $peso <= 1000) {
            return (int) $peso;
        }

        throw new \InvalidArgumentException("font-weight no válido: «{$peso}». Usa normal, bold, lighter, bolder o un número de 1 a 1000.");
    }

    /**
     * Anota que se va a pintar este texto con esta cara, para incrustar solo los trozos de fuente que hacen
     * falta.
     *
     * @param array<string, float|int|string> $extra
     */
    private function usar(array $extra, string $texto): void
    {
        $estilo = self::estiloDe($extra);
        $peso = self::pesoDe($extra);
        $clave = "{$this->familia()}/$estilo/$peso";
        $antes = $this->usadas[$clave]['texto'] ?? '';
        $this->usadas[$clave] = ['familia' => $this->familia(), 'estilo' => $estilo, 'peso' => $peso, 'texto' => $antes . $texto];
    }
}
