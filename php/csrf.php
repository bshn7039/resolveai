<?php
/**
 * ResolveAI — Session, CSRF, Role Authorization & Escaping Helpers
 */

declare(strict_types=1);

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_staff(): bool
{
    return in_array((string) ($_SESSION['role'] ?? ''), ['agent', 'admin'], true);
}

function is_admin(): bool
{
    return (string) ($_SESSION['role'] ?? '') === 'admin';
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    start_secure_session();
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_auth(): void
{
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}
