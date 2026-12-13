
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

$user_id = (int) $_SESSION['user_id'];

// Search and filter
$search = trim($_GET['search'] ?? '');
$filter = $_GET['type'] ?? '';

$sql = "SELECT
            items.*,
            categories.category_name,
            users.full_name
        FROM items
        INNER JOIN categories
            ON items.category_id = categories.category_id
        INNER JOIN users
            ON items.user_id = users.user_id
        WHERE items.status IN ('approved', 'claim_pending', 'claimed', 'returned')";

$params = [];

if ($search !== '') {
    $sql .= " AND (
                items.item_name LIKE ?
                OR items.description LIKE ?
                OR items.location LIKE ?
                OR categories.category_name LIKE ?
              )";

    $keyword = "%$search%";

    $params = [
        $keyword,
        $keyword,
        $keyword,
        $keyword
    ];
}

if (in_array($filter, ['lost', 'found'], true)) {
    $sql .= " AND items.report_type = ?";
    $params[] = $filter;
}

$sql .= " ORDER BY items.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Get unread notification count
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ?
    AND is_read = 0
");

$stmt->execute([$user_id]);
$unread_count = (int) $stmt->fetchColumn();

// Item status label
function itemStatusLabel($status)
{
    switch ($status) {
        case 'approved':
            return 'Available';

        case 'claim_pending':
            return 'Claim Pending';

        case 'claimed':
            return 'Claimed';

        case 'returned':
            return 'Returned';

        default:
            return ucfirst($status);
    }
}

// Item status badge color
function itemStatusClass($status)
{
    switch ($status) {
        case 'approved':
            return 'success';

        case 'claim_pending':
            return 'warning';

        case 'claimed':
            return 'secondary';

        case 'returned':
            return 'info';

        default:
            return 'secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Browse Items - ChuyZ FindIt</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            ChuyZ FindIt
        </a>

        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="items.php">
                        Browse Items
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="report.php">
                        Report Item
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="claims.php">
                        My Claims
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="notifications.php">
                        Notifications

                        <?php if ($unread_count > 0): ?>
                            <span class="badge bg-danger">
                                <?= $unread_count ?>
                            </span>
                        <?php endif; ?>

                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        Logout
                    </a>
                </li>

            </ul>

        </div>

    </div>

</nav>

<div class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold">
                Browse Lost and Found Items
            </h2>

            <p class="text-muted mb-0">
                Find items reported by students.
            </p>

        </div>

        <a href="report.php" class="btn btn-primary mt-3 mt-md-0">
            Report an Item
        </a>

    </div>

    <!-- Search and Filter -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" action="items.php">

                <div class="row g-2">

                    <div class="col-md-6">

                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search item, description, or location..."
                            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                        >

                    </div>

                    <div class="col-md-3">

                        <select name="type" class="form-select">

                            <option value="">All Items</option>

                            <option value="lost"
                                <?= $filter === 'lost' ? 'selected' : '' ?>>
                                Lost Items
                            </option>

                            <option value="found"
                                <?= $filter === 'found' ? 'selected' : '' ?>>
                                Found Items
                            </option>

                        </select>

                    </div>

                    <div class="col-md-3 d-grid">

                        <button type="submit" class="btn btn-primary">
                            Search Items
                        </button>

                    </div>

                </div>

                <div class="mt-2">

                    <a href="items.php" class="text-decoration-none">
                        Clear Search and Filters
                    </a>

                </div>

            </form>

        </div>

    </div>

    <!-- Item Results -->
    <div class="mb-3">

        <h5 class="fw-bold">
            Available Reports (<?= count($items) ?>)
        </h5>

    </div>

    <div class="row g-4">

        <?php if (count($items) > 0): ?>

            <?php foreach ($items as $item): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="card h-100 shadow-sm border-0">

                        <?php if (
                            !empty($item['image']) &&
                            is_file(__DIR__ . '/' . $item['image'])
                        ): ?>

                            <img
                                src="<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>"
                                class="card-img-top"
                                alt="Item photo"
                                style="height: 220px; object-fit: cover;"
                            >

                        <?php else: ?>

                            <div class="bg-secondary-subtle d-flex align-items-center justify-content-center"
                                 style="height: 220px;">

                                <span class="text-muted">
                                    No Image Available
                                </span>

                            </div>

                        <?php endif; ?>

                        <div class="card-body">

                            <div class="d-flex justify-content-between align-items-center mb-2">

                                <?php if ($item['report_type'] === 'lost'): ?>

                                    <span class="badge bg-danger">
                                        Lost Item
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-success">
                                        Found Item
                                    </span>

                                <?php endif; ?>

                                <span class="badge bg-<?= itemStatusClass($item['status']) ?>">
                                    <?= htmlspecialchars(itemStatusLabel($item['status'])) ?>
                                </span>

                            </div>

                            <h5 class="card-title fw-bold">
                                <?= htmlspecialchars($item['item_name']) ?>
                            </h5>

                            <p class="text-muted small mb-2">
                                <?= htmlspecialchars($item['category_name']) ?>
                            </p>

                            <p class="card-text">
                                <?= nl2br(htmlspecialchars($item['description'])) ?>
                            </p>

                            <hr>

                            <p class="small mb-1">
                                <strong>Location:</strong>
                                <?= htmlspecialchars($item['location']) ?>
                            </p>

                            <p class="small mb-1">
                                <strong>Date:</strong>
                                <?= htmlspecialchars($item['date_reported']) ?>
                            </p>

                            <p class="small mb-0">
                                <strong>Reported by:</strong>
                                <?= htmlspecialchars($item['full_name']) ?>
                            </p>

                        </div>

                        <div class="card-footer bg-white border-0 pb-3">

                            <?php if ((int) $item['user_id'] === $user_id): ?>

                                <button class="btn btn-outline-secondary w-100" disabled>
                                    Your Report
                                </button>

                            <?php elseif (
                                $item['report_type'] === 'found' &&
                                $item['status'] === 'approved'
                            ): ?>

                                <a href="claims.php?item_id=<?= (int) $item['item_id'] ?>"
                                   class="btn btn-primary w-100">
                                    Claim This Item
                                </a>

                            <?php else: ?>

                                <button class="btn btn-outline-secondary w-100" disabled>
                                    Not Available for Claim
                                </button>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="col-12">

                <div class="card border-0 shadow-sm">

                    <div class="card-body text-center py-5">

                        <h5 class="fw-bold">
                            No Items Found
                        </h5>

                        <p class="text-muted mb-3">
                            There are no approved items matching your search.
                        </p>

                        <a href="items.php" class="btn btn-outline-primary">
                            View All Items
                        </a>

                    </div>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
