<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/**
 * Lo que los documentos numeran y se citan entre sí: las filas de docs/00, las decisiones y pendientes
 * de docs/05, y los puntos y preguntas de docs/06. Las tablas del modelo viven en `Modelo` y las filas abiertas en `Abiertas`. Un solo lugar sabe en qué archivo y sección vive cada serie.
 */
final class Indice
{
    public function __construct(private readonly Documentos $docs)
    {
    }

    /** @return list<int> */
    public function filasDe00(): array
    {
        return Tabla::numerosDeFila($this->docs->texto(Rutas::D00));
    }

    /** @return list<int> con saltos a propósito: ver `filasPorDocumento()` */
    public function filasDe06(): array
    {
        return Tabla::numerosDeFila($this->docs->texto(Rutas::D06));
    }

    /** @return list<int> */
    public function decisiones(): array
    {
        return $this->items(Rutas::D05, 'Decisiones tomadas');
    }

    /** @return list<int> */
    public function pendientes(): array
    {
        return $this->items(Rutas::D05, 'Decisiones pendientes');
    }

    /** @return list<int> */
    public function puntos(): array
    {
        return $this->items(Rutas::D06, '3.');
    }

    /** @return list<int> */
    public function preguntas(): array
    {
        return $this->items(Rutas::D06, '4.');
    }

    /**
     * Cada serie con su nombre legible, para mensajes de error.
     * @return array<string,list<int>>
     */
    public function series(): array
    {
        return [
            'docs/00, filas' => $this->filasDe00(),
            'docs/05, decisiones tomadas' => $this->decisiones(),
            'docs/05, decisiones pendientes' => $this->pendientes(),
            'docs/06, §3 lo que decide el equipo' => $this->puntos(),
            'docs/06, §4 preguntas' => $this->preguntas(),
        ];
    }

    /**
     * Lo que cita cada palabra («decisión 12», «pendiente 3», «punto 5», «pregunta 9»).
     * @return array<string,list<int>>
     */
    public function porTipoDeCita(): array
    {
        return [
            'decisión' => $this->decisiones(),
            'pendiente' => $this->pendientes(),
            'punto' => $this->puntos(),
            'pregunta' => $this->preguntas(),
        ];
    }

    /**
     * Las filas que se pueden citar en cada documento con tabla numerada. La de docs/06 sigue la numeración de
     * `CUMPLIMIENTO-LEY-21719.md` y se salta las que no tocan al newsletter: ahí vale cualquiera hasta la última.
     * @return array<string,list<int>> número del documento => filas
     */
    public function filasPorDocumento(): array
    {
        $ultima = max([0, ...$this->filasDe06()]);
        return ['00' => $this->filasDe00(), '06' => $ultima === 0 ? [] : range(1, $ultima)];
    }

    /** @return list<int> */
    private function items(string $ruta, string $seccion): array
    {
        return Markdown::itemsNumerados($this->docs->seccion($ruta, $seccion));
    }
}
