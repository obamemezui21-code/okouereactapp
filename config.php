<?php

$host = '127.0.0.1';
$dbName = 'ecommerce_db';
$dbUser = 'root';
$dbPass = '';
$paypalBusinessEmail = getenv('PAYPAL_BUSINESS_EMAIL') ?: 'your-paypal-business@example.com';
$bankAccountName = getenv('BANK_ACCOUNT_NAME') ?: 'Doctor Okoue';
$bankIban = getenv('BANK_IBAN') ?: 'FR76 XXXX XXXX XXXX XXXX XXXX XXX';
$bankBic = getenv('BANK_BIC') ?: 'XXXXXXXXXXX';
$bankName = getenv('BANK_NAME') ?: 'Votre Banque';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $roleColumnStmt = $pdo->query(
        "SELECT COUNT(*) AS cnt
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND COLUMN_NAME = 'role'"
    );
    $hasRoleColumn = (int)($roleColumnStmt->fetch()['cnt'] ?? 0) > 0;
    if (!$hasRoleColumn) {
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'customer' AFTER password");
    }

    $pdo->exec("UPDATE users SET role = 'customer' WHERE role IS NULL OR role = ''");
    $promoteStmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
    $promoteStmt->execute(['okoue@gmail.com']);
} catch (PDOException $e) {
    exit('Database connection failed: ' . $e->getMessage());
}
