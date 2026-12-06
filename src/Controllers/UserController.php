<?php

/** SupportCare MVC - User management controller. */
class UserController
{
    private User $users;

    public function __construct(PDO $pdo)
    {
        $this->users = new User($pdo);
    }

    public function handleRequest(int $currentAdminId): array
    {
        $error = '';
        $success = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_valid_csrf();
            $action = $_POST['action'] ?? '';

            try {
                if ($action === 'add') {
                    $fullName = trim($_POST['full_name'] ?? '');
                    $email = strtolower(trim($_POST['email'] ?? ''));
                    $password = $_POST['password'] ?? '';
                    $role = $_POST['role'] ?? 'user';
                    $this->validateIdentity($fullName, $email, $role);
                    if ($password === '') {
                        throw new RuntimeException('All fields are required.');
                    }
                    if (strlen($password) < 8) {
                        throw new RuntimeException('Password must contain at least 8 characters.');
                    }
                    if ($this->users->emailExists($email)) {
                        throw new RuntimeException('That email address is already registered.');
                    }
                    $this->users->create($fullName, $email, $password, $role);
                    $success = 'User account created successfully.';

                } elseif ($action === 'update') {
                    $userId = $this->postedUserId();
                    $fullName = trim($_POST['full_name'] ?? '');
                    $email = strtolower(trim($_POST['email'] ?? ''));
                    $role = $_POST['role'] ?? '';
                    $newPassword = $_POST['password'] ?? '';
                    $this->validateIdentity($fullName, $email, $role, false);
                    if ($userId === $currentAdminId && $role !== 'admin') {
                        throw new RuntimeException('You cannot remove your own administrator role.');
                    }
                    if ($newPassword !== '' && strlen($newPassword) < 8) {
                        throw new RuntimeException('A new password must contain at least 8 characters.');
                    }
                    if (!$this->users->findById($userId)) {
                        throw new RuntimeException('User account not found.');
                    }
                    $existing = $this->users->findByEmail($email);
                    if ($existing && (int) $existing['id'] !== $userId) {
                        throw new RuntimeException('That email address is already in use.');
                    }
                    $this->users->updateAccount($userId, $fullName, $email, $role, $newPassword !== '' ? $newPassword : null);
                    if ($userId === $currentAdminId) {
                        $_SESSION['user_name'] = $fullName;
                        $_SESSION['user_role'] = $role;
                    }
                    $success = 'User account updated successfully.';

                } elseif ($action === 'toggle_status') {
                    $userId = $this->postedUserId();
                    if ($userId === $currentAdminId) {
                        throw new RuntimeException('You cannot restrict your own account.');
                    }
                    $target = $this->users->findById($userId);
                    if (!$target) {
                        throw new RuntimeException('User account not found.');
                    }
                    $newStatus = (int) $target['is_active'] === 1 ? 0 : 1;
                    $this->users->setActiveStatus($userId, $newStatus);
                    $success = $newStatus === 1 ? 'User account activated successfully.' : 'User account restricted successfully.';

                } elseif ($action === 'delete') {
                    $userId = $this->postedUserId();
                    if ($userId === $currentAdminId) {
                        throw new RuntimeException('You cannot delete your own administrator account.');
                    }
                    $target = $this->users->findById($userId);
                    if (!$target) {
                        throw new RuntimeException('User account not found.');
                    }
                    if ($this->users->getTicketCount($userId) > 0) {
                        throw new RuntimeException('This account cannot be deleted because it has support tickets. Restrict the account instead to preserve its ticket history.');
                    }
                    $this->users->deleteIfNoTickets($userId);
                    $success = 'User account deleted successfully.';
                } else {
                    throw new RuntimeException('Invalid user management action.');
                }
            } catch (RuntimeException | InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                error_log('User management database error: ' . $exception->getMessage());
                $error = 'The account could not be updated. Please check the information and try again.';
            }
        }

        $users = $this->users->getAllWithTicketCounts();
        $ticketsByUser = [];
        foreach ($this->users->getAllTicketsForUsers() as $ticket) {
            $ticketsByUser[(int) $ticket['user_id']][] = $ticket;
        }

        $totalUsers = count($users);
        $activeUsers = 0;
        $adminUsers = 0;
        foreach ($users as $user) {
            if ((int) $user['is_active'] === 1) {
                $activeUsers++;
            }
            if ($user['role'] === 'admin') {
                $adminUsers++;
            }
        }

        return compact('error', 'success', 'users', 'ticketsByUser', 'totalUsers', 'activeUsers', 'adminUsers', 'currentAdminId');
    }

    private function postedUserId(): int
    {
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$userId || $userId < 1) {
            throw new RuntimeException('Invalid user account.');
        }
        return (int) $userId;
    }

    private function validateIdentity(string $fullName, string $email, string $role, bool $requireName = true): void
    {
        if ($fullName === '' || $email === '') {
            throw new RuntimeException($requireName ? 'All fields are required.' : 'Name and email are required.');
        }
        if (strlen($fullName) > 100) {
            throw new RuntimeException('Name must not exceed 100 characters.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            throw new RuntimeException('Enter a valid email address.');
        }
        if (!in_array($role, ['user', 'admin'], true)) {
            throw new RuntimeException('Invalid account role.');
        }
    }
}
