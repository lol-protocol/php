<?php
// Los archivos junto al CSV maestro: fuentes por campo, historial y traducciones.

trait Laterales
{
    /** Filas de un CSV que está junto al maestro, con la cabecera como claves; si falta el archivo, ninguna. */
    private function leerLateral(string $archivo): array
    {
        $ruta = dirname($this->config['csv']) . '/' . $archivo;
        if (!file_exists($ruta)) {
            return [];
        }
        $f = fopen($ruta, 'r');
        $cabecera = fgetcsv($f);
        $cabecera[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cabecera[0]);
        $filas = [];
        while (($fila = fgetcsv($f)) !== false) {
            if ($fila !== [null]) {
                $filas[] = array_combine($cabecera, $fila);
            }
        }
        fclose($f);
        return $filas;
    }

    /**
     * field_sources.csv (con source_urls.csv), changes.csv y value_translations.csv, dentro de la transacción de la importación: de
     * dónde sale cada valor, qué cambió y cuándo, y las traducciones. Un law_name vacío es la única ley del
     * país. Devuelve cuántas filas entraron de cada uno.
     */
    private function importarLaterales(PDO $pdo, array $leyesId): array
    {
        $leyDe = function (array $fila, string $archivo) use ($leyesId): int {
            $leyes = $leyesId[$fila['country_code']] ?? [];
            if ($fila['law_name'] === '' && count($leyes) === 1) {
                return (int) reset($leyes);
            }
            if (!isset($leyes[$fila['law_name']])) {
                throw new Exception("$archivo: no law {$fila['country_code']} \"{$fila['law_name']}\" in the master CSV");
            }
            return $leyes[$fila['law_name']];
        };

        // field_sources.csv apunta a su URL con source_id; source_urls.csv guarda cada URL una vez.
        $urls = [];
        foreach ($this->leerLateral('source_urls.csv') as $u) {
            $urls[$u['source_id']] = $u['url'];
        }
        $insertar = $pdo->prepare('INSERT INTO field_sources (law_id, field, url, confidence, checked) VALUES (?, ?, ?, ?, ?)');
        $fuentes = $this->leerLateral('field_sources.csv');
        foreach ($fuentes as $f) {
            if (!isset($urls[$f['source_id']])) {
                throw new Exception("field_sources.csv: source_id {$f['source_id']} is not in source_urls.csv");
            }
            $insertar->execute([$leyDe($f, 'field_sources.csv'), $f['field'], $urls[$f['source_id']], $f['confidence'], $f['checked'] !== '' ? self::parseFecha($f['checked']) : null]);
        }

        $insertar = $pdo->prepare('INSERT INTO law_changes (changed_on, jurisdiction_code, law_name, field, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?)');
        $cambios = $this->leerLateral('changes.csv');
        foreach ($cambios as $f) {
            $insertar->execute([self::parseFecha($f['date']), $f['country_code'], $f['law_name'], $f['field'], $f['old_value'], $f['new_value']]);
        }

        $insertar = $pdo->prepare('INSERT INTO value_translations (lang, source_text, translated_text) VALUES (?, ?, ?)');
        $traducciones = $this->leerLateral('value_translations.csv');
        foreach ($traducciones as $f) {
            $insertar->execute([$f['lang'], $f['source'], $f['text']]);
        }

        return [count($fuentes), count($cambios), count($traducciones)];
    }
}
