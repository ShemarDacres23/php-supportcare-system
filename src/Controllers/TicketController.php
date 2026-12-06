<?php
/**
 * SupportCare MVC - Ticket Controller
 * Handles ticket creation, ticket retrieval, editing, status changes,
 * ticket conversations, screenshot uploads and email notifications.
 */

require_once __DIR__ . '/../Models/Ticket.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/TicketMessage.php';
require_once __DIR__ . '/../includes/mailer.php';

class TicketController
{
    private Ticket $ticketModel;
    private User $userModel;
    private TicketMessage $ticketMessageModel;

    private const ALLOWED_PRIORITIES = ['Low', 'Medium', 'High', 'Urgent'];
    private const ALLOWED_STATUSES = ['Open', 'In Progress', 'Resolved', 'Closed'];

    public function __construct(PDO $pdo)
    {
        $this->ticketModel = new Ticket($pdo);
        $this->userModel = new User($pdo);
        $this->ticketMessageModel = new TicketMessage($pdo);
    }

    /** Create a ticket and optionally save a screenshot. */
    public function create(int $userId, array $data, array $files): array
    {
        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $priority = $data['priority'] ?? 'Medium';

        if ($title === '' || $description === '') {
            return ['success' => false, 'error' => 'Please fill in all required fields.', 'title' => $title, 'description' => $description, 'priority' => $priority];
        }
        if (strlen($title) > 255) {
            return ['success' => false, 'error' => 'The issue title cannot exceed 255 characters.', 'title' => $title, 'description'=> $description, 'priority' => $priority];
        }
        if (!in_array($priority, self::ALLOWED_PRIORITIES, true)) {
            return ['success' => false, 'error' => 'Please select a valid priority.', 'title' => $title, 'description' => $description, 'priority' => $priority];
        }

        $uploadedFile = null;
        $screenshotPath = null;
        try {
            if (isset($files['screenshot']) && $files['screenshot']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $files['screenshot'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('The screenshot upload failed.');
                }
                if ($file['size'] > 5 * 1024 * 1024 || $file['size'] <= 0) {
                    throw new RuntimeException('The screenshot must be no larger than 5 MB.');
                }
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);
                $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($allowedTypes[$mimeType])) {
                    throw new RuntimeException('Only JPEG, PNG and WEBP screenshots are allowed.');
                }
                if (@getimagesize($file['tmp_name']) === false) {
                    throw new RuntimeException('The uploaded file is not a valid image.');
                }
                $uploadDirectory = dirname(__DIR__) . '/assets/uploads/';
                if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    throw new RuntimeException('The upload directory is unavailable.');
                }
                $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
                $destination = $uploadDirectory . $fileName;
                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    throw new RuntimeException('The screenshot could not be saved.');
                }
                $uploadedFile = $destination;
                $screenshotPath = '/assets/uploads/' . $fileName;
            }

            $ticketId = $this->ticketModel->create($userId, $title, $description, $priority, $screenshotPath);
            $ticketReference = 'TK-' . str_pad((string) $ticketId, 4, '0', STR_PAD_LEFT);

            try {
                $ticketUser = $this->userModel->findById($userId);
                if ($ticketUser && !empty($ticketUser['email'])) {
                    $safeName = htmlspecialchars($ticketUser['full_name'], ENT_QUOTES, 'UTF-8');
                    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
                    $safePriority = htmlspecialchars($priority, ENT_QUOTES, 'UTF-8');
                    $safeReference = htmlspecialchars($ticketReference, ENT_QUOTES, 'UTF-8');
                    $htmlBody = "<div style='font-family:Arial,sans-serif;color:#333;line-height:1.6;'>
                        <h2 style='color:#003B70;'>Support Ticket Submitted</h2>
                        <p>Hello {$safeName},</p><p>Your support ticket has been submitted successfully.</p>
                        <h3>Ticket Details</h3><p><strong>Ticket Number:</strong> #{$safeReference}</p>
                        <p><strong>Issue Title:</strong> {$safeTitle}</p><p><strong>Priority:</strong> {$safePriority}</p>
                        <p>Our support team will review your request. You can sign in to SupportCare to track its progress.</p>
                        <p>Best regards,<br><strong>SupportCare Support Team</strong></p></div>";
                    $plainBody = "Hello {$ticketUser['full_name']},\n\nYour support ticket has been submitted successfully.\n\nTicket Number: #{$ticketReference}\nIssue Title: {$title}\nPriority: {$priority}\n\nOur support team will review your request. You can sign in to SupportCare to track its progress.\n\nBest regards,\nSupportCare Support Team";
                    send_supportcare_email($ticketUser['email'], $ticketUser['full_name'], "Support Ticket Confirmation #{$ticketReference}", $htmlBody, $plainBody);
                } else {
                    error_log('SupportCare: Could not find the ticket submitter email.');
                }
            } catch (Throwable $mailError) {
                error_log('SupportCare ticket notification error: ' . $mailError->getMessage());
            }
            return ['success' => true, 'ticket_id' => $ticketId];
        } catch (RuntimeException $e) {
            if ($uploadedFile !== null && is_file($uploadedFile)) {
                unlink($uploadedFile);
            }
            return ['success' => false, 'error' => $e->getMessage(), 'title' => $title, 'description' => $description, 'priority' =>$priority];
        } catch (Throwable $e) {
            if ($uploadedFile !== null && is_file($uploadedFile)) {
                unlink($uploadedFile);
            }
            error_log('SupportCare ticket creation failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'We could not submit your ticket. Please try again.', 'title' => $title, 'description' => $description, 'priority' => $priority];
        }
    }

    /** Retrieve a ticket and its conversation, enforcing client ownership. */
    public function getTicketDetails(int $ticketId, int $currentUserId, bool $isAdmin): array
    {
        try {
            $ticket = $this->ticketModel->findById($ticketId);
            if (!$ticket) {
                return ['success' => false, 'error' => 'Ticket not found.'];
            }
            if (!$isAdmin && (int) $ticket['user_id'] !== $currentUserId) {
                return ['success' => false, 'error' => 'You are not authorized to view this ticket.'];
            }
            return [
                'success' => true,
                'ticket' => $ticket,
                'messages' => $this->ticketMessageModel->getByTicketId($ticketId)
            ];
        } catch (Throwable $e) {
            error_log('SupportCare ticket retrieval error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'The ticket could not be loaded. Please try again.'];
        }
    }

    /** Update title, description and priority. Caller must enforce admin role. */
    public function updateDetails(int $ticketId, array $data): array
    {
        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $priority = $data['priority'] ?? '';
        if ($title === '' || $description === '') {
            return ['success' => false, 'error' => 'Please complete the ticket title and description.'];
        }
        if (strlen($title) > 255) {
            return ['success' => false, 'error' => 'The ticket title cannot exceed 255 characters.'];
        }
        if (!in_array($priority, self::ALLOWED_PRIORITIES, true)) {
            return ['success' => false, 'error' => 'Please select a valid ticket priority.'];
        }
        try {
            $this->ticketModel->updateDetails($ticketId, $title, $description, $priority);
            return ['success' => true];
        } catch (Throwable $e) {
            error_log('SupportCare ticket details update error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'The operation could not be completed. Please try again.'];
        }
    }

    /** Update status and notify the client only on a genuine transition to Resolved. */
    public function updateStatus(int $ticketId, string $newStatus): array
    {
        if (!in_array($newStatus, self::ALLOWED_STATUSES, true)) {
            return ['success' => false, 'error' => 'Please select a valid ticket status.'];
        }
        try {
            $ticket = $this->ticketModel->findById($ticketId);
            if (!$ticket) {
                return ['success' => false, 'error' => 'Ticket not found.'];
            }
            $previousStatus = $ticket['status'];
            $this->ticketModel->updateStatus($ticketId, $newStatus);

            if ($newStatus === 'Resolved' && $previousStatus !== 'Resolved' && !empty($ticket['email'])) {
                $ticketNumber = (int) $ticket['id'];
                $safeName = htmlspecialchars($ticket['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $safeTitle = htmlspecialchars($ticket['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $subject = 'Your SupportCare Ticket #' . $ticketNumber . ' Has Been Resolved';
                $htmlBody = '<div style="font-family:Arial,sans-serif;line-height:1.6;">
                    <h2>SupportCare Corporate IT Solutions</h2><p>Hello ' . $safeName . ',</p>
                    <p>We are pleased to inform you that your support ticket has been marked as <strong>Resolved</strong>.</p>
                    <p><strong>Ticket Number:</strong> #' . $ticketNumber . '<br><strong>Issue:</strong> ' . $safeTitle . '</p>
                    <p>Please log in to your SupportCare account if you would like to review your ticket or send us a message.</p>
                    <p>Thank you for using SupportCare.</p><p>SupportCare Corporate IT Solutions</p></div>';
                $plainBody = "Hello {$ticket['full_name']},\n\nYour SupportCare ticket #{$ticketNumber} ({$ticket['title']}) has been marked Resolved.\n\nPlease log in to your SupportCare account to review it.\n\nSupportCare Corporate IT Solutions";
                try {
                    $emailSent = send_supportcare_email($ticket['email'], $ticket['full_name'], $subject, $htmlBody, $plainBody);
                    if (!$emailSent) {
                        error_log('Resolution notification could not be sent for ticket #' . $ticketNumber);
                    }
                } catch (Throwable $mailError) {
                    error_log('Resolution notification error for ticket #' . $ticketNumber . ': ' . $mailError->getMessage());
                }
            }
            return ['success' => true];
        } catch (Throwable $e) {
            error_log('SupportCare ticket status update error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'The operation could not be completed. Please try again.'];
        }
    }

    /** Save a client or administrator message and update the ticket timestamp. */
    public function sendMessage(int $ticketId, int $userId, bool $isAdmin, array $data): array
    {
        $message = trim($data['message'] ?? '');
        $messageType = $data['message_type'] ?? 'message';
        if ($message === '') {
            return ['success' => false, 'error' => 'Please enter a message before submitting.'];
        }
        if (strlen($message) > 5000) {
            return ['success' => false, 'error' => 'Your message cannot exceed 5,000 characters.'];
        }
        if (!in_array($messageType, ['message', 'no_longer_needed'], true)) {
            return ['success' => false, 'error' => 'Please select a valid message type.'];
        }
        if ($isAdmin && $messageType !== 'message') {
            return ['success' => false, 'error' => 'Administrators can only send normal replies.'];
        }
        try {
            $this->ticketMessageModel->create($ticketId, $userId, $message, $messageType);
            $this->ticketModel->touchUpdatedAt($ticketId);
            return ['success' => true];
        } catch (Throwable $e) {
            error_log('SupportCare ticket message error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'The operation could not be completed. Please try again.'];
        }
    }

    /**
     * Delete a ticket and remove its uploaded screenshot, if present.
     * The caller must enforce administrator access and CSRF protection.
     */
    public function deleteTicket(int $ticketId): array
    {
        if ($ticketId < 1) {
            return ['success' => false, 'error' => 'Invalid ticket ID.'];
        }

        try {
            $screenshotPath = $this->ticketModel->getScreenshotPath($ticketId);
            $ticket = $this->ticketModel->findById($ticketId);

            if (!$ticket) {
                return ['success' => false, 'error' => 'Ticket not found.'];
            }

            if (!$this->ticketModel->delete($ticketId)) {
                return ['success' => false, 'error' => 'The ticket could not be deleted. Please try again.'];
            }

            // Only remove files stored in SupportCare's own uploads directory.
            if (is_string($screenshotPath) && strpos($screenshotPath, '/assets/uploads/') === 0) {
                $uploadDirectory = realpath(dirname(__DIR__) . '/assets/uploads');
                $fileName = basename($screenshotPath);
                $filePath = $uploadDirectory !== false
                    ? realpath($uploadDirectory . DIRECTORY_SEPARATOR . $fileName)
                    : false;

                if (
                    $uploadDirectory !== false &&
                    $filePath !== false &&
                    strpos($filePath, $uploadDirectory . DIRECTORY_SEPARATOR) === 0 &&
                    is_file($filePath)
                ) {
                    if (!unlink($filePath)) {
                        error_log('SupportCare: Ticket #' . $ticketId . ' was deleted, but its screenshot could not be removed.');
                    }
                }
            }

            return ['success' => true];
        } catch (Throwable $e) {
            error_log('SupportCare ticket deletion error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'The ticket could not be deleted. Please try again.'];
        }
    }

}