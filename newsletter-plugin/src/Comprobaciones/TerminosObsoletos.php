<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Markdown;
use LolProtocol\NewsletterPlugin\Docs\Resultado;

/**
 * Nombres y frases de decisiones ya reemplazadas no vuelven a aparecer, salvo en la línea que cuenta
 * el reemplazo (la que dice «reemplaza», «sustituye» o «ya no»).
 */
final class TerminosObsoletos implements Comprobacion
{
    /** @var array<string,string> fragmento => por qué ya no vale */
    public const OBSOLETOS = [
        'sensitive_event_familiar' => 'la tabla se unificó en `sensitive_event_destinatario` (10-dic-2026)',
        'estado_titular' => 'los estados viven en `sensitive_event_destinatario` (10-dic-2026)',
        'estado_afectada' => 'los estados viven en `sensitive_event_destinatario` (10-dic-2026)',
        'intentos_titular' => 'los intentos viven en `sensitive_event_destinatario` (10-dic-2026)',
        'intentos_afectada' => 'los intentos viven en `sensitive_event_destinatario` (10-dic-2026)',
        'titular_id | null' => 'el evento lleva `titulares: [user_id]` (10-dic-2026)',
        'Preferencias de frecuencia' => 'la frecuencia la fija el perfil; el enlace dice «Preferencias» (2-dic-2026)',
        'sistema existente' => 'el plugin tiene su propio PostgreSQL y no se apoya en un sistema existente (docs/05, decisiones 21 y 22)',
        'M a definir' => 'M = 40 como valor inicial (3-dic-2026)',
    ];

    public function nombre(): string
    {
        return 'términos reemplazados';
    }

    public function ejecutar(Documentos $docs): Resultado
    {
        $problemas = [];
        foreach ($docs->todos() as $ruta => $texto) {
            foreach (explode("\n", $texto) as $indice => $linea) {
                if (preg_match('/\b(reemplaz|sustituy|ya no)/iu', $linea) === 1) {
                    continue;
                }
                foreach (self::OBSOLETOS as $fragmento => $motivo) {
                    if (str_contains($linea, $fragmento)) {
                        $problemas[] = Documentos::enLinea($ruta, $indice + 1) . ": «{$fragmento}»: $motivo";
                    }
                }
            }
        }
        return Resultado::segun('obsoletos', $problemas);
    }
}
