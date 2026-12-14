<?php
require_once 'php_functions/dbh.php';
require_once 'php_functions/notification_helpers.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$logged_in = isset($_SESSION['uid']);
$username = $_SESSION['username'] ?? "";
$success_message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_input = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) && is_string($_POST['confirm_password'])
        ? $_POST['confirm_password']
        : '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        $success_message = 'Invalid or expired form submission. Please refresh the page and try again.';
    } elseif ($username_input === '' || $email === '' || $password === '' || $confirm_password === '') {
        $success_message = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $success_message = 'Enter a valid email address.';
    } elseif ($password !== $confirm_password) {
        $success_message = 'Passwords do not match!';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = null;
        try {
            $stmt = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
            if (!$stmt) {
                throw new mysqli_sql_exception($conn->error);
            }
            $stmt->bind_param('sss', $username_input, $email, $hashedPassword);
            if (!$stmt->execute()) {
                throw new mysqli_sql_exception($stmt->error);
            }
            $success_message = 'Your account has been created successfully!';
        } catch (mysqli_sql_exception $exception) {
            error_log('Unable to register user: ' . $exception->getMessage());
            $success_message = (int)$exception->getCode() === 1062
                ? 'That username or email is already in use.'
                : 'Unable to create your account right now. Please try again later.';
        } finally {
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
        }
    }
}

if (isset($_SESSION['username'])) {
    $logged_in = true;
    $username = $_SESSION['username'];
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Register | SubWoofer</title>
    <link rel="icon" href="images/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/accessibility.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .logo-img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .nav-link {
            font-size: 0.875rem;
            font-weight: 500;
            color: #d1d5db;
            transition: color 0.3s ease;
        }
        
        .nav-link.active {
            color: #34d399;
            border-bottom: 2px solid #34d399;
            padding-bottom: 0.25rem;
        }
        
        .nav-link:hover {
            color: #6ee7b7;
        }
        
        .action-btn {
            color: #d1d5db;
            transition: color 0.3s ease;
        }
        
        .action-btn:hover {
            color: #6ee7b7;
        }
        
    </style>
</head>
<body>
    <!-- Header -->
    <header class="bg-gray-900 shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="flex items-center space-x-3">
                    <img src="images/image.png" alt="LuxeHome logo" class="logo-img">
                    <div>
                        <h1 class="text-xl font-bold text-white">SubWoofer</h1>
                        <p class="text-xs text-gray-300">Your Favourite Playlist Hub</p>
                    </div>
                </a>

                <!-- Navigation -->
                <nav class="hidden md:flex space-x-8">
                    <a href="index.php" class="nav-link">Home</a>
                    <a href="playlists.php" class="nav-link">Discover</a>
                </nav>

                <!-- Actions -->
                <div class="flex items-center space-x-4">
                    <button class="action-btn">
                        <i class="fas fa-search"></i>
                    </button>
                    
                    <?php if ($logged_in): ?>
                        <span class="text-white font-semibold"><?php echo htmlspecialchars($username) ?>!</span>
                    <?php else: ?>
                        <a href="login.php" class="action-btn">
                            <i class="fas fa-user"></i>
                        </a>
                    <?php endif; ?>
                </div>
                
                <?php if ($logged_in): ?>
                <div class="flex items-center space-x-2 ml-4">
                    <?= isset($_SESSION['uid']) ? renderNotificationBell($conn, (int)$_SESSION['uid']) : '' ?>
                    <form method="POST" action="php_functions/logout.php">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="logout-btn">Log out</button>
                    </form>
                    <form method="POST" action="user_dashboard.php">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="btn-edit">Profile</button>
                    </form>
                    <?php if (!empty($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1): ?>
                    <form method="POST" action="admin_dash.php">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="btn-edit">Admin Dashboard</button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <section id="main-content" class="login-section">
        <h2 class="title">Create A SubWoofer Account</h2>
        <p class="subtitle">Become a part of the SubWoofer community</p>
        <div class="login-container">
            <!--Registration Box-->
            <div class="login-box">
                <?php if (!empty($success_message)) : ?>
    				<div class="success-message bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4">
       					<?php echo htmlspecialchars($success_message); ?>
    				</div>
				<?php endif; ?>

                <h3>Register</h3>
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <label>Username</label>
                    <input type="text" name="username" required>

                    <label>Email</label>
                    <input type="email" name="email" required>

                    <label>Password</label>
                    <input type="password" name="password" required>

                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>

                    <button type="submit" class="login-btn">Create SubWoofer Account</button>
                </form>

                <p class="alternative-option">
                    Already have an account?
                    <a href="login.php">Login here</a>
                </p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <div class="brand-logo">
                        <img src="images/image.png" alt="LuxeHome Logo" class="logo-img">
                        <div>
                            <h3 class="brand-name">SubWoofer</h3>
                            <p class="brand-tagline">Your Favourite Playlist Hub</p>
                        </div>
                    </div>
                    <p class="brand-description">
                        Build your own playlists and share them with your friends. You can Interact with playlists by commenting and liking. Have fun PlayListing!
                    </p>
                    <div class="social-links">
                        <a href="#" class="social-link">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-link">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-link">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-link">
                            <i class="fab fa-pinterest"></i>
                        </a>
                    </div>
                </div>
                
                <div class="footer-links">
                    <h4 class="footer-heading">Quick Links</h4>
                    <ul class="footer-list">
                        <li><a href="index.php" class="footer-link">Home</a></li>
                        <li><a href="playlists.php" class="footer-link">Discover</a></li>
                        <li><a href="<?= isset($_SESSION['uid']) ? 'user_dashboard.php' : 'login.php' ?>" class="footer-link">Account</a></li>
                        <li><a href="<?= isset($_SESSION['uid']) ? 'user_dashboard.php' : 'login.php' ?>" class="footer-link">My Playlists</a></li>
                    </ul>
                </div>
                

            </div>
            
            <div class="footer-bottom">
                <p class="footer-copyright">
                    © 2026 SubWoofer. All rights reserved. |
                    <a href="#" class="footer-legal-link">Privacy Policy</a> | 
                    <a href="#" class="footer-legal-link">Terms of Service</a>
                </p>
            </div>
        </div>
    </footer>
    
    <script src="js/script.js"></script>
    <script src="js/accessibility.js"></script>
</body>
</html>