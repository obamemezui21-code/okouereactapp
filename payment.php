<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS orders (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NULL,
        product_id INT UNSIGNED NULL,
        product_name VARCHAR(150) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_method ENUM('bank_transfer', 'paypal') NOT NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'pending',
        customer_name VARCHAR(120) NOT NULL,
        customer_email VARCHAR(150) NOT NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_orders_created_at (created_at),
        INDEX idx_orders_customer_email (customer_email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$columnExists = static function (PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS cnt
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $stmt->execute([$table, $column]);
    return (int)($stmt->fetch()['cnt'] ?? 0) > 0;
};

if (!$columnExists($pdo, 'orders', 'product_id')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN product_id INT UNSIGNED NULL");
}
if (!$columnExists($pdo, 'orders', 'user_id')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN user_id INT UNSIGNED NULL");
}
if (!$columnExists($pdo, 'orders', 'product_name')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN product_name VARCHAR(150) NOT NULL DEFAULT ''");
}
if (!$columnExists($pdo, 'orders', 'amount')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN amount DECIMAL(10,2) NOT NULL DEFAULT 0.00");
}
if (!$columnExists($pdo, 'orders', 'payment_method')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(30) NOT NULL DEFAULT 'bank_transfer'");
}
if (!$columnExists($pdo, 'orders', 'status')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'pending'");
}
if (!$columnExists($pdo, 'orders', 'customer_name')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN customer_name VARCHAR(120) NOT NULL DEFAULT ''");
}
if (!$columnExists($pdo, 'orders', 'customer_email')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN customer_email VARCHAR(150) NOT NULL DEFAULT ''");
}
if (!$columnExists($pdo, 'orders', 'notes')) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN notes TEXT NULL");
}

$productId = (int)($_GET['product_id'] ?? 0);
$fallbackName = trim((string)($_GET['name'] ?? ''));
$fallbackPrice = (float)($_GET['price'] ?? 0);

$product = null;
if ($productId > 0) {
    $stmt = $pdo->prepare('SELECT id, name, price, image_url, category FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
}

if (!$product) {
    $product = [
        'id' => null,
        'name' => $fallbackName,
        'price' => $fallbackPrice,
        'image_url' => '',
        'category' => '',
    ];
}

$error = '';
$success = '';
$bankOrder = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $method = (string)($_POST['payment_method'] ?? '');
    $notes = trim((string)($_POST['notes'] ?? ''));
    $name = trim((string)($_SESSION['user_name'] ?? 'Client'));
    $email = trim((string)($_SESSION['user_email'] ?? ''));

    $selectedProductId = isset($_POST['product_id']) && $_POST['product_id'] !== '' ? (int)$_POST['product_id'] : null;
    $selectedName = trim((string)($_POST['product_name'] ?? ''));
    $selectedAmount = (float)($_POST['amount'] ?? 0);

    if ($selectedName === '' || $selectedAmount <= 0) {
        $error = 'Produit invalide pour le paiement.';
    } elseif (!in_array($method, ['bank_transfer', 'paypal'], true)) {
        $error = 'Methode de paiement invalide.';
    } else {
        $insert = $pdo->prepare(
            "INSERT INTO orders (user_id, product_id, product_name, amount, payment_method, status, customer_name, customer_email, notes)
             VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?)"
        );
        $insert->execute([
            $userId > 0 ? $userId : null,
            $selectedProductId,
            $selectedName,
            number_format($selectedAmount, 2, '.', ''),
            $method,
            $name,
            $email,
            $notes,
        ]);

        $orderId = (int)$pdo->lastInsertId();

        if ($method === 'paypal') {
            if ($paypalBusinessEmail === '' || $paypalBusinessEmail === 'your-paypal-business@example.com') {
                $error = 'PayPal non configure. Ajoutez PAYPAL_BUSINESS_EMAIL dans l environnement.';
            } else {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $base = $scheme . '://' . $host . rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
                $returnUrl = $base . '/payment_success.php?order_id=' . $orderId;
                $cancelUrl = $base . '/payment_cancel.php?order_id=' . $orderId;

                $paypalUrl = 'https://www.paypal.com/cgi-bin/webscr?cmd=_xclick'
                    . '&business=' . rawurlencode($paypalBusinessEmail)
                    . '&item_name=' . rawurlencode($selectedName)
                    . '&amount=' . rawurlencode(number_format($selectedAmount, 2, '.', ''))
                    . '&currency_code=USD'
                    . '&custom=' . rawurlencode('ORDER-' . $orderId)
                    . '&return=' . rawurlencode($returnUrl)
                    . '&cancel_return=' . rawurlencode($cancelUrl);

                header('Location: ' . $paypalUrl);
                exit;
            }
        } else {
            $bankOrder = $orderId;
            $success = 'Commande enregistree. Effectuez le virement avec la reference ci-dessous.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f7f7fb; margin: 0; color: #1f2937; }
        .wrap { width: min(820px, 94%); margin: 30px auto; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px; margin-bottom: 12px; }
        .head { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
        h1, h2 { margin: 0 0 10px; }
        .msg { padding: 10px; border-radius: 8px; margin-bottom: 10px; }
        .err { background: #ffe7e7; color: #7a0000; }
        .ok { background: #e9ffe9; color: #0f5c0f; }
        .product { display: grid; grid-template-columns: 94px 1fr; gap: 12px; align-items: center; }
        .product img { width: 94px; height: 94px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e7eb; }
        .price { font-size: 1.25rem; font-weight: 800; }
        label { display: block; margin: 8px 0 4px; font-weight: 600; }
        select, textarea, input { width: 100%; box-sizing: border-box; border: 1px solid #d1d5db; border-radius: 8px; padding: 9px; }
        textarea { min-height: 90px; resize: vertical; }
        .actions { margin-top: 12px; display: flex; gap: 10px; flex-wrap: wrap; }
        .btn { border: 0; border-radius: 999px; padding: 10px 14px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: #1f6feb; color: #fff; }
        .btn-soft { background: #e5e7eb; color: #111827; }
        .bank-box { margin-top: 10px; border: 1px solid #dbeafe; background: #eff6ff; border-radius: 10px; padding: 12px; }
        .bank-box p { margin: 4px 0; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="head">
            <h1>Paiement</h1>
            <a class="btn btn-soft" href="index.html">Retour boutique</a>
        </div>

        <?php if ($error !== ''): ?><div class="msg err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success !== ''): ?><div class="msg ok"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <section class="card">
            <h2>Produit</h2>
            <div class="product">
                <img src="<?php echo htmlspecialchars((string)($product['image_url'] ?: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=500&q=80')); ?>" alt="<?php echo htmlspecialchars((string)$product['name']); ?>">
                <div>
                    <p><strong><?php echo htmlspecialchars((string)$product['name']); ?></strong></p>
                    <p><?php echo htmlspecialchars((string)$product['category']); ?></p>
                    <p class="price">$<?php echo htmlspecialchars(number_format((float)$product['price'], 2, '.', '')); ?></p>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Methode de paiement</h2>
            <form method="post">
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars((string)($product['id'] ?? '')); ?>">
                <input type="hidden" name="product_name" value="<?php echo htmlspecialchars((string)$product['name']); ?>">
                <input type="hidden" name="amount" value="<?php echo htmlspecialchars((string)$product['price']); ?>">

                <label for="payment_method">Choisissez une methode</label>
                <select id="payment_method" name="payment_method" required>
                    <option value="bank_transfer">Virement bancaire</option>
                    <option value="paypal">PayPal</option>
                </select>

                <label for="notes">Note commande (optionnel)</label>
                <textarea id="notes" name="notes" placeholder="Ex: couleur souhaitee, taille, commentaire..."></textarea>

                <div class="actions">
                    <button class="btn btn-primary" type="submit">Confirmer le paiement</button>
                </div>
            </form>

            <?php if ($bankOrder !== null): ?>
                <div class="bank-box">
                    <p><strong>Reference commande:</strong> ORDER-<?php echo $bankOrder; ?></p>
                    <p><strong>Banque:</strong> <?php echo htmlspecialchars($bankName); ?></p>
                    <p><strong>Titulaire:</strong> <?php echo htmlspecialchars($bankAccountName); ?></p>
                    <p><strong>IBAN:</strong> <?php echo htmlspecialchars($bankIban); ?></p>
                    <p><strong>BIC/SWIFT:</strong> <?php echo htmlspecialchars($bankBic); ?></p>
                    <p><strong>Montant:</strong> $<?php echo htmlspecialchars(number_format((float)$product['price'], 2, '.', '')); ?></p>
                </div>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>
