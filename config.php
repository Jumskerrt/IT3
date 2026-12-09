<?php

require_once __DIR__ . '/vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Google OAuth credentials
define('GOOGLE_CLIENT_ID', $_ENV['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');

// Google Redirect URI
define(
    'GOOGLE_REDIRECT_URI',
    $_ENV['GOOGLE_REDIRECT_URI']
        ?? 'http://localhost/ChuyZ_FindIt/auth/google-callback.php'
);

// Check Google OAuth configuration
if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET)) {
    die('Google OAuth credentials are missing. Please check your .env file.');
}

// Database connection
$host = 'localhost';
$dbname = 'ChuyZ_FindIt';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Database connection failed. Check your database settings.");
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Project URL
define('BASE_URL', '/ChuyZ_FindIt/');

// Add the site stylesheet to every page automatically
ob_start(function ($html) {
    $link = '<link href="' . BASE_URL . 'assets/style.css" rel="stylesheet">' . "\n";
    $pos = stripos($html, '</head>');
    if ($pos === false) {
        return $html;
    }
    return substr_replace($html, $link, $pos, 0);
});