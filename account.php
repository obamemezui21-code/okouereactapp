<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$sessionRole = (string)($_SESSION['user_role'] ?? '');
if ($sessionRole === '' && isset($_SESSION['user_id'])) {
    $roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
    $roleStmt->execute([(int)$_SESSION['user_id']]);
    $sessionRole = (string)($roleStmt->fetch()['role'] ?? 'customer');
    $_SESSION['user_role'] = $sessionRole;
}

if ($sessionRole !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admin only.');
}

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

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS cnt
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (int)($stmt->fetch()['cnt'] ?? 0) > 0;
}

if (!columnExists($pdo, 'products', 'image_url')) {
    $pdo->exec('ALTER TABLE products ADD COLUMN image_url VARCHAR(255) NULL');
}
if (!columnExists($pdo, 'products', 'sizes')) {
    $pdo->exec('ALTER TABLE products ADD COLUMN sizes VARCHAR(255) NULL');
}
if (!columnExists($pdo, 'products', 'colors')) {
    $pdo->exec('ALTER TABLE products ADD COLUMN colors VARCHAR(255) NULL');
}
if (!columnExists($pdo, 'products', 'description')) {
    $pdo->exec('ALTER TABLE products ADD COLUMN description TEXT NULL');
}
if (!columnExists($pdo, 'products', 'created_at')) {
    $pdo->exec('ALTER TABLE products ADD COLUMN created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
}
if (!columnExists($pdo, 'products', 'updated_at')) {
    $pdo->exec('ALTER TABLE products ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
}

if (columnExists($pdo, 'products', 'image') && columnExists($pdo, 'products', 'image_url')) {
    $pdo->exec('UPDATE products SET image_url = image WHERE (image_url IS NULL OR image_url = "") AND image IS NOT NULL');
}
if (columnExists($pdo, 'products', 'image_url')) {
    $pdo->exec('UPDATE products SET image_url = "" WHERE image_url IS NULL');
}
if (columnExists($pdo, 'products', 'sizes')) {
    $pdo->exec('UPDATE products SET sizes = "" WHERE sizes IS NULL');
}
if (columnExists($pdo, 'products', 'colors')) {
    $pdo->exec('UPDATE products SET colors = "" WHERE colors IS NULL');
}
if (columnExists($pdo, 'products', 'description')) {
    $pdo->exec('UPDATE products SET description = "" WHERE description IS NULL');
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS categories (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS orders (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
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

$pdo->exec(
    'INSERT IGNORE INTO categories (name)
     SELECT DISTINCT category FROM products
     WHERE TRIM(category) <> ""'
);

$error = '';
$success = '';
$editProduct = null;
$editCategory = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$id]);
            $success = 'Produit supprime avec succes.';
        } else {
            $error = 'Produit invalide.';
        }
    }

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $price = trim($_POST['price'] ?? '');
        $imageUrl = trim($_POST['image_url'] ?? '');
        $sizes = trim($_POST['sizes'] ?? '');
        $colors = trim($_POST['colors'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $catStmt = $pdo->prepare('SELECT name FROM categories WHERE id = ? LIMIT 1');
        $catStmt->execute([$categoryId]);
        $categoryRow = $catStmt->fetch();
        $categoryName = $categoryRow['name'] ?? '';

        if (
            $name === '' || $categoryName === '' || $price === '' || $imageUrl === ''
            || $sizes === '' || $colors === '' || $description === ''
        ) {
            $error = 'Tous les champs produit sont obligatoires.';
        } elseif (!is_numeric($price) || (float)$price < 0) {
            $error = 'Le prix doit etre un nombre positif.';
        } elseif (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $error = 'L URL de l image est invalide.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE products
                     SET name = ?, category = ?, price = ?, image_url = ?, sizes = ?, colors = ?, description = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $name,
                    $categoryName,
                    number_format((float)$price, 2, '.', ''),
                    $imageUrl,
                    $sizes,
                    $colors,
                    $description,
                    $id,
                ]);
                $success = 'Produit modifie avec succes.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (name, category, price, image_url, sizes, colors, description)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $name,
                    $categoryName,
                    number_format((float)$price, 2, '.', ''),
                    $imageUrl,
                    $sizes,
                    $colors,
                    $description,
                ]);
                $success = 'Produit ajoute avec succes.';
            }
        }
    }

    if ($action === 'category_add') {
        $name = trim($_POST['category_name'] ?? '');
        if ($name === '') {
            $error = 'Le nom de categorie est obligatoire.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            try {
                $stmt->execute([$name]);
                $success = 'Categorie ajoutee avec succes.';
            } catch (Throwable $e) {
                $error = 'Cette categorie existe deja.';
            }
        }
    }

    if ($action === 'category_update') {
        $id = (int)($_POST['category_id'] ?? 0);
        $newName = trim($_POST['category_name'] ?? '');

        if ($id <= 0 || $newName === '') {
            $error = 'Categorie invalide.';
        } else {
            $stmt = $pdo->prepare('SELECT name FROM categories WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $error = 'Categorie introuvable.';
            } else {
                $oldName = $existing['name'];
                $pdo->beginTransaction();
                try {
                    $upCat = $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?');
                    $upCat->execute([$newName, $id]);

                    $upProd = $pdo->prepare('UPDATE products SET category = ? WHERE category = ?');
                    $upProd->execute([$newName, $oldName]);

                    $pdo->commit();
                    $success = 'Categorie modifiee avec succes.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'Impossible de modifier cette categorie.';
                }
            }
        }
    }

    if ($action === 'category_delete') {
        $id = (int)($_POST['category_id'] ?? 0);
        if ($id <= 0) {
            $error = 'Categorie invalide.';
        } else {
            $stmt = $pdo->prepare('SELECT name FROM categories WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $error = 'Categorie introuvable.';
            } else {
                $categoryName = $existing['name'];
                $countStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM products WHERE category = ?');
                $countStmt->execute([$categoryName]);
                $count = (int)($countStmt->fetch()['cnt'] ?? 0);

                if ($count > 0) {
                    $error = 'Categorie utilisee par des produits. Modifiez ou supprimez ces produits avant.';
                } else {
                    $delStmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
                    $delStmt->execute([$id]);
                    $success = 'Categorie supprimee avec succes.';
                }
            }
        }
    }
}

$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editProduct = $stmt->fetch();
}

$catEditId = (int)($_GET['cat_edit'] ?? 0);
if ($catEditId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([$catEditId]);
    $editCategory = $stmt->fetch();
}

$categoriesStmt = $pdo->query('SELECT * FROM categories ORDER BY name ASC');
$categories = $categoriesStmt->fetchAll();

$productsStmt = $pdo->query('SELECT * FROM products ORDER BY id DESC');
$products = $productsStmt->fetchAll();

$ordersStmt = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 20');
$orders = $ordersStmt->fetchAll();

$totalProducts = count($products);
$totalCategories = count($categories);
$inventoryValue = 0.0;
foreach ($products as $item) {
    $inventoryValue += (float)$item['price'];
}
$latestProducts = array_slice($products, 0, 5);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Produits</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #fcf8f7;
            --surface: #ffffff;
            --surface-soft: #f8f0ef;
            --text: #231f22;
            --muted: #6d6268;
            --primary: #c2476f;
            --primary-strong: #a3365b;
            --line: #ecdde3;
            --danger: #b4233f;
            --danger-strong: #941c34;
            --ok-bg: #ecfff1;
            --ok-text: #116437;
            --err-bg: #ffeaea;
            --err-text: #8a1230;
            --shadow: 0 14px 36px rgba(96, 41, 63, 0.12);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Manrope", "Segoe UI", sans-serif;
            color: var(--text);
            background: radial-gradient(circle at 10% -15%, var(--surface-soft), transparent 45%), var(--bg);
        }
        .container {
            width: min(1220px, 94%);
            margin: 28px auto;
            background: color-mix(in srgb, var(--surface) 95%, transparent);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: var(--shadow);
            padding: 20px;
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--line);
            padding-bottom: 14px;
        }
        .topbar h1 {
            margin: 0 0 4px;
            font-family: "Playfair Display", Georgia, serif;
            font-size: clamp(1.5rem, 2.5vw, 2rem);
            line-height: 1.2;
        }
        .topbar p {
            margin: 0;
            color: var(--muted);
        }
        .top-links { display: flex; gap: 10px; flex-wrap: wrap; }
        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 9px 14px;
            border-radius: 999px;
            border: 1px solid transparent;
            background: var(--primary);
            color: #fff;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            transition: transform 0.2s ease, background 0.2s ease;
        }
        .button:hover { transform: translateY(-1px); background: var(--primary-strong); }
        .button.alt {
            background: var(--surface);
            color: var(--text);
            border-color: var(--line);
        }
        .button.alt:hover { background: var(--surface-soft); }
        .button.danger { background: var(--danger); }
        .button.danger:hover { background: var(--danger-strong); }
        .button.small { min-height: 32px; padding: 6px 11px; font-size: 12px; }
        .button[disabled] {
            opacity: 0.6;
            pointer-events: none;
            filter: grayscale(20%);
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-top: 18px;
        }
        .overview-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(170px, 1fr));
            gap: 12px;
            margin-top: 16px;
        }
        .overview-card {
            border: 1px solid var(--line);
            background: var(--surface);
            border-radius: 14px;
            padding: 12px;
        }
        .overview-card h3 {
            margin: 0;
            font-size: 12px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .overview-card p {
            margin: 6px 0 0;
            font-size: 1.4rem;
            font-weight: 800;
        }
        .overview-list {
            margin-top: 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
            padding: 10px 12px;
        }
        .overview-list h3 {
            margin: 0 0 8px;
            font-family: "Playfair Display", Georgia, serif;
            font-size: 1.03rem;
        }
        .overview-list ul {
            margin: 0;
            padding-left: 18px;
            color: var(--muted);
            display: grid;
            gap: 4px;
        }
        .full { grid-column: 1 / -1; }
        .card {
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 14px;
            background: var(--surface);
        }
        h2 {
            margin: 0 0 12px;
            font-family: "Playfair Display", Georgia, serif;
            font-size: 1.25rem;
            line-height: 1.25;
        }
        .msg {
            margin: 14px 0;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid var(--line);
        }
        .error { background: var(--err-bg); color: var(--err-text); }
        .success { background: var(--ok-bg); color: var(--ok-text); }
        label {
            display: block;
            margin: 9px 0 5px;
            font-weight: 700;
            font-size: 13px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        input, textarea, select {
            width: 100%;
            box-sizing: border-box;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 10px 11px;
            background: var(--surface-soft);
            color: var(--text);
            outline: none;
            font: inherit;
        }
        input:focus, textarea:focus, select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 18%, transparent);
        }
        textarea { resize: vertical; min-height: 96px; }
        .actions { margin-top: 12px; display: flex; gap: 10px; flex-wrap: wrap; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
            background: var(--surface);
            border-radius: 10px;
            overflow: hidden;
        }
        th, td {
            border-bottom: 1px solid var(--line);
            text-align: left;
            padding: 9px;
            vertical-align: top;
        }
        th {
            background: var(--surface-soft);
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-size: 12px;
        }
        .thumb {
            width: 68px;
            height: 68px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--surface-soft);
        }
        .inline { display: inline; }
        .muted { color: var(--muted); font-size: 13px; margin-top: 6px; }
        @media (max-width: 900px) {
            .grid { grid-template-columns: 1fr; }
            .overview-grid { grid-template-columns: 1fr 1fr; }
            table { font-size: 13px; }
            .container { width: min(1220px, 96%); padding: 14px; border-radius: 14px; }
            .topbar { padding-bottom: 10px; }
        }
        @media (max-width: 560px) {
            .overview-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="topbar">
            <div>
                <h1>Dashboard Produits</h1>
                <p>Connecte en tant que <strong><?php echo htmlspecialchars($_SESSION['user_email']); ?></strong></p>
            </div>
            <div class="top-links">
                <a class="button alt" href="index.html">Voir la boutique</a>
                <a class="button danger" href="logout.php">Logout</a>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="msg error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="msg success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <section class="overview-grid">
            <article class="overview-card">
                <h3>Total Products</h3>
                <p><?php echo $totalProducts; ?></p>
            </article>
            <article class="overview-card">
                <h3>Total Categories</h3>
                <p><?php echo $totalCategories; ?></p>
            </article>
            <article class="overview-card">
                <h3>Inventory Value</h3>
                <p>$<?php echo number_format($inventoryValue, 2, '.', ','); ?></p>
            </article>
            <article class="overview-card">
                <h3>Admin</h3>
                <p><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></p>
            </article>
        </section>
        <section class="overview-list">
            <h3>Recent Product Activity</h3>
            <?php if (!$latestProducts): ?>
                <p class="muted">No activity yet.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($latestProducts as $recent): ?>
                        <li>
                            <?php echo htmlspecialchars($recent['name']); ?> in
                            <?php echo htmlspecialchars($recent['category']); ?> at
                            $<?php echo htmlspecialchars((string)$recent['price']); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <div class="grid">
            <section class="card">
                <h2><?php echo $editProduct ? 'Modifier un produit' : 'Ajouter un produit'; ?></h2>
                <form method="post" action="">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?php echo $editProduct ? (int)$editProduct['id'] : 0; ?>">

                    <label for="name">Nom</label>
                    <input id="name" type="text" name="name" required value="<?php echo htmlspecialchars((string)($editProduct['name'] ?? '')); ?>">

                    <label for="category_id">Categorie</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Selectionner une categorie</option>
                        <?php foreach ($categories as $category): ?>
                            <?php $selected = ($editProduct && $editProduct['category'] === $category['name']) ? 'selected' : ''; ?>
                            <option value="<?php echo (int)$category['id']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (count($categories) === 0): ?>
                        <p class="muted">Ajoutez d abord une categorie pour creer un produit.</p>
                    <?php endif; ?>

                    <label for="price">Prix (USD)</label>
                    <input id="price" type="number" name="price" min="0" step="0.01" required value="<?php echo htmlspecialchars((string)($editProduct['price'] ?? '')); ?>">

                    <label for="image_url">URL image</label>
                    <input id="image_url" type="url" name="image_url" required value="<?php echo htmlspecialchars((string)($editProduct['image_url'] ?? '')); ?>">

                    <label for="sizes">Tailles (separees par virgule)</label>
                    <input id="sizes" type="text" name="sizes" required value="<?php echo htmlspecialchars((string)($editProduct['sizes'] ?? '')); ?>">

                    <label for="colors">Couleurs (separees par virgule)</label>
                    <input id="colors" type="text" name="colors" required value="<?php echo htmlspecialchars((string)($editProduct['colors'] ?? '')); ?>">

                    <label for="description">Description</label>
                    <textarea id="description" name="description" required><?php echo htmlspecialchars((string)($editProduct['description'] ?? '')); ?></textarea>

                    <div class="actions">
                        <button class="button" type="submit" <?php echo count($categories) === 0 ? 'disabled' : ''; ?>>
                            <?php echo $editProduct ? 'Mettre a jour' : 'Ajouter'; ?>
                        </button>
                        <?php if ($editProduct): ?>
                            <a class="button alt" href="account.php">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <h2><?php echo $editCategory ? 'Modifier une categorie' : 'Ajouter une categorie'; ?></h2>
                <form method="post" action="">
                    <input type="hidden" name="action" value="<?php echo $editCategory ? 'category_update' : 'category_add'; ?>">
                    <input type="hidden" name="category_id" value="<?php echo $editCategory ? (int)$editCategory['id'] : 0; ?>">

                    <label for="category_name">Nom de categorie</label>
                    <input id="category_name" type="text" name="category_name" required value="<?php echo htmlspecialchars((string)($editCategory['name'] ?? '')); ?>">

                    <div class="actions">
                        <button class="button" type="submit"><?php echo $editCategory ? 'Mettre a jour' : 'Ajouter'; ?></button>
                        <?php if ($editCategory): ?>
                            <a class="button alt" href="account.php">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>

                <h2 style="margin-top:18px;">Categories existantes (<?php echo count($categories); ?>)</h2>
                <?php if (!$categories): ?>
                    <p>Aucune categorie pour le moment.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($category['name']); ?></td>
                                    <td>
                                        <a class="button alt small" href="account.php?cat_edit=<?php echo (int)$category['id']; ?>">Modifier</a>
                                        <form class="inline" method="post" action="" onsubmit="return confirm('Supprimer cette categorie ?');">
                                            <input type="hidden" name="action" value="category_delete">
                                            <input type="hidden" name="category_id" value="<?php echo (int)$category['id']; ?>">
                                            <button class="button danger small" type="submit">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="card full">
                <h2>Produits en boutique (<?php echo count($products); ?>)</h2>
                <?php if (!$products): ?>
                    <p>Aucun produit pour le moment.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Nom</th>
                                <th>Categorie</th>
                                <th>Prix</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <img class="thumb" src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    </td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                                    <td>$<?php echo htmlspecialchars((string)$product['price']); ?></td>
                                    <td>
                                        <a class="button alt small" href="account.php?edit=<?php echo (int)$product['id']; ?>">Modifier</a>
                                        <form class="inline" method="post" action="" onsubmit="return confirm('Supprimer ce produit ?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>">
                                            <button class="button danger small" type="submit">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="card full">
                <h2>Commandes recentes (<?php echo count($orders); ?>)</h2>
                <?php if (!$orders): ?>
                    <p>Aucune commande pour le moment.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Produit</th>
                                <th>Montant</th>
                                <th>Methode</th>
                                <th>Client</th>
                                <th>Statut</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>ORDER-<?php echo (int)$order['id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                                    <td>$<?php echo htmlspecialchars((string)$order['amount']); ?></td>
                                    <td><?php echo htmlspecialchars($order['payment_method']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($order['customer_name']); ?><br>
                                        <small><?php echo htmlspecialchars($order['customer_email']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($order['status']); ?></td>
                                    <td><?php echo htmlspecialchars((string)$order['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>
    </div>
</body>
</html>
