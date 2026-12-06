<?php

/**
 * SupportCare MVC - User Model
 * Handles database operations for user accounts.
 */
class User
{
    private PDO $pdo;
    private const ALLOWED_ROLES = ['user', 'admin'];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function findById(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, full_name, email, role, is_active, created_at FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        return (bool) $stmt->fetch();
    }

    public function create(string $fullName, string $email, string $password, string $role = 'user'): int
    {
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            throw new InvalidArgumentException('Invalid user role.');
        }
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        if ($hashedPassword === false) {
            throw new RuntimeException('Password hashing failed.');
        }
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([trim($fullName), strtolower(trim($email)), $hashedPassword, $role]);
        return (int) $this->pdo->lastInsertId();
    }

    public function getAllWithTicketCounts(): array
    {
        $stmt = $this->pdo->query(
            'SELECT u.id, u.full_name, u.email, u.role, u.is_active, u.created_at,
                    COUNT(t.id) AS ticket_count
             FROM users u LEFT JOIN tickets t ON t.user_id = u.id
             GROUP BY u.id, u.full_name, u.email, u.role, u.is_active, u.created_at
             ORDER BY u.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function getAllTicketsForUsers(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, user_id, title, priority, status, created_at FROM tickets ORDER BY created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function updateAccount(int $userId, string $fullName, string $email, string $role, ?string $newPassword = null): bool
    {
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            throw new InvalidArgumentException('Invalid account role.');
        }
        if ($newPassword !== null && $newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            if ($hash === false) {
                throw new RuntimeException('Password hashing failed.');
            }
            $stmt = $this->pdo->prepare(
                'UPDATE users SET full_name = ?, email = ?, role = ?, password = ? WHERE id = ?'
            );
            return $stmt->execute([trim($fullName), strtolower(trim($email)), $role, $hash, $userId]);
        }
        $stmt = $this->pdo->prepare('UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ?');
        return $stmt->execute([trim($fullName), strtolower(trim($email)), $role, $userId]);
    }

    public function setActiveStatus(int $userId, int $isActive): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        return $stmt->execute([$isActive, $userId]);
    }

    public function getTicketCount(int $userId): ?int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM tickets WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function deleteIfNoTickets(int $userId): bool
    {
        if ($this->getTicketCount($userId) !== 0) {
            return false;
        }
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        return $stmt->execute([$userId]);
    }

    public function verifyPassword(string $password, string $hashedPassword): bool
    {
        return password_verify($password, $hashedPassword);
    }
}
