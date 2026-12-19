<?php
/**
 * ResolveAI — Multi-Tenant Session, CSRF & 3-Role Authorization Helpers
 */

declare(strict_types=1);

function start_secure_session(int $lifetime = 0): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => $lifetime,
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

function current_role(): string
{
    return (string) ($_SESSION['role'] ?? '');
}

function is_platform_admin(): bool
{
    return current_role() === 'platform_admin';
}

function is_business_manager(): bool
{
    return current_role() === 'business_manager';
}

function is_customer(): bool
{
    return current_role() === 'customer';
}

function is_manager_or_admin(): bool
{
    return is_platform_admin() || is_business_manager();
}

function home_for_role(): string
{
    if (is_platform_admin()) {
        return 'admin.php';
    }
    if (is_business_manager()) {
        return 'dashboard.php';
    }
    $slug = (string) ($_SESSION['workspace_slug'] ?? '');
    return $slug !== '' ? 'portal.php?workspace=' . rawurlencode($slug) : 'portal.php';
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

function require_role(array $allowedRoles): void
{
    require_auth();
    if (!in_array(current_role(), $allowedRoles, true)) {
        http_response_code(403);
        exit('Access denied for your account role.');
    }
}
