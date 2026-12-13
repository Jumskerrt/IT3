<?php
require_once __DIR__ . '/config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter your email and password.";

    } else {

        // Find account
        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->execute([$email]);

        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = "Invalid email or password.";

        } elseif ($user['account_status'] !== 'active') {
            $error = "Your account is inactive. Please contact the administrator.";

        } else {

            // Create login session
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Redirect based on account role
            if ($user['role'] === 'admin') {
                header("Location: admin.php");
                exit;
            }

            header("Location: dashboard.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ChuyZ FindIt</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            ChuyZ FindIt
        </a>
        <a href="register.php" class="btn btn-outline-light">
            Register
        </a>
    </div>
</nav>

<div class="container py-5">

    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

            <!-- BACK BUTTON -->
            <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">
                &larr; Back to home
            </a>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                    <h2 class="text-center fw-bold mb-2">
                        Welcome Back
                    </h2>

                    <p class="text-center text-muted mb-4">
                        Login to your ChuyZ FindIt account
                    </p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                placeholder="Enter your email"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                placeholder="Enter your password"
                                required
                            >
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Login
                        </button>

                    </form>

                    <!-- GOOGLE LOGIN -->
                    <div class="text-center my-3">
                        <span class="text-muted">OR</span>
                    </div>

                    <a href="auth/redirect.php"
                       class="btn btn-outline-dark w-100">

                        <img
                            src="https://developers.google.com/identity/images/g-logo.png"
                            width="20"
                            height="20"
                            class="me-2"
                            alt="Google"
                        >

                        Continue with Google
                    </a>

                    <p class="text-center mt-4 mb-0">
                        Don't have an account?
                        <a href="register.php">Register here</a>
                    </p>

                </div>
            </div>

        </div>
    </div>

</div>

</body>
</html>