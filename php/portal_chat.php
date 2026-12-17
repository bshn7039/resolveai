<?php
/**
 * ResolveAI — CORS-Enabled AI Chatbot & Deflection Endpoint (Used by portal.php & widget.js)
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '{}', true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON body']);
    exit;
}

$workspaceId = (int) ($input['workspace_id'] ?? 0);
$workspaceSlug = trim((string) ($input['workspace'] ?? ''));

if ($workspaceId > 0) {
    $stmt = $pdo->prepare('SELECT id, name, slug, product_name, is_active FROM workspaces WHERE id = ?');
    $stmt->execute([$workspaceId]);
} else {
    $stmt = $pdo->prepare('SELECT id, name, slug, product_name, is_active FROM workspaces WHERE slug = ?');
    $stmt->execute([$workspaceSlug !== '' ? $workspaceSlug : 'acme-cloud']);
}
$ws = $stmt->fetch();

if (!$ws || (int) $ws['is_active'] !== 1) {
    http_response_code(404);
    echo json_encode(['error' => 'Support workspace is unavailable.']);
    exit;
}

$resolvedWsId = (int) $ws['id'];
$action = (string) ($input['action'] ?? 'chat');

if ($action === 'deflect') {
    $upd = $pdo->prepare('UPDATE workspaces SET deflections_count = deflections_count + 1 WHERE id = ?');
    $upd->execute([$resolvedWsId]);
    echo json_encode(['ok' => true, 'message' => 'Glad our AI assistant resolved your issue!']);
    exit;
}

$message = trim((string) ($input['message'] ?? ''));
$history = is_array($input['history'] ?? null) ? array_slice($input['history'], -8) : [];

if ($message === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a message.']);
    exit;
}

$baseFlask = rtrim(getenv('RESOLVEAI_FLASK_BASE_URL') ?: 'http://127.0.0.1:5000', '/');
$endpoint = $baseFlask . '/portal-chat';
$payload = [
    'message'      => $message,
    'business'     => (string) $ws['name'],
    'product_name' => (string) $ws['product_name'],
    'history'      => $history,
];

$responseBody = null;
$httpCode = 0;

if (function_exists('curl_init')) {
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 16,
    ]);
    $res = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (is_string($res) && $httpCode >= 200 && $httpCode < 500) {
        $responseBody = $res;
    }
}

if ($responseBody !== null) {
    http_response_code($httpCode);
    echo $responseBody;
    exit;
}

$lower = strtolower($message);
$category = 'Other';
$priority = 'Medium';

if (preg_match('/vpn|wifi|wi-fi|lan|network|tunnel|dns|gateway/', $lower)) {
    $category = 'Network & VPN';
} elseif (preg_match('/sso|saml|okta|password|login|mfa|locked|access/', $lower)) {
    $category = 'Access & SSO';
} elseif (preg_match('/invoice|billing|stripe|webhook|payment|subscription/', $lower)) {
    $category = 'Billing & Ops';
} elseif (preg_match('/macbook|laptop|mdm|printer|monitor|hardware|device/', $lower)) {
    $category = 'Hardware & Devices';
} elseif (preg_match('/software|api|app|export|audit|crash|502|500/', $lower)) {
    $category = 'Software & SaaS';
}

if (preg_match('/production|outage|critical|all users|entire|down|p1/', $lower)) {
    $priority = 'Critical';
} elseif (preg_match('/urgent|failing|broken|blocked|timeout/', $lower)) {
    $priority = 'High';
}

echo json_encode([
    'reply'              => "Quick steps for {$ws['product_name']}:\n1. Refresh your session and check service status.\n2. Verify credentials or recent config changes.\n3. Need human support? Click \"Open Ticket\" to reach the {$ws['name']} team.",
    'suggested_category' => $category,
    'suggested_priority' => $priority,
    'source'             => 'php-fallback',
]);
