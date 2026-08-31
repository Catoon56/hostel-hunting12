<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function is_vendor(): bool {
    return is_logged_in() && $_SESSION['user']['role'] === 'vendor';
}

function is_student(): bool {
    return is_logged_in() && $_SESSION['user']['role'] === 'student';
}

function is_admin(): bool {
    return is_logged_in() && $_SESSION['user']['role'] === 'admin';
}

/** Redirect to login if the required role doesn't match. Call at the top of a page. */
function require_role(string $role): void {
    if (!is_logged_in() || $_SESSION['user']['role'] !== $role) {
        header('Location: index.php?page=login&error=unauthorized');
        exit;
    }
    if ($role === 'vendor' && ($_SESSION['user']['status'] ?? 'active') === 'suspended') {
        $_SESSION['flash']['error'] = 'Your vendor account has been suspended by the administrator.';
        header('Location: index.php?page=home');
        exit;
    }
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: index.php?page=login');
        exit;
    }
}

/** Create the security/audit tables on existing installations without a manual migration. */
function ensure_security_tables(): void {
    static $ready = false;
    if ($ready) return;
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(150) NOT NULL,
        user_id INT NULL,
        successful TINYINT(1) NOT NULL DEFAULT 0,
        ip_address VARCHAR(45) NULL,
        attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_login_attempts_email_time (email, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        alert_type VARCHAR(60) NOT NULL,
        message VARCHAR(500) NOT NULL,
        related_email VARCHAR(150) NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_admin_alerts_read_time (is_read, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        event_type VARCHAR(80) NOT NULL,
        details VARCHAR(500) NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_system_logs_time (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ready = true;
}

function client_ip(): string {
    return substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
}

function system_log(string $eventType, string $details = '', ?int $userId = null): void {
    ensure_security_tables();
    $stmt = db()->prepare('INSERT INTO system_logs (user_id, event_type, details, ip_address) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $eventType, substr($details, 0, 500), client_ip()]);
}

function register_user(string $name, string $email, string $phone, string $password, string $role): array {
    $pdo = db();
    ensure_vendor_approval_schema();

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'error' => 'An account with that email already exists.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $isVendor = $role === 'vendor' ? 1 : 0;

    $status = $role === 'vendor' ? 'pending' : 'active';
    $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role, is_vendor, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $phone, $hash, $role, $isVendor, $status]);

    return ['success' => true, 'id' => $pdo->lastInsertId()];
}

function login_user(string $email, string $password): array {
    $pdo = db();
    ensure_security_tables();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $attempt = $pdo->prepare('INSERT INTO login_attempts (email, user_id, successful, ip_address) VALUES (?, ?, 0, ?)');
        $attempt->execute([$email, $user['id'] ?? null, client_ip()]);
        $failed = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = ? AND successful = 0 AND attempted_at > COALESCE((SELECT MAX(attempted_at) FROM login_attempts s WHERE s.email = ? AND s.successful = 1), '1970-01-01')");
        $failed->execute([$email, $email]);
        $count = (int)$failed->fetchColumn();
        if ($count === 3) {
            $alert = $pdo->prepare('INSERT INTO admin_alerts (alert_type, message, related_email) VALUES (?, ?, ?)');
            $alert->execute(['failed_login', 'Three consecutive failed login attempts were detected for ' . $email . '.', $email]);
            system_log('security_alert', 'Three failed login attempts for ' . $email, $user['id'] ?? null);
        }
        return ['success' => false, 'error' => 'Invalid email or password.'];
    }

    if ($user['status'] === 'suspended') {
        return ['success' => false, 'error' => 'This account has been suspended.'];
    }

    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    $attempt = $pdo->prepare('INSERT INTO login_attempts (email, user_id, successful, ip_address) VALUES (?, ?, 1, ?)');
    $attempt->execute([$email, $user['id'], client_ip()]);
    system_log('login_success', 'Successful ' . $user['role'] . ' login.', (int)$user['id']);

    return ['success' => true, 'user' => $user];
}

function logout_user(): void {
    if (is_logged_in()) system_log('logout', 'User signed out.', (int)current_user()['id']);
    $_SESSION = [];
    session_destroy();
}
