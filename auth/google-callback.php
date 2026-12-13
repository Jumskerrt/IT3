
<?php
require_once __DIR__ . '/../config.php';

$client = new Google\Client();
$client->setClientId(GOOGLE_CLIENT_ID);
$client->setClientSecret(GOOGLE_CLIENT_SECRET);
$client->setRedirectUri(GOOGLE_REDIRECT_URI);

$client->addScope('email');
$client->addScope('profile');

// Verify OAuth state
if (
    !isset($_GET['state'], $_SESSION['oauth_state']) ||
    !hash_equals($_SESSION['oauth_state'], $_GET['state'])
) {
    unset($_SESSION['oauth_state']);
    die('Invalid OAuth state. Please try logging in again.');
}

unset($_SESSION['oauth_state']);

// Check authorization code
if (!isset($_GET['code'])) {
    die('Google authorization failed.');
}

try {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

    if (isset($token['error'])) {
        throw new Exception('Google authentication failed.');
    }

    $client->setAccessToken($token);

    $googleService = new Google\Service\Oauth2($client);
    $googleUser = $googleService->userinfo->get();

    $email = $googleUser->getEmail();
    $full_name = $googleUser->getName();

    if (!$email || !$googleUser->getVerifiedEmail()) {
        throw new Exception('Your Google email is not verified.');
    }

    $stmt = $pdo->prepare("
        SELECT * FROM users
        WHERE email = ?
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['account_status'] !== 'active') {
            throw new Exception('Your account is inactive. Please contact the administrator.');
        }
    } else {
        $randomPassword = password_hash(
            bin2hex(random_bytes(32)),
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare("
            INSERT INTO users
            (full_name, email, password, role, account_status)
            VALUES (?, ?, ?, 'student', 'active')
        ");
        $stmt->execute([$full_name, $email, $randomPassword]);

        $userId = $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            SELECT * FROM users
            WHERE user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
    }

    if (!$user) {
        throw new Exception('Unable to retrieve your account.');
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    if ($user['role'] === 'admin') {
        header('Location: ../admin.php');
        exit;
    }

    header('Location: ../dashboard.php');
    exit;

} catch (Throwable $e) {
    error_log('Google Login Error: ' . $e->getMessage());
    die('Google Login Error: ' .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
