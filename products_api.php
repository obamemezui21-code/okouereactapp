<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

try {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS products (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            category VARCHAR(150) NOT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            image_url VARCHAR(255) NOT NULL,
            sizes VARCHAR(255) NOT NULL,
            colors VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS cnt
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int)($stmt->fetch()['cnt'] ?? 0) > 0;
    };

    if (!$columnExists($pdo, 'products', 'image_url')) {
        $pdo->exec('ALTER TABLE products ADD COLUMN image_url VARCHAR(255) NULL');
    }
    if (!$columnExists($pdo, 'products', 'sizes')) {
        $pdo->exec('ALTER TABLE products ADD COLUMN sizes VARCHAR(255) NULL');
    }
    if (!$columnExists($pdo, 'products', 'colors')) {
        $pdo->exec('ALTER TABLE products ADD COLUMN colors VARCHAR(255) NULL');
    }
    if (!$columnExists($pdo, 'products', 'description')) {
        $pdo->exec('ALTER TABLE products ADD COLUMN description TEXT NULL');
    }

    if ($columnExists($pdo, 'products', 'image') && $columnExists($pdo, 'products', 'image_url')) {
        $pdo->exec('UPDATE products SET image_url = image WHERE (image_url IS NULL OR image_url = "") AND image IS NOT NULL');
    }
    if ($columnExists($pdo, 'products', 'image_url')) {
        $pdo->exec('UPDATE products SET image_url = "" WHERE image_url IS NULL');
    }
    if ($columnExists($pdo, 'products', 'sizes')) {
        $pdo->exec('UPDATE products SET sizes = "" WHERE sizes IS NULL');
    }
    if ($columnExists($pdo, 'products', 'colors')) {
        $pdo->exec('UPDATE products SET colors = "" WHERE colors IS NULL');
    }
    if ($columnExists($pdo, 'products', 'description')) {
        $pdo->exec('UPDATE products SET description = "" WHERE description IS NULL');
    }

    $stmt = $pdo->query(
        'SELECT id, name, category, price, image_url, sizes, colors, description
         FROM products
         ORDER BY id DESC'
    );
    $products = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'products' => $products,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load products.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
