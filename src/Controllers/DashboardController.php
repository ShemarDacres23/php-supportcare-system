<?php
/**
 * SupportCare MVC - Dashboard Controller
 * Coordinates dashboard ticket data and summary statistics.
 */

require_once __DIR__ . '/../Models/Ticket.php';

class DashboardController
{
    private Ticket $ticketModel;

    public function __construct(PDO $pdo)
    {
        $this->ticketModel = new Ticket($pdo);
    }

    /** Retrieve tickets and statistics for the signed-in user's dashboard. */
    public function getDashboardData(int $userId, bool $isAdmin): array
    {
        try {
            return [
                'success' => true,
                'tickets' => $this->ticketModel->getAll($userId, $isAdmin),
                'statistics' => $this->ticketModel->getStatistics($userId, $isAdmin)
            ];
        } catch (Throwable $e) {
            error_log('SupportCare dashboard controller error: ' . $e->getMessage());
            return [
                'success' => false,
                'tickets' => [],
                'statistics' => [
                    'total' => 0,
                    'open' => 0,
                    'in_progress' => 0,
                    'resolved' => 0,
                    'closed' => 0
                ]
            ];
        }
    }
}
