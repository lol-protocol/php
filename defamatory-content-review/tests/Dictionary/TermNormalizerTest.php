<?php

namespace Tests\Dictionary;

use DefamatoryContentReview\Chat\Inflection\TopicInflector;
use DefamatoryContentReview\Dictionary\TermNormalizer;
use PHPUnit\Framework\TestCase;
use Tests\Support\Paths;

/** Normalizar una lista de una vez (`all`) da lo mismo que palabra por palabra (`one`). */
class TermNormalizerTest extends TestCase
{
    public function testAListGivesTheSameKeysAsOneByOneInEveryDictionary(): void
    {
        $checked = 0;
        foreach (glob(Paths::config() . '/languages/*.php') ?: [] as $file) {
            $code = basename($file, '.php');
            foreach (TopicInflector::expand((require $file)['words'], $code, true) as $entries) {
                $words = array_column($entries, 'word');
                $keys = TermNormalizer::all($words, $code);
                foreach ($words as $i => $word) {
                    $this->assertSame(TermNormalizer::one($word, $code), $keys[$i], "$word ($code)");
                    $checked++;
                }
            }
        }
        $this->assertGreaterThan(5000, $checked);
    }

    public function testOddWordsKeepTheirPlaceInTheList(): void
    {
        $words = ['Ñandú', "pu\nta", '', ' idiota ', 'pu<b></b>ta', 'half-breed', "ｐｕｔａ", '1d10ta', 'hijo  de puta', "cul\n"];
        $keys = TermNormalizer::all($words, 'spa');
        foreach ($words as $i => $word) {
            $this->assertSame(TermNormalizer::one($word, 'spa'), $keys[$i], $word);
        }
        $this->assertSame(['nandu', 'pu ta', '', 'idiota', 'puta', 'halfbreed', 'puta', 'idiota', 'hijo de puta', 'cul'], array_map(fn(int $i): string => $keys[$i], array_keys($words)));
        $this->assertSame([], TermNormalizer::all([], 'spa'));
    }
}
