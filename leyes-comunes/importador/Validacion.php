<?php
// La comprobación de la base ya importada.

trait Validacion
{
    public function validar(): bool
    {
        $c = $this->config;
        $this->log('✅ Validating data...');
        try {
            $pdo = $this->conectar();
            $pdo->exec("USE {$c['db']}");
            $cuenta = fn (string $sql) => (int) $pdo->query($sql)->fetch()['count'];

            $this->log("  ✓ {$c['unidad']}: " . $cuenta("SELECT COUNT(*) AS count FROM {$c['padre']}"));
            $this->log("  ✓ {$c['leyes']}: " . $cuenta("SELECT COUNT(*) AS count FROM {$c['ley']}"));

            $huerfanas = $cuenta(
                "SELECT COUNT(*) AS count FROM {$c['ley']} WHERE {$c['clavePadre']} NOT IN (SELECT {$c['clavePadre']} FROM {$c['padre']})"
            );
            if ($huerfanas > 0) {
                $this->warn("  ⚠ Orphaned laws found: $huerfanas");
            } else {
                $this->log('  ✓ No orphaned records');
            }

            $vacias = $cuenta(
                "SELECT COUNT(*) AS count FROM {$c['ley']} WHERE {$c['campoNoVacio']} IS NULL OR {$c['campoNoVacio']} = ''"
            );
            if ($vacias > 0) {
                $this->warn("  ⚠ Missing {$c['campoNoVacio']}: $vacias");
            }

            foreach ($pdo->query("SELECT region, COUNT(*) AS count FROM {$c['padre']} GROUP BY region ORDER BY region")->fetchAll() as $r) {
                $this->log("  ✓ {$r['region']}: {$r['count']} {$c['unidad']}");
            }

            if (isset($c['validacionExtra'])) {
                ($c['validacionExtra'])($pdo, fn (string $m) => $this->log($m));
            }

            $this->log('  ✓ Validation complete!');
            return true;
        } catch (Exception $e) {
            $this->error('Validation failed: ' . $e->getMessage());
        }
    }
}
