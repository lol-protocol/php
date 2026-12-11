<?php

namespace DefamatoryContentReview\Cli;

/**
 * Lista de frecuencias de palabras (formato de github.com/hermitdave/FrequencyWords): una palabra por línea,
 * opcionalmente seguida de su frecuencia, de la más a la menos usada. La leen los scripts de bin/
 * (false-positives, review-sheets, inflection-check), que antes repetían el mismo bucle.
 */
final class FrequencyList
{
    public const DEFAULT_LIMIT = 50000;

    /**
     * Las palabras de la lista con su rango (la primera es la 1); salta las líneas vacías.
     *
     * @return \Generator<int,string>
     */
    public static function words(string $file, int $limit = self::DEFAULT_LIMIT, bool $lowercase = false): \Generator
    {
        $rank = 0;
        foreach (new \SplFileObject($file) as $line) {
            $word = is_string($line) ? trim(explode(' ', trim($line))[0]) : '';
            if ($word === '') {
                continue;
            }
            if (++$rank > max(1, $limit)) {
                return;
            }
            yield $rank => $lowercase ? mb_strtolower($word) : $word;
        }
    }

    /**
     * Rango de cada palabra (en minúsculas); si una se repite, vale el primero.
     *
     * @return array<string,int>
     */
    public static function ranks(string $file, int $limit = self::DEFAULT_LIMIT): array
    {
        $ranks = [];
        foreach (self::words($file, $limit, true) as $rank => $word) {
            $ranks[$word] ??= $rank;
        }

        return $ranks;
    }
}
