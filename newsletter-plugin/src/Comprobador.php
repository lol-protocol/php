<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\AbiertasCoherentes;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\NumeracionSecuencial;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\ReferenciasCruzadas;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\TablasDelModelo;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\TerminosObsoletos;

/** Corre todas las comprobaciones sobre los documentos y junta sus resultados. */
final class Comprobador
{
    /** @return list<Comprobacion> */
    public static function comprobaciones(): array
    {
        return [
            new NumeracionSecuencial(),
            new ReferenciasCruzadas(),
            new TablasDelModelo(),
            new TerminosObsoletos(),
            new AbiertasCoherentes(),
        ];
    }

    /**
     * @param list<Comprobacion>|null $comprobaciones las de siempre si no se indican
     * @return array<string,Resultado> nombre de la comprobación => resultado
     */
    public static function correr(Documentos $docs, ?array $comprobaciones = null): array
    {
        $resultados = [];
        foreach ($comprobaciones ?? self::comprobaciones() as $comprobacion) {
            $resultados[$comprobacion->nombre()] = $comprobacion->ejecutar($docs);
        }
        return $resultados;
    }
}
