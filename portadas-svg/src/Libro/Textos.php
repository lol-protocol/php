<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

/** Los textos que lleva la cubierta. Un texto vacío significa que no se pone. */
final class Textos
{
    public function __construct(
        public readonly string $titulo,
        public readonly string $subtitulo,
        public readonly string $autor,
        public readonly string $traductor,
        public readonly string $editorial,
        public readonly string $coleccion,
        public readonly string $isbn,
        public readonly string $contratapa,
        public readonly string $solapaContratapa,
        public readonly string $solapaPortada,
        /** Una frase breve de la propia obra, que abre la contratapa. */
        public readonly string $cita = '',
        /** Número del volumen dentro de la colección (`3`, `III`): va en el lomo y junto a la colección. */
        public readonly string $volumen = '',
        /** ISSN de una revista o colección: sin ISBN, es lo que se codifica en las barras (prefijo 977). */
        public readonly string $issn = '',
        /** Complemento de las barras: 5 dígitos con el precio (`51995`) o 2 con el número de una revista (`07`). */
        public readonly string $complemento = '',
    ) {
    }

    /**
     * Todos los textos que se escriben en la cubierta (ni el ISBN ni el ISSN: van en su hueco), para revisarlos de una vez.
     *
     * @return list<string>
     */
    public function todos(): array
    {
        return [$this->titulo, $this->subtitulo, $this->autor, $this->traductor, $this->editorial, $this->coleccion, $this->cita, $this->contratapa, $this->solapaContratapa, $this->solapaPortada, $this->volumen];
    }
}
