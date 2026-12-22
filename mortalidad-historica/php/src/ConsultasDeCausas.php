<?php

declare(strict_types=1);

namespace MortalidadHistorica;

/**
 * Las consultas públicas de Mortalidad sobre las causas de defunción de los términos históricos: cada una delega en la clase interna del tema. Las
 * instancias las arma el constructor de Mortalidad.
 */
trait ConsultasDeCausas
{
    private Causas $causas;

    /**
     * Forma para comparar términos: sin tildes ni diacríticos, en minúsculas y con espacios simples. Es la
     * misma que `normalizar` de textos.py.
     */
    public static function normalizar(string $texto): string
    {
        return Causas::normalizar($texto);
    }

    /**
     * Causas modernas a las que puede corresponder un término histórico, de más a menos segura. Cada resultado
     * tiene `causa_id`, `nombre`, `cie10` (lista), `confianza` y `nota`. Lista vacía si el término no está.
     *
     * @return list<array{causa_id: string, nombre: string, cie10: list<string>, confianza: string, nota: string}>
     */
    public function causaModerna(string $termino, string $idioma): array
    {
        return $this->causas->causaModerna($termino, $idioma);
    }
}
