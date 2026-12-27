<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — DEVCORE IT Certificate System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 55%, #f8fafc 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #0f172a;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #bfdbfe;
            border-radius: 20px;
            padding: 34px 28px 28px;
            box-shadow: 0 20px 50px rgba(30, 64, 175, 0.12);
        }
        .brand { text-align: center; margin-bottom: 24px; }
        .brand-logo { display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px; }
        .brand h1 { font-size: 1.25rem; font-weight: 800; color: #1e3a8a; letter-spacing: -0.01em; }
        .brand p { font-size: 0.84rem; color: #64748b; margin-top: 4px; }
        .alert {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #b91c1c;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 16px;
        }
        .fg { margin-bottom: 16px; }
        .fg label { display: block; font-size: 0.82rem; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        .fg input {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 0.94rem;
            font-family: inherit;
            background: #f8fafc;
            outline: none;
        }
        .fg input:focus { border-color: #2563eb; background: #fff; box-shadow: 0 0 0 3px rgba(37,99,235,0.12); }
        .btn-login {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #2563eb, #1e40af);
            color: #fff;
            font-weight: 700;
            font-size: 0.96rem;
            cursor: pointer;
            font-family: inherit;
        }
        .verify-link {
            display: block;
            text-align: center;
            margin-top: 16px;
            font-size: 0.84rem;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
        }
        .devcore-footer {
            margin-top: 24px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #64748b;
            font-size: 0.8rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="brand">
            <h1 style="font-size:1.55rem;letter-spacing:-0.02em;"><span style="font-weight:900;color:#1e3a8a;">Dev</span><span style="font-weight:600;color:#2563eb;">Core</span></h1>
            <p>Admin Login</p>
        </div>

        <?php if ($error): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="fg">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>
            <div class="fg">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Masukkan password">
            </div>
            <button type="submit" class="btn-login">Masuk ke Dashboard Admin</button>
        </form>

        <a href="verify.php" class="verify-link">🔍 Halaman Verifikasi Keaslian Publik</a>
    </div>

    <footer class="devcore-footer">
        <span>Powered by <span style="color:#1e3a8a;"><strong style="font-weight:900;">Dev</strong>Core</span></span>
    </footer>
</body>
</html>
