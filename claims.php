
<?php
require_once 'config.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Only students can submit claims
if ($_SESSION['role'] !== 'student') {
    header("Location: admin.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$error = '';
$success = '';

$item_id = filter_input(INPUT_GET, 'item_id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle claim submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $proof_description = trim($_POST['proof_description'] ?? '');

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    } elseif (!$item_id) {
        $error = "Invalid item selected.";

    } elseif (strlen($proof_description) < 10) {
        $error = "Please provide more details about your proof of ownership.";

    } else {

        try {

            // Start transaction
            $pdo->beginTransaction();

            // Lock item while processing claim
            $stmt = $pdo->prepare("
                SELECT *
                FROM items
                WHERE item_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$item_id]);
            $item = $stmt->fetch();

            if (!$item) {
                throw new Exception("The selected item does not exist.");
            }

            if ($item['report_type'] !== 'found') {
                throw new Exception("Only found items can be claimed.");
            }

            if ($item['status'] !== 'approved') {
                throw new Exception("This item is no longer available for claiming.");
            }

            if ((int) $item['user_id'] === $user_id) {
                throw new Exception("You cannot claim an item that you reported.");
            }

            // Check for an existing active claim
            $check = $pdo->prepare("
                SELECT claim_id
                FROM claims
                WHERE item_id = ?
                AND claim_status IN ('pending', 'approved')
                LIMIT 1
            ");

            $check->execute([$item_id]);

            if ($check->fetch()) {
                throw new Exception("This item already has an active claim.");
            }

            // Insert claim
            $stmt = $pdo->prepare("
                INSERT INTO claims
                (
                    item_id,
                    user_id,
                    proof_description,
                    claim_status
                )
                VALUES (?, ?, ?, 'pending')
            ");

            $stmt->execute([
                $item_id,
                $user_id,
                $proof_description
            ]);

            // Update item status
            $stmt = $pdo->prepare("
                UPDATE items
                SET status = 'claim_pending'
                WHERE item_id = ?
            ");

            $stmt->execute([$item_id]);

            // Get all active administrators
            $adminStmt = $pdo->query("
                SELECT user_id
                FROM users
                WHERE role = 'admin'
                AND account_status = 'active'
            ");

            $admins = $adminStmt->fetchAll();

            // Prepare notification
            $notificationStmt = $pdo->prepare("
                INSERT INTO notifications
                (user_id, message)
                VALUES (?, ?)
            ");

            $message = "New ownership claim submitted by " .
                       $_SESSION['full_name'] .
                       " for the found item: " .
                       $item['item_name'] .
                       ". Please review the claim in the admin dashboard.";

            // Notify all active administrators
            foreach ($admins as $admin) {

                $notificationStmt->execute([
                    $admin['user_id'],
                    $message
                ]);
            }

            // Save all database changes
            $pdo->commit();

            $success = "Your claim has been submitted successfully! Please wait for admin review.";

            // Generate a new CSRF token
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        } catch (Throwable $e) {

            // Roll back if something fails
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e instanceof PDOException) {
                error_log($e->getMessage());
                $error = "Unable to submit your claim. Please try again.";
            } else {
                $error = $e->getMessage();
            }
        }
    }
}

// Get selected item
$selected_item = null;

if ($item_id) {

    $stmt = $pdo->prepare("
        SELECT
            items.*,
            categories.category_name,
            users.full_name
        FROM items
        INNER JOIN categories
            ON items.category_id = categories.category_id
        INNER JOIN users
            ON items.user_id = users.user_id
        WHERE items.item_id = ?
        AND items.report_type = 'found'
        AND items.status = 'approved'
        AND items.user_id != ?
        LIMIT 1
    ");

    $stmt->execute([$item_id, $user_id]);
    $selected_item = $stmt->fetch();

    if (!$selected_item && $error === '' && $success === '') {
        $error = "This item is not available for claiming.";
    }
}

// Get student's claims
$stmt = $pdo->prepare("
    SELECT
        claims.*,
        items.item_name,
        items.report_type,
        items.location,
        items.image
    FROM claims
    INNER JOIN items
        ON claims.item_id = items.item_id
    WHERE claims.user_id = ?
    ORDER BY claims.claim_date DESC
");

$stmt->execute([$user_id]);
$my_claims = $stmt->fetchAll();

// Get unread notification count
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ?
    AND is_read = 0
");

$stmt->execute([$user_id]);
$unread_count = (int) $stmt->fetchColumn();

// Claim status badge color
function claimStatusClass($status)
{
    switch ($status) {
        case 'pending':
            return 'warning';

        case 'approved':
            return 'success';

        case 'rejected':
            return 'danger';

        case 'completed':
            return 'primary';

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

    <title>My Claims - ChuyZ FindIt</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            ChuyZ FindIt
        </a>

        <button class="navbar-toggler" type="button"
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
                    <a class="nav-link" href="items.php">
                        Browse Items
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="report.php">
                        Report Item
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="claims.php">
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

    <h2 class="fw-bold mb-1">My Claims</h2>

    <p class="text-muted mb-4">
        Submit ownership proof and track your claim requests.
    </p>

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success !== ''): ?>

        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>

    <!-- Claim Form -->
    <?php if ($selected_item): ?>

        <div class="card border-0 shadow-sm mb-5">

            <div class="card-header bg-primary text-white py-3">
                <h5 class="mb-0">Submit Ownership Claim</h5>
            </div>

            <div class="card-body p-4">

                <div class="row g-4">

                    <?php if (
                        !empty($selected_item['image']) &&
                        is_file(__DIR__ . '/' . $selected_item['image'])
                    ): ?>

                        <div class="col-md-4">

                            <img
                                src="<?= htmlspecialchars($selected_item['image']) ?>"
                                class="img-fluid rounded"
                                alt="Found item"
                            >

                        </div>

                    <?php endif; ?>

                    <div class="col-md-8">

                        <h4 class="fw-bold">
                            <?= htmlspecialchars($selected_item['item_name']) ?>
                        </h4>

                        <p>
                            <strong>Category:</strong>
                            <?= htmlspecialchars($selected_item['category_name']) ?>
                        </p>

                        <p>
                            <strong>Location:</strong>
                            <?= htmlspecialchars($selected_item['location']) ?>
                        </p>

                        <p>
                            <strong>Reported by:</strong>
                            <?= htmlspecialchars($selected_item['full_name']) ?>
                        </p>

                    </div>

                </div>

                <hr>

                <form method="POST"
                      action="claims.php?item_id=<?= (int)$selected_item['item_id'] ?>">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="item_id"
                        value="<?= (int)$selected_item['item_id'] ?>"
                    >

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Proof of Ownership
                        </label>

                        <textarea
                            name="proof_description"
                            class="form-control"
                            rows="5"
                            placeholder="Explain why this item belongs to you. Include identifying details that only the owner would know."
                            required
                        ></textarea>

                        <div class="form-text">
                            Provide enough information for the administrator to verify your claim.
                        </div>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Submit Claim
                    </button>

                    <a href="claims.php" class="btn btn-secondary">
                        Cancel
                    </a>

                </form>

            </div>
        </div>

    <?php endif; ?>

    <!-- Claim History -->
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">My Claim History</h5>
        </div>

        <div class="card-body">

            <?php if (count($my_claims) > 0): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>Item</th>
                                <th>Location</th>
                                <th>Proof Submitted</th>
                                <th>Date Submitted</th>
                                <th>Status</th>
                                <th>Admin Remarks</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($my_claims as $claim): ?>

                                <tr>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($claim['item_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['location']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['proof_description']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['claim_date']) ?>
                                    </td>

                                    <td>

                                        <span class="badge bg-<?= claimStatusClass($claim['claim_status']) ?>">
                                            <?= htmlspecialchars(ucfirst($claim['claim_status'])) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= $claim['admin_remarks']
                                            ? htmlspecialchars($claim['admin_remarks'])
                                            : 'No remarks yet' ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="text-center py-5">

                    <h5 class="fw-bold">No Claims Yet</h5>

                    <p class="text-muted">
                        You have not submitted any ownership claims.
                    </p>

                    <a href="items.php" class="btn btn-primary">
                        Browse Found Items
                    </a>

                </div>

            <?php endif; ?>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
