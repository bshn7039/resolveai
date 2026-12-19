<?php
/**
 * ResolveAI — CORS-Enabled AI Chatbot Endpoint (2-Layer Context + Auto-Fill Form Support)
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ai_context.php';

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

ensure_ai_context_schema($pdo);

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
    $stmt = $pdo->prepare('SELECT id, name, slug, product_name, ai_context, is_active FROM workspaces WHERE id = ?');
    $stmt->execute([$workspaceId]);
} elseif ($workspaceSlug !== '') {
    $stmt = $pdo->prepare('SELECT id, name, slug, product_name, ai_context, is_active FROM workspaces WHERE slug = ?');
    $stmt->execute([$workspaceSlug]);
} else {
    $stmt = $pdo->query('SELECT id, name, slug, product_name, ai_context, is_active FROM workspaces WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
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
$history = is_array($input['history'] ?? null) ? array_slice($input['history'], -10) : [];

if ($message === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a message.']);
    exit;
}

$globalContext = get_global_ai_context($pdo);
$companyContext = trim((string) ($ws['ai_context'] ?? ''));

$baseFlask = rtrim(getenv('RESOLVEAI_FLASK_BASE_URL') ?: 'http://127.0.0.1:5000', '/');
$endpoint = $baseFlask . '/portal-chat';
$payload = [
    'message'         => $message,
    'business'        => (string) $ws['name'],
    'product_name'    => (string) $ws['product_name'],
    'global_context'  => $globalContext,
    'company_context' => $companyContext,
    'history'         => $history,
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
        CURLOPT_TIMEOUT        => 20,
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

// Local rule-based fallback when Flask service is offline
$lower = strtolower($message);
$category = 'Other';
$priority = 'Medium';

if (preg_match('/invoice|billing|payment|subscription|charge|refund/', $lower)) {
    $category = 'Billing';
} elseif (preg_match('/password|login|locked|access|account|sign in/', $lower)) {
    $category = 'Account';
} elseif (preg_match('/bug|error|broken|app|order|product|not working/', $lower)) {
    $category = 'Product';
}

if (preg_match('/production|outage|critical|all users|entire|down|p1/', $lower)) {
    $priority = 'Critical';
} elseif (preg_match('/urgent|failing|broken|blocked|timeout/', $lower)) {
    $priority = 'High';
}

$fillForm = (bool) preg_match('/\b(fill|create|open|submit|raise|file|log)\b.*\b(form|ticket|issue)\b|\bfill it\b|\bopen ticket\b/i', $message);
$emailMatch = '';
if (preg_match('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $message, $em)) {
    $emailMatch = strtolower($em[0]);
}

echo json_encode([
    'reply'              => $fillForm
        ? "I've pre-filled the {$ws['name']} support ticket form with your details. Please review it and click Submit Ticket."
        : "Quick steps for {$ws['product_name']}:\n1. Refresh your session and try again.\n2. Note any error message you see.\n3. Ask me to \"fill the ticket form\" whenever you want the {$ws['name']} team to help.",
    'fill_form'          => $fillForm,
    'ticket_draft'       => [
        'full_name'   => '',
        'email'       => $emailMatch,
        'title'       => mb_substr($message, 0, 72),
        'category'    => $category,
        'priority'    => $priority,
        'description' => $message,
        'location'    => '',
    ],
    'suggested_category' => $category,
    'suggested_priority' => $priority,
    'source'             => 'php-fallback',
]);
