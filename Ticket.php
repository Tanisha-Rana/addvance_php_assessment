<?php
class Ticket {
    public $id;
    public $title;
    public $status; // 'Open' or 'Closed'
    public $assignedTo;
    public $date;

    private static $filePath = 'tickets.json';

    public function __construct($id, $title, $status, $assignedTo, $date = null) {
        $this->id = $id;
        $this->title = $title;
        $this->status = $status;
        $this->assignedTo = $assignedTo;
        $this->date = $date ? $date : date('Y-m-d H:i:s');
    }

    public static function saveTicket($ticket) {
        $tickets = self::getAllTickets();
        $tickets[] = [
            'id' => $ticket->id,
            'title' => $ticket->title,
            'status' => $ticket->status,
            'assignedTo' => $ticket->assignedTo,
            'date' => $ticket->date
        ];
        file_put_contents(self::$filePath, json_encode($tickets, JSON_PRETTY_PRINT));
    }

    public static function getAllTickets() {
        if (!file_exists(self::$filePath)) {
            return [];
        }
        $data = file_get_contents(self::$filePath);
        return json_decode($data, true) ?: [];
    }

    public static function updateStatus($id, $status) {
        $tickets = self::getAllTickets();
        foreach ($tickets as &$ticket) {
            if ($ticket['id'] === $id) {
                $ticket['status'] = $status;
            }
        }
        file_put_contents(self::$filePath, json_encode($tickets, JSON_PRETTY_PRINT));
    }
}
