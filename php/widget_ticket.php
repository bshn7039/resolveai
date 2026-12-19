<?php
/**
 * ResolveAI — CORS-Enabled Embeddable Widget API (Metadata + Zero-Login Ticket Creation)
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $slug = trim((string) ($_GET['workspace'] ?? ''));
    if ($slug !== '') {
        $stmt = $pdo->prepare('SELECT id, name, slug, product_name, brand_color, welcome_message, is_active FROM workspaces WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
    } else {
        $stmt = $pdo->query('SELECT id, name, slug, product_name, brand_color, welcome_message, is_active FROM workspaces WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
    }
    $ws = $stmt->fetch();

    if (!$ws || (int) $ws['is_active'] !== 1) {
        http_response_code(404);
        echo json_encode(['error' => 'Workspace not found or paused']);
        exit;
    }

    echo json_encode(['workspace' => $ws]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw ?: '{}', true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON body']);
        exit;
    }

    $slug = trim((string) ($input['workspace'] ?? ''));
    if ($slug !== '') {
        $wsStmt = $pdo->prepare('SELECT id, name, slug, product_name, is_active FROM workspaces WHERE slug = ? LIMIT 1');
        $wsStmt->execute([$slug]);
    } else {
        $wsStmt = $pdo->query('SELECT id, name, slug, product_name, is_active FROM workspaces WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
    }
    $ws = $wsStmt->fetch();

    if (!$ws || (int) $ws['is_active'] !== 1) {
        http_response_code(404);
        echo json_encode(['error' => 'Workspace unavailable']);
        exit;
    }

    $fullName = trim((string) ($input['full_name'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $title = trim((string) ($input['title'] ?? ''));
    $category = trim((string) ($input['category'] ?? 'Other'));
    $priority = trim((string) ($input['priority'] ?? 'Medium'));
    $desc = trim((string) ($input['description'] ?? ''));

    $allowedCategories = ['Billing', 'Account', 'Product', 'Other'];
    $allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];

    if (mb_strlen($fullName) < 2) {
        http_response_code(422);
        echo json_encode(['error' => 'Please enter your name.']);
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['error' => 'Please enter a valid email address.']);
        exit;
    }
    if (mb_strlen($title) < 4 || mb_strlen($title) > 150) {
        http_response_code(422);
        echo json_encode(['error' => 'Subject must be 4–150 characters.']);
        exit;
    }
    if (mb_strlen($desc) < 10) {
        http_response_code(422);
        echo json_encode(['error' => 'Please describe your issue in at least 10 characters.']);
        exit;
    }
    if (!in_array($category, $allowedCategories, true)) {
        $category = 'Other';
    }
    if (!in_array($priority, $allowedPriorities, true)) {
        $priority = 'Medium';
    }

    $workspaceId = (int) $ws['id'];

    // Match existing customer or create passwordless customer record
    $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $uStmt->execute([$email]);
    $uRow = $uStmt->fetch();

    if ($uRow) {
        $customerId = (int) $uRow['id'];
    } else {
        $randHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $uIns = $pdo->prepare(
            'INSERT INTO users (workspace_id, full_name, job_title, department, email, phone, password_hash, role)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $uIns->execute([$workspaceId, $fullName, 'Customer', 'External', $email, '', $randHash, 'customer']);
        $customerId = (int) $pdo->lastInsertId();
    }

    $nextIdRow = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1001 AS next_num FROM tickets')->fetch();
    $code = 'INC-' . (int) ($nextIdRow['next_num'] ?? random_int(1001, 9999));

    $slaHoursMap = ['Critical' => 2, 'High' => 4, 'Medium' => 24, 'Low' => 48];
    $slaDueAt = (new DateTimeImmutable())->modify('+' . ($slaHoursMap[$priority] ?? 24) . ' hours')->format('Y-m-d H:i:s');

    $tIns = $pdo->prepare(
        'INSERT INTO tickets (workspace_id, ticket_code, customer_id, product_area, title, category, priority, description, status, sla_due_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $tIns->execute([
        $workspaceId,
        $code,
        $customerId,
        (string) $ws['product_name'],
        $title,
        $category,
        $priority,
        $desc,
        'Open',
        $slaDueAt,
    ]);

    echo json_encode([
        'ok'          => true,
        'ticket_code' => $code,
        'track_url'   => 'portal.php?workspace=' . rawurlencode((string) $ws['slug']) . '&code=' . rawurlencode($code) . '&email=' . rawurlencode($email),
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
