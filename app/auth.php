<?php
// Sessions, login, roles.

const LOGIN_MAX_FAILURES = 5;
const LOGIN_LOCK_MINUTES = 15;

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('tmsid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() . '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(bool $reload = false): ?array
{
    static $user = false;
    if ($user !== false && !$reload) {
        return $user;
    }
    $id = (int)($_SESSION['uid'] ?? 0);
    $user = $id ? q_one("SELECT id, name, email, phone, role, status FROM users WHERE id = ? AND status = 'approved'", [$id]) : null;
    if ($id && !$user) {
        unset($_SESSION['uid']);
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Please log in to continue.');
        redirect('login');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        forbidden('This page is for club admins.');
    }
    return $u;
}

function admin_exists(): bool
{
    return (int)q_val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'approved'") > 0;
}

function normalise_email(string $email): string
{
    return mb_strtolower(trim($email));
}

/** Returns null on success or a user-facing error message. */
function attempt_login(string $email, string $password): ?string
{
    $email = normalise_email($email);
    $fails = (int)q_val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND failed_at > (NOW() - INTERVAL ' . LOGIN_LOCK_MINUTES . ' MINUTE)', [$email]);
    if ($fails >= LOGIN_MAX_FAILURES) {
        return 'Too many failed attempts. Try again in ' . LOGIN_LOCK_MINUTES . ' minutes.';
    }
    $u = q_one('SELECT id, password_hash, status FROM users WHERE email = ?', [$email]);
    if (!$u || !password_verify($password, $u['password_hash'])) {
        q('INSERT INTO login_attempts (email) VALUES (?)', [$email]);
        return 'Email or password is incorrect.';
    }
    if ($u['status'] === 'pending') {
        return 'Your registration is awaiting approval by a club admin.';
    }
    if ($u['status'] === 'rejected') {
        return 'Your registration was not approved. Please contact the club.';
    }
    q('DELETE FROM login_attempts WHERE email = ?', [$email]);
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    return null;
}

function logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Validates registration input; returns list of error messages. */
function registration_errors(string $name, string $email, string $password, string $confirm): array
{
    $err = [];
    if (mb_strlen($name) < 2) {
        $err[] = 'Enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $err[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $err[] = 'The two passwords do not match.';
    }
    return $err;
}
