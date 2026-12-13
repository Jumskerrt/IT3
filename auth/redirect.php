
<?php

require_once __DIR__ . '/../config.php';

// Initialize Google Client
$client = new Google\Client();

$client->setClientId(GOOGLE_CLIENT_ID);
$client->setClientSecret(GOOGLE_CLIENT_SECRET);
$client->setRedirectUri(GOOGLE_REDIRECT_URI);

// Request permissions
$client->addScope('email');
$client->addScope('profile');

// Force Google account selection
$client->setPrompt('select_account');

// Generate OAuth state
$_SESSION['oauth_state'] = bin2hex(random_bytes(16));
$client->setState($_SESSION['oauth_state']);

// Save session before redirecting
session_write_close();

// Redirect to Google
header('Location: ' . $client->createAuthUrl());
exit;
