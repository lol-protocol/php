<?php
declare(strict_types=1);

// La comprobación de la base ya importada.

trait Validation
{
    public function validate(): bool
    {
        $c = $this->config;
        $this->log('✅ Validating data...');
        try {
            $pdo = $this->connect();
            $pdo->exec("USE {$c['db']}");
            $count = fn (string $sql) => (int) $pdo->query($sql)->fetch()['count'];

            $this->log("  ✓ {$c['unit']}: " . $count("SELECT COUNT(*) AS count FROM {$c['parent']}"));
            $this->log("  ✓ {$c['laws']}: " . $count("SELECT COUNT(*) AS count FROM {$c['law']}"));

            $orphans = $count(
                "SELECT COUNT(*) AS count FROM {$c['law']} WHERE {$c['parentKey']} NOT IN (SELECT {$c['parentKey']} FROM {$c['parent']})"
            );
            if ($orphans > 0) {
                $this->warn("  ⚠ Orphaned laws found: $orphans");
            } else {
                $this->log('  ✓ No orphaned records');
            }

            $empty = $count(
                "SELECT COUNT(*) AS count FROM {$c['law']} WHERE {$c['nonEmptyField']} IS NULL OR {$c['nonEmptyField']} = ''"
            );
            if ($empty > 0) {
                $this->warn("  ⚠ Missing {$c['nonEmptyField']}: $empty");
            }

            foreach ($pdo->query("SELECT region, COUNT(*) AS count FROM {$c['parent']} GROUP BY region ORDER BY region")->fetchAll() as $r) {
                $this->log("  ✓ {$r['region']}: {$r['count']} {$c['unit']}");
            }

            if (isset($c['extraValidation'])) {
                ($c['extraValidation'])($pdo, fn (string $m) => $this->log($m));
            }

            $this->log('  ✓ Validation complete!');
            return true;
        } catch (Exception $e) {
            $this->error('Validation failed: ' . $e->getMessage());
        }
    }
}
