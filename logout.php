
<?php
require_once 'config.php';

// Clear all session data
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to the homepage
header("Location: index.php");
exit;
?>
