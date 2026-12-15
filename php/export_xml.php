<?php
/**
 * ResolveAI — XML Ticket Export (Module 3 RIA + Exp 10)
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
    'SELECT t.*, u.full_name AS author_name, u.email AS author_email
     FROM tickets t
     JOIN users u ON u.id = t.user_id
     WHERE t.id = ?'
);
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Ticket not found.');
}

$isAdmin = ($_SESSION['role'] ?? 'user') === 'admin';
if (!$isAdmin && (int) $ticket['user_id'] !== (int) $_SESSION['user_id']) {
    http_response_code(403);
    exit('Access denied.');
}

$replyStmt = $pdo->prepare(
    'SELECT r.message, r.created_at, u.full_name AS sender_name, u.role AS sender_role
     FROM ticket_replies r
     JOIN users u ON u.id = r.sender_id
     WHERE r.ticket_id = ?
     ORDER BY r.created_at ASC, r.id ASC'
);
$replyStmt->execute([$ticketId]);
$replies = $replyStmt->fetchAll();

$dom = new DOMDocument('1.0', 'UTF-8');
$dom->formatOutput = true;

$root = $dom->createElement('ticket');
$dom->appendChild($root);

$fields = [
    'ticket_code'  => $ticket['ticket_code'],
    'title'        => $ticket['title'],
    'category'     => $ticket['category'],
    'priority'     => $ticket['priority'],
    'status'       => $ticket['status'],
    'location'     => $ticket['location'] ?? '',
    'description'  => $ticket['description'],
    'author_name'  => $ticket['author_name'],
    'author_email' => $ticket['author_email'],
    'created_at'   => $ticket['created_at'],
];

foreach ($fields as $tag => $value) {
    $el = $dom->createElement($tag);
    $el->appendChild($dom->createTextNode((string) $value));
    $root->appendChild($el);
}

$repliesEl = $dom->createElement('replies');
foreach ($replies as $reply) {
    $replyEl = $dom->createElement('reply');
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
