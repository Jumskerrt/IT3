
<?php
require_once __DIR__ . '/config.php';

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Only students can submit reports
if ($_SESSION['role'] !== 'student') {
    header("Location: admin.php");
    exit;
}

$error = '';
$success = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC");
$categories = $stmt->fetchAll();

// Keep form values
$item_name = '';
$report_type = '';
$category_id = '';
$description = '';
$location = '';
$date_reported = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        $item_name = trim($_POST['item_name'] ?? '');
        $report_type = $_POST['report_type'] ?? '';
        $category_id = $_POST['category_id'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $date_reported = $_POST['date_reported'] ?? '';

        // Validate required fields
        if (
            $item_name === '' ||
            $report_type === '' ||
            $category_id === '' ||
            $description === '' ||
            $location === '' ||
            $date_reported === ''
        ) {
            $error = "Please complete all required fields.";

        } elseif (!in_array($report_type, ['lost', 'found'], true)) {
            $error = "Please select a valid report type.";

        } elseif (!ctype_digit($category_id)) {
            $error = "Please select a valid category.";

        } elseif (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_reported) ||
            !checkdate(
                (int)substr($date_reported, 5, 2),
                (int)substr($date_reported, 8, 2),
                (int)substr($date_reported, 0, 4)
            ) ||
            $date_reported > date('Y-m-d')
        ) {
            $error = "Please enter a valid date.";

        } else {

            // Check if category exists
            $checkCategory = $pdo->prepare(
                "SELECT category_id FROM categories WHERE category_id = ?"
            );
            $checkCategory->execute([$category_id]);

            if (!$checkCategory->fetch()) {
                $error = "The selected category does not exist.";

            } else {

                $image_path = null;
                $uploaded_file = null;

                // Handle image upload
                if (
                    isset($_FILES['image']) &&
                    $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                        $error = "There was a problem uploading your image.";

                    } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                        $error = "Image must not exceed 5MB.";

                    } else {

                        $tmp_name = $_FILES['image']['tmp_name'];

                        $allowed_types = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        $file_info = new finfo(FILEINFO_MIME_TYPE);
                        $mime_type = $file_info->file($tmp_name);

                        if (!isset($allowed_types[$mime_type])) {
                            $error = "Only JPG, PNG, and WEBP images are allowed.";

                        } elseif (getimagesize($tmp_name) === false) {
                            $error = "The uploaded file is not a valid image.";

                        } else {

                            $upload_dir = __DIR__ . '/uploads/';

                            if (
                                !is_dir($upload_dir) &&
                                !mkdir($upload_dir, 0755, true)
                            ) {
                                $error = "Unable to create the uploads folder.";

                            } else {

                                $file_name = bin2hex(random_bytes(16))
                                    . '.'
                                    . $allowed_types[$mime_type];

                                $destination = $upload_dir . $file_name;

                                if (move_uploaded_file($tmp_name, $destination)) {
                                    $image_path = 'uploads/' . $file_name;
                                    $uploaded_file = $destination;

                                } else {
                                    $error = "Unable to save the uploaded image.";
                                }
                            }
                        }
                    }
                }

                // Save report and notify administrators
                if ($error === '') {

                    try {

                        // Start database transaction
                        $pdo->beginTransaction();

                        // Insert item report
                        $sql = "INSERT INTO items
                                (
                                    user_id,
                                    category_id,
                                    item_name,
                                    report_type,
                                    description,
                                    location,
                                    date_reported,
                                    image,
                                    status
                                )
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

                        $stmt = $pdo->prepare($sql);

                        $stmt->execute([
                            $_SESSION['user_id'],
                            $category_id,
                            $item_name,
                            $report_type,
                            $description,
                            $location,
                            $date_reported,
                            $image_path
                        ]);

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

                        $message = "New " . $report_type .
                                   " item report submitted by " .
                                   $_SESSION['full_name'] .
                                   ": " . $item_name .
                                   ". Please review it in the admin dashboard.";

                        // Notify every active administrator
                        foreach ($admins as $admin) {

                            $notificationStmt->execute([
                                $admin['user_id'],
                                $message
                            ]);
                        }

                        // Save all database changes
                        $pdo->commit();

                        $success = "Your report has been submitted successfully! Please wait for admin approval.";

                        // Clear form values
                        $item_name = '';
                        $report_type = '';
                        $category_id = '';
                        $description = '';
                        $location = '';
                        $date_reported = '';

                        // Generate a new CSRF token
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    } catch (Throwable $e) {

                        // Roll back database changes
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        // Remove uploaded image if saving fails
                        if ($uploaded_file && file_exists($uploaded_file)) {
                            unlink($uploaded_file);
                        }

                        error_log($e->getMessage());

                        $error = "Unable to submit your report. Please try again.";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Report Item - ChuyZ FindIt</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            ChuyZ FindIt
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarMenu">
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
                    <a class="nav-link active" href="report.php">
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

    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="card shadow-sm border-0">

                <div class="card-header bg-primary text-white py-3">
                    <h4 class="mb-0">Report a Lost or Found Item</h4>
                </div>

                <div class="card-body p-4">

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

                    <form method="POST"
                          action="report.php"
                          enctype="multipart/form-data">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Item Name
                            </label>

                            <input type="text"
                                   name="item_name"
                                   class="form-control"
                                   placeholder="Enter the item name"
                                   maxlength="150"
                                   value="<?= htmlspecialchars($item_name) ?>"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Report Type
                            </label>

                            <select name="report_type"
                                    class="form-select"
                                    required>

                                <option value="">Select report type</option>

                                <option value="lost"
                                    <?= $report_type === 'lost' ? 'selected' : '' ?>>
                                    Lost Item
                                </option>

                                <option value="found"
                                    <?= $report_type === 'found' ? 'selected' : '' ?>>
                                    Found Item
                                </option>

                            </select>

                        </div>

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Category
                            </label>

                            <select name="category_id"
                                    class="form-select"
                                    required>

                                <option value="">Select category</option>

                                <?php foreach ($categories as $category): ?>

                                    <option value="<?= $category['category_id'] ?>"
                                        <?= (string)$category_id === (string)$category['category_id'] ? 'selected' : '' ?>>

                                        <?= htmlspecialchars($category['category_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Description
                            </label>

                            <textarea name="description"
                                      class="form-control"
                                      rows="4"
                                      placeholder="Describe the item, including its color, brand, or other details."
                                      required><?= htmlspecialchars($description) ?></textarea>

                        </div>

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Location
                            </label>

                            <input type="text"
                                   name="location"
                                   class="form-control"
                                   placeholder="Where was the item lost or found?"
                                   maxlength="150"
                                   value="<?= htmlspecialchars($location) ?>"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Date Lost or Found
                            </label>

                            <input type="date"
                                   name="date_reported"
                                   class="form-control"
                                   value="<?= htmlspecialchars($date_reported) ?>"
                                   max="<?= date('Y-m-d') ?>"
                                   required>

                        </div>

                        <div class="mb-4">

                            <label class="form-label fw-semibold">
                                Item Image (Optional)
                            </label>

                            <input type="file"
                                   name="image"
                                   class="form-control"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                            <div class="form-text">
                                Accepted formats: JPG, PNG, WEBP.
                                Maximum size: 5MB.
                            </div>

                        </div>

                        <div class="d-flex gap-2">

                            <button type="submit" class="btn btn-primary">
                                Submit Report
                            </button>

                            <a href="dashboard.php" class="btn btn-secondary">
                                Cancel
                            </a>

                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
