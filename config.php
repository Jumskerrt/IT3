
<?php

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

?>
