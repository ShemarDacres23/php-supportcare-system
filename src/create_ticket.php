<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/mailer.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$error = '';

$title = '';
$description = '';
$priority = 'Medium';

$allowedPriorities = ['Low', 'Medium', 'High', 'Urgent'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';

    if ($title === '' || $description === '') {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($title) > 255) {
        $error = 'The issue title cannot exceed 255 characters.';
    } elseif (!in_array($priority, $allowedPriorities, true)) {
        $error = 'Please select a valid priority.';
    } else {
        $screenshotPath = null;
        $uploadedFile = null;

        try {
            // Process optional screenshot upload.
            if (
                isset($_FILES['screenshot']) &&
                $_FILES['screenshot']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES['screenshot'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException(
                        'The screenshot upload failed.'
                    );
                }

                $maxFileSize = 5 * 1024 * 1024;

                if ($file['size'] > $maxFileSize || $file['size'] <= 0) {
                    throw new RuntimeException(
                        'The screenshot must be no larger than 5 MB.'
                    );
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedTypes[$mimeType])) {
                    throw new RuntimeException(
                        'Only JPEG, PNG and WEBP screenshots are allowed.'
                    );
                }

                if (@getimagesize($file['tmp_name']) === false) {
                    throw new RuntimeException(
                        'The uploaded file is not a valid image.'
                    );
                }

                $uploadDirectory = __DIR__ . '/assets/uploads/';

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true) &&
                    !is_dir($uploadDirectory)
                ) {
                    throw new RuntimeException(
                        'The upload directory is unavailable.'
                    );
                }

                $fileName = bin2hex(random_bytes(16)) .
                    '.' . $allowedTypes[$mimeType];

                $destination = $uploadDirectory . $fileName;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    throw new RuntimeException(
                        'The screenshot could not be saved.'
                    );
                }

                $uploadedFile = $destination;
                $screenshotPath = '/assets/uploads/' . $fileName;
            }

            // Save the ticket in the database.
            $stmt = $pdo->prepare(
                'INSERT INTO tickets
                (user_id, title, description, priority, screenshot_path)
                VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $_SESSION['user_id'],
                $title,
                $description,
                $priority,
                $screenshotPath
            ]);

            // Retrieve the database-generated ticket ID.
            $ticketId = (int) $pdo->lastInsertId();

            // Generate the same reference used by the dashboard.
            $ticketReference = 'TK-' . str_pad(
                (string) $ticketId,
                4,
                '0',
                STR_PAD_LEFT
            );

            /*
             * Send ticket confirmation email.
             * Email failure must not prevent ticket submission.
             */
            try {
                $userStmt = $pdo->prepare(
                    'SELECT full_name, email
                     FROM users
                     WHERE id = ?'
                );

                $userStmt->execute([$_SESSION['user_id']]);

                $ticketUser = $userStmt->fetch(PDO::FETCH_ASSOC);

                if (
                    $ticketUser &&
                    !empty($ticketUser['email'])
                ) {
                    $safeName = htmlspecialchars(
                        $ticketUser['full_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    $safeTitle = htmlspecialchars(
                        $title,
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    $safePriority = htmlspecialchars(
                        $priority,
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    $safeReference = htmlspecialchars(
                        $ticketReference,
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    $htmlBody = "
                        <div style='font-family: Arial, sans-serif;
                                    color: #333;
                                    line-height: 1.6;'>

                            <h2 style='color: #003B70;'>
                                Support Ticket Submitted
                            </h2>

                            <p>Hello {$safeName},</p>

                            <p>
                                Your support ticket has been
                                submitted successfully.
                            </p>

                            <h3>Ticket Details</h3>

                            <p>
                                <strong>Ticket Number:</strong>
                                #{$safeReference}
                            </p>

                            <p>
                                <strong>Issue Title:</strong>
                                {$safeTitle}
                            </p>

                            <p>
                                <strong>Priority:</strong>
                                {$safePriority}
                            </p>

                            <p>
                                Our support team will review your
                                request. You can sign in to SupportCare
                                to track its progress.
                            </p>

                            <p>
                                Best regards,<br>
                                <strong>SupportCare Support Team</strong>
                            </p>

                        </div>
                    ";

                    $plainBody =
                        "Hello {$ticketUser['full_name']},\n\n"
                        . "Your support ticket has been submitted successfully.\n\n"
                        . "Ticket Number: #{$ticketReference}\n"
                        . "Issue Title: {$title}\n"
                        . "Priority: {$priority}\n\n"
                        . "Our support team will review your request. "
                        . "You can sign in to SupportCare to track its progress.\n\n"
                        . "Best regards,\nSupportCare Support Team";

                    send_supportcare_email(
                        $ticketUser['email'],
                        $ticketUser['full_name'],
                        "Support Ticket Confirmation #{$ticketReference}",
                        $htmlBody,
                        $plainBody
                    );

                } else {
                    error_log(
                        'SupportCare: Could not find the ticket submitter email.'
                    );
                }

            } catch (Throwable $mailError) {
                error_log(
                    'SupportCare ticket notification error: '
                    . $mailError->getMessage()
                );
            }

            // Display success and return to the dashboard.
            set_flash(
                'success',
                'Your support ticket has been submitted successfully.'
            );

            header('Location: /index.php');
            exit;

        } catch (RuntimeException $e) {
            if ($uploadedFile !== null && is_file($uploadedFile)) {
                unlink($uploadedFile);
            }

            $error = $e->getMessage();

        } catch (Throwable $e) {
            if ($uploadedFile !== null && is_file($uploadedFile)) {
                unlink($uploadedFile);
            }

            error_log(
                'SupportCare ticket creation failed: ' . $e->getMessage()
            );

            $error = 'We could not submit your ticket. Please try again.';
        }
    }

    // Preserve failed submission feedback.
    if ($error !== '') {
        set_flash('danger', $error);
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

?>

<h2 class="mb-4">Create New Ticket</h2>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">

        <form method="POST"
              action="/create_ticket.php"
              enctype="multipart/form-data">

            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="title" class="form-label">
                    Issue Title
                </label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-control"
                    maxlength="255"
                    required
                    value="<?= e($title) ?>"
                    placeholder="e.g. Cannot connect to office Wi-Fi"
                >
            </div>

            <div class="mb-3">
                <label for="priority" class="form-label">
                    Priority
                </label>

                <select id="priority" name="priority" class="form-select">
                    <?php foreach ($allowedPriorities as $option): ?>
                        <option value="<?= e($option) ?>"
                            <?= $priority === $option ? 'selected' : '' ?>>
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">
                    Description
                </label>

                <textarea
                    id="description"
                    name="description"
                    class="form-control"
                    rows="5"
                    required
                    placeholder="Provide details about your technical issue..."
                ><?= e($description) ?></textarea>
            </div>

            <div class="mb-3">
                <label for="screenshot" class="form-label">
                    Upload Screenshot (Optional)
                </label>

                <input
                    type="file"
                    id="screenshot"
                    name="screenshot"
                    class="form-control"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <small class="text-muted">
                    JPEG, PNG or WEBP. Maximum file size: 5 MB.
                </small>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-send"></i> Submit Ticket
            </button>

            <a href="/index.php" class="btn btn-secondary">
                Cancel
            </a>

        </form>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
