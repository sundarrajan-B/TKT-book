<?php
require_once __DIR__ . '/config.php';

function session_start_safe(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function is_logged_in(): bool {
    session_start_safe();
    return isset($_SESSION['user_id']);
}

function is_admin(): bool {
    session_start_safe();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /TKT_book/login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        header('Location: /TKT_book/index.php');
        exit;
    }
}

function login_user(string $email, string $password): array {
    $st = db()->prepare("SELECT * FROM users WHERE email=? AND status='active' LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();
    if (!$user || $user['password'] !== $password) {
        return ['ok' => false, 'msg' => 'Invalid email or password.'];
    }
    session_start_safe();
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['role']       = $user['role'];
    audit('LOGIN', 'users', $user['id']);
    return ['ok' => true, 'role' => $user['role']];
}

function logout_user(): void {
    session_start_safe();
    audit('LOGOUT', 'users', $_SESSION['user_id'] ?? 0);
    session_destroy();
    header('Location: /TKT_book/login.php');
    exit;
}

function register_user(string $name, string $email, string $password, string $phone): array {
    $st = db()->prepare("SELECT id FROM users WHERE email=?");
    $st->execute([$email]);
    if ($st->fetch()) return ['ok' => false, 'msg' => 'Email already registered.'];
    $ins = db()->prepare("INSERT INTO users (name,email,password,phone) VALUES(?,?,?,?)");
    $ins->execute([$name, $email, $password, $phone]);
    audit('REGISTER', 'users', (int)db()->lastInsertId());
    return ['ok' => true];
}
?>