<?php
/**
 * ResolveAI — Authenticated JSON Ticket Filter & Live Stats API (Exp 10)
 */

declare(strict_types=1);

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/db.php';

start_secure_session();
header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$role = (string) ($_SESSION['role'] ?? 'user');
$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

$allowedStatuses = ['Open', 'In Progress', 'Resolved'];
if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = [];
$params = [];

if ($role !== 'admin') {
    $where[] = 't.user_id = ?';
    $params[] = $userId;
}

if ($status !== '') {
    $where[] = 't.status = ?';
    $params[] = $status;
}

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(t.ticket_code LIKE ? OR t.title LIKE ? OR t.category LIKE ? OR COALESCE(t.location, "") LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}

$sql = 'SELECT t.id, t.ticket_code, t.title, t.category, t.priority, t.location, t.status, t.created_at, u.full_name AS author_name
        FROM tickets t
        JOIN users u ON u.id = t.user_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY t.created_at DESC, t.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Compute status totals across the user's scope (or all tickets for admin)
$statsSql = 'SELECT status, COUNT(*) AS cnt FROM tickets';
$statsParams = [];
if ($role !== 'admin') {
    $statsSql .= ' WHERE user_id = ?';
    $statsParams[] = $userId;
}
$statsSql .= ' GROUP BY status';

$statsStmt = $pdo->prepare($statsSql);
$statsStmt->execute($statsParams);
$stats = ['Open' => 0, 'In Progress' => 0, 'Resolved' => 0];
foreach ($statsStmt->fetchAll() as $row) {
    $stats[$row['status']] = (int) $row['cnt'];
}

echo json_encode([
    'tickets' => $tickets,
    'stats'   => $stats,
]);
