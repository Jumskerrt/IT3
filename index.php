<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f1f3fb">
    <title>ChuyZ FindIt - Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/index.css" rel="stylesheet">
</head>
<body class="hm">

<!-- Top bar -->
<header class="hm-top">
    <div class="hm-container hm-top-in">
        <a href="index.php" class="hm-brand">
            <span class="hm-mark" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </span>
            ChuyZ FindIt
        </a>
        <nav class="hm-nav">
            <a href="#how" class="hm-link d-none d-sm-inline">How it works</a>
            <a href="login.php" class="hm-link">Login</a>
            <a href="register.php" class="btn btn-primary btn-sm">Register</a>
        </nav>
    </div>
</header>

<main>

    <!-- Hero -->
    <section class="hm-hero">
        <div class="hm-container hm-hero-in">
            <div>
                <h1>Lost it? Found it? Get it back to its owner.</h1>
                <p class="hm-lead">Report, search, and claim lost items around the campus in one simple place.</p>

                <div class="hm-cta">
                    <a href="register.php" class="btn btn-primary btn-lg">Get Started</a>
                    <a href="login.php" class="btn btn-outline-primary btn-lg">Login</a>
                </div>
                <a href="auth/redirect.php" class="hm-google">
                    <svg width="16" height="16" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.5 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.9-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2.1 1.4-4.8 2.3-8.4 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                    or continue with Google
                </a>
            </div>

            <!-- decorative preview of the reports list -->
            <div class="hm-visual" aria-hidden="true">
                <div class="hm-board">
                    <div class="hm-row">
                        <span class="hm-ava"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 0 1 9 9H3a9 9 0 0 1 9-9Z"/><path d="M12 12v6a2 2 0 0 0 4 .5"/></svg></span>
                        <div><div class="t">Black umbrella</div><div class="s">Library, 2nd floor</div></div>
                        <span class="hm-tag found">Found</span>
                    </div>
                    <div class="hm-row">
                        <span class="hm-ava"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3s6 6.6 6 11a6 6 0 0 1-12 0c0-4.4 6-11 6-11Z"/></svg></span>
                        <div><div class="t">Blue water bottle</div><div class="s">Gymnasium</div></div>
                        <span class="hm-tag lost">Lost</span>
                    </div>
                    <div class="hm-row">
                        <span class="hm-ava"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="11" r="2"/><path d="M14 10h4M14 14h4M6.5 16c.5-1.5 1.5-2 2.5-2s2 .5 2.5 2"/></svg></span>
                        <div><div class="t">Student ID card</div><div class="s">Canteen</div></div>
                        <span class="hm-tag claimed">Claimed</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section class="hm-how" id="how">
        <div class="hm-container">
            <h2>How it works</h2>
            <ol class="hm-steps">
                <li>
                    <span class="n" aria-hidden="true">1</span>
                    <h3>Report</h3>
                    <p>Lost or found something? Submit a report with details and a photo.</p>
                </li>
                <li>
                    <span class="n" aria-hidden="true">2</span>
                    <h3>Browse</h3>
                    <p>Search approved reports and look for your missing belongings.</p>
                </li>
                <li>
                    <span class="n" aria-hidden="true">3</span>
                    <h3>Claim</h3>
                    <p>Send proof of ownership and wait for the admin to verify it.</p>
                </li>
            </ol>
        </div>
    </section>


</main>

<footer class="hm-foot">&copy; <?= date('Y') ?> ChuyZ FindIt</footer>

</body>
</html>