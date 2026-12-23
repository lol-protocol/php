<?php
declare(strict_types=1);

// La conexión a MySQL / MariaDB y el esquema.

trait Connection
{
    private function connect(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }
        try {
            $this->pdo = connectDatabase();
        } catch (PDOException $e) {
            $this->error('Database connection failed: ' . $e->getMessage());
        }
        return $this->pdo;
    }

    public function createSchema(): bool
    {
        $c = $this->config;
        if (!file_exists($c['schema'])) {
            $this->error("Schema file not found: {$c['schema']}");
        }
        $this->log('📋 Creating database schema...');
        try {
            $pdo = $this->connect();
            $pdo->exec("DROP DATABASE IF EXISTS {$c['db']}");
            $this->log('  ✓ Dropped existing database');
            foreach (preg_split('/;(?=\s*$)/m', file_get_contents($c['schema'])) as $statement) {
                $statement = trim($statement);
                if ($statement !== '') {
                    $pdo->exec($statement);
                }
            }
            $this->log('  ✓ Schema created successfully');
            return true;
        } catch (Exception $e) {
            $this->error('Schema creation failed: ' . $e->getMessage());
        }
    }
}
