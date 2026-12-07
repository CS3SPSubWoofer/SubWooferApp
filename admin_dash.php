<?php
session_start();
require_once 'php_functions/dbh.php';
require_once 'php_functions/notification_helpers.php';

// Restrict access to admins only
if (!isset($_SESSION['uid']) || $_SESSION['is_admin'] != 1) {
    echo '<script>alert("You are not allowed to access this page. Redirecting...")</script>';
    exit();
}

$username = $_SESSION['username'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | LuxeHome</title>
    <link rel="icon" href="images/image.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="adminstyle.css">
    <link rel="stylesheet" href="css/accessibility.css">
    <style>
        .logo-img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h2>Admin Profile</h2>
            <ul>
                <li><a href="admin_dash.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                <li><a href="php_functions/view_playlist.php"><i class="fas fa-plus-circle"></i> <span>View All PlayLists</span></a></li>
                <li><a href="php_functions/admin_users.php"><i class="fas fa-plus-circle"></i> <span>View All Users</span></a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="admin-main">
            <div class="admin-header">
                <div>
                    <h1>Dashboard Overview</h1>
                    <p style="margin:.25rem 0 0;color:#6b7280;font-size:.8rem;">Your Favourite Playlist Hub</p>
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <?= renderNotificationBell($conn, (int)$_SESSION['uid']) ?>
                    <span style="color: #4b5563; font-weight: 500;">
                        Welcome, <?php echo htmlspecialchars($username); ?>
                    </span>
                    <a href="index.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Exit Profile
                    </a>
                </div>
            </div>

            <div class="welcome-message">
                <h2 class="welcome-title">Welcome Back, <?php echo htmlspecialchars($username) ?>👋</h2>
                <p class="welcome-text">
                    Here you can View every song and playlist!
                </p>
            </div>
        </div>
    </div>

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
                        <li><a href="user_dashboard.php" class="footer-link">My Account</a></li>
                        <li><a href="php_functions/add_playlist.php" class="footer-link">Create Playlist</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="footer-copyright">© 2026 SubWoofer. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.admin-sidebar a');
            navLinks.forEach(link => {
                const linkPage = link.getAttribute('href').split('/').pop();
                if (currentPage === linkPage) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>