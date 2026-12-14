<?php
require_once 'php_functions/dbh.php';
require_once 'php_functions/notification_helpers.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$logged_in = false;
$username = "";

if (isset($_SESSION['username'])) {
  $logged_in = true;
  $username = $_SESSION['username'];
}


?>
<!--comment-->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login | SubWoofer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="style.css">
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
                    <div>
                        <h1 class="text-xl font-bold text-white">SubWoofer</h1>
                        <p class="text-xs text-gray-300">Your Favourite Playlist Hub</p>
                    </div>
                </a>

                <!-- Navigation -->
                <nav class="hidden md:flex space-x-8">
                    <a href="index.php" class="nav-link">Home</a>
                    <a href="playlists.php" class="nav-link">Playlists</a>
                </nav>

                <?php if ($logged_in): ?>
                <div class="flex items-center space-x-2">
                    <?= isset($_SESSION['uid']) ? renderNotificationBell($conn, (int)$_SESSION['uid']) : '' ?>
                    <form method="POST" action="php_functions/logout.php">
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
        <h2 class="title">Welcome to SubWoofer</h2>
        <p class="subtitle">Choose How To Login</p>
    
        <div class="login-container">

            <!--Customer Login Box-->
            <div class="login-box">
                <h3>User Login</h3>
                <form action="php_functions/user_login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <label>Username</label>
                    <input type="username" name="username" required>

                    <label>Email</label>
                    <input type="email" name="email" required>

                    <label>Password</label>
                    <input type="password" name="password" required>

                    <button type="submit" class="login-btn">Login As User</button>
                </form>
                <!--Forgot Password-->
                <div class="text-center"> 
                    <a href="#" class="forgot">Forgot Your Password?</a>
                    <p class="forgot-text">Don't Have An account?
                        <a href="register.php">Register</a>
                    </p>
                </div>
            </div>

        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <div class="brand-logo">
                        <div class="brand-text">
                            <h3 class="brand-name">SubWoofer</h3>
                            <p class="brand-tagline">Playlist Hub</p>
                        </div>
                    </div>
                    <p class="brand-description">Build your own playlists and share them with your friends. You can Interact with playlists by commenting and liking. Have fun PlayListing!</p>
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
                    © 2026 SubWoofer. All rights reserved.
                    <a href="#" class="footer-legal-link">Privacy Policy</a> |
                    <a href="#" class="footer-legal-link">Terms of Service</a>
                </p>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>