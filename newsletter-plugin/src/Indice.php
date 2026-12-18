<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/**
 * Lo que los documentos numeran y se citan entre sí: las filas de docs/00, las decisiones y pendientes
 * de docs/05, y los puntos y preguntas de docs/06, más las filas abiertas de docs/00. Las tablas del modelo viven en `Modelo`. Un solo lugar sabe en qué archivo y sección vive cada serie.
 */
final class Indice
{
    public const D00 = 'docs/00-inconsistencias.md';
    public const D01 = 'docs/01-politicas.md';
    public const D02 = 'docs/02-diseno-funcional.md';
    public const D05 = 'docs/05-riesgos-y-pendientes.md';
    public const D06 = 'docs/06-ley-21719.md';

    public function __construct(private readonly Documentos $docs)
    {
    }

    /** @return list<int> */
    public function filasDe00(): array
    {
        return array_keys(Markdown::filasNumeradas($this->docs->texto(self::D00)));
    }

    /** @return list<int> */
    public function decisiones(): array
    {
        return $this->items(self::D05, 'Decisiones tomadas');
    }

    /** @return list<int> */
    public function pendientes(): array
    {
        return $this->items(self::D05, 'Decisiones pendientes');
    }

    /** @return list<int> */
    public function puntos(): array
    {
        return $this->items(self::D06, '3.');
    }

    /** @return list<int> */
    public function preguntas(): array
    {
        return $this->items(self::D06, '4.');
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

    /** Lo que cita cada palabra («decisión 12», «pendiente 3», «punto 5», «pregunta 9»). @return array<string,list<int>> */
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
     * Las filas de docs/00 que siguen abiertas (propuesta, pendiente, diferido, ampliada, revisada o con «falta»);
     * una «Reemplazada» no cuenta.
     * @return list<int>
     */
    public function filasAbiertas(): array
    {
        $abiertas = [];
        foreach (Markdown::filasNumeradas($this->docs->texto(self::D00)) as $numero => $fila) {
            $celdas = Markdown::celdas($fila);
            $estado = end($celdas);
            if (!str_starts_with($estado, 'Reemplazada')
                && preg_match('/Propuesta|Pendiente|Diferido|Ampliada|Revisada|falta/iu', $estado) === 1) {
                $abiertas[] = $numero;
            }
        }
        return $abiertas;
    }

    /**
     * Las filas que cita la nota «Quedan abiertas» de docs/00, o null si la nota no existe.
     * @return list<int>|null
     */
    public function filasCitadasComoAbiertas(): ?array
    {
        if (!preg_match('/^- Quedan abiertas: (.+)$/m', $this->docs->texto(self::D00), $nota)) {
            return null;
        }
        preg_match_all('/\bla (\d+)\b/', $nota[1], $citadas);
        return array_map('intval', $citadas[1]);
    }

    /** @return list<int> */
    private function items(string $ruta, string $seccion): array
    {
        return Markdown::itemsNumerados(Markdown::seccion($this->docs->texto($ruta), $seccion));
    }
}
