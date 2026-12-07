
<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Allow students only
if ($_SESSION['role'] !== 'student') {
    header("Location: admin.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Count approved lost items
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM items 
    WHERE report_type = 'lost' AND status = 'approved'
");
$stmt->execute();
$total_lost = $stmt->fetchColumn();

// Count approved found items
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM items 
    WHERE report_type = 'found' AND status = 'approved'
");
$stmt->execute();
$total_found = $stmt->fetchColumn();

// Count items reported by the current student
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM items 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$my_reports = $stmt->fetchColumn();

// Count claims submitted by the current student
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM claims 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$my_claims = $stmt->fetchColumn();

// Get recent reports
$stmt = $pdo->prepare("
    SELECT item_id, item_name, report_type, location, status, created_at
    FROM items
    WHERE user_id = ?
    ORDER BY created_at DESC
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

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            ChuyZ FindIt
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="items.php">Browse Items</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="report.php">Report Item</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="claims.php">My Claims</a>
                </li>
            </ul>

            <span class="navbar-text text-white me-3">
                <?= htmlspecialchars($_SESSION['full_name']) ?>
            </span>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Logout
            </a>
        </div>
    </div>
</nav>

<div class="container py-4">

    <div class="mb-4">
        <h2 class="fw-bold">
            Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>!
        </h2>
        <p class="text-muted">
            Manage your lost and found reports from your dashboard.
        </p>
    </div>

    <!-- Dashboard statistics -->
    <div class="row g-4 mb-4">

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Lost Items</h6>
                    <h2 class="fw-bold text-danger">
                        <?= $total_lost ?>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Found Items</h6>
                    <h2 class="fw-bold text-success">
                        <?= $total_found ?>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">My Reports</h6>
                    <h2 class="fw-bold text-primary">
                        <?= $my_reports ?>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">My Claims</h6>
                    <h2 class="fw-bold text-warning">
                        <?= $my_claims ?>
                    </h2>
                </div>
            </div>
        </div>

    </div>

    <!-- Quick actions -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">

            <h5 class="fw-bold mb-3">Quick Actions</h5>

            <a href="report.php" class="btn btn-primary me-2 mb-2">
                Report Lost or Found Item
            </a>

            <a href="items.php" class="btn btn-outline-primary me-2 mb-2">
                Browse Items
            </a>

            <a href="claims.php" class="btn btn-outline-success mb-2">
                View My Claims
            </a>

        </div>
    </div>

    <!-- Recent reports -->
    <div class="card shadow-sm border-0">
        <div class="card-body">

            <h5 class="fw-bold mb-3">My Recent Reports</h5>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Item Name</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Date Reported</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($recent_reports) > 0): ?>

                            <?php foreach ($recent_reports as $item): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars($item['item_name']) ?>
                                    </td>

                                    <td>
                                        <?= ucfirst(htmlspecialchars($item['report_type'])) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['location']) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= ucfirst(htmlspecialchars($item['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= date('M d, Y', strtotime($item['created_at'])) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    You have not submitted any reports yet.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>

<footer class="text-center py-3 mt-4 bg-white">
    <p class="text-muted mb-0">
        &copy; <?= date('Y') ?> ChuyZ FindIt
    </p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
