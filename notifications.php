
<?php
require_once __DIR__ . '/config.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Mark all notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $stmt = $pdo->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);

    header("Location: notifications.php");
    exit;
}

// Get unread notification count
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ? AND is_read = 0
");
$stmt->execute([$user_id]);
$unread_count = $stmt->fetchColumn();

// Get notifications
$stmt = $pdo->prepare("
    SELECT notification_id, message, is_read, created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - ChuyZ FindIt</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">ChuyZ FindIt</a>

        <div class="navbar-nav ms-auto">
            <?php if ($role === 'admin'): ?>
                <a class="nav-link" href="admin.php">Admin Dashboard</a>
            <?php else: ?>
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="items.php">Browse Items</a>
                <a class="nav-link" href="report.php">Report Item</a>
                <a class="nav-link" href="claims.php">My Claims</a>
            <?php endif; ?>

            <a class="nav-link active" href="notifications.php">
                Notifications
                <?php if ($unread_count > 0): ?>
                    <span class="badge bg-danger"><?= $unread_count ?></span>
                <?php endif; ?>
            </a>

            <a class="nav-link" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Notifications</h2>
            <p class="text-muted mb-0">
                You have <?= (int)$unread_count ?> unread notification(s).
            </p>
        </div>

        <?php if ($unread_count > 0): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <button type="submit" name="mark_all_read"
                        class="btn btn-primary">
                    Mark All as Read
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>

        <div class="alert alert-info">
            You don't have any notifications yet.
        </div>

    <?php else: ?>

        <div class="card shadow-sm">
            <div class="list-group list-group-flush">

                <?php foreach ($notifications as $notification): ?>

                    <div class="list-group-item p-4
                        <?= $notification['is_read'] ? 'bg-white' : 'bg-primary-subtle' ?>">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>
                                <p class="mb-1">
                                    <?= htmlspecialchars($notification['message']) ?>
                                </p>

                                <small class="text-muted">
                                    <?= date('F d, Y - h:i A', strtotime($notification['created_at'])) ?>
                                </small>
                            </div>

                            <?php if (!$notification['is_read']): ?>
                                <span class="badge bg-primary">New</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Read</span>
                            <?php endif; ?>

                        </div>
                    </div>

                <?php endforeach; ?>

            </div>
        </div>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
