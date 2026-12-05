<?php
session_start(); // start session to keep user logged in
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'dbh.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 2. Check if form submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $username = $_POST['username'];
    $password = $_POST['password'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        die('Invalid or expired form submission. Please refresh the page and try again.');
    }

    // 3. Fetch user from DB
    $sql = "SELECT * FROM users WHERE email = '$email' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        // 4. Verify password
        if (password_verify($password, $user['password'])) {
            // Password correct, set session variables
            $_SESSION['uid'] = $user['uid'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = $user['is_admin'];
            

            // Redirect to customer home
            header("Location: /index.php");
            exit();
        } else {
            header("Location: /login.php");
        }
    } else {
        echo "No user found with that email!";
    }
}

mysqli_close($conn);
?>
