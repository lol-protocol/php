<?php

namespace DefamatoryContentReview\Chat;

use DefamatoryContentReview\Chat\Inflection\TopicInflector;
use DefamatoryContentReview\Dictionary\{WordList, WordListScanner};

/**
 * Lista de temas de chat de un idioma (config/chat-topics/<código>.php):
 * palabras con sus formas regulares, y frases con forma. Colaborador
 * interno de ChatLineReviewer.
 *
 * Las palabras de la categoría `ambiguous` («coger», «bomba», «concha», que
 * también es un nombre) sólo cuentan si la misma línea trae, del mismo
 * riskType, algo que no sea ambiguo ni de severidad `low`. Sin eso, «vamos a
 * coger el bus» sería contenido sexual.
 *
 * @phpstan-import-type ChatPattern from ChatPatternMatcher
 * @phpstan-import-type RawMatch from \DefamatoryContentReview\Dictionary\WordListScanner
 * @phpstan-import-type WordEntry from \DefamatoryContentReview\Dictionary\WordListIndex
 * @phpstan-import-type TopicEntry from TopicInflector
 * @phpstan-type TopicsConfig array{meta?: array{code?: string, kind?: string, collapseRepeats?: bool|string}, words?: array<string, array<int, TopicEntry>>, legit?: list<string>, everyday?: list<string>, targeted?: array{types?: list<string>, before?: list<string>, after?: list<string>}, patterns?: list<ChatPattern>}
 */
final class ChatTopics
{
    private const AMBIGUOUS = 'ambiguous';

    private WordList $words;
    /** @var array<int,ChatPattern> */
    private array $patterns;
    /** @var array<string,true> */
    private array $legit = [];
    /** @var array<string,true> */
    private array $everyday = [];
    /** true: también las dobles («puuta»); 'elongated': sólo rachas de 3 o más («puuuta»); false: nada */
    private bool|string $collapseRepeats;
    private string $language;
    /** @var array{types?:list<string>, before?:list<string>, after?:list<string>} */
    private array $targeting;

    /** @param TopicsConfig $config ['meta' => …, 'words' => categoría => entradas, 'patterns' => …] */
    public function __construct(array $config, string $language)
    {
        $this->language = $language;
        $words = TopicInflector::expand($config['words'] ?? [], $language);
        $this->words = new WordList(['meta' => $config['meta'] ?? [], 'words' => $words], $language);
        $this->collapseRepeats = $config['meta']['collapseRepeats'] ?? 'elongated';
        foreach ($config['legit'] ?? [] as $word) {
            $this->legit[RepeatedLetters::key($word)] = true;
        }
        foreach ($config['everyday'] ?? [] as $word) {
            $this->everyday[mb_strtolower($word)] = true;
        }
        $this->targeting = $config['targeted'] ?? [];
        // Un patrón con `'enabled' => false` está escrito pero a la espera de revisión nativa: se lista en la planilla
        // (bin/review-sheets.php) y no se aplica; se activa quitándole esa clave.
        $patterns = array_values(array_filter($config['patterns'] ?? [], static fn(array $pattern): bool => ($pattern['enabled'] ?? true) !== false));
        $this->patterns = $this->collapseRepeats
            ? array_map(fn(array $pattern): array => ['pattern' => RepeatedLetters::tolerant($pattern['pattern'])] + $pattern, $patterns)
            : $patterns;
    }

    public static function fromFile(string $path, string $language): ?self
    {
        if (!is_file($path)) {
            return null;
        }
        /** @var TopicsConfig $config el archivo es parte de la librería: config/chat-topics/<código>.php */
        $config = require $path;

        return new self($config, $language);
    }

    /**
     * Los términos de `$list` en la línea, también los escritos con 3 o más
     * letras iguales seguidas («puuuta», «cazzzo»): eso no lo escribe nadie sin
     * querer, en ningún idioma. Donde el idioma lo pide (meta `collapseRepeats`
     * => true) también los de letras dobles («puuta»), con `repeat => doubled`;
     * con false, ninguno. Ver RepeatedLetters. Las palabras de `everyday`
     * («moc», «sık») no se buscan: ver EverydayWords.
     *
     * @return array<int,RawMatch>
     */
    public function scan(WordList $list, string $text): array
    {
        $text = EverydayWords::mask($text, $this->everyday);
        return WordListScanner::scan($text, SearchStrategy::of($list, $this->language, $this->collapseRepeats, $this->legit));
    }

    /** @return array{types?:list<string>, before?:list<string>, after?:list<string>} ver TargetContext */
    public function targeting(): array { return $this->targeting; }

    /** @return WordEntry|null la entrada de la lista de temas para esa palabra exacta */
    public function word(string $word): ?array { return $this->words->search($word); }
    /** @return array<int,ChatPattern> las frases con forma («te voy a matar»), ver ChatPatternMatcher */
    public function patterns(): array { return $this->patterns; }

    /**
     * @param string $text una lectura de la línea (ver SpacedLetters::variants())
     * @return array<int,RawMatch>
     */
    public function find(string $text): array
    {
        $matches = array_merge($this->scan($this->words, $text), ChatPatternMatcher::find($text, $this->patterns));
        $firm = [];
        foreach ($matches as $match) {
            if ($match['category'] !== self::AMBIGUOUS && $match['severity'] !== 'low') {
                $firm[$match['riskType']] = true;
            }
        }

        return array_values(array_filter(
            $matches,
            fn(array $match): bool => $match['category'] !== self::AMBIGUOUS || isset($firm[$match['riskType']])
        ));
    }
}
