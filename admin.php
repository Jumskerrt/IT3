
<?php
require_once 'config.php';

// Only administrators can access this page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$admin_id = (int) $_SESSION['user_id'];
$error = '';
$success = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST['action'] ?? '';

        try {

            // Approve or reject item reports
            if (in_array($action, ['approve_item', 'reject_item'], true)) {

                $item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
                $remarks = trim($_POST['remarks'] ?? '');

                if (!$item_id) {
                    throw new Exception("Invalid item selected.");
                }

                $new_status = $action === 'approve_item' ? 'approved' : 'rejected';

                $stmt = $pdo->prepare("
                    SELECT item_id, user_id, item_name, status
                    FROM items
                    WHERE item_id = ?
                ");
                $stmt->execute([$item_id]);
                $item = $stmt->fetch();

                if (!$item || $item['status'] !== 'pending') {
                    throw new Exception("This report is no longer pending.");
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    UPDATE items
                    SET status = ?, admin_remarks = ?
                    WHERE item_id = ? AND status = 'pending'
                ");

                $stmt->execute([
                    $new_status,
                    $remarks !== '' ? $remarks : null,
                    $item_id
                ]);

                if ($stmt->rowCount() !== 1) {
                    throw new Exception("The report could not be updated.");
                }

                $message = $new_status === 'approved'
                    ? "Your item report for \"" . $item['item_name'] . "\" has been approved."
                    : "Your item report for \"" . $item['item_name'] . "\" has been rejected.";

                if ($remarks !== '') {
                    $message .= " Admin remarks: " . $remarks;
                }

                $notify = $pdo->prepare("
                    INSERT INTO notifications (user_id, message)
                    VALUES (?, ?)
                ");
                $notify->execute([$item['user_id'], $message]);

                $pdo->commit();

                $_SESSION['admin_message'] = "Item report successfully " . $new_status . ".";

            }

            // Approve or reject student claims
            elseif (in_array($action, ['approve_claim', 'reject_claim'], true)) {

                $claim_id = filter_input(INPUT_POST, 'claim_id', FILTER_VALIDATE_INT);
                $remarks = trim($_POST['remarks'] ?? '');

                if (!$claim_id) {
                    throw new Exception("Invalid claim selected.");
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT
                        claims.*,
                        items.item_name,
                        items.status AS item_status
                    FROM claims
                    INNER JOIN items
                        ON claims.item_id = items.item_id
                    WHERE claims.claim_id = ?
                    FOR UPDATE
                ");

                $stmt->execute([$claim_id]);
                $claim = $stmt->fetch();

                if (!$claim || $claim['claim_status'] !== 'pending') {
                    throw new Exception("This claim is no longer pending.");
                }

                if ($action === 'approve_claim') {

                    if ($claim['item_status'] !== 'claim_pending') {
                        throw new Exception("This item is not awaiting claim review.");
                    }

                    // Approve claim
                    $stmt = $pdo->prepare("
                        UPDATE claims
                        SET claim_status = 'approved',
                            reviewed_by = ?,
                            admin_remarks = ?,
                            reviewed_at = NOW()
                        WHERE claim_id = ?
                    ");

                    $stmt->execute([
                        $admin_id,
                        $remarks !== '' ? $remarks : null,
                        $claim_id
                    ]);

                    // Mark item as claimed
                    $stmt = $pdo->prepare("
                        UPDATE items
                        SET status = 'claimed'
                        WHERE item_id = ?
                    ");

                    $stmt->execute([$claim['item_id']]);

                    $message = "Your claim for \"" . $claim['item_name'] . "\" has been approved. Please coordinate with the school administrator for the return of the item.";

                    $_SESSION['admin_message'] = "Student claim successfully approved.";

                } else {

                    // Reject claim
                    $stmt = $pdo->prepare("
                        UPDATE claims
                        SET claim_status = 'rejected',
                            reviewed_by = ?,
                            admin_remarks = ?,
                            reviewed_at = NOW()
                        WHERE claim_id = ?
                    ");

                    $stmt->execute([
                        $admin_id,
                        $remarks !== '' ? $remarks : null,
                        $claim_id
                    ]);

                    // Make item available again
                    $stmt = $pdo->prepare("
                        UPDATE items
                        SET status = 'approved'
                        WHERE item_id = ? AND status = 'claim_pending'
                    ");

                    $stmt->execute([$claim['item_id']]);

                    $message = "Your claim for \"" . $claim['item_name'] . "\" has been rejected.";

                    $_SESSION['admin_message'] = "Student claim successfully rejected.";
                }

                if ($remarks !== '') {
                    $message .= " Admin remarks: " . $remarks;
                }

                $notify = $pdo->prepare("
                    INSERT INTO notifications (user_id, message)
                    VALUES (?, ?)
                ");

                $notify->execute([
                    $claim['user_id'],
                    $message
                ]);

                $pdo->commit();

            }

            // Mark an approved claim as completed
            elseif ($action === 'complete_claim') {

                $claim_id = filter_input(INPUT_POST, 'claim_id', FILTER_VALIDATE_INT);

                if (!$claim_id) {
                    throw new Exception("Invalid claim selected.");
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT
                        claims.*,
                        items.item_name,
                        items.status AS item_status
                    FROM claims
                    INNER JOIN items
                        ON claims.item_id = items.item_id
                    WHERE claims.claim_id = ?
                    FOR UPDATE
                ");

                $stmt->execute([$claim_id]);
                $claim = $stmt->fetch();

                if (
                    !$claim ||
                    $claim['claim_status'] !== 'approved' ||
                    $claim['item_status'] !== 'claimed'
                ) {
                    throw new Exception("This claim cannot be completed.");
                }

                $stmt = $pdo->prepare("
                    UPDATE claims
                    SET claim_status = 'completed',
                        reviewed_by = ?,
                        reviewed_at = NOW()
                    WHERE claim_id = ?
                ");

                $stmt->execute([$admin_id, $claim_id]);

                $stmt = $pdo->prepare("
                    UPDATE items
                    SET status = 'returned'
                    WHERE item_id = ?
                ");

                $stmt->execute([$claim['item_id']]);

                $notify = $pdo->prepare("
                    INSERT INTO notifications (user_id, message)
                    VALUES (?, ?)
                ");

                $notify->execute([
                    $claim['user_id'],
                    "Your claim for \"" . $claim['item_name'] . "\" has been marked as completed. The item has been returned."
                ]);

                $pdo->commit();

                $_SESSION['admin_message'] = "Claim successfully marked as completed.";

            }

            // Activate or deactivate student accounts
            elseif ($action === 'toggle_user') {

                $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

                if (!$user_id || $user_id === $admin_id) {
                    throw new Exception("Invalid account selected.");
                }

                $stmt = $pdo->prepare("
                    SELECT user_id, full_name, role, account_status
                    FROM users
                    WHERE user_id = ?
                ");

                $stmt->execute([$user_id]);
                $user = $stmt->fetch();

                if (!$user || $user['role'] !== 'student') {
                    throw new Exception("Only student accounts can be changed here.");
                }

                $new_status = $user['account_status'] === 'active'
                    ? 'inactive'
                    : 'active';

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET account_status = ?
                    WHERE user_id = ? AND role = 'student'
                ");

                $stmt->execute([$new_status, $user_id]);

                $notify = $pdo->prepare("
                    INSERT INTO notifications (user_id, message)
                    VALUES (?, ?)
                ");

                $notify->execute([
                    $user_id,
                    "Your account has been " . $new_status . " by the administrator."
                ]);

                $_SESSION['admin_message'] = "Student account successfully " . $new_status . ".";

            }

            else {
                throw new Exception("Invalid admin action.");
            }

            // Refresh the page after a successful action
            if ($pdo->inTransaction()) {
                $pdo->commit();
            }

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header("Location: admin.php");
            exit;

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error = $e instanceof PDOException
                ? "A database error occurred. Please try again."
                : $e->getMessage();
        }
    }
}

// Dashboard statistics
$total_users = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'student'
")->fetchColumn();

$total_items = $pdo->query("
    SELECT COUNT(*) FROM items
")->fetchColumn();

$pending_items = $pdo->query("
    SELECT COUNT(*) FROM items WHERE status = 'pending'
")->fetchColumn();

$pending_claims = $pdo->query("
    SELECT COUNT(*) FROM claims WHERE claim_status = 'pending'
")->fetchColumn();

$completed_claims = $pdo->query("
    SELECT COUNT(*) FROM claims WHERE claim_status = 'completed'
")->fetchColumn();

// Get pending item reports
$stmt = $pdo->query("
    SELECT
        items.*,
        categories.category_name,
        users.full_name
    FROM items
    INNER JOIN categories
        ON items.category_id = categories.category_id
    INNER JOIN users
        ON items.user_id = users.user_id
    WHERE items.status = 'pending'
    ORDER BY items.created_at DESC
");

$pending_reports = $stmt->fetchAll();

// Get pending claims
$stmt = $pdo->query("
    SELECT
        claims.*,
        items.item_name,
        items.image,
        users.full_name,
        users.email
    FROM claims
    INNER JOIN items
        ON claims.item_id = items.item_id
    INNER JOIN users
        ON claims.user_id = users.user_id
    WHERE claims.claim_status = 'pending'
    ORDER BY claims.claim_date DESC
");

$pending_claim_list = $stmt->fetchAll();

// Get approved claims awaiting completion
$stmt = $pdo->query("
    SELECT
        claims.*,
        items.item_name,
        users.full_name,
        users.email
    FROM claims
    INNER JOIN items
        ON claims.item_id = items.item_id
    INNER JOIN users
        ON claims.user_id = users.user_id
    WHERE claims.claim_status = 'approved'
    ORDER BY claims.reviewed_at DESC
");

$approved_claim_list = $stmt->fetchAll();

// Get student accounts
$stmt = $pdo->query("
    SELECT user_id, student_number, full_name, email,
           account_status, created_at
    FROM users
    WHERE role = 'student'
    ORDER BY created_at DESC
");

$students = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - ChuyZ FindIt</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">

        <a class="navbar-brand fw-bold" href="admin.php">
            ChuyZ FindIt | Admin
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link active" href="admin.php">Dashboard</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="index.php">View Website</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="logout.php">Logout</a>
                </li>

            </ul>

        </div>
    </div>
</nav>

<div class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold">Admin Dashboard</h2>
        <p class="text-muted">
            Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>.
            Manage reports, claims, and student accounts.
        </p>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row g-3 mb-5">

        <div class="col-md-4 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Students</p>
                    <h3 class="fw-bold"><?= (int)$total_users ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Reports</p>
                    <h3 class="fw-bold"><?= (int)$total_items ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Pending Reports</p>
                    <h3 class="fw-bold text-warning"><?= (int)$pending_items ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Pending Claims</p>
                    <h3 class="fw-bold text-primary"><?= (int)$pending_claims ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Completed Claims</p>
                    <h3 class="fw-bold text-success"><?= (int)$completed_claims ?></h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Pending Item Reports -->
    <div class="card border-0 shadow-sm mb-5">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                Pending Item Reports (<?= count($pending_reports) ?>)
            </h5>
        </div>

        <div class="card-body">

            <?php if (count($pending_reports) > 0): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Image</th>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Location</th>
                                <th>Reported By</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($pending_reports as $item): ?>

                                <tr>

                                    <td>
                                        <?php if (!empty($item['image']) &&
                                            is_file(__DIR__ . '/' . $item['image'])): ?>

                                            <img
                                                src="<?= htmlspecialchars($item['image']) ?>"
                                                alt="Item"
                                                width="65"
                                                height="55"
                                                style="object-fit:cover;"
                                                class="rounded"
                                            >

                                        <?php else: ?>
                                            No image
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong><?= htmlspecialchars($item['item_name']) ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            <?= htmlspecialchars($item['date_reported']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= $item['report_type'] === 'lost' ? 'danger' : 'success' ?>">
                                            <?= htmlspecialchars(ucfirst($item['report_type'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['category_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['location']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['full_name']) ?>
                                    </td>

                                    <td style="min-width:230px;">

                                        <form method="POST" class="mb-2">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="item_id"
                                                   value="<?= (int)$item['item_id'] ?>">

                                            <input type="text" name="remarks"
                                                   class="form-control form-control-sm mb-2"
                                                   placeholder="Admin remarks (optional)">

                                            <button type="submit" name="action"
                                                    value="approve_item"
                                                    class="btn btn-success btn-sm">
                                                Approve
                                            </button>

                                            <button type="submit" name="action"
                                                    value="reject_item"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Reject this report?')">
                                                Reject
                                            </button>
                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="text-muted text-center py-4 mb-0">
                    No pending item reports.
                </p>

            <?php endif; ?>

        </div>
    </div>

    <!-- Pending Claims -->
    <div class="card border-0 shadow-sm mb-5">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                Pending Student Claims (<?= count($pending_claim_list) ?>)
            </h5>
        </div>

        <div class="card-body">

            <?php if (count($pending_claim_list) > 0): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Proof of Ownership</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($pending_claim_list as $claim): ?>

                                <tr>

                                    <td>
                                        <strong><?= htmlspecialchars($claim['item_name']) ?></strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['full_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['email']) ?>
                                    </td>

                                    <td style="min-width:220px;">
                                        <?= nl2br(htmlspecialchars($claim['proof_description'])) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['claim_date']) ?>
                                    </td>

                                    <td style="min-width:230px;">

                                        <form method="POST">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="claim_id"
                                                   value="<?= (int)$claim['claim_id'] ?>">

                                            <input type="text" name="remarks"
                                                   class="form-control form-control-sm mb-2"
                                                   placeholder="Admin remarks (optional)">

                                            <button type="submit" name="action"
                                                    value="approve_claim"
                                                    class="btn btn-success btn-sm">
                                                Approve
                                            </button>

                                            <button type="submit" name="action"
                                                    value="reject_claim"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Reject this claim?')">
                                                Reject
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="text-muted text-center py-4 mb-0">
                    No pending student claims.
                </p>

            <?php endif; ?>

        </div>
    </div>

    <!-- Approved Claims -->
    <div class="card border-0 shadow-sm mb-5">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                Approved Claims Awaiting Return
            </h5>
        </div>

        <div class="card-body">

            <?php if (count($approved_claim_list) > 0): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Approved Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($approved_claim_list as $claim): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($claim['item_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['full_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['email']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($claim['reviewed_at'] ?? '') ?>
                                    </td>

                                    <td>

                                        <form method="POST">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="claim_id"
                                                   value="<?= (int)$claim['claim_id'] ?>">

                                            <button type="submit" name="action"
                                                    value="complete_claim"
                                                    class="btn btn-primary btn-sm"
                                                    onclick="return confirm('Confirm that this item has been returned to the student?')">
                                                Mark as Completed
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="text-muted text-center py-4 mb-0">
                    No approved claims awaiting return.
                </p>

            <?php endif; ?>

        </div>
    </div>

    <!-- Student Accounts -->
    <div class="card border-0 shadow-sm mb-5">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                Manage Student Accounts (<?= count($students) ?>)
            </h5>
        </div>

        <div class="card-body">

            <?php if (count($students) > 0): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Student Number</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Account Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($students as $student): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($student['student_number'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['full_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['email']) ?>
                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $student['account_status'] === 'active' ? 'success' : 'secondary' ?>">
                                            <?= htmlspecialchars(ucfirst($student['account_status'])) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <form method="POST">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="user_id"
                                                   value="<?= (int)$student['user_id'] ?>">

                                            <button type="submit" name="action"
                                                    value="toggle_user"
                                                    class="btn btn-<?= $student['account_status'] === 'active' ? 'danger' : 'success' ?> btn-sm"
                                                    onclick="return confirm('Change this student account status?')">

                                                <?= $student['account_status'] === 'active' ? 'Deactivate' : 'Activate' ?>

                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="text-muted text-center py-4 mb-0">
                    No student accounts found.
                </p>

            <?php endif; ?>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
