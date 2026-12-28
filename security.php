<?php
// security.php - Shared security helpers for ZIYA Designs (auth, CSRF, sessions, uploads, XSS, rate limiting)

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'security.php') {
    http_response_code(403);
    exit('Forbidden');
}

function ziya_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((string)($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return false;
}

function ziya_is_local_request(): bool
{
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    return in_array($remote, ['127.0.0.1', '::1'], true);
}

function ziya_start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => ziya_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

function ziya_send_security_headers(bool $noCache = false): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    if ($noCache) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ziya_csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function ziya_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(ziya_csrf_token()) . '">';
}

function ziya_verify_csrf(?string $token = null): bool
{
    if ($token === null) {
        $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    }
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
}

function ziya_safe_url(?string $url): string
{
    $url = trim((string)$url);
    if ($url === '') {
        return '';
    }

    // Reject control chars and protocol-relative URLs
    if (preg_match('/[\x00-\x1f\x7f]/', $url) || strpos($url, '//') === 0) {
        return '';
    }

    // Allow safe local relative image paths (uploads/ or root image files) without traversal
    if (strpos($url, '..') === false && preg_match('#^(uploads/[A-Za-z0-9._\-/]+|[A-Za-z0-9._\-]+)\.(png|jpe?g|webp|gif)$#i', $url)) {
        return $url;
    }

    // Allow only http/https absolute URLs
    if (filter_var($url, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if ($scheme === 'http' || $scheme === 'https') {
            return $url;
        }
    }

    return '';
}

function ziya_ensure_security_tables(PDO $pdo): void
{
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip_address TEXT NOT NULL,
            username TEXT NOT NULL,
            attempt_time INTEGER NOT NULL
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_login_attempts_ip_user_time ON login_attempts (ip_address, username, attempt_time)");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            username VARCHAR(100) NOT NULL,
            attempt_time INT NOT NULL,
            INDEX idx_login_attempts_ip_user_time (ip_address, username, attempt_time)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

function ziya_admin_count(PDO $pdo): int
{
    return (int)$pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
}

function ziya_login_lockout_remaining(PDO $pdo, string $ip, string $username): int
{
    $window = 900; // 15 minutes
    $now = time();
    $cutoff = $now - $window;

    $stmt = $pdo->prepare("SELECT COUNT(*), MIN(attempt_time) FROM login_attempts WHERE ip_address = ? AND username = ? AND attempt_time >= ?");
    $stmt->execute([$ip, $username, $cutoff]);
    [$userFails, $oldestUserFail] = $stmt->fetch(PDO::FETCH_NUM);

    if ((int)$userFails >= 5 && $oldestUserFail) {
        return max(1, ((int)$oldestUserFail + $window) - $now);
    }

    $stmtIp = $pdo->prepare("SELECT COUNT(*), MIN(attempt_time) FROM login_attempts WHERE ip_address = ? AND attempt_time >= ?");
    $stmtIp->execute([$ip, $cutoff]);
    [$ipFails, $oldestIpFail] = $stmtIp->fetch(PDO::FETCH_NUM);

    if ((int)$ipFails >= 15 && $oldestIpFail) {
        return max(1, ((int)$oldestIpFail + $window) - $now);
    }

    return 0;
}

function ziya_record_failed_login(PDO $pdo, string $ip, string $username): void
{
    $now = time();
    $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, username, attempt_time) VALUES (?, ?, ?)");
    $stmt->execute([substr($ip, 0, 45), substr($username, 0, 100), $now]);

    // Prune stale attempts older than 24 hours
    $prune = $pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < ?");
    $prune->execute([$now - 86400]);
}

function ziya_clear_login_attempts(PDO $pdo, string $ip, string $username): void
{
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND username = ?");
    $stmt->execute([substr($ip, 0, 45), substr($username, 0, 100)]);
}

function ziya_complete_admin_login(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_username'] = (string)$admin['username'];
    $_SESSION['admin_login_time'] = time();
    $_SESSION['admin_last_activity'] = time();
    $_SESSION['admin_ua_hash'] = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function ziya_logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function ziya_is_admin_session_valid(): bool
{
    if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return false;
    }
    if (empty($_SESSION['admin_id']) || (int)$_SESSION['admin_id'] <= 0) {
        return false;
    }

    $now = time();
    $idleTimeout = 1800;     // 30 minutes
    $absoluteTimeout = 28800; // 8 hours

    if (($now - (int)($_SESSION['admin_last_activity'] ?? 0)) > $idleTimeout) {
        return false;
    }
    if (($now - (int)($_SESSION['admin_login_time'] ?? 0)) > $absoluteTimeout) {
        return false;
    }

    $expectedUa = (string)($_SESSION['admin_ua_hash'] ?? '');
    $currentUa = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if ($expectedUa === '' || !hash_equals($expectedUa, $currentUa)) {
        return false;
    }

    $_SESSION['admin_last_activity'] = $now;
    return true;
}

function ziya_require_admin(): void
{
    if (!ziya_is_admin_session_valid()) {
        $wasLoggedIn = !empty($_SESSION['admin_logged_in']);
        ziya_logout_admin();
        header('Location: ' . ($wasLoggedIn ? 'admin_login.php?timeout=1' : 'admin_login.php'));
        exit;
    }
}

function ziya_handle_image_upload(array $file, string $prefix, ?string &$errorMsg = null): ?string
{
    $errorMsg = null;

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'Image upload failed (code ' . (int)$file['error'] . ').';
        return null;
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        $errorMsg = 'Image must be between 1 byte and 5 MB.';
        return null;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        $errorMsg = 'Invalid upload source.';
        return null;
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowedExts, true)) {
        $errorMsg = 'Only JPG, JPEG, PNG, WEBP, and GIF images are allowed.';
        return null;
    }

    $mimeMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string)finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    } elseif (function_exists('mime_content_type')) {
        $mime = (string)mime_content_type($file['tmp_name']);
    }

    if (!isset($mimeMap[$mime])) {
        $errorMsg = 'Uploaded file is not a valid image type.';
        return null;
    }

    if (@getimagesize($file['tmp_name']) === false) {
        $errorMsg = 'Uploaded file failed image verification.';
        return null;
    }

    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        $errorMsg = 'Could not create uploads directory.';
        return null;
    }

    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix);
    $filename = $safePrefix . bin2hex(random_bytes(12)) . '.' . $mimeMap[$mime];
    $dest = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $errorMsg = 'Failed to save uploaded image.';
        return null;
    }

    return 'uploads/' . $filename;
}

function ziya_ensure_reviews_table(PDO $pdo): void
{
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER DEFAULT NULL,
            customer_name TEXT NOT NULL,
            rating INTEGER NOT NULL,
            comment TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'Approved',
            visitor_ip TEXT DEFAULT '',
            created_ts INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_reviews_product_status ON reviews (product_id, status, id)");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT DEFAULT NULL,
            customer_name VARCHAR(120) NOT NULL,
            rating TINYINT NOT NULL,
            comment TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Approved',
            visitor_ip VARCHAR(45) DEFAULT '',
            created_ts INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_reviews_product_status (product_id, status, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

function ziya_can_submit_review(PDO $pdo, string $ip): bool
{
    $cutoff = time() - 600; // max 5 reviews per IP per 10 minutes
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE visitor_ip = ? AND created_ts >= ?");
    $stmt->execute([substr($ip, 0, 45), $cutoff]);
    return (int)$stmt->fetchColumn() < 5;
}

function ziya_recalculate_product_rating(PDO $pdo, int $productId): void
{
    if ($productId <= 0) {
        return;
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_rating FROM reviews WHERE product_id = ? AND status = 'Approved'");
    $stmt->execute([$productId]);
    $row = $stmt->fetch();

    $count = (int)($row['cnt'] ?? 0);
    $avg = $count > 0 ? round((float)$row['avg_rating'], 1) : 0.0;

    $upd = $pdo->prepare("UPDATE products SET rating = ?, review_count = ? WHERE id = ?");
    $upd->execute([$avg, $count, $productId]);
}

function ziya_render_stars(float $rating): string
{
    $rating = max(0.0, min(5.0, $rating));
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i - 0.25) {
            $html .= '<i class="fas fa-star"></i>';
        } elseif ($rating >= $i - 0.75) {
            $html .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $html .= '<i class="far fa-star"></i>';
        }
    }
    return $html;
}
