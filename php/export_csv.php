<?php
/**
 * ResolveAI — Role-Scoped CSV Queue Export
 */

declare(strict_types=1);

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/db.php';

require_role(['platform_admin', 'business_manager']);

$workspaceId = (int) ($_SESSION['workspace_id'] ?? 0);
$where = [];
$params = [];

if (is_business_manager()) {
    $where[] = 't.workspace_id = ?';
    $params[] = $workspaceId;
}

$sql = 'SELECT t.ticket_code, w.name AS business_name, c.full_name AS customer_name, c.email AS customer_email,
               t.product_area, t.category, t.priority, t.status,
               COALESCE(a.full_name, "Unassigned") AS assignee,
               COALESCE(t.location, "") AS location, t.sla_due_at, t.created_at, t.title
        FROM tickets t
        JOIN workspaces w ON w.id = t.workspace_id
        JOIN users c ON c.id = t.customer_id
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
header('Content-Disposition: attachment; filename="resolveai-queue-' . date('Ymd-His') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Ticket Code', 'Business', 'Customer', 'Customer Email', 'Product Area', 'Category', 'Priority', 'Status', 'Assignee', 'Location', 'SLA Due', 'Created At', 'Title']);
while ($row = $stmt->fetch()) {
    fputcsv($out, array_map(fn($v) => csv_safe((string) $v), array_values($row)));
}
fclose($out);
