<?php
// La importación del CSV maestro: todo o nada, y repetible.

trait Importacion
{
    public function importar(): bool
    {
        $c = $this->config;
        if (!file_exists($c['csv'])) {
            $this->error("CSV file not found: {$c['csv']}");
        }
        $this->log('📥 Importing data from CSV...');
        $pdo = $this->conectar();
        try {
            $pdo->exec("USE {$c['db']}");

            // Todo o nada y repetible: las tablas quedan con exactamente el CSV, nunca a medias ni con las
            // mismas filas dos veces. Las tablas hijas se van con su ley (ON DELETE CASCADE).
            $pdo->beginTransaction();
            $this->vaciarTablas($pdo);
            [$archivo, $cabecera] = $this->abrirCsv();
            [$importadas, $padres, $leyesId] = $this->importarLeyes($pdo, $archivo, $cabecera);
            fclose($archivo);
            [$fuentes, $cambios, $traducciones] = $this->importarLaterales($pdo, $leyesId);
            $pdo->commit();

            $this->log("  ✓ Imported {$importadas} {$c['leyes']} from " . count($padres) . " {$c['unidad']}");
            $this->log("  ✓ Imported {$fuentes} field sources, {$cambios} recorded changes and {$traducciones} translations");
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->error('Import failed: ' . $e->getMessage());
        }
    }

    private function vaciarTablas(PDO $pdo): void
    {
        $c = $this->config;
        $pdo->exec('DELETE FROM law_changes');
        $pdo->exec('DELETE FROM value_translations');
        $pdo->exec("DELETE FROM {$c['ley']}");
        $pdo->exec("DELETE FROM {$c['padre']}");
    }

    /** El CSV abierto y su cabecera (sin el BOM), que tiene que traer las columnas obligatorias. */
    private function abrirCsv(): array
    {
        $c = $this->config;
        $archivo = fopen($c['csv'], 'r');
        if (!$archivo) {
            $this->error("Cannot open CSV file: {$c['csv']}");
        }
        $cabecera = fgetcsv($archivo);
        if ($cabecera === false) {
            $this->error("CSV file is empty: {$c['csv']}");
        }
        // Un BOM de UTF-8 acabaría en el nombre de la primera columna.
        $cabecera[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cabecera[0]);
        $faltan = array_diff($c['obligatorias'], $cabecera);
        if ($faltan) {
            $this->error('The CSV header lacks: ' . implode(', ', $faltan));
        }
        return [$archivo, $cabecera];
    }
}
