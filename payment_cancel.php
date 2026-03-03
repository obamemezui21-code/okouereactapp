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
    <title>Paiement annule</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fff7f7; margin: 0; }
        .box { width: min(560px, 92%); margin: 60px auto; background: #fff; border: 1px solid #fecaca; border-radius: 12px; padding: 20px; }
        h1 { margin-top: 0; color: #991b1b; }
        a { display: inline-block; margin-top: 10px; text-decoration: none; background: #991b1b; color: #fff; padding: 10px 14px; border-radius: 999px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Paiement annule</h1>
        <p>Le paiement n'a pas ete finalise.</p>
        <?php if ($orderId > 0): ?><p>Reference commande: <strong>ORDER-<?php echo $orderId; ?></strong></p><?php endif; ?>
        <a href="payment.php<?php echo $orderId > 0 ? '?order_id=' . $orderId : ''; ?>">Reessayer</a>
    </div>
</body>
</html>
