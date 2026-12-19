<?php
/**
 * ResolveAI — Two-Layer AI Context Helpers (Global Platform + Company-Specific)
 */

declare(strict_types=1);

const RESOLVEAI_DEFAULT_GLOBAL_CONTEXT =
    "Be friendly, clear, and concise. Answer using the company's context first. " .
    "Never ask for passwords, card numbers, or API keys. " .
    "Give practical step-by-step help before escalating. " .
    "If the customer asks you to open, create, or fill a support ticket form (or gives their name/email/issue to submit), " .
    "set fill_form to true and populate ticket_draft with every detail available from the conversation.";

function ensure_ai_context_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS platform_settings (
          setting_key VARCHAR(64) PRIMARY KEY,
          setting_value TEXT NOT NULL,
          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );

    // Add workspaces.ai_context column if an existing DB doesn't have it yet
    $colCheck = $pdo->query("SHOW COLUMNS FROM workspaces LIKE 'ai_context'")->fetch();
    if (!$colCheck) {
        $pdo->exec('ALTER TABLE workspaces ADD COLUMN ai_context TEXT NULL AFTER welcome_message');
    }

    // Seed default global context row if missing
    $ins = $pdo->prepare(
        'INSERT IGNORE INTO platform_settings (setting_key, setting_value) VALUES (?, ?)'
    );
    $ins->execute(['global_ai_context', RESOLVEAI_DEFAULT_GLOBAL_CONTEXT]);

    $ready = true;
}

function get_global_ai_context(PDO $pdo): string
{
    ensure_ai_context_schema($pdo);
    $stmt = $pdo->prepare('SELECT setting_value FROM platform_settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute(['global_ai_context']);
    $val = $stmt->fetchColumn();
    $text = is_string($val) ? trim($val) : '';
    return $text !== '' ? $text : RESOLVEAI_DEFAULT_GLOBAL_CONTEXT;
}

function set_global_ai_context(PDO $pdo, string $context): void
{
    ensure_ai_context_schema($pdo);
    $stmt = $pdo->prepare(
        'INSERT INTO platform_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute(['global_ai_context', trim($context)]);
}
