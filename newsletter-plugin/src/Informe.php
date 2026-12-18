<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Convierte los resultados del comprobador en el texto que se imprime y en el código de salida. */
final class Informe
{
    /** @param array<string,Resultado> $resultados */
    public static function fallos(array $resultados): int
    {
        return count(array_filter($resultados, static fn (Resultado $r): bool => !$r->esOk()));
    }

    /** @param array<string,Resultado> $resultados */
    public static function texto(array $resultados): string
    {
        $salida = '';
        foreach ($resultados as $nombre => $resultado) {
            if ($resultado->esOk()) {
                $salida .= "ok     $nombre\n";
                continue;
            }
            $salida .= "ERROR  $nombre\n";
            foreach ($resultado->detalle as $problema) {
                $salida .= "         $problema\n";
            }
        }
        $fallos = self::fallos($resultados);
        return $salida . ($fallos === 0 ? "\nTodo en orden.\n" : "\n$fallos comprobación(es) con problemas.\n");
    }
}
