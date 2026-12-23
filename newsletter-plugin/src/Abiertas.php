<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Las filas de docs/00 que siguen abiertas y las que cita su nota «Quedan abiertas». */
final class Abiertas
{
    public function __construct(private readonly Documentos $docs)
    {
    }

    /**
     * Las filas cuyo estado sigue abierto (propuesta, pendiente, diferido, ampliada, revisada o con «falta»);
     * una «Reemplazada» no cuenta.
     * @return list<int>
     */
    public function filas(): array
    {
        $abiertas = [];
        foreach (Tabla::filasNumeradas($this->docs->texto(Rutas::D00)) as $numero => $fila) {
            $estado = Tabla::ultimaCelda($fila);
            if (!str_starts_with($estado, 'Reemplazada')
                && preg_match('/Propuesta|Pendiente|Diferido|Ampliada|Revisada|falta/iu', $estado) === 1) {
                $abiertas[] = $numero;
            }
        }
        return $abiertas;
    }

    /**
     * Las filas que cita la nota «Quedan abiertas», o null si la nota no existe.
     * @return list<int>|null
     */
    public function citadas(): ?array
    {
        $nota = Patron::primera('/^- Quedan abiertas: (.+)$/m', $this->docs->texto(Rutas::D00));
        return $nota === null ? null : Patron::numeros('/\bla (\d+)\b/', $nota);
    }
}
