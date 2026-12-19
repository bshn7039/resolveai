<?php
/**
 * ResolveAI — Server-Side Proxy to Python Flask + DeepSeek AI Service
 * Keeps DEEPSEEK_API_KEY on the server and avoids browser CORS issues.
 */

declare(strict_types=1);

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ai_context.php';

start_secure_session();
header('Content-Type: application/json; charset=UTF-8');
ensure_ai_context_schema($pdo);

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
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

$action = (string) ($input['action'] ?? 'chat');

if ($action === 'draft_reply' && !is_manager_or_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Only support agents or admins can generate reply drafts.']);
    exit;
}

$globalContext = get_global_ai_context($pdo);
$companyContext = '';
$wsId = (int) ($_SESSION['workspace_id'] ?? 0);
if ($wsId > 0) {
    $wsStmt = $pdo->prepare('SELECT ai_context FROM workspaces WHERE id = ? LIMIT 1');
    $wsStmt->execute([$wsId]);
    $companyContext = trim((string) ($wsStmt->fetchColumn() ?: ''));
}

$baseFlask = rtrim(getenv('RESOLVEAI_FLASK_BASE_URL') ?: 'http://127.0.0.1:5000', '/');

if ($action === 'draft_reply') {
    $title = trim((string) ($input['title'] ?? ''));
    $desc = trim((string) ($input['description'] ?? ''));
    if ($title === '' && $desc === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Ticket title or description required.']);
        exit;
    }
    $endpoint = $baseFlask . '/draft-reply';
    $payload = [
        'title'           => $title,
        'description'     => $desc,
        'category'        => (string) ($input['category'] ?? ''),
        'global_context'  => $globalContext,
        'company_context' => $companyContext,
    ];
} else {
    $message = trim((string) ($input['message'] ?? ''));
    if ($message === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Please enter an issue description.']);
        exit;
    }
    $endpoint = $baseFlask . '/chat';
    $payload = [
        'message'         => $message,
        'global_context'  => $globalContext,
        'company_context' => $companyContext,
    ];
}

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

// Local rule-based fallback when Flask service is offline
if ($action === 'draft_reply') {
    echo json_encode([
        'draft'  => "Hi,\n\nThank you for reporting this issue. Our engineering team has reviewed your ticket and started investigating. Please share any recent error logs or affected user emails so we can expedite resolution.\n\nBest regards,\nResolveAI Support",
        'source' => 'php-fallback',
    ]);
    exit;
}

$lower = strtolower((string) ($payload['message'] ?? ''));
$category = 'Other';
$productArea = 'Core Platform';

if (preg_match('/invoice|billing|payment|subscription|charge|refund/', $lower)) {
    $category = 'Billing';
    $productArea = 'Billing';
} elseif (preg_match('/password|login|locked|access|account|sign in/', $lower)) {
    $category = 'Account';
    $productArea = 'Account';
} elseif (preg_match('/bug|error|broken|app|order|product|not working/', $lower)) {
    $category = 'Product';
    $productArea = 'Product';
}

$priority = 'Medium';
if (preg_match('/production|outage|critical|all users|entire|down|p1/', $lower)) {
    $priority = 'Critical';
} elseif (preg_match('/urgent|failing|broken|blocked|timeout/', $lower)) {
    $priority = 'High';
}

echo json_encode([
    'reply'                  => "1. Say what you were trying to do.\n2. Say what happened instead.\n3. Open a ticket if you still need a person.",
    'suggested_category'     => $category,
    'suggested_priority'     => $priority,
    'suggested_product_area' => $productArea,
    'source'                 => 'php-fallback',
]);
