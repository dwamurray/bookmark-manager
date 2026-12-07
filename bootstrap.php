<?php
/**
 * Bootstrap script for Bookmark Manager.
 *
 * Creates the database and tables if they do not already exist.
 * Optionally seeds a few sample categories and links when the tables are empty.
 *
 * Usage (CLI):
 *   php bootstrap.php
 *
 * Usage (browser):
 *   Visit /bootstrap.php once after first installation.
 *
 * Requires a valid config.local.php with credentials that have permission
 * to create databases and tables on the MySQL server.
 */

declare(strict_types=1);

$localConfig = __DIR__ . '/config.local.php';
if (!is_file($localConfig)) {
    exitWith("Missing config.local.php. Copy config.local.php.example and fill in your database credentials.");
}

require $localConfig;

// Expects: $host, $db, $user, $pass, $charset
foreach (['host', 'db', 'user', 'pass', 'charset'] as $var) {
    if (!isset($$var) || $$var === '') {
        exitWith("config.local.php must define \${$var}.");
    }
}

$dsnNoDb = "mysql:host={$host};charset={$charset}";

try {
    // Connect without selecting a database so we can create it if needed.
    $pdo = new PDO($dsnNoDb, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    exitWith("Could not connect to MySQL server: " . $e->getMessage());
}

$messages = [];

// Create database
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $messages[] = "Database `{$db}` is ready.";
    $pdo->exec("USE `{$db}`");
} catch (PDOException $e) {
    exitWith("Failed to create/select database: " . $e->getMessage());
}

// Create tables
$schema = <<<SQL
CREATE TABLE IF NOT EXISTS categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  UNIQUE KEY unique_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS links (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  url             VARCHAR(2048) NOT NULL,
  normalized_url  VARCHAR(2048) NOT NULL,
  category_id     INT UNSIGNED NOT NULL,
  description     TEXT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_normalized_url (normalized_url),
  KEY idx_category (category_id),
  CONSTRAINT fk_links_category
    FOREIGN KEY (category_id) REFERENCES categories (id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

try {
    $pdo->exec($schema);
    $messages[] = "Tables `categories` and `links` are ready.";
} catch (PDOException $e) {
    exitWith("Failed to create tables: " . $e->getMessage());
}

// Seed sample data only if both tables are empty
$categoryCount = (int) $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$linkCount     = (int) $pdo->query("SELECT COUNT(*) FROM links")->fetchColumn();

if ($categoryCount === 0 && $linkCount === 0) {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (:name)");
        $sampleCategories = ['General', 'Development', 'News', 'Tools'];
        foreach ($sampleCategories as $name) {
            $stmt->execute([':name' => $name]);
        }

        // Grab the IDs we just created
        $ids = $pdo->query("SELECT id, name FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);

        $linkStmt = $pdo->prepare(
            "INSERT INTO links (url, normalized_url, category_id, description)
             VALUES (:url, :normalized, :category_id, :description)"
        );

        $samples = [
            ['https://github.com', 'github.com', 'Development', 'GitHub'],
            ['https://news.ycombinator.com', 'news.ycombinator.com', 'News', 'Hacker News'],
            ['https://www.php.net', 'php.net', 'Development', 'PHP documentation'],
        ];

        foreach ($samples as [$url, $normalized, $catName, $desc]) {
            $catId = array_search($catName, $ids, true);
            if ($catId !== false) {
                $linkStmt->execute([
                    ':url'         => $url,
                    ':normalized'  => $normalized,
                    ':category_id' => $catId,
                    ':description' => $desc,
                ]);
            }
        }

        $pdo->commit();
        $messages[] = "Seeded sample categories and links (tables were empty).";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $messages[] = "Tables created, but seeding failed: " . $e->getMessage();
    }
} else {
    $messages[] = "Tables already contain data — skipped seeding.";
}

$messages[] = "Bootstrap complete. You can now use the application.";

// Output
if (php_sapi_name() === 'cli') {
    echo implode(PHP_EOL, $messages) . PHP_EOL;
} else {
    header('Content-Type: text/plain; charset=utf-8');
    echo implode("\n", $messages) . "\n";
}

function exitWith(string $message): void
{
    if (php_sapi_name() === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message . "\n";
    exit;
}
