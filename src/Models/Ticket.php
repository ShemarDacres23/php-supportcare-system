<?php

/**
 * SupportCare MVC - Ticket Model
 *
 * Handles database operations for support tickets.
 */

class Ticket
{
    private PDO $pdo;

    private const ALLOWED_PRIORITIES = [
        'Low', 'Medium', 'High', 'Urgent'
    ];

    private const ALLOWED_STATUSES = [
        'Open', 'In Progress', 'Resolved', 'Closed'
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve tickets visible to the current user.
     * Administrators can retrieve all tickets.
     * Clients can retrieve only their own tickets.
     */
    public function getAll(
        int $userId,
        bool $isAdmin,
        string $search = '',
        string $status = ''
    ): array {
        $sql = '
            SELECT tickets.*, users.full_name, users.email
            FROM tickets
            INNER JOIN users ON tickets.user_id = users.id
        ';

        $conditions = [];
        $params = [];

        if (!$isAdmin) {
            $conditions[] = 'tickets.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        if ($search !== '') {
            $conditions[] = '(
                tickets.title LIKE :search_title
                OR tickets.description LIKE :search_description
                OR users.full_name LIKE :search_name
            )';

            $searchTerm = '%' . $search . '%';
            $params['search_title'] = $searchTerm;
            $params['search_description'] = $searchTerm;
            $params['search_name'] = $searchTerm;
        }

        if ($status !== '') {
            if (!in_array($status, self::ALLOWED_STATUSES, true)) {
                throw new InvalidArgumentException('Invalid ticket status filter.');
            }
            $conditions[] = 'tickets.status = :status';
            $params['status'] = $status;
        }

        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY tickets.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Return dashboard ticket counts for the current user.
     * Administrators receive system-wide counts; clients receive their own.
     */
    public function getStatistics(int $userId, bool $isAdmin): array
    {
        $where = '';
        $params = [];

        if (!$isAdmin) {
            $where = ' WHERE user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $sql = "
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = 'Open' THEN 1 ELSE 0 END), 0) AS open,
                COALESCE(SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END), 0) AS in_progress,
                COALESCE(SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END), 0) AS resolved,
                COALESCE(SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END), 0) AS closed
            FROM tickets" . $where;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $statistics = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($statistics['total'] ?? 0),
            'open' => (int) ($statistics['open'] ?? 0),
            'in_progress' => (int) ($statistics['in_progress'] ?? 0),
            'resolved' => (int) ($statistics['resolved'] ?? 0),
            'closed' => (int) ($statistics['closed'] ?? 0)
        ];
    }

    /** Find one ticket with its owner's information. */
    public function findById(int $ticketId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT tickets.*, users.full_name, users.email
             FROM tickets
             INNER JOIN users ON tickets.user_id = users.id
             WHERE tickets.id = :ticket_id
             LIMIT 1'
        );
        $stmt->execute(['ticket_id' => $ticketId]);
        $ticket = $stmt->fetch();
        return $ticket ?: null;
    }

    /** Create a support ticket. */
    public function create(
        int $userId,
        string $title,
        string $description,
        string $priority,
        ?string $screenshotPath = null
    ): int {
        if (!in_array($priority, self::ALLOWED_PRIORITIES, true)) {
            throw new InvalidArgumentException('Invalid ticket priority.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO tickets
                (user_id, title, description, priority, screenshot_path)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $title, $description, $priority, $screenshotPath]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Update ticket details and record the modification time. */
    public function updateDetails(
        int $ticketId,
        string $title,
        string $description,
        string $priority
    ): bool {
        if (!in_array($priority, self::ALLOWED_PRIORITIES, true)) {
            throw new InvalidArgumentException('Invalid ticket priority.');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE tickets
             SET title = :title,
                 description = :description,
                 priority = :priority,
                 updated_at = NOW()
             WHERE id = :ticket_id'
        );
        return $stmt->execute([
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'ticket_id' => $ticketId
        ]);
    }

    /** Update ticket status and record the modification time. */
    public function updateStatus(int $ticketId, string $status): bool
    {
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid ticket status.');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE tickets
             SET status = :status,
                 updated_at = NOW()
             WHERE id = :ticket_id'
        );
        return $stmt->execute([
            'status' => $status,
            'ticket_id' => $ticketId
        ]);
    }

    /** Refresh updated_at after a conversation message is added. */
    public function touchUpdatedAt(int $ticketId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE tickets SET updated_at = NOW() WHERE id = :ticket_id'
        );
        return $stmt->execute(['ticket_id' => $ticketId]);
    }

    /** Retrieve a ticket's screenshot path. */
    public function getScreenshotPath(int $ticketId): ?string
    {
        $stmt = $this->pdo->prepare(
            'SELECT screenshot_path FROM tickets WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$ticketId]);
        $path = $stmt->fetchColumn();
        return $path !== false ? $path : null;
    }

    /** Delete a ticket. Authorization must be checked by the controller. */
    public function delete(int $ticketId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tickets WHERE id = ?');
        return $stmt->execute([$ticketId]);
    }
}
