<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Cuenta;

/**
 * What the form of a queue sends (views genealogy/cuenta/_decision.php): the request, the decision and the owner's note.
 *
 * Part of App\Controllers\Genealogy\CuentaController (its constants and state): it only holds the method.
 */
trait DecisionEnviada
{
    /**
     * [number, decision, note (null when blank)], or null when the number is not one, the decision is not a key of
     * $decisiones or the note is longer than the form allows.
     *
     * @param string $campo the field that carries the number
     * @param array<string, string> $decisiones
     * @return array{int, string, string|null}|null
     */
    private function decisionEnviada(string $campo, array $decisiones): ?array
    {
        $numero = $this->postString($campo);
        $decision = $this->postString('decision');
        $nota = trim($this->postString('nota'));
        if (!ctype_digit($numero) || !isset($decisiones[$decision]) || mb_strlen($nota) > 2000) {
            return null;
        }

        return [(int)$numero, $decision, $nota === '' ? null : $nota];
    }
}
