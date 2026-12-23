<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/**
 * Lo que los documentos numeran y se citan entre sí: las filas de docs/00, las decisiones y pendientes
 * de docs/05, y los puntos y preguntas de docs/06. Las tablas del modelo viven en `Modelo` y las filas abiertas en `Abiertas`. Un solo lugar sabe en qué archivo y sección vive cada serie.
 */
final class Indice
{
    /** Las listas numeradas: la palabra con que se citan => [nombre para los avisos, documento, sección]. */
    private const LISTAS = [
        'decisión' => ['docs/05, decisiones tomadas', Rutas::D05, 'Decisiones tomadas'],
        'pendiente' => ['docs/05, decisiones pendientes', Rutas::D05, 'Decisiones pendientes'],
        'punto' => ['docs/06, §3 lo que decide el equipo', Rutas::D06, '3.'],
        'pregunta' => ['docs/06, §4 preguntas', Rutas::D06, '4.'],
    ];

    public function __construct(private readonly Documentos $docs)
    {
    }

    /**
     * Los números de fila de la tabla de un documento. La de docs/06 trae saltos a propósito: ver `filasPorDocumento()`.
     * @return list<int>
     */
    public function filasDe(string $ruta): array
    {
        return Tabla::numerosDeFila($this->docs->texto($ruta));
    }

    /**
     * Cada serie que va de 1 a N, con su nombre legible para los avisos.
     * @return array<string,list<int>>
     */
    public function series(): array
    {
        return ['docs/00, filas' => $this->filasDe(Rutas::D00)]
            + array_combine(array_column(self::LISTAS, 0), $this->porTipoDeCita());
    }

    /**
     * Lo que cita cada palabra («decisión 12», «pendiente 3», «punto 5», «pregunta 9»).
     * @return array<string,list<int>>
     */
    public function porTipoDeCita(): array
    {
        return array_map(
            fn (array $lista): array => Markdown::itemsNumerados($this->docs->seccion($lista[1], $lista[2])),
            self::LISTAS,
        );
    }

    /**
     * Las filas que se pueden citar en cada documento con tabla numerada. La de docs/06 sigue la numeración de
     * `CUMPLIMIENTO-LEY-21719.md` y se salta las que no tocan al newsletter: ahí vale cualquiera hasta la última.
     * @return array<string,list<int>> número del documento => filas
     */
    public function filasPorDocumento(): array
    {
        $ultima = max([0, ...$this->filasDe(Rutas::D06)]);
        return ['00' => $this->filasDe(Rutas::D00), '06' => $ultima === 0 ? [] : range(1, $ultima)];
    }
}
