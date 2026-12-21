<?php

namespace PhoneDirectory\Parser;

/**
 * Tells whether a name or a note names a business ("Smith & Sons", "Hotel Reina", "Hnos. García") by the words
 * of ENTITY_TYPE_MARKERS, and which word it was.
 */
final class BusinessTypeDetector
{
    // Words that name a kind of business, or a family firm ("Smith & Sons", "Hermanos García", "Hnos."), and
    // that almost nobody has for a surname. A word many people carry as a surname (Baker, Miller, Bank...)
    // does not belong in these lists: it would take them out from under Privacy, which only covers persons.
    // BEGIN generated: palabras/empresas (de data/palabras.json: no se edita aquí, ver bin/generar-palabras.php)
    private const ENTITY_TYPE_MARKERS = [
        'es' => ['spa', 'srl', 'sl', 'sa', 'ltda', 'inc', 'comercial', 'empresa', 'negocio', 'tienda', 'restaurante', 'hotel', 'banco', 'farmacia', 'hospital', 'hnos', 'hermanos', 'hijos', 'sucesores', 'taller', 'ferretería', 'clínica', 'panadería', 'carnicería', 'librería', 'zapatería'],
        'en' => ['corp', 'inc', 'ltd', 'llc', 'company', 'store', 'shop', 'restaurant', 'hotel', 'bank', 'pharmacy', 'hospital', 'sons', 'bros', 'associates', 'enterprises', 'industries', 'services', 'plumbing', 'garage', 'bakery', 'hardware', 'clinic', 'pub', 'motel'],
        'fr' => ['sarl', 'sas', 'eirl', 'eurl', 'magasin', 'restaurant', 'hôtel', 'banque', 'pharmacie', 'hôpital', 'frères', 'boulangerie', 'boucherie', 'garage', 'clinique', 'quincaillerie', 'cabinet'],
        'pt' => ['ltda', 'lda', 'eireli', 'empresa', 'comercial', 'loja', 'padaria', 'restaurante', 'hotel', 'banco', 'farmácia', 'hospital', 'irmãos', 'filhos', 'oficina', 'clínica', 'mercearia', 'ferragens', 'sapataria'],
        'de' => ['gmbh', 'ag', 'kg', 'ohg', 'apotheke', 'bäckerei', 'gasthaus', 'restaurant', 'hotel', 'bank', 'krankenhaus', 'gebrüder', 'söhne', 'werkstatt', 'metzgerei', 'tischlerei', 'klinik'],
        'it' => ['srl', 'spa', 'snc', 'sas', 'negozio', 'panificio', 'trattoria', 'ristorante', 'albergo', 'hotel', 'banca', 'farmacia', 'ospedale', 'fratelli', 'figli', 'officina', 'macelleria', 'ferramenta', 'pasticceria', 'pizzeria', 'clinica'],
    ];
    // END generated: palabras/empresas

    /** @var array<string, string|null> */
    private array $patternCache = [];

    public function extract(string $line, string $language): ?string
    {
        $markers = self::ENTITY_TYPE_MARKERS[$language] ?? [];
        if (empty($markers)) {
            return null;
        }

        // "S.L." and "G.m.b.H." are written with their dots: read them as "SL" and "GmbH", the words of the lists.
        $line = preg_replace('/\b(\p{L})\.(?=\p{L}\b)/u', '$1', $line) ?? $line;

        $pattern = $this->pattern($language);
        if ($pattern !== null && preg_match($pattern, $line, $matches)) {
            return mb_strtolower($matches[1], 'UTF-8');
        }

        return null;
    }

    /**
     * The business word in a name, unless the name is a surname followed by a given name: "BANK, Henry" is a
     * person whose surname happens to be a business word (Bank, Store, Hospital, Albergo...), and treating them
     * as a business would also take them out from under Privacy, which only covers persons. Only the exact
     * shape "<one word>, <given name>" is spared, with no business word in the given-name part: "BANK OF
     * AMERICA, N.A." and "HOTEL REINA, S.A." stay businesses.
     */
    public function ofName(string $name, string $language): ?string
    {
        $type = $this->extract($name, $language);
        if ($type === null) {
            return null;
        }

        $parts = array_map('trim', explode(',', $name));
        $isSurnameAndGivenName = count($parts) === 2
            && mb_strtolower($parts[0], 'UTF-8') === $type
            && preg_match('/^\p{L}[\p{L}\'. -]*$/u', $parts[1]) === 1
            && $this->extract($parts[1], $language) === null;

        return $isSurnameAndGivenName ? null : $type;
    }

    private function pattern(string $language): ?string
    {
        if (!isset($this->patternCache[$language])) {
            $markers = self::ENTITY_TYPE_MARKERS[$language] ?? [];

            if (empty($markers)) {
                $this->patternCache[$language] = null;
            } else {
                $pattern = '\\b(' . implode('|', array_map(fn($m) => preg_quote($m, '/'), $markers)) . ')\\b';
                $this->patternCache[$language] = '/' . $pattern . '/iu';
            }
        }

        return $this->patternCache[$language];
    }
}
