<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChuyZ FindIt - Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="lf-home">

<header class="lf-wide lf-top">
    <a href="index.php" class="lf-brand">ChuyZ FindIt</a>
    <div>
        <a href="login.php" class="lf-link">Login</a>
        <a href="register.php" class="btn btn-primary btn-sm">Register</a>
    </div>
</header>

<main class="lf-wrap">

    <section class="lf-hero">
        <h1>Lost it? Found it? Get it back to its owner.</h1>
        <p>Report, search, and claim lost items around the campus in one simple place.</p>

        <a href="login.php" class="btn btn-primary btn-lg">Get Started</a>
        <a href="register.php" class="btn btn-outline-primary btn-lg">Create Account</a>
        <a href="auth/redirect.php" class="lf-google">or continue with Google</a>
    </section>

    <ol class="lf-steps">
        <li>
            <span class="n">01</span>
            <div>
                <h5>Report</h5>
                <p>Lost or found something? Submit a report with details and a photo.</p>
            </div>
        </li>
        <li>
            <span class="n">02</span>
            <div>
                <h5>Browse</h5>
                <p>Search approved reports and look for your missing belongings.</p>
            </div>
        </li>
        <li>
            <span class="n">03</span>
            <div>
                <h5>Claim</h5>
                <p>Send proof of ownership and wait for the admin to verify it.</p>
            </div>
        </li>
    </ol>

</main>

<footer class="lf-foot">&copy; <?= date('Y') ?> ChuyZ FindIt</footer>

</body>
</html>