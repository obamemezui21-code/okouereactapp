<?php
declare(strict_types=1);

session_start();
$orderId = (int)($_GET['order_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement reussi</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f8f4; margin: 0; }
        .box { width: min(560px, 92%); margin: 60px auto; background: #fff; border: 1px solid #d1fae5; border-radius: 12px; padding: 20px; }
        h1 { margin-top: 0; color: #065f46; }
        a { display: inline-block; margin-top: 10px; text-decoration: none; background: #065f46; color: #fff; padding: 10px 14px; border-radius: 999px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Paiement valide</h1>
        <p>Merci. Votre paiement a ete valide.</p>
        <?php if ($orderId > 0): ?><p>Reference commande: <strong>ORDER-<?php echo $orderId; ?></strong></p><?php endif; ?>
        <a href="index.html">Retour a la boutique</a>
    </div>
</body>
</html>
