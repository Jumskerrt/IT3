<?php
require_once __DIR__ . '/config/config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChuyZ FindIt - Lost and Found</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            ChuyZ FindIt
        </a>

        <div>
            <a href="login.php" class="btn btn-outline-light me-2">Login</a>
            <a href="register.php" class="btn btn-light">Register</a>
        </div>
    </div>
</nav>

<div class="container py-5 text-center">

    <h1 class="fw-bold mb-3">
        ChuyZ FindIt - Smart Lost and Found Management System
    </h1>

    <p class="text-muted fs-5">
        A simple way to report, search, and claim lost and found items
        within our school campus.
    </p>

    <div class="mt-4">
        <a href="login.php" class="btn btn-primary btn-lg me-2">
            Get Started
        </a>

        <a href="register.php" class="btn btn-outline-primary btn-lg">
            Create Account
        </a>

        <a href="auth/redirect.php" class="btn btn-outline-danger btn-lg">
            Continue with Google
        </a>
    </div>

</div>

<div class="container pb-5">
    <div class="row g-4 text-center">

        <div class="col-md-4">
            <div class="card shadow-sm p-4 h-100">
                <h4>Report Lost Items</h4>
                <p class="text-muted">
                    Report belongings that you lost inside the school.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm p-4 h-100">
                <h4>Report Found Items</h4>
                <p class="text-muted">
                    Help other students find their missing belongings.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm p-4 h-100">
                <h4>Claim Your Items</h4>
                <p class="text-muted">
                    Submit a claim and wait for admin verification.
                </p>
            </div>
        </div>

    </div>
</div>

<footer class="text-center py-3 bg-white">
    <p class="text-muted mb-0">
        &copy; <?php echo date('Y'); ?> ChuyZ FindIt
    </p>
</footer>

</body>
</html>