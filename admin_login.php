<?php
require_once 'security.php';
ziya_start_secure_session();
ziya_send_security_headers(true);
require_once 'db.php';

ziya_ensure_security_tables($pdo);

if (ziya_is_admin_session_valid()) {
    header('Location: admin.php');
    exit;
}

$error = '';
$notice = '';
if (isset($_GET['timeout'])) {
    $notice = 'Your session expired. Please sign in again.';
} elseif (isset($_GET['logged_out'])) {
    $notice = 'You have been logged out safely.';
}

$adminCount = ziya_admin_count($pdo);
$isSetupMode = ($adminCount === 0);
$isLocal = ziya_is_local_request();
$hasSetupKey = defined('ADMIN_SETUP_KEY') && is_string(ADMIN_SETUP_KEY) && strlen(ADMIN_SETUP_KEY) >= 12;
$canRunSetup = $isSetupMode && ($isLocal || $hasSetupKey);

$clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ziya_verify_csrf()) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } elseif ($isSetupMode) {
        if (!$canRunSetup) {
            $error = 'Initial admin setup is disabled on this server until ADMIN_SETUP_KEY is configured in db.php (or an admin account is imported into admin_users).';
        } else {
            $setupKey = isset($_POST['setup_key']) && is_string($_POST['setup_key']) ? $_POST['setup_key'] : '';
            $username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
            $confirm = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

            if (!$isLocal && !hash_equals(ADMIN_SETUP_KEY, $setupKey)) {
                $error = 'Invalid setup key.';
            } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
                $error = 'Username must be 3–50 characters using only letters, numbers, dot, underscore, or hyphen.';
            } elseif (strlen($password) < 10) {
                $error = 'Password must be at least 10 characters long.';
            } elseif (!hash_equals($password, $confirm)) {
                $error = 'Passwords do not match.';
            } else {
                // Re-check inside transaction/before insert to prevent duplicate race
                if (ziya_admin_count($pdo) > 0) {
                    $error = 'An admin account already exists. Please log in.';
                    $isSetupMode = false;
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO admin_users (username, password_hash) VALUES (?, ?)");
                    $stmt->execute([$username, $hash]);
                    $newId = (int)$pdo->lastInsertId();

                    ziya_complete_admin_login(['id' => $newId, 'username' => $username]);
                    header('Location: admin.php?tab=security');
                    exit;
                }
            }
        }
    } else {
        $username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

        $lockRemaining = ziya_login_lockout_remaining($pdo, $clientIp, $username);
        if ($lockRemaining > 0) {
            $minutes = (int)ceil($lockRemaining / 60);
            $error = 'Too many failed login attempts. Please wait ' . $minutes . ' minute(s) and try again.';
        } elseif ($username === '' || $password === '' || strlen($username) > 100 || strlen($password) > 1024) {
            $error = 'Invalid username or password.';
        } else {
            $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            // Always run password_verify() to reduce timing differences between valid and invalid usernames
            $dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
            $hashToCheck = $admin ? (string)$admin['password_hash'] : $dummyHash;
            $passwordOk = password_verify($password, $hashToCheck);

            if ($admin && $passwordOk) {
                ziya_clear_login_attempts($pdo, $clientIp, $username);

                if (password_needs_rehash((string)$admin['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $rehash = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
                    $rehash->execute([$newHash, (int)$admin['id']]);
                }

                ziya_complete_admin_login($admin);
                header('Location: admin.php');
                exit;
            } else {
                ziya_record_failed_login($pdo, $clientIp, $username);
                $error = 'Invalid username or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isSetupMode ? 'Admin Setup' : 'Admin Login' ?> - ZIYA Designs</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Poppins:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #000000;
            --light: #ffffff;
            --border-radius: 12px;
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f8f8;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }

        .login-card {
            background: var(--light);
            padding: 36px 32px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 420px;
            text-align: center;
        }

        h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.3rem;
            margin: 0 0 10px;
            color: var(--primary);
        }

        .subtitle {
            font-size: 0.85rem;
            color: #666;
            margin: 0 0 24px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 18px;
            text-align: left;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 0.88rem;
        }

        input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: inherit;
            font-size: 16px;
        }

        input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 8px;
            font-size: 0.95rem;
        }

        .btn:hover {
            opacity: 0.85;
            transform: translateY(-1px);
        }

        .error {
            color: #c0392b;
            background: #fdeaea;
            padding: 10px 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-size: 0.85rem;
            text-align: left;
        }

        .notice {
            color: #1f5c8b;
            background: #eaf4fc;
            padding: 10px 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-size: 0.85rem;
            text-align: left;
        }

        .setup-help {
            text-align: left;
            font-size: 0.84rem;
            color: #555;
            background: #f6f6f6;
            padding: 14px;
            border-radius: 8px;
            line-height: 1.6;
        }

        .setup-help code {
            background: #eaeaea;
            padding: 2px 5px;
            border-radius: 4px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <?php if ($isSetupMode): ?>
            <h1>Create Admin</h1>
            <p class="subtitle">Set up your secure administrator account. This screen closes permanently once created.</p>
        <?php else: ?>
            <h1>Admin Login</h1>
        <?php endif; ?>

        <?php if ($notice): ?>
            <div class="notice"><?= h($notice) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>

        <?php if ($isSetupMode && !$canRunSetup): ?>
            <div class="setup-help">
                <strong>First-time setup is locked on live hosting.</strong><br>
                To create your first admin account safely:
                <ol style="padding-left: 18px; margin: 8px 0 0;">
                    <li>Add <code>define('ADMIN_SETUP_KEY', 'a-long-random-secret');</code> to <code>db.php</code> (12+ chars), then reload this page to finish setup — and remove that line afterward.</li>
                    <li>Or create your admin account locally first and import the <code>admin_users</code> row via phpMyAdmin.</li>
                </ol>
            </div>
        <?php elseif ($isSetupMode): ?>
            <form method="POST" autocomplete="off">
                <?= ziya_csrf_field() ?>
                <?php if (!$isLocal): ?>
                    <div class="form-group">
                        <label for="setup_key">Setup Key</label>
                        <input type="password" id="setup_key" name="setup_key" required autocomplete="off">
                    </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="username">Admin Username</label>
                    <input type="text" id="username" name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]{3,50}" autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password (min 10 characters)</label>
                    <input type="password" id="password" name="password" required minlength="10" maxlength="1024" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="10" maxlength="1024" autocomplete="new-password">
                </div>
                <button type="submit" class="btn">Create Secure Admin Account</button>
            </form>
        <?php else: ?>
            <form method="POST">
                <?= ziya_csrf_field() ?>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required maxlength="100" autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required maxlength="1024" autocomplete="current-password">
                </div>
                <button type="submit" class="btn">Login</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
