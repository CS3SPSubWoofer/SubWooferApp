<?php
require_once 'dbh.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';

if (!is_string($email) || !is_string($password)) {
    http_response_code(400);
    exit('Invalid credentials.');
}
if (!is_string($submittedToken) || empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
    http_response_code(400);
    exit('Invalid or expired form submission. Please refresh the page and try again.');
}

try {
    $stmt = mysqli_prepare($conn, 'SELECT uid, username, password, is_admin FROM users WHERE email = ? LIMIT 1');
    if (!$stmt) {
        throw new mysqli_sql_exception(mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 's', $email);
    if (!mysqli_stmt_execute($stmt)) {
        throw new mysqli_sql_exception(mysqli_stmt_error($stmt));
    }
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        throw new mysqli_sql_exception(mysqli_stmt_error($stmt));
    }
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $exception) {
    error_log('Unable to authenticate user: ' . $exception->getMessage());
    http_response_code(500);
    exit('Unable to sign in right now. Please try again later.');
}

if ($user && password_verify($password, $user['password'])) {
    if (!session_regenerate_id(true)) {
        error_log('Unable to regenerate session ID after successful authentication.');
        http_response_code(500);
        exit('Unable to sign in right now. Please try again later.');
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['playlist_action_token'] = bin2hex(random_bytes(32));
    $_SESSION['playlist_delete_token'] = bin2hex(random_bytes(32));
    $_SESSION['uid'] = (int)$user['uid'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['is_admin'] = (int)$user['is_admin'];

    header('Location: /index.php');
    exit();
}

echo '<script>alert("Invalid Credentials"); window.location.href = "/login.php";</script>';
exit();
