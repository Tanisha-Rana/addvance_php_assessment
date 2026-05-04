<?php
session_start();
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once 'Ticket.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tickets = Ticket::getAllTickets();
    echo json_encode(['status' => 'success', 'data' => $tickets]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add ticket
    $title = $_POST['title'] ?? '';
    $assignedTo = $_POST['assignedTo'] ?? '';
    
    if (empty($title) || empty($assignedTo)) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing fields']);
        exit;
    }

    $id = uniqid('TKT-');
    $ticket = new Ticket($id, $title, 'Open', $assignedTo);
    Ticket::saveTicket($ticket);

    echo json_encode(['status' => 'success', 'message' => 'Ticket created successfully']);
    exit;
}
