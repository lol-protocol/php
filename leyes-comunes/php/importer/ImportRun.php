<?php
declare(strict_types=1);

// La importación del CSV maestro: todo o nada, y repetible.

trait ImportRun
{
    public function import(): bool
    {
        $c = $this->config;
        if (!file_exists($c['csv'])) {
            $this->error("CSV file not found: {$c['csv']}");
        }
        $this->log('📥 Importing data from CSV...');
        $pdo = $this->connect();
        try {
            $pdo->exec("USE {$c['db']}");

            // Todo o nada y repetible: las tablas quedan con exactamente el CSV, nunca a medias ni con las
            // mismas filas dos veces. Las tablas hijas se van con su ley (ON DELETE CASCADE).
            $pdo->beginTransaction();
            $this->clearTables($pdo);
            [$file, $header] = $this->openCsv();
            [$imported, $parents, $lawIds] = $this->importLaws($pdo, $file, $header);
            fclose($file);
            [$sources, $changes, $translations] = $this->importSideTables($pdo, $lawIds);
            $pdo->commit();

            $this->log("  ✓ Imported {$imported} {$c['laws']} from " . count($parents) . " {$c['unit']}");
            $this->log("  ✓ Imported {$sources} field sources, {$changes} recorded changes and {$translations} translations");
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->error('Import failed: ' . $e->getMessage());
        }
    }

    private function clearTables(PDO $pdo): void
    {
        $c = $this->config;
        $pdo->exec('DELETE FROM law_changes');
        $pdo->exec('DELETE FROM value_translations');
        $pdo->exec("DELETE FROM {$c['law']}");
        $pdo->exec("DELETE FROM {$c['parent']}");
    }

    /** El CSV abierto y su cabecera (sin el BOM), que tiene que traer las columnas obligatorias. */
    private function openCsv(): array
    {
        $c = $this->config;
        $file = fopen($c['csv'], 'r');
        if (!$file) {
            $this->error("Cannot open CSV file: {$c['csv']}");
        }
        $header = fgetcsv($file, null, ',', '"', ''); // como csv.php: la barra invertida no escapa nada
        if ($header === false) {
            $this->error("CSV file is empty: {$c['csv']}");
        }
        // Un BOM de UTF-8 acabaría en el nombre de la primera columna.
        $header[0] = stripUtf8Bom($header[0]);
        $missing = array_diff($c['required'], $header);
        if ($missing) {
            $this->error('The CSV header lacks: ' . implode(', ', $missing));
        }
        return [$file, $header];
    }
}
