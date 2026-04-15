<?php
require_once '../vendor/autoload.php';
require_once '../config.php';
session_start();

$client = new Google\Client();
$client->setClientId($google_client_id);
$client->setClientSecret($google_client_secret);
$client->setRedirectUri($google_redirect_uri);
$client->addScope("email");
$client->addScope("profile");
$client->setPrompt('select_account');

// Handle local SSL and network issues
$httpClient = new GuzzleHttp\Client([
    'verify' => false, // Bypass SSL verification for local testing
    'curl' => [
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1, // Force HTTP 1.1 to avoid "empty reply" errors
    ],
    'timeout' => 20,
]);
$client->setHttpClient($httpClient);

if (!isset($_GET['code'])) {
    $auth_url = $client->createAuthUrl();
    header('Location: ' . filter_var($auth_url, FILTER_SANITIZE_URL));
} else {
    try {
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
        $client->setAccessToken($token);

        $google_oauth = new Google\Service\Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();

        $email = $google_account_info->email;
        $name = $google_account_info->name;
        $google_id = $google_account_info->id;
        $first_name = $google_account_info->givenName;
        $last_name = $google_account_info->familyName;

        // Check if user exists
        $stmt = $conn->prepare("SELECT * FROM users WHERE google_id = :google_id OR email = :email LIMIT 1");
        $stmt->execute([':google_id' => $google_id, ':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            // Update google_id if it was null (linking existing account)
            if (!$user['google_id']) {
                $upd = $conn->prepare("UPDATE users SET google_id = :google_id WHERE id = :id");
                $upd->execute([':google_id' => $google_id, ':id' => $user['id']]);
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['firstname'] . ' ' . $user['lastname'];
            $_SESSION['firstname'] = $user['firstname'];
            $_SESSION['lastname'] = $user['lastname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['is_setup'] = $user['is_setup'];

            if ($user['role'] == 'applicant') {
                if ($user['is_setup'] == 0) {
                    header("Location: ../applicant/setup_account.php");
                } else {
                    header("Location: ../job_finder.php");
                }
            } else {
                header("Location: ../index.php");
            }
        } else {
            // Register new user
            $stmt = $conn->prepare("INSERT INTO users (firstname, lastname, email, google_id, role, is_setup, status, created_at) 
                                    VALUES (:firstname, :lastname, :email, :google_id, 'applicant', 0, 1, NOW())");
            $stmt->execute([
                ':firstname' => $first_name,
                ':lastname' => $last_name,
                ':email' => $email,
                ':google_id' => $google_id
            ]);

            $newUserId = $conn->lastInsertId();
            $_SESSION['user_id'] = $newUserId;
            $_SESSION['fullname'] = $first_name . ' ' . $last_name;
            $_SESSION['firstname'] = $first_name;
            $_SESSION['lastname'] = $last_name;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = 'applicant';
            $_SESSION['is_setup'] = 0;

            header("Location: ../applicant/setup_account.php");
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Google Login failed: " . $e->getMessage();
        header("Location: ../index.php");
    }
}
?>