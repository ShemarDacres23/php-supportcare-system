<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $priority = $_POST['priority'];
    $user_id = $_SESSION['user_id'];
    $screenshot_path = null;

    if (!empty($_FILES['screenshot']['name'])) {
        $target_dir = __DIR__ . "/assets/uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES["screenshot"]["name"]);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES["screenshot"]["tmp_name"], $target_file)) {
            $screenshot_path = "/assets/uploads/" . $file_name;
        }
    }

    if (!empty($title) && !empty($description)) {
        $stmt = $pdo->prepare("INSERT INTO tickets (user_id, title, description, priority, screenshot_path) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $title, $description, $priority, $screenshot_path]);
        header("Location: /index.php");
        exit;
    } else {
        $error = "Please fill in all required fields.";
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<h2 class="mb-4">Create New Ticket</h2>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="create_ticket.php" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Issue Title</label>
                <input type="text" name="title" class="form-control" required placeholder="e.g. Cannot connect to office Wi-Fi">
            </div>

            <div class="mb-3">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-select">
                    <option value="Low">Low</option>
                    <option value="Medium" selected>Medium</option>
                    <option value="High">High</option>
                    <option value="Urgent">Urgent</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="5" required placeholder="Provide details about your technical issue..."></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Upload Screenshot (Optional)</label>
                <input type="file" name="screenshot" class="form-control" accept="image/*">
            </div>

            <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Submit Ticket</button>
            <a href="/index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>