<?php

namespace PhoneDirectory\Parser;

/**
 * Keeps the word lists of the three parsers (PHP, Python, Java) equal by writing them all from one file,
 * data/palabras.json: the street words, the German street suffixes, the abbreviations that open a name, the words
 * that detect a language and the words that name a business.
 *
 * Each parser has regions between marker lines,
 *
 *     BEGIN generated: palabras/<region> ...
 *     END generated: palabras/<region>
 *
 * and everything between them is written here. Nothing else in those files is touched. bin/generar-palabras.php
 * writes them; with --comprobar (and in WordListSyncTest, which CI runs) it only says which are out of date, as
 * `Listado-colores/` and `Listado-paises/` do with their generated files.
 *
 * @phpstan-type Lists array{
 *     idiomas: list<string>,
 *     numero_al_final: list<string>,
 *     calle: array<string, list<string>>,
 *     sufijos_de_calle: array<string, list<string>>,
 *     abreviaturas_de_nombre: array<string, list<string>>,
 *     deteccion: array<string, list<string>>,
 *     empresa: array<string, list<string>>
 * }
 */
final class WordListSync
{
    /** File => the regions it has, as [region => [renderer class, method]]. Paths are relative to the project folder. */
    private const TARGETS = [
        'src/PhoneDirectory/Parser/StreetRules.php' => ['calles' => [PhpWordLists::class, 'streets']],
        'src/PhoneDirectory/Parser/LanguageDetector.php' => ['deteccion' => [PhpWordLists::class, 'detection']],
        'src/PhoneDirectory/Parser/BusinessTypeDetector.php' => ['empresas' => [PhpWordLists::class, 'entities']],
        'ports/python/phone_directory_parser/street_rules.py' => ['calles' => [PythonWordLists::class, 'streets']],
        'ports/python/phone_directory_parser/parser.py' => ['deteccion' => [PythonWordLists::class, 'detection'], 'empresas' => [PythonWordLists::class, 'entities']],
        'ports/java/StreetRules.java' => ['calles' => [JavaWordLists::class, 'streets']],
        'ports/java/MultiLanguagePhoneDirectoryParser.java' => ['deteccion' => [JavaWordLists::class, 'detection'], 'empresas' => [JavaWordLists::class, 'entities']],
    ];

    /** @var Lists */
    private array $lists;

    /** @param string $root The project folder (the one with data/ and src/) */
    public function __construct(private readonly string $root)
    {
        $this->lists = self::load($root . '/data/palabras.json');
    }

    /**
     * Rewrites the generated regions that are out of date.
     *
     * @return list<string> The files that were (or, with $write false, would be) changed
     */
    public function sync(bool $write): array
    {
        $changed = [];
        foreach (self::TARGETS as $file => $regions) {
            $path = $this->root . '/' . $file;
            $text = file_get_contents($path);
            if ($text === false) {
                throw new \RuntimeException("Cannot read {$path}");
            }

            $updated = $text;
            foreach ($regions as $region => $renderer) {
                $updated = self::replaceRegion($updated, $region, $renderer($this->lists), $file);
            }

            if ($updated !== $text) {
                $changed[] = $file;
                if ($write) {
                    file_put_contents($path, $updated);
                }
            }
        }

        return $changed;
    }

    /** @return Lists */
    private static function load(string $path): array
    {
        $json = file_get_contents($path);
        if ($json === false) {
            throw new \RuntimeException("Cannot read {$path}");
        }

        /** @var Lists $data */
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return $data;
    }

    private static function replaceRegion(string $text, string $region, string $body, string $file): string
    {
        $pattern = '/^([ \t]*(?:\/\/|#) BEGIN generated: palabras\/' . preg_quote($region, '/') . '\b[^\n]*\n)(.*?)(^[ \t]*(?:\/\/|#) END generated: palabras\/' . preg_quote($region, '/') . '\n)/ms';
        $count = 0;
        $result = preg_replace_callback($pattern, fn(array $m) => $m[1] . $body . $m[3], $text, 1, $count);
        if ($result === null || $count !== 1) {
            throw new \RuntimeException("{$file} has no region 'palabras/{$region}' between its BEGIN and END markers");
        }

        return $result;
    }
}
