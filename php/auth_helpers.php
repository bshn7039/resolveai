<?php
/**
 * ResolveAI — Authentication Security Helpers (Rate Limiting & Password Reset Tokens)
 */

declare(strict_types=1);

function ensure_auth_tables(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS password_resets (
          id INT AUTO_INCREMENT PRIMARY KEY,
          user_id INT NOT NULL,
          token_hash CHAR(64) NOT NULL UNIQUE,
          expires_at DATETIME NOT NULL,
          used_at DATETIME NULL,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS login_attempts (
          id INT AUTO_INCREMENT PRIMARY KEY,
          email VARCHAR(120) NOT NULL,
          ip_address VARCHAR(45) NOT NULL,
          attempted_at DATETIME NOT NULL,
          INDEX idx_attempts_email_time (email, attempted_at),
          INDEX idx_attempts_ip_time (ip_address, attempted_at)
        ) ENGINE=InnoDB'
    );

    $initialized = true;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
}

/**
 * Returns remaining lockout minutes (0 if allowed).
 * Locks after 5 failed attempts in the last 15 minutes for the same email or IP.
 */
function login_lockout_minutes(PDO $pdo, string $email): int
{
    ensure_auth_tables($pdo);
    $windowStart = (new DateTimeImmutable())->modify('-15 minutes')->format('Y-m-d H:i:s');
    $ip = client_ip();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS cnt, MIN(attempted_at) AS oldest
         FROM login_attempts
         WHERE attempted_at >= ? AND (email = ? OR ip_address = ?)'
    );
    $stmt->execute([$windowStart, $email, $ip]);
    $row = $stmt->fetch();

    if (!$row || (int) $row['cnt'] < 5) {
        return 0;
    }

    $oldestTs = strtotime((string) $row['oldest']);
    if ($oldestTs === false) {
        return 15;
    }
    $unlockTs = $oldestTs + 900;
    $remaining = (int) ceil(($unlockTs - time()) / 60);
    return max(1, $remaining);
}

function record_failed_login(PDO $pdo, string $email): void
{
    ensure_auth_tables($pdo);
    $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare('INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (?, ?, ?)');
    $stmt->execute([$email, client_ip(), $now]);
}

function clear_failed_logins(PDO $pdo, string $email): void
{
    ensure_auth_tables($pdo);
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE email = ?');
    $stmt->execute([$email]);
}

function create_password_reset_token(PDO $pdo, int $userId): string
{
    ensure_auth_tables($pdo);
    // Invalidate any previous unused tokens for this user
    $cleanup = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?');
    $cleanup->execute([$userId]);

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = (new DateTimeImmutable())->modify('+30 minutes')->format('Y-m-d H:i:s');

    $ins = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
    $ins->execute([$userId, $tokenHash, $expiresAt]);

    return $rawToken;
}

function find_valid_reset_record(PDO $pdo, string $rawToken): ?array
{
    ensure_auth_tables($pdo);
    if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
        return null;
    }

    $tokenHash = hash('sha256', $rawToken);
    $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');

    $stmt = $pdo->prepare(
        'SELECT pr.id AS reset_id, pr.user_id, u.email, u.full_name
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > ?
         LIMIT 1'
    );
    $stmt->execute([$tokenHash, $now]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function is_local_request(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $hostOnly = explode(':', $host)[0];
    return in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true);
}
