
<?php
require_once __DIR__ . '/config.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Only students can access this page
if ($_SESSION['role'] !== 'student') {
    header("Location: admin.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get dashboard statistics
$stmt = $pdo->prepare("
    SELECT
        SUM(CASE WHEN report_type = 'lost' AND status = 'approved' THEN 1 ELSE 0 END) AS lost_items,
        SUM(CASE WHEN report_type = 'found' AND status = 'approved' THEN 1 ELSE 0 END) AS found_items,
        COUNT(*) AS my_reports
    FROM items
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Get user's claims count
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM claims
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$my_claims = $stmt->fetchColumn();

// Get unread notifications count
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ? AND is_read = 0
");
$stmt->execute([$user_id]);
$unread_notifications = $stmt->fetchColumn();

// Get latest reports
$stmt = $pdo->prepare("
    SELECT
        items.item_name,
        items.report_type,
        items.status,
        items.created_at,
        categories.category_name
    FROM items
    LEFT JOIN categories
        ON items.category_id = categories.category_id
    WHERE items.user_id = ?
    ORDER BY items.created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_reports = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - ChuyZ FindIt</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">ChuyZ FindIt</a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <div class="navbar-nav ms-auto">
                <a class="nav-link active" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="items.php">Browse Items</a>
                <a class="nav-link" href="report.php">Report Item</a>
                <a class="nav-link" href="claims.php">My Claims</a>

                <a class="nav-link" href="notifications.php">
                    Notifications
                    <?php if ($unread_notifications > 0): ?>
                        <span class="badge bg-danger">
                            <?= (int)$unread_notifications ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="container py-5">

    <div class="mb-4">
        <h2>
            Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>!
        </h2>
        <p class="text-muted">
            Welcome to your ChuyZ FindIt student dashboard.
        </p>
    </div>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Approved Lost Items</h6>
                    <h2><?= (int)($stats['lost_items'] ?? 0) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Approved Found Items</h6>
                    <h2><?= (int)($stats['found_items'] ?? 0) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">My Reports</h6>
                    <h2><?= (int)($stats['my_reports'] ?? 0) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">My Claims</h6>
                    <h2><?= (int)$my_claims ?></h2>
                </div>
            </div>
        </div>

    </div>

    <!-- Notifications -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-1">Notifications</h5>
                <?php if ($unread_notifications > 0): ?>
                    <p class="text-muted mb-0">
                        You have <?= (int)$unread_notifications ?> unread notification(s).
                    </p>
                <?php else: ?>
                    <p class="text-muted mb-0">
                        You're all caught up!
                    </p>
                <?php endif; ?>
            </div>

            <a href="notifications.php" class="btn btn-primary">
                View Notifications
            </a>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h5 class="mb-3">Quick Actions</h5>

            <a href="report.php" class="btn btn-primary me-2 mb-2">
                Report an Item
            </a>

            <a href="items.php" class="btn btn-success me-2 mb-2">
                Browse Items
            </a>

            <a href="claims.php" class="btn btn-warning mb-2">
                View My Claims
            </a>
        </div>
    </div>

    <!-- Recent Reports -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <h5 class="mb-3">My Recent Reports</h5>

            <?php if (empty($recent_reports)): ?>

                <div class="alert alert-info mb-0">
                    You haven't submitted any reports yet.
                </div>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Date Reported</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($recent_reports as $report): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($report['item_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($report['category_name'] ?? 'Uncategorized') ?>
                                    </td>

                                    <td>
                                        <?= ucfirst(htmlspecialchars($report['report_type'])) ?>
                                    </td>

                                    <td>
                                        <?php
                                        $status = $report['status'];
                                        $badge = 'secondary';

                                        if ($status === 'approved') {
                                            $badge = 'success';
                                        } elseif ($status === 'pending') {
                                            $badge = 'warning';
                                        } elseif ($status === 'rejected') {
                                            $badge = 'danger';
                                        } elseif ($status === 'claimed' || $status === 'claim_pending') {
                                            $badge = 'info';
                                        } elseif ($status === 'returned') {
                                            $badge = 'primary';
                                        }
                                        ?>

                                        <span class="badge bg-<?= $badge ?>">
                                            <?= ucfirst(str_replace('_', ' ', htmlspecialchars($status))) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= date('M d, Y', strtotime($report['created_at'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
