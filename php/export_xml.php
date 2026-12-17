<?php
/**
 * ResolveAI — Multi-Tenant XML Ticket Audit Export
 */

declare(strict_types=1);

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/db.php';

require_auth();

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$ticketId) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

$stmt = $pdo->prepare(
    'SELECT t.*, w.name AS workspace_name, c.full_name AS customer_name, c.email AS customer_email,
            COALESCE(a.full_name, "Unassigned") AS assignee_name
     FROM tickets t
     JOIN workspaces w ON w.id = t.workspace_id
     JOIN users c ON c.id = t.customer_id
     LEFT JOIN users a ON a.id = t.assigned_to
     WHERE t.id = ?'
);
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Ticket not found.');
}

$userId = (int) $_SESSION['user_id'];
$workspaceId = (int) ($_SESSION['workspace_id'] ?? 0);
$isStaff = is_manager_or_admin();

if (is_business_manager() && (int) $ticket['workspace_id'] !== $workspaceId) {
    http_response_code(403);
    exit('Access denied.');
}
if (is_customer() && ((int) $ticket['customer_id'] !== $userId || (int) $ticket['workspace_id'] !== $workspaceId)) {
    http_response_code(403);
    exit('Access denied.');
}

$replySql = 'SELECT r.message, r.is_internal, r.created_at, u.full_name AS sender_name, u.role AS sender_role
             FROM ticket_replies r
             JOIN users u ON u.id = r.sender_id
             WHERE r.ticket_id = ?';
if (!$isStaff) {
    $replySql .= ' AND r.is_internal = 0';
}
$replySql .= ' ORDER BY r.created_at ASC, r.id ASC';

$replyStmt = $pdo->prepare($replySql);
$replyStmt->execute([$ticketId]);
$replies = $replyStmt->fetchAll();

$dom = new DOMDocument('1.0', 'UTF-8');
$dom->formatOutput = true;

$root = $dom->createElement('ticket');
$dom->appendChild($root);

$fields = [
    'ticket_code'    => $ticket['ticket_code'],
    'business_name'  => $ticket['workspace_name'],
    'product_area'   => $ticket['product_area'],
    'title'          => $ticket['title'],
    'category'       => $ticket['category'],
    'priority'       => $ticket['priority'],
    'status'         => $ticket['status'],
    'assignee_name'  => $ticket['assignee_name'],
    'location'       => $ticket['location'] ?? '',
    'description'    => $ticket['description'],
    'customer_name'  => $ticket['customer_name'],
    'customer_email' => $ticket['customer_email'],
    'sla_due_at'     => $ticket['sla_due_at'],
    'created_at'     => $ticket['created_at'],
];

foreach ($fields as $tag => $value) {
    $el = $dom->createElement($tag);
    $el->appendChild($dom->createTextNode((string) $value));
    $root->appendChild($el);
}

$repliesEl = $dom->createElement('replies');
foreach ($replies as $reply) {
    $replyEl = $dom->createElement('reply');
    $replyEl->setAttribute('visibility', ((int) $reply['is_internal'] === 1) ? 'internal' : 'public');
    foreach (['sender_name', 'sender_role', 'message', 'created_at'] as $rTag) {
        $child = $dom->createElement($rTag);
        $child->appendChild($dom->createTextNode((string) $reply[$rTag]));
        $replyEl->appendChild($child);
    }
    $repliesEl->appendChild($replyEl);
}
$root->appendChild($repliesEl);

$safeFilename = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $ticket['ticket_code']) ?: 'ticket';
header('Content-Type: application/xml; charset=UTF-8');
header("Content-Disposition: attachment; filename=\"{$safeFilename}.xml\"");
echo $dom->saveXML();
