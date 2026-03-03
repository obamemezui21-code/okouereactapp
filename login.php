<?php
session_start();
require_once __DIR__ . '/config.php';

if (isset($_SESSION['user_id'])) {
    if (($_SESSION['user_role'] ?? '') === 'admin') {
        header('Location: account.php');
    } else {
        header('Location: index.html');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } else {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'] ?? 'customer';

            if (($_SESSION['user_role'] ?? 'customer') === 'admin') {
                header('Location: account.php');
            } else {
                header('Location: index.html');
            }
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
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
            --danger-bg: #ffeaea;
            --danger-text: #8a1230;
            --shadow: 0 14px 36px rgba(96, 41, 63, 0.12);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Manrope", "Segoe UI", sans-serif;
            color: var(--text);
            background: radial-gradient(circle at 10% -15%, var(--surface-soft), transparent 45%), var(--bg);
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 18px;
        }
        .container {
            width: min(460px, 100%);
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: var(--shadow);
            padding: 24px;
        }
        .logo-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }
        .logo-mark {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: var(--primary);
            color: #fff;
            font-weight: 800;
            font-size: 13px;
            letter-spacing: 0.04em;
        }
        .logo-text {
            font-family: "Playfair Display", Georgia, serif;
            font-size: 1.2rem;
            font-weight: 700;
        }
        h1 {
            margin: 0 0 4px;
            font-family: "Playfair Display", Georgia, serif;
        }
        .subtitle { margin: 0 0 14px; color: var(--muted); }
        label {
            display: block;
            margin: 10px 0 4px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--muted);
        }
        input {
            width: 100%;
            padding: 10px 11px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--surface-soft);
            color: var(--text);
        }
        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 18%, transparent);
        }
        button {
            width: 100%;
            margin-top: 14px;
            padding: 11px;
            border: 0;
            border-radius: 999px;
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: var(--primary-strong); }
        .msg { margin-bottom: 12px; padding: 10px; border-radius: 10px; }
        .error { background: var(--danger-bg); color: var(--danger-text); }
        .link { margin-top: 14px; text-align: center; color: var(--muted); }
        .link a { color: var(--primary); font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-wrap">
            <div class="logo-mark">DO</div>
            <div class="logo-text">Doctor Okoue</div>
        </div>
        <h1>Login</h1>
        <p class="subtitle">Connect to your dashboard.</p>

        <?php if ($error !== ''): ?>
            <div class="msg error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Login</button>
        </form>

        <div class="link">
            New here? <a href="register.php">Create account</a>
        </div>
    </div>
</body>
</html>
