<?php

/**
 * Sh - the command line companion for this framework.
 */

namespace App\Sh;

use PDO;
use Throwable;

defined('BASE_PATH') OR exit('No direct script access allowed');

class Sh
{
    private const GREEN = '32';
    private const RED = '31';
    private const YELLOW = '33';
    private const BLUE = '34';

    private string $version = '2.0.0';
    private ?PDO $pdo = null;

    /* ---------------------------------------------------------------------
     | Output helpers
     | ------------------------------------------------------------------ */

    public function colorText(string $text, string $colorCode): string
    {
        return "\033[" . $colorCode . 'm' . $text . "\033[0m";
    }

    public function info(string $message): void
    {
        echo $this->colorText($message, self::BLUE) . PHP_EOL;
    }

    public function success(string $message): void
    {
        echo $this->colorText('  ' . $message, self::GREEN) . PHP_EOL;
    }

    public function warn(string $message): void
    {
        echo $this->colorText($message, self::YELLOW) . PHP_EOL;
    }

    public function error(string $message): void
    {
        fwrite(STDERR, $this->colorText('Error: ' . $message, self::RED) . PHP_EOL);
    }

    /** Print an error and stop with a non-zero exit code. */
    private function fail(string $message): never
    {
        $this->error($message);
        exit(1);
    }

    /** Prompt for a line of input. */
    private function ask(string $question): string
    {
        echo $question . ' ';
        $handle = fopen('php://stdin', 'r');
        $answer = $handle ? fgets($handle) : false;

        return trim((string) $answer);
    }

    private function confirm(string $question): bool
    {
        return strtolower($this->ask($question . ' (yes/no):')) === 'yes';
    }

    /* ---------------------------------------------------------------------
     | Connection management
     | ------------------------------------------------------------------ */

    /** Connect to the server with no database selected (MySQL) or to the file (SQLite). */
    private function serverConnection(): PDO
    {
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

        if (DB_DRIVER === 'sqlite') {
            $path = $this->sqlitePath();
            $directory = dirname($path);

            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }

            return new PDO('sqlite:' . $path, null, null, $options);
        }

        return new PDO(
            sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DBHOST, DBPORT),
            DBUSER,
            DBPASS,
            $options
        );
    }

    /** Connect to the configured database. */
    private function pdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        try {
            if (DB_DRIVER === 'sqlite') {
                $this->pdo = new PDO('sqlite:' . $this->sqlitePath(), null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
            } else {
                $this->pdo = new PDO(
                    sprintf(
                        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                        DBHOST,
                        DBPORT,
                        DBNAME
                    ),
                    DBUSER,
                    DBPASS,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
            }
        } catch (Throwable $e) {
            $this->fail('could not connect to the database: ' . $e->getMessage());
        }

        return $this->pdo;
    }

    private function sqlitePath(): string
    {
        $path = DBNAME;

        return str_starts_with($path, '/') ? $path : BASE_PATH . '/' . ltrim($path, '/');
    }

    private function databaseExists(): bool
    {
        try {
            if (DB_DRIVER === 'sqlite') {
                return is_file($this->sqlitePath());
            }

            $stmt = $this->serverConnection()->prepare('SHOW DATABASES LIKE ?');
            $stmt->execute([DBNAME]);

            return (bool) $stmt->fetchColumn();
        } catch (Throwable $e) {
            $this->fail($e->getMessage());
        }
    }

    private function ensureMigrationsTable(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(255) NOT NULL,
                executed TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY migrations_name_unique (migration)
            )'
        );
    }

    /** SQLite variant of the migrations table (INTEGER PRIMARY KEY). */
    private function ensureMigrationsTablePortable(PDO $pdo): void
    {
        if (DB_DRIVER === 'sqlite') {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS migrations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    migration TEXT NOT NULL UNIQUE,
                    executed INTEGER NOT NULL DEFAULT 0,
                    created_at TEXT DEFAULT CURRENT_TIMESTAMP
                )'
            );

            return;
        }

        $this->ensureMigrationsTable($pdo);
    }

    /* ---------------------------------------------------------------------
     | Database commands
     | ------------------------------------------------------------------ */

    public function dbCreate(): void
    {
        try {
            if (DB_DRIVER === 'sqlite') {
                $pdo = $this->serverConnection();
                $this->info("SQLite database ready at {$this->sqlitePath()}");
            } else {
                $server = $this->serverConnection();
                $server->exec('CREATE DATABASE IF NOT EXISTS `' . DBNAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $this->info("MySQL database '" . DBNAME . "' is ready.");
                $pdo = $this->pdo();
            }

            $this->ensureMigrationsTablePortable($pdo);
            $this->success('Migrations table is in place.');
        } catch (Throwable $e) {
            $this->fail($e->getMessage());
        }
    }

    public function dbDrop(): void
    {
        if (!$this->databaseExists()) {
            $this->fail("database '" . DBNAME . "' does not exist.");
        }

        if (!$this->confirm("Drop the database '" . DBNAME . "'? This cannot be undone.")) {
            $this->warn('Cancelled.');
            return;
        }

        try {
            if (DB_DRIVER === 'sqlite') {
                $path = $this->sqlitePath();
                if (is_file($path)) {
                    unlink($path);
                }
            } else {
                $this->serverConnection()->exec('DROP DATABASE `' . DBNAME . '`');
            }

            $this->success("Database '" . DBNAME . "' dropped.");
        } catch (Throwable $e) {
            $this->fail($e->getMessage());
        }
    }

    public function dbMigrate(): void
    {
        if (!$this->databaseExists()) {
            $this->warn("Database '" . DBNAME . "' does not exist, creating it.");
            $this->dbCreate();
        }

        $pdo = $this->pdo();
        $this->ensureMigrationsTablePortable($pdo);
        $this->syncMigrationRecords($pdo);

        $pending = $pdo
            ->query('SELECT migration FROM migrations WHERE executed = 0 ORDER BY migration ASC')
            ->fetchAll(PDO::FETCH_COLUMN);

        if ($pending === []) {
            $this->success('Nothing to migrate, the database is up to date.');
            return;
        }

        foreach ($pending as $file) {
            $path = BASE_PATH . '/app/migrations/' . $file;

            if (!is_file($path)) {
                $this->error("migration file '{$file}' is recorded but missing on disk.");
                exit(1);
            }

            $this->info("Migrating: {$file}");

            try {
                $instance = $this->instantiateMigration($path);
                $pdo->exec($instance->up());

                $stmt = $pdo->prepare('UPDATE migrations SET executed = 1 WHERE migration = ?');
                $stmt->execute([$file]);

                $this->success('Migrated');
            } catch (Throwable $e) {
                $this->error("migration '{$file}' failed: " . $e->getMessage());
                exit(1);
            }
        }

        $this->success('All migrations ran successfully.');
    }

    public function migrateStatus(): void
    {
        if (!$this->databaseExists()) {
            $this->fail("database '" . DBNAME . "' does not exist. Run db:create first.");
        }

        $pdo = $this->pdo();
        $this->ensureMigrationsTablePortable($pdo);
        $this->syncMigrationRecords($pdo);

        $rows = $pdo->query('SELECT migration, executed FROM migrations ORDER BY migration ASC')->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === []) {
            $this->warn('No migrations found.');
            return;
        }

        foreach ($rows as $row) {
            $state = (int) $row['executed'] === 1
                ? $this->colorText('Ran    ', self::GREEN)
                : $this->colorText('Pending', self::YELLOW);

            echo ' ' . $state . '  ' . $row['migration'] . PHP_EOL;
        }
    }

    public function migrateRollback(): void
    {
        $pdo = $this->pdo();
        $this->ensureMigrationsTablePortable($pdo);

        $file = $pdo
            ->query('SELECT migration FROM migrations WHERE executed = 1 ORDER BY id DESC LIMIT 1')
            ->fetchColumn();

        if ($file === false) {
            $this->warn('There is nothing to roll back.');
            return;
        }

        $this->rollbackMigration($pdo, (string) $file);
    }

    public function migrateReset(): void
    {
        $pdo = $this->pdo();
        $this->ensureMigrationsTablePortable($pdo);

        $files = $pdo
            ->query('SELECT migration FROM migrations WHERE executed = 1 ORDER BY id DESC')
            ->fetchAll(PDO::FETCH_COLUMN);

        if ($files === []) {
            $this->warn('There is nothing to roll back.');
            return;
        }

        foreach ($files as $file) {
            $this->rollbackMigration($pdo, (string) $file);
        }
    }

    public function migrateRefresh(): void
    {
        $this->migrateReset();
        $this->dbMigrate();
    }

    private function rollbackMigration(PDO $pdo, string $file): void
    {
        $path = BASE_PATH . '/app/migrations/' . $file;

        if (!is_file($path)) {
            $this->fail("migration file '{$file}' is missing on disk.");
        }

        $this->info("Rolling back: {$file}");

        try {
            $instance = $this->instantiateMigration($path);
            $pdo->exec($instance->down());

            $stmt = $pdo->prepare('UPDATE migrations SET executed = 0 WHERE migration = ?');
            $stmt->execute([$file]);

            $this->success('Rolled back');
        } catch (Throwable $e) {
            $this->fail("rollback of '{$file}' failed: " . $e->getMessage());
        }
    }

    public function dbSeed(): void
    {
        $directory = BASE_PATH . '/app/seeders';

        if (!is_dir($directory)) {
            $this->warn('No seeders directory found.');
            return;
        }

        $files = glob($directory . '/*.php') ?: [];
        sort($files);

        if ($files === []) {
            $this->warn('No seeders found.');
            return;
        }

        $pdo = $this->pdo();

        foreach ($files as $file) {
            require_once $file;

            $class = 'App\\Seeders\\' . basename($file, '.php');

            if (!class_exists($class)) {
                $this->warn("skipping '" . basename($file) . "': class {$class} not found.");
                continue;
            }

            $this->info('Seeding: ' . basename($file));
            $this->success((new $class())->run($pdo));
        }
    }

    /** Record migrations that exist on disk but not yet in the database. */
    private function syncMigrationRecords(PDO $pdo): void
    {
        $files = $this->migrationFiles();

        if ($files === []) {
            return;
        }

        $known = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $insert = $pdo->prepare('INSERT INTO migrations (migration, executed) VALUES (?, 0)');

        foreach ($files as $file) {
            if (!in_array($file, $known, true)) {
                $insert->execute([$file]);
            }
        }
    }

    /** @return array<int, string> */
    private function migrationFiles(): array
    {
        $files = glob(BASE_PATH . '/app/migrations/*.php') ?: [];
        $files = array_map('basename', $files);
        sort($files);

        return array_values($files);
    }

    private function instantiateMigration(string $path): object
    {
        require_once $path;

        $contents = (string) file_get_contents($path);

        if (!preg_match('/namespace\s+([^;]+);/', $contents, $ns)) {
            $this->fail("no namespace found in {$path}");
        }

        if (!preg_match('/class\s+([A-Za-z0-9_]+)/', $contents, $class)) {
            $this->fail("no class found in {$path}");
        }

        $fqcn = trim($ns[1]) . '\\' . trim($class[1]);

        if (!class_exists($fqcn)) {
            $this->fail("class {$fqcn} could not be loaded from {$path}");
        }

        return new $fqcn();
    }

    /* ---------------------------------------------------------------------
     | Scaffolding
     | ------------------------------------------------------------------ */

    public function makeController(?string $name): void
    {
        $className = $this->classFromName($name, 'Controller');
        $path = BASE_PATH . '/app/controllers/' . $className . '.php';

        if (is_file($path)) {
            $this->fail("controller '{$className}' already exists.");
        }

        $viewName = lcfirst($className);

        $template = <<<PHP
<?php

namespace Controller;

defined('BASE_PATH') OR exit('Access Denied!');

/**
 * {$className} controller
 */
class {$className} extends Controller
{
    public function index(): void
    {
        \$this->view('{$viewName}', ['title' => '{$className}']);
    }
}

PHP;

        $this->writeFile($path, $template, "Controller {$className} created at app/controllers/{$className}.php");
        $this->warn("Create the matching view: app/views/{$viewName}.view.php");
    }

    public function makeModel(?string $name): void
    {
        $className = $this->classFromName($name, 'Model');
        $path = BASE_PATH . '/app/models/' . $className . '.php';

        if (is_file($path)) {
            $this->fail("model '{$className}' already exists.");
        }

        $table = $this->pluralize(strtolower($className));

        $template = <<<PHP
<?php

namespace App\Models;

defined('BASE_PATH') OR exit('Access Denied!');

/**
 * {$className} model
 */
class {$className}
{
    use Model;

    protected string \$table = '{$table}';

    protected array \$allowedColumns = [];

    public function validate(array \$data): bool
    {
        \$this->errors = [];

        // Add validation rules here.

        return \$this->errors === [];
    }
}

PHP;

        $this->writeFile($path, $template, "Model {$className} created at app/models/{$className}.php");
    }

    /**
     * Create a migration file.
     *
     * @param array<int, string> $args Table name, followed by column:type pairs.
     */
    public function makeMigration(array $args): void
    {
        $tableArg = $args[0] ?? null;

        if ($tableArg === null || $tableArg === '') {
            $this->fail('please provide a table name, e.g. make:migration posts title:string');
        }

        $operation = 'create';

        if (stripos($tableArg, 'alter:') === 0) {
            $operation = 'alter';
            $tableArg = substr($tableArg, strlen('alter:'));
        }

        $table = strtolower($tableArg);

        if (!preg_match('/^[a-z][a-z0-9_]*$/', $table)) {
            $this->fail("'{$table}' is not a valid table name.");
        }

        if ($operation === 'create' && glob(BASE_PATH . "/app/migrations/*_create_{$table}_table.php")) {
            $this->fail("a create migration for '{$table}' already exists. Use alter:{$table} to change it.");
        }

        $className = ($operation === 'create' ? 'Create' : 'Alter') . ucfirst($table) . 'Table';

        // Two migrations created in the same second must not collide.
        $timestamp = date('Y_m_d_His');
        $offset = 0;

        while (glob(BASE_PATH . "/app/migrations/{$timestamp}_*.php")) {
            $timestamp = date('Y_m_d_His', time() + ++$offset);
        }

        $filename = $timestamp . "_{$operation}_{$table}_table.php";
        $path = BASE_PATH . '/app/migrations/' . $filename;

        [$up, $down] = $this->buildMigrationSql($operation, $table, array_slice($args, 1));

        $template = <<<PHP
<?php

namespace App\Migrations;

defined('BASE_PATH') OR exit('Access Denied!');

class {$className}
{
    public function up(): string
    {
        return <<<'SQL'
{$up}
SQL;
    }

    public function down(): string
    {
        return <<<'SQL'
{$down}
SQL;
    }
}

PHP;

        $this->writeFile($path, $template, "Migration created at app/migrations/{$filename}");
        $this->info('Run it with: php sh db:migrate');
    }


    /**
     * Build the up()/down() SQL for a migration, in the dialect of the
     * configured driver.
     *
     * @param array<int, string> $definitions Column definitions such as "title:string".
     * @return array{0: string, 1: string} [up, down]
     */
    private function buildMigrationSql(string $operation, string $table, array $definitions): array
    {
        $sqlite = DB_DRIVER === 'sqlite';

        $columns = [];      // "name TYPE ..." fragments
        $indexes = [];      // ['column' => string, 'unique' => bool]
        $foreignKeys = [];  // MySQL table level constraints
        $names = [];        // added column names, for the down() of an alter

        foreach ($definitions as $definition) {
            if (!str_contains($definition, ':')) {
                $this->fail("invalid column definition '{$definition}'. Use name:type");
            }

            $parts = explode(':', $definition);
            $column = (string) array_shift($parts);
            $type = strtolower((string) array_shift($parts));

            $options = [];
            $extra = null;

            foreach ($parts as $part) {
                $lower = strtolower(trim($part));

                if ($lower === 'unique' || $lower === 'index') {
                    $options[$lower] = true;
                } elseif ($extra === null) {
                    $extra = trim($part);
                }
            }

            if (!preg_match('/^[a-z][a-z0-9_]*$/', $column)) {
                $this->fail("'{$column}' is not a valid column name.");
            }

            $names[] = $column;
            $reference = null;

            if ($extra !== null && $type === 'integer') {
                if (!preg_match('/^[a-z][a-z0-9_]*$/', $extra)) {
                    $this->fail("'{$extra}' is not a valid foreign table name.");
                }

                if ($extra === $table) {
                    $this->fail("'{$column}' cannot reference its own table.");
                }

                $reference = $extra;
            }

            switch ($type) {
                case 'string':
                    $sql = $sqlite ? 'TEXT NOT NULL' : 'VARCHAR(255) NOT NULL';
                    break;

                case 'text':
                    $sql = 'TEXT NOT NULL';
                    break;

                case 'integer':
                    if ($sqlite) {
                        $sql = 'INTEGER NOT NULL';
                        if ($reference !== null) {
                            $sql .= " REFERENCES {$reference}(id) ON DELETE CASCADE";
                        }
                    } else {
                        $sql = 'INT NOT NULL';
                        if ($reference !== null) {
                            $foreignKeys[] = "FOREIGN KEY ({$column}) REFERENCES {$reference}(id) ON DELETE CASCADE";
                        }
                    }
                    break;

                case 'boolean':
                    $sql = $sqlite ? 'INTEGER NOT NULL DEFAULT 0' : 'TINYINT(1) NOT NULL DEFAULT 0';
                    break;

                case 'datetime':
                    $sql = $sqlite ? 'TEXT NOT NULL' : 'DATETIME NOT NULL';
                    break;

                case 'float':
                    $sql = $sqlite ? 'REAL NOT NULL' : 'FLOAT NOT NULL';
                    break;

                case 'double':
                    $sql = $sqlite ? 'REAL NOT NULL' : 'DOUBLE NOT NULL';
                    break;

                case 'enum':
                    $values = array_map(
                        static fn (string $value): string => "'" . trim($value) . "'",
                        explode(';', $extra ?? 'yes;no')
                    );

                    $sql = $sqlite
                        ? 'TEXT NOT NULL CHECK (' . $column . ' IN (' . implode(', ', $values) . '))'
                        : 'ENUM(' . implode(', ', $values) . ') NOT NULL';
                    break;

                default:
                    $this->fail("unknown column type '{$type}'.");
            }

            $columns[] = "{$column} {$sql}";

            if (isset($options['unique'])) {
                $indexes[] = ['column' => $column, 'unique' => true];
            } elseif (isset($options['index'])) {
                $indexes[] = ['column' => $column, 'unique' => false];
            }
        }

        if ($operation === 'create') {
            $down = "DROP TABLE IF EXISTS {$table};";

            if ($sqlite) {
                $unique = array_map(
                    static fn (array $index): string => "UNIQUE ({$index['column']})",
                    array_filter($indexes, static fn (array $index): bool => $index['unique'])
                );

                // SQLite only accepts table constraints after every column.
                $tableBody = array_merge(
                    ['id INTEGER PRIMARY KEY AUTOINCREMENT'],
                    $columns,
                    [
                        'created_at TEXT DEFAULT CURRENT_TIMESTAMP',
                        'updated_at TEXT DEFAULT CURRENT_TIMESTAMP',
                        'deleted_at TEXT DEFAULT NULL',
                    ],
                    $unique
                );

                $up = "CREATE TABLE {$table} (\n    " . implode(",\n    ", $tableBody) . "\n);";
                $up .= $this->sqliteIndexStatements($table, $indexes);

                return [$up, $down];
            }

            $tableBody = array_merge(
                ['id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'],
                $columns,
                $foreignKeys,
                array_map(
                    static fn (array $index): string => $index['unique']
                        ? "UNIQUE KEY {$index['column']}_unique ({$index['column']})"
                        : "INDEX {$index['column']}_index ({$index['column']})",
                    $indexes
                ),
                [
                    'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                    'updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'deleted_at TIMESTAMP NULL DEFAULT NULL',
                ]
            );

            $up = "CREATE TABLE {$table} (\n    " . implode(",\n    ", $tableBody)
                . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

            return [$up, $down];
        }

        if ($sqlite) {
            // SQLite can only add columns, so each change is its own statement.
            $statements = array_map(
                static fn (string $column): string => "ALTER TABLE {$table} ADD COLUMN {$column};",
                $columns
            );

            $indexStatements = $this->sqliteIndexStatements($table, $indexes, true);

            if ($indexStatements !== '') {
                $statements[] = ltrim($indexStatements, "\n");
            }

            // Indexes must go before their columns.
            $down = '';

            foreach ($indexes as $index) {
                $down .= 'DROP INDEX IF EXISTS ' . $this->sqliteIndexName($table, $index) . ";\n";
            }

            foreach ($names as $column) {
                $down .= "ALTER TABLE {$table} DROP COLUMN {$column};\n";
            }

            return [implode("\n", $statements), rtrim($down)];
        }

        $drops = array_map(
            static fn (string $column): string => 'DROP COLUMN ' . $column,
            $names
        );
        $down = "ALTER TABLE {$table}\n    " . implode(",\n    ", $drops) . ';';

        $additions = array_map(
            static fn (string $definition): string => 'ADD ' . $definition,
            array_merge($columns, $foreignKeys)
        );

        foreach ($indexes as $index) {
            $additions[] = $index['unique']
                ? "ADD UNIQUE KEY {$index['column']}_unique ({$index['column']})"
                : "ADD INDEX {$index['column']}_index ({$index['column']})";
        }

        $up = "ALTER TABLE {$table}\n    " . implode(",\n    ", $additions) . ';';

        return [$up, $down];
    }

    /**
     * Index statements for SQLite, which cannot declare plain indexes inside
     * CREATE TABLE. Unique keys are inline constraints on create, but an ALTER
     * has to add them as separate unique indexes.
     */
    private function sqliteIndexStatements(string $table, array $indexes, bool $includeUnique = false): string
    {
        $sql = '';

        foreach ($indexes as $index) {
            if ($index['unique'] && !$includeUnique) {
                continue;
            }

            $kind = $index['unique'] ? 'CREATE UNIQUE INDEX' : 'CREATE INDEX';
            $name = $this->sqliteIndexName($table, $index);

            $sql .= "\n{$kind} {$name} ON {$table} ({$index['column']});";
        }

        return $sql;
    }

    private function sqliteIndexName(string $table, array $index): string
    {
        return $table . '_' . $index['column'] . ($index['unique'] ? '_unique' : '_index');
    }

    /* ---------------------------------------------------------------------
     | Helpers
     | ------------------------------------------------------------------ */

    private function writeFile(string $path, string $contents, string $successMessage): void
    {
        if (file_put_contents($path, $contents) === false) {
            $this->fail("could not write {$path}");
        }

        $this->success($successMessage);
    }

    /** Normalise a user supplied name to a StudlyCase class name. */
    private function classFromName(?string $name, string $label): string
    {
        if ($name === null || trim($name) === '') {
            $this->fail("please provide a {$label} name.");
        }

        if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name)) {
            $this->fail("'{$name}' is not a valid {$label} name.");
        }

        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $name)));
    }

    public function singularize(string $word): string
    {
        $irregular = [
            'people'    => 'person',
            'men'       => 'man',
            'women'     => 'woman',
            'children'  => 'child',
            'teeth'     => 'tooth',
            'feet'      => 'foot',
            'mice'      => 'mouse',
            'geese'     => 'goose',
            'databases' => 'database',
        ];

        $lower = strtolower($word);

        if (isset($irregular[$lower])) {
            return ucfirst($irregular[$lower]);
        }

        foreach (['oes' => 2, 'ses' => 2, 'xes' => 2, 'ches' => 2, 'shes' => 2, 'zes' => 2] as $suffix => $trim) {
            if (str_ends_with($lower, $suffix)) {
                return ucfirst(substr($word, 0, -$trim));
            }
        }

        if (str_ends_with($lower, 'ies')) {
            return ucfirst(substr($word, 0, -3) . 'y');
        }

        if (str_ends_with($lower, 's') && !str_ends_with($lower, 'ss')) {
            return ucfirst(substr($word, 0, -1));
        }

        return ucfirst($word);
    }

    public function pluralize(string $word): string
    {
        $irregular = [
            'person'   => 'people',
            'man'      => 'men',
            'woman'    => 'women',
            'child'    => 'children',
            'tooth'    => 'teeth',
            'foot'     => 'feet',
            'mouse'    => 'mice',
            'goose'    => 'geese',
            'database' => 'databases',
        ];

        $lower = strtolower($word);

        if (isset($irregular[$lower])) {
            return $irregular[$lower];
        }

        if (preg_match('/(ch|sh|x|s|z)$/i', $word)) {
            return $word . 'es';
        }

        if (preg_match('/([^aeiou])y$/i', $word)) {
            return substr($word, 0, -1) . 'ies';
        }

        return $word . 's';
    }

    public function help(): void
    {
        echo <<<TXT

Sh v{$this->version} - command line tool

Database
  db:create            Create the configured database and the migrations table
  db:drop              Drop the configured database (asks for confirmation)
  db:migrate           Run all pending migrations
  db:seed              Run the seeders in app/seeders
  migrate:status       Show which migrations have run
  migrate:rollback     Roll back the most recent migration
  migrate:reset        Roll back every migration
  migrate:refresh      Roll back everything and migrate again

Scaffolding
  make:controller Name            Create app/controllers/Name.php
  make:model Name                 Create app/models/Name.php
  make:migration table col:type   Create a migration, e.g.
                                    make:migration posts title:string body:text user_id:integer:users
                                    make:migration alter:posts published:boolean

Column types
  string | text | integer | boolean | datetime | float | double | enum
  Options: add "unique" or "index", e.g. email:string:unique

TXT;
    }
}
