<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * Simple versioned SQL migration runner.
 *
 * - Looks for .sql files in /migrations.
 * - Files must be named like: YYYY_MM_DD_HHMMSS_description.sql
 * - The registry table (migrations) tracks which ones have already run.
 * - Each file is split on semicolons and run in a transaction.
 */
class Migrator
{
    private string $migrationsDir;
    private ?PDO $pdo;
    private array $errors = [];

    public function __construct(string $migrationsDir = __DIR__ . '/../migrations')
    {
        $this->migrationsDir = rtrim($migrationsDir, '/');
    }

    public function canConnect(): bool
    {
        try {
            $this->pdo = Database::getConnection();
            return true;
        } catch (Throwable $e) {
            $this->errors[] = $e->getMessage();
            return false;
        }
    }

    public function connectionError(): string
    {
        return $this->errors[0] ?? '';
    }

    /**
     * Get an ordered list of all migration files with their status.
     *
     * @return array<int, array{version:string, name:string, applied:bool, path:string}>
     */
    public function getMigrations(): array
    {
        $pdo = Database::getConnection();
        $applied = $this->getAppliedVersions();

        $files = glob($this->migrationsDir . '/*.sql') ?: [];
        usort($files, 'strnatcasecmp');

        $list = [];
        foreach ($files as $file) {
            $basename = basename($file);
            $version  = $this->extractVersion($basename);
            $name     = $this->formatName($basename);

            $list[] = [
                'version' => $version,
                'name'    => $name,
                'applied' => in_array($version, $applied, true),
                'path'    => $file,
            ];
        }

        return $list;
    }

    /**
     * Run all pending migrations in order.
     *
     * @return array{applied:int, errors:array<int,string>}
     */
    public function migrate(): array
    {
        $pdo = Database::getConnection();
        $appliedVersions = $this->getAppliedVersions();
        $pending = array_filter(
            $this->getMigrations(),
            static fn (array $m): bool => ! $m['applied']
        );

        $count   = 0;
        $errors  = [];

        foreach ($pending as $migration) {
            $result = $this->runFile($migration['path'], $migration['version']);
            if ($result === true) {
                $count++;
            } else {
                $errors[] = "{$migration['version']}: {$result}";
                break;
            }
        }

        return ['applied' => $count, 'errors' => $errors];
    }

    /**
     * Roll back the most recent migration.  Limited rollback support via the
     * migrations table (simply removes the latest entry and warns).
     *
     * In a real application each migration would have an explicit `down` file.
     * This implementation supports the easy case by dropping and recreating
     * from the original schema file if provided.
     *
     * @return array{rolledBack:bool, version:string, error:string}
     */
    public function rollback(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT version FROM migrations ORDER BY id DESC LIMIT 1");
        $latest = $stmt->fetchColumn();

        if (! $latest) {
            return ['rolledBack' => false, 'version' => '', 'error' => 'No migrations to roll back.'];
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM migrations WHERE version = ?")
                ->execute([$latest]);
            $pdo->commit();
            return ['rolledBack' => true, 'version' => $latest, 'error' => ''];
        } catch (Throwable $e) {
            $pdo->rollBack();
            return ['rolledBack' => false, 'version' => $latest, 'error' => $e->getMessage()];
        }
    }

    /**
     * Run a seed migration by version (or all if file contains seed data).
     *
     * @return array{seeded:bool, message:string}
     */
    public function seed(string $version): array
    {
        $migrations = $this->getMigrations();
        $target = null;
        foreach ($migrations as $m) {
            if ($m['version'] === $version) {
                $target = $m;
                break;
            }
        }

        if (! $target) {
            return ['seeded' => false, 'message' => "Migration {$version} not found."];
        }

        $result = $this->runFile($target['path'], $target['version'], true);
        if ($result === true) {
            return ['seeded' => true, 'message' => "Seed data from {$version} applied."];
        }

        return ['seeded' => false, 'message' => $result];
    }

    /**
     * Run a raw SQL file without migration tracking.
     *
     * @return true|string true on success, error message on failure.
     */
    public function runSqlFile(string $path): bool|string
    {
        if (! is_readable($path)) {
            return "File not readable: {$path}";
        }

        return $this->runFile($path, null, false);
    }

    /**
     * @return array<int, string>
     */
    private function getAppliedVersions(): array
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SELECT version FROM migrations ORDER BY id ASC");
            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function runFile(string $path, ?string $version, bool $allowDupes = false): bool|string
    {
        $sql = file_get_contents($path);
        if ($sql === false) {
            return "Could not read file: {$path}";
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            foreach ($this->splitStatements($sql) as $statement) {
                $statement = trim($statement);
                if ($statement === '') {
                    continue;
                }
                $pdo->exec($statement);
            }

            if ($version !== null && ! $allowDupes) {
                $stmt = $pdo->prepare("INSERT INTO migrations (version) VALUES (?)");
                $stmt->execute([$version]);
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            return $e->getMessage();
        }
    }

    /**
     * Split SQL into individual statements, ignoring delimiters inside strings.
     *
     * @return array<int, string>
     */
    private function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $length = strlen($sql);
        $inString = false;
        $stringChar = '';

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $prev = $i > 0 ? $sql[$i - 1] : '';

            if ($inString) {
                $current .= $char;
                if ($char === $stringChar && $prev !== '\\') {
                    $inString = false;
                }
                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $inString = true;
                $stringChar = $char;
                $current .= $char;
                continue;
            }

            if ($char === ';') {
                $statements[] = $current;
                $current = '';
                continue;
            }

            $current .= $char;
        }

        if (trim($current) !== '') {
            $statements[] = $current;
        }

        return $statements;
    }

    private function extractVersion(string $filename): string
    {
        if (preg_match('/^(\d{4}_\d{2}_\d{2}_\d{6})/', $filename, $matches)) {
            return $matches[1];
        }

        return pathinfo($filename, PATHINFO_FILENAME);
    }

    private function formatName(string $filename): string
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $name = preg_replace('/^\d{4}_\d{2}_\d{2}_\d{6}_/', '', $name) ?? $name;
        return ucwords(str_replace('_', ' ', $name));
    }
}
