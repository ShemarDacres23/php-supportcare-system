<?php

/**
 * SupportCare MVC - Ticket Message Model
 *
 * Handles ticket conversation history and messages.
 */

class TicketMessage
{
    private PDO $pdo;

    private const ALLOWED_MESSAGE_TYPES = [
        'message',
        'no_longer_needed'
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all messages belonging to a ticket.
     */
    public function getByTicketId(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                tm.*,
                u.full_name,
                u.role
             FROM ticket_messages tm
             INNER JOIN users u ON tm.user_id = u.id
             WHERE tm.ticket_id = ?
             ORDER BY tm.created_at ASC, tm.id ASC'
        );

        $stmt->execute([$ticketId]);

        return $stmt->fetchAll();
    }

    /**
     * Add a message to a ticket conversation.
     */
    public function create(
        int $ticketId,
        int $userId,
        string $message,
        string $messageType = 'message'
    ): int {
        $message = trim($message);

        if ($message === '') {
            throw new InvalidArgumentException(
                'Message cannot be empty.'
            );
        }

        if (strlen($message) > 5000) {
            throw new InvalidArgumentException(
                'Your message cannot exceed 5,000 characters.'
            );
        }

        if (!in_array(
            $messageType,
            self::ALLOWED_MESSAGE_TYPES,
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid message type.'
            );
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO ticket_messages
                (ticket_id, user_id, message, message_type)
             VALUES (?, ?, ?, ?)'
        );

        $stmt->execute([
            $ticketId,
            $userId,
            $message,
            $messageType
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Record that a client no longer needs assistance.
     */
    public function markNoLongerNeeded(
        int $ticketId,
        int $userId
    ): int {
        return $this->create(
            $ticketId,
            $userId,
            'The client indicated that assistance is no longer needed.',
            'no_longer_needed'
        );
    }

    /**
     * Count messages in a ticket conversation.
     */
    public function countByTicketId(int $ticketId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM ticket_messages
             WHERE ticket_id = ?'
        );

        $stmt->execute([$ticketId]);

        return (int) $stmt->fetchColumn();
    }
}
