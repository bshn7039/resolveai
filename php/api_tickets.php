<?php
/**
 * ResolveAI — Multi-Tenant Ticket Queue JSON API
 * - platform_admin: sees ALL workspaces (filterable by workspace_id)
 * - business_manager: sees ONLY $_SESSION['workspace_id']
 * - customer: sees ONLY their own tickets in their workspace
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
$sessionWsId = (int) ($_SESSION['workspace_id'] ?? 0);

$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$priority = trim((string) ($_GET['priority'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$filterWsId = filter_input(INPUT_GET, 'workspace_id', FILTER_VALIDATE_INT);

$allowedStatuses = ['Open', 'In Progress', 'Waiting on Customer', 'Resolved'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
$allowedCategories = ['Network & VPN', 'Hardware & Devices', 'Software & SaaS', 'Access & SSO', 'Billing & Ops', 'Other'];

if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
    $status = '';
}
if ($priority !== '' && !in_array($priority, $allowedPriorities, true)) {
    $priority = '';
}
if ($category !== '' && !in_array($category, $allowedCategories, true)) {
    $category = '';
}

$scopeWhere = [];
$scopeParams = [];

if (is_business_manager()) {
    $scopeWhere[] = 't.workspace_id = ?';
    $scopeParams[] = $sessionWsId;
} elseif (is_customer()) {
    $scopeWhere[] = 't.workspace_id = ? AND t.customer_id = ?';
    array_push($scopeParams, $sessionWsId, $userId);
} elseif (is_platform_admin() && $filterWsId) {
    $scopeWhere[] = 't.workspace_id = ?';
    $scopeParams[] = $filterWsId;
}

$where = $scopeWhere;
$params = $scopeParams;

if ($status !== '') {
    $where[] = 't.status = ?';
    $params[] = $status;
}
if ($priority !== '') {
    $where[] = 't.priority = ?';
    $params[] = $priority;
}
if ($category !== '') {
    $where[] = 't.category = ?';
    $params[] = $category;
}
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(t.ticket_code LIKE ? OR t.title LIKE ? OR t.product_area LIKE ? OR t.category LIKE ? OR w.name LIKE ? OR c.full_name LIKE ? OR COALESCE(t.location, "") LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like, $like, $like);
}

$sql = 'SELECT t.id, t.ticket_code, t.product_area, t.title, t.category, t.priority, t.location, t.status,
               t.sla_due_at, t.created_at, w.name AS workspace_name, c.full_name AS customer_name,
               a.full_name AS assignee_name,
               (t.status <> "Resolved" AND t.sla_due_at < NOW()) AS sla_breached
        FROM tickets t
        JOIN workspaces w ON w.id = t.workspace_id
        JOIN users c ON c.id = t.customer_id
        LEFT JOIN users a ON a.id = t.assigned_to';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY FIELD(t.priority, "Critical", "High", "Medium", "Low"), t.created_at DESC, t.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Scope KPI stats accurately for the current role + selected workspace
$statsSql = 'SELECT t.status, COUNT(*) AS cnt FROM tickets t';
if ($scopeWhere) {
    $statsSql .= ' WHERE ' . implode(' AND ', $scopeWhere);
}
$statsSql .= ' GROUP BY t.status';

$statsStmt = $pdo->prepare($statsSql);
$statsStmt->execute($scopeParams);
$stats = [
    'Open'                => 0,
    'In Progress'         => 0,
    'Waiting on Customer' => 0,
    'Resolved'            => 0,
];
$total = 0;
foreach ($statsStmt->fetchAll() as $row) {
    $st = (string) $row['status'];
    $cnt = (int) $row['cnt'];
    if (array_key_exists($st, $stats)) {
        $stats[$st] = $cnt;
    }
    $total += $cnt;
}
$stats['total'] = $total;

echo json_encode([
    'tickets' => $tickets,
    'stats'   => $stats,
]);
