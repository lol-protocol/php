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
        $host = getenv('DB_HOST') ?: 'localhost';
        $port = getenv('DB_PORT') ?: '3306';
        try {
            $this->pdo = new PDO(
                "mysql:host=$host;port=$port;charset=utf8mb4",
                getenv('DB_USER') ?: 'root',
                getenv('DB_PASSWORD') ?: '',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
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
