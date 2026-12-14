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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Activate or deactivate a student account
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {
        try {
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

            $new_status = $user['account_status'] === 'active' ? 'inactive' : 'active';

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
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header("Location: manage_accounts.php");
            exit;

        } catch (Exception $e) {
            error_log($e->getMessage());
            $error = $e instanceof PDOException
                ? "A database error occurred. Please try again."
                : $e->getMessage();
        }
    }
}

// Counts for the sidebar badges
$pending_items = $pdo->query("
    SELECT COUNT(*) FROM items WHERE status = 'pending'
")->fetchColumn();

$pending_claims = $pdo->query("
    SELECT COUNT(*) FROM claims WHERE claim_status = 'pending'
")->fetchColumn();

$approved_claims = $pdo->query("
    SELECT COUNT(*) FROM claims WHERE claim_status = 'approved'
")->fetchColumn();

// Get student accounts
$stmt = $pdo->query("
    SELECT user_id, student_number, full_name, email, account_status, created_at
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
    <title>Manage Accounts - ChuyZ FindIt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .admin-layout { min-height: calc(100vh - 56px); }
        .admin-sidebar { width: 250px; flex: 0 0 250px; background: #212529; min-height: calc(100vh - 56px); padding: 24px 14px; }
        .sidebar-heading { color: #adb5bd; font-size: .75rem; font-weight: 700; letter-spacing: .08em; padding: 0 12px; margin-bottom: 12px; text-transform: uppercase; }
        .admin-sidebar .nav-link { color: #dee2e6; border-radius: 8px; padding: 11px 12px; margin-bottom: 6px; }
        .admin-sidebar .nav-link:hover, .admin-sidebar .nav-link.active { color: #fff; background: #495057; }
        .admin-main { min-width: 0; }
        @media (max-width: 767.98px) {
            .admin-layout { display: block !important; }
            .admin-sidebar { width: 100%; min-height: auto; padding: 12px; }
            .admin-sidebar .nav { flex-direction: row; flex-wrap: wrap; gap: 8px; }
            .admin-sidebar .nav-link { margin: 0; }
        }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="admin.php">ChuyZ FindIt | Admin</a>
        <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
    </div>
</nav>

<div class="admin-layout d-flex">
    <aside class="admin-sidebar">
        <div class="sidebar-heading">Main Menu</div>
        <ul class="nav nav-pills flex-column">
            <li class="nav-item">
                <a class="nav-link" href="admin.php">Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link d-flex justify-content-between align-items-center gap-2" href="admin.php?view=reports">
                    Pending Reports
                    <span class="badge bg-warning text-dark"><?= (int)$pending_items ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link d-flex justify-content-between align-items-center gap-2" href="admin.php?view=claims">
                    Student Claims
                    <span class="badge bg-primary"><?= (int)$pending_claims ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link d-flex justify-content-between align-items-center gap-2" href="admin.php?view=returns">
                    Awaiting Return
                    <span class="badge bg-success"><?= (int)$approved_claims ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage_accounts.php">Manage Accounts</a>
            </li>
        </ul>
    </aside>

    <main class="admin-main flex-grow-1">
        <div class="container-fluid px-4 px-lg-5 py-5">
            <div class="mb-4">
                <h2 class="fw-bold">Manage Accounts</h2>
                <p class="text-muted">View student accounts and manage their access.</p>
            </div>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Student Accounts (<?= count($students) ?>)</h5>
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
                                            <td><?= htmlspecialchars($student['student_number'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($student['full_name']) ?></td>
                                            <td><?= htmlspecialchars($student['email']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $student['account_status'] === 'active' ? 'success' : 'secondary' ?>">
                                                    <?= htmlspecialchars(ucfirst($student['account_status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="user_id" value="<?= (int)$student['user_id'] ?>">
                                                    <button type="submit" class="btn btn-<?= $student['account_status'] === 'active' ? 'danger' : 'success' ?> btn-sm"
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
                        <p class="text-muted text-center py-4 mb-0">No student accounts found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>