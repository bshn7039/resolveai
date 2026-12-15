<?php
/**
 * ResolveAI — Commercial CSV Report Export
 */

declare(strict_types=1);

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/db.php';

require_auth();

$userId = (int) $_SESSION['user_id'];
$staff = is_staff();
$status = trim((string) ($_GET['status'] ?? ''));
$priority = trim((string) ($_GET['priority'] ?? ''));

$where = [];
$params = [];

if (!$staff) {
    $where[] = 't.user_id = ?';
    $params[] = $userId;
}
if (in_array($status, ['Open', 'In Progress', 'Waiting on Customer', 'Resolved'], true)) {
    $where[] = 't.status = ?';
    $params[] = $status;
}
if (in_array($priority, ['Low', 'Medium', 'High', 'Critical'], true)) {
    $where[] = 't.priority = ?';
    $params[] = $priority;
}

$sql = 'SELECT t.ticket_code, u.company_name, u.full_name AS requester, t.product_area, t.category,
               t.priority, t.status, COALESCE(a.full_name, "Unassigned") AS assignee,
               COALESCE(t.location, "") AS location, t.sla_due_at, t.created_at, t.title
        FROM tickets t
        JOIN users u ON u.id = t.user_id
        LEFT JOIN users a ON a.id = t.assigned_to';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY t.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

function csv_safe(string $val): string
{
    if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $val;
    }
    return $val;
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="resolveai-tickets-' . date('Ymd-His') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Ticket Code', 'Organization', 'Requester', 'Product Area', 'Category', 'Priority', 'Status', 'Assignee', 'Location', 'SLA Due', 'Created At', 'Title']);
while ($row = $stmt->fetch()) {
    fputcsv($out, array_map(fn($v) => csv_safe((string) $v), array_values($row)));
}
fclose($out);
