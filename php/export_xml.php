<?php
/**
 * ResolveAI — Enterprise XML Ticket Audit Export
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
    'SELECT t.*, u.full_name AS author_name, u.company_name, u.email AS author_email,
            COALESCE(a.full_name, "Unassigned") AS assignee_name
     FROM tickets t
     JOIN users u ON u.id = t.user_id
     LEFT JOIN users a ON a.id = t.assigned_to
     WHERE t.id = ?'
);
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Ticket not found.');
}

$staff = is_staff();
if (!$staff && (int) $ticket['user_id'] !== (int) $_SESSION['user_id']) {
    http_response_code(403);
    exit('Access denied.');
}

$replySql = 'SELECT r.message, r.is_internal, r.created_at, u.full_name AS sender_name, u.role AS sender_role
             FROM ticket_replies r
             JOIN users u ON u.id = r.sender_id
             WHERE r.ticket_id = ?';
if (!$staff) {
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
    'ticket_code'   => $ticket['ticket_code'],
    'company_name'  => $ticket['company_name'],
    'product_area'  => $ticket['product_area'],
    'title'         => $ticket['title'],
    'category'      => $ticket['category'],
    'priority'      => $ticket['priority'],
    'status'        => $ticket['status'],
    'assignee_name' => $ticket['assignee_name'],
    'location'      => $ticket['location'] ?? '',
    'description'   => $ticket['description'],
    'author_name'   => $ticket['author_name'],
    'author_email'  => $ticket['author_email'],
    'sla_due_at'    => $ticket['sla_due_at'],
    'created_at'    => $ticket['created_at'],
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
