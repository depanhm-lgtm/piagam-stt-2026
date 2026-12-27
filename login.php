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
            <div class="brand-logo">
                <svg width="56" height="56" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect width="64" height="64" rx="16" fill="url(#dcGrad)"/>
                    <path d="M18 22L28 32L18 42M32 42H46" stroke="#ffffff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="45" cy="22" r="4" fill="#60a5fa"/>
                    <defs><linearGradient id="dcGrad" x1="0" y1="0" x2="64" y2="64"><stop stop-color="#1e3a8a"/><stop offset="1" stop-color="#2563eb"/></linearGradient></defs>
                </svg>
            </div>
            <h1>DEVCORE IT • Admin Portal</h1>
            <p>Sistem Manajemen &amp; Generator Piagam Digital</p>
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
        <svg width="20" height="20" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="64" height="64" rx="14" fill="#1e3a8a"/>
            <path d="M18 22L28 32L18 42M32 42H46" stroke="#ffffff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>Powered by <strong style="color:#1e3a8a;">DEVCORE IT</strong> • Digital Certificate System</span>
    </footer>
</body>
</html>
