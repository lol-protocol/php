<?php

namespace DefamatoryContentReview\Chat\Inflection\Languages;

use DefamatoryContentReview\Chat\Inflection\SuffixInflection;
use DefamatoryContentReview\Chat\Inflection\Support\Endings;

/**
 * Declinación regular del griego: sustantivos en -ας, -ης, -ος, -α, -η, -ο, -ι, -μα y adjetivos
 * en -ος (con -η/-α y -ο, y su comparativo en -ότερος). La tilde no importa: el diccionario la pliega. Ver SuffixInflection.
 */
final class GreekInflection extends SuffixInflection
{
    protected function nouns(): array
    {
        return [
            '/^(.+)[αά]ς$/u' => ['α', 'ες', 'ων'],
            '/^(.+)[ηή]ς$/u' => ['η', 'ες', 'ηδες', 'ηδων', 'ων'],
            '/^(.+)[οό]ς$/u' => ['ου', 'ο', 'οι', 'ους', 'ων', 'ε'],
            '/^(.+)μα$/u' => ['μα', 'ματος', 'ματα', 'μάτων'],
            '/^(.+)[αά]$/u' => ['ας', 'ες', 'ων'],
            '/^(.+)[ηή]$/u' => ['ης', 'ες', 'ων'],
            '/^(.+)[ιί]$/u' => ['ιου', 'ια', 'ιων'],
            '/^(.+)[οό]$/u' => ['ου', 'α', 'ων'],
        ];
    }

    protected function adjectives(): array
    {
        $endings = ['ος', 'η', 'α', 'ο', 'ου', 'ης', 'ας', 'οι', 'ες', 'ων', 'ους', 'ον', 'ε'];

        return [
            // el positivo y el comparativo declinado: «κακός» → «κακή», «κακότερος», «κακότερη»
            '/^(.+)[οό]ς$/u' => [...$endings, ...Endings::on('οτερ', $endings)],
        ];
    }
}
