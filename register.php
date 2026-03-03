<?php
session_start();
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $checkStmt->execute([$email]);

        if ($checkStmt->fetch()) {
            $error = 'Email already registered.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $insertStmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
            $insertStmt->execute([$name, $email, $hashedPassword, 'customer']);

            $success = 'Registration successful. You can now log in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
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
            --ok-bg: #ecfff1;
            --ok-text: #116437;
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
        .success { background: var(--ok-bg); color: var(--ok-text); }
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
        <h1>Register</h1>
        <p class="subtitle">Create your account to access the dashboard.</p>

        <?php if ($error !== ''): ?>
            <div class="msg error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="msg success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Create Account</button>
        </form>

        <div class="link">
            Already have an account? <a href="login.php">Login</a>
        </div>
    </div>
</body>
</html>
