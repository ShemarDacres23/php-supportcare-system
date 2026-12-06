<?php

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';

$allowedPriorities = ['Low', 'Medium', 'High', 'Urgent'];

$title = $title ?? '';
$description = $description ?? '';
$priority = $priority ?? 'Medium';
$error = $error ?? '';

?>

<h2 class="mb-4">Create New Ticket</h2>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert">
        <?= e($error) ?>
    </div>
<?php endif; ?>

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

                <select
                    id="priority"
                    name="priority"
                    class="form-select"
                >
                    <?php foreach ($allowedPriorities as $option): ?>
                        <option
                            value="<?= e($option) ?>"
                            <?= $priority === $option ? 'selected' : '' ?>
                        >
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
