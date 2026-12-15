<?php
/**
 * ResolveAI — Server-Side Proxy to Python Flask AI & Analytics Service (Exp 11)
 * Keeps DEEPSEEK_API_KEY on the server and prevents browser CORS issues.
 */

declare(strict_types=1);

require_once __DIR__ . '/csrf.php';

start_secure_session();
header('Content-Type: application/json; charset=UTF-8');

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

$message = trim((string) ($input['message'] ?? ''));
if ($message === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter an issue description.']);
    exit;
}

$flaskUrl = getenv('RESOLVEAI_FLASK_URL') ?: 'http://127.0.0.1:5000/chat';
$payloadJson = json_encode(['message' => $message]);

$responseBody = null;
$httpCode = 0;

if (function_exists('curl_init')) {
    $ch = curl_init($flaskUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payloadJson,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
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
if (preg_match('/wifi|wi-fi|lan|network|internet|dns|switch/', $lower)) {
    $category = 'Network';
} elseif (preg_match('/projector|hdmi|printer|mouse|keyboard|monitor|pc/', $lower)) {
    $category = 'Hardware';
} elseif (preg_match('/password|login|account|locked|reset|portal/', $lower)) {
    $category = 'Account';
} elseif (preg_match('/xampp|apache|mysql|python|vscode|install|software/', $lower)) {
    $category = 'Software';
}

$priority = preg_match('/server|whole lab|entire|outage|urgent|floor|down/', $lower) ? 'High' : 'Medium';

echo json_encode([
    'reply'              => 'AI microservice is offline. Basic checks: restart the affected device, verify power/network cables, then submit this ticket.',
    'suggested_category' => $category,
    'suggested_priority' => $priority,
    'source'             => 'php-fallback',
]);
