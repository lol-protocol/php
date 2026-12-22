<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

/**
 * Las frases sueltas de una ficha: la obra, la tradición, la clasificación, la traducción y la extensión, en el idioma del libro.
 *
 * Es parte de `Ficha` (se usa desde ella) y usa sus datos.
 */
trait FrasesDeFicha
{
    private function obra(): string
    {
        $nombre = $this->subtitulo === '' ? $this->titulo : "{$this->titulo}: {$this->subtitulo}";
        $epoca = $this->epoca === '' ? '' : " ({$this->epoca})";
        $tradicion = $this->tradicion === null ? '' : Frases::texto($this->idioma, 'tradicion_obra', ['nombre' => $this->nombreDeTradicion()]);

        return Frases::texto($this->idioma, 'obra', ['nombre' => $nombre, 'autor' => $this->autor, 'epoca' => $epoca, 'tradicion' => $tradicion]);
    }

    private function nombreDeTradicion(): string
    {
        return $this->tradicion === null ? '' : Frases::nombre($this->idioma, 'tradiciones', $this->tradicion['slug'], $this->tradicion['nombre']);
    }

    private function clasificacion(): string
    {
        if ($this->categoria === null) {
            return '';
        }
        $familia = Frases::nombre($this->idioma, 'familias', $this->categoria['familia'], $this->categoria['familia']);

        return Frases::texto($this->idioma, 'clasificacion', [
            'familia' => mb_strtoupper(mb_substr($familia, 0, 1)) . mb_substr($familia, 1),
            'nombre' => Frases::nombre($this->idioma, 'categorias', $this->categoria['slug'], $this->categoria['nombre']),
        ]);
    }

    private function traduccion(): string
    {
        return $this->traductor === '' ? '' : Frases::texto($this->idioma, 'traduccion', ['traductor' => $this->traductor]);
    }

    /** «224 páginas», con un espacio de no ruptura para que el número no quede solo al final de una línea. */
    private function extension(): string
    {
        return $this->paginas === null ? '' : str_replace(' ', "\u{00A0}", Frases::texto($this->idioma, 'paginas', ['n' => $this->paginas]));
    }
}
