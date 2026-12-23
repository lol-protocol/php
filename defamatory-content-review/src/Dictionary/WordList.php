<?php

namespace DefamatoryContentReview\Dictionary;

use DefamatoryContentReview\Chat\Inflection\TopicInflector;
use DefamatoryContentReview\Normalization\{AccentFolding, EvasionCleaner, Leetspeak, ScriptFolding};

/** Diccionario de un idioma: carga, normalización, búsqueda literal y fonética. Delega en WordListIndex/WordListPhonetics sin cambiar la API.
 * @phpstan-import-type WordEntry from WordListIndex
 * @phpstan-import-type RawMatch from WordListScanner
 *
 * @phpstan-import-type TopicEntry from \DefamatoryContentReview\Chat\Inflection\TopicInflector
 * @phpstan-type WordListMeta array{code?: string, coverage?: string, requiresTokenizer?: bool}
 * @phpstan-type WordListWords array<string, array<int, string|TopicEntry>>
 * @phpstan-type WordListConfig array{meta?: WordListMeta, words?: WordListWords}|WordListWords
 */
class WordList
{
    private WordListIndex $index;
    private WordListPhonetics $phonetics;
    /** @var WordListMeta */
    private array $meta = [];
    private string $language;

    /** @param WordListConfig $config $config: ['meta'=>[...], 'words'=>[...]] (o el formato plano heredado: categoría => términos). meta.code manda sobre $language. */
    public function __construct(array $config, string $language = 'spa')
    {
        /** @var WordListMeta $meta */
        $meta = $config['meta'] ?? [];
        /** @var WordListWords $words el formato plano heredado ya es categoría => términos */
        $words = $config['words'] ?? $config;
        $this->meta = $meta;
        $this->language = $meta['code'] ?? $language;
        $this->index = new WordListIndex();
        $this->phonetics = new WordListPhonetics($this->language);
        $this->loadWords($words);
    }
    public static function fromLanguageFile(string $path, string $language = 'spa'): self { return new self(require $path, $language); }

    /** @param WordListWords $categories Las entradas con `forms` se expanden (ver TopicInflector); lo generado sin `by` llega como mucho a medium. */
    private function loadWords(array $categories): void
    {
        $entries = array_map(fn(array $terms): array => array_map(fn($t): array => is_array($t) ? $t : ['word' => $t], $terms), array_filter($categories, 'is_array'));
        foreach (TopicInflector::expand($entries, $this->language, true) as $category => $terms) {
            foreach ($terms as $term) {
                $this->addWord($term, (string) $category);
            }
        }
    }

    /** @param TopicEntry $data nameCollision: también apellido o nombre legítimo; se registra, pero no basta para rechazar solo. `generated`: una forma de TopicInflector, que no pisa una entrada que ya tenga esa clave (con la clave plegada, «prasě» y «prase» son la misma). */
    private function addWord(array $data, string $category): void
    {
        $term = $data['word'];
        if ($term === '') {
            return;
        }
        $entry = [
            'generated' => (bool) ($data['generated'] ?? false),
            'original' => $term,
            'category' => $category,
            'riskType' => $data['riskType'] ?? 'ordinario',
            'severity' => $data['severity'] ?? 'medium',
            'nameCollision' => $data['nameCollision'] ?? false, 'ambiguous' => $data['ambiguous'] ?? false,
            'targeted' => $data['targeted'] ?? null, 'whenTargeted' => $data['whenTargeted'] ?? null, // ver TargetContext
        ];
        $this->index->set($this->normalize($term), $entry, (bool) ($data['generated'] ?? false));
    }

    /** Minúsculas + diacríticos + leet + separadores intercalados + variantes de script ("ΜΑΛΑΚΑΣ", "козел", "مـدمـن"), para que todas lleguen a la misma clave. Conserva espacios internos (entradas multipalabra). */
    public function normalize(string $word): string
    {
        $word = mb_strtolower(trim(EvasionCleaner::clean($word, $this->language)), 'UTF-8');
        $word = preg_replace('/\s+/u', ' ', $word) ?? $word;
        return ScriptFolding::fold(AccentFolding::fold(Leetspeak::unleet(WordListScanner::stripInsideWord($word)), $this->language));
    }
    /** @return WordEntry|null */
    public function search(string $word): ?array { return $this->index->get($this->normalize($word)); }
    /** @return array<int,RawMatch> Todos los términos presentes en un texto: ventanas de 1-3 palabras y la palabra sin separadores intercalados. Ver WordListScanner. */
    public function findInText(string $text): array { return WordListScanner::scan($text, fn(string $phrase) => $this->search($phrase)); }
    /** @return array<string,WordEntry> */
    public function getByRiskType(string $riskType): array { return $this->index->byRiskType($riskType); }
    /** @deprecated desde 2026-11: nada de la librería ni del monorepo lo llama; se conserva como API pública (usa getByRiskType()). */
    /** @return array<string,WordEntry> */
    public function getByCategory(string $category): array { return $this->index->byCategory($category); }
    /** @deprecated desde 2026-11: nada de la librería ni del monorepo lo llama; se conserva como API pública. */
    /** @return array<string,WordEntry> */
    public function getBySeverity(string $severity): array { return $this->index->bySeverity($severity); }
    /** @return array<string,WordEntry> */
    public function getNameCollisions(): array { return $this->index->nameCollisions(); }
    /** @return array<string,WordEntry> */
    public function getAllWords(): array { return $this->index->all(); }
    public function getWordCount(): int { return $this->index->count(); }
    /** @return array<string,mixed> */
    public function getStatistics(): array { return $this->index->statistics($this->language, $this->getCoverage()); }
    public function getLanguage(): string { return $this->language; }
    /** @deprecated desde 2026-11: nada de la librería ni del monorepo lo llama; se conserva como API pública (usa getCoverage()). */
    /** @return WordListMeta */
    public function getMeta(): array { return $this->meta; }
    public function getCoverage(): string { return $this->meta['coverage'] ?? 'basic'; }
    /** @deprecated desde 2026-11: nada de la librería ni del monorepo lo llama; el dato sigue en `meta.requiresTokenizer` de cada diccionario. */
    /** Idiomas sin separación por espacios que necesitan segmentador externo. */
    public function requiresTokenizer(): bool { return (bool) ($this->meta['requiresTokenizer'] ?? false); }
    /** Si este idioma tiene reglas de plegado fonético (ver PhoneticFolderRegistry). */
    public function supportsPhoneticFolding(): bool { return $this->phonetics->supports(); }
    /** Pliega un texto con las reglas fonéticas; sin cambios si el idioma no tiene reglas registradas. */
    public function fold(string $text): string { return $this->phonetics->fold($text); }
    /** @return WordEntry|null Coincidencia fonética exacta de un término completo. Null si el idioma no tiene reglas de plegado. */
    public function searchPhoneticExact(string $word): ?array { return $this->phonetics->searchExact($word, $this->index->all()); }
    /** Si este idioma tiene detección de fusión nombre+apellido (ver FusionSupport). */
    public function supportsFusion(): bool { return $this->phonetics->supportsFusion(); }
    /** Forma sobre la que se busca la fusión: fonética o literal según FusionSupport. */
    public function fusionFold(string $text): string { return $this->phonetics->fusionFold($text); }
    /** @return array<int,array{phonetic:string,data:WordEntry}> Candidatos para fusiones nombre+apellido. Vacío si el idioma no tiene detección de fusión. */
    public function getFusionCandidates(int $minLength = 4): array { return $this->phonetics->fusionCandidates($this->index->all(), $minLength); }
}
