<?php
// Los archivos junto al CSV maestro: fuentes por campo, historial y traducciones.

trait SideTables
{
    /** Filas de un CSV que está junto al maestro, con la cabecera como claves; si falta el archivo, ninguna. */
    private function readSideFile(string $file): array
    {
        $path = dirname($this->config['csv']) . '/' . $file;
        if (!file_exists($path)) {
            return [];
        }
        $f = fopen($path, 'r');
        $header = fgetcsv($f);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $rows = [];
        while (($row = fgetcsv($f)) !== false) {
            if ($row !== [null]) {
                $rows[] = array_combine($header, $row);
            }
        }
        fclose($f);
        return $rows;
    }

    /**
     * field_sources.csv (con source_urls.csv), changes.csv y value_translations.csv, dentro de la transacción de la importación: de
     * dónde sale cada valor, qué cambió y cuándo, y las traducciones. Un law_name vacío es la única ley del
     * país. Devuelve cuántas filas entraron de cada uno.
     */
    private function importSideTables(PDO $pdo, array $lawIds): array
    {
        $lawOf = function (array $row, string $file) use ($lawIds): int {
            $laws = $lawIds[$row['country_code']] ?? [];
            if ($row['law_name'] === '' && count($laws) === 1) {
                return (int) reset($laws);
            }
            if (!isset($laws[$row['law_name']])) {
                throw new Exception("$file: no law {$row['country_code']} \"{$row['law_name']}\" in the master CSV");
            }
            return $laws[$row['law_name']];
        };

        // field_sources.csv apunta a su URL con source_id; source_urls.csv guarda cada URL una vez.
        $urls = [];
        foreach ($this->readSideFile('source_urls.csv') as $u) {
            $urls[$u['source_id']] = $u['url'];
        }
        $insert = $pdo->prepare('INSERT INTO field_sources (law_id, field, url, confidence, checked) VALUES (?, ?, ?, ?, ?)');
        $sources = $this->readSideFile('field_sources.csv');
        foreach ($sources as $f) {
            if (!isset($urls[$f['source_id']])) {
                throw new Exception("field_sources.csv: source_id {$f['source_id']} is not in source_urls.csv");
            }
            $insert->execute([$lawOf($f, 'field_sources.csv'), $f['field'], $urls[$f['source_id']], $f['confidence'], $f['checked'] !== '' ? self::parseDate($f['checked']) : null]);
        }

        $insert = $pdo->prepare('INSERT INTO law_changes (changed_on, jurisdiction_code, law_name, field, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?)');
        $changes = $this->readSideFile('changes.csv');
        foreach ($changes as $f) {
            $insert->execute([self::parseDate($f['date']), $f['country_code'], $f['law_name'], $f['field'], $f['old_value'], $f['new_value']]);
        }

        $insert = $pdo->prepare('INSERT INTO value_translations (lang, source_text, translated_text) VALUES (?, ?, ?)');
        $translations = $this->readSideFile('value_translations.csv');
        foreach ($translations as $f) {
            $insert->execute([$f['lang'], $f['source'], $f['text']]);
        }

        return [count($sources), count($changes), count($translations)];
    }
}
