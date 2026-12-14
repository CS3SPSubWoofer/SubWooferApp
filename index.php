<?php
require_once 'php_functions/dbh.php';


require_once 'php_functions/notification_helpers.php';

$logged_in = false;
$username = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_SESSION['username'])) {
  $logged_in = true;
  $username = $_SESSION['username'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SubWoofer | Playlist Hub</title>
  <link rel="icon" href="images/image.png">  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
  <style>
    .logo-img {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      object-fit: cover;
    }
  </style>
</head>
<body class="bg-gray-50">
  <!-- Header -->
  <header class="bg-gray-900 shadow-sm sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex justify-between items-center py-4">
        <a href="index.php" class="flex items-center space-x-3">
          <!-- <img src="images/image.png" alt="LuxeHome logo" class="logo-img"> -->
          <div>
            <h1 class="text-xl font-bold text-white">SubWoofer</h1>
            <p class="text-xs text-gray-300">Your Favourite Playlist Hub</p>
          </div>
        </a>

        <!-- Navigation -->
        <nav class="hidden md:flex space-x-8">
          <a href="index.php" class="nav-link active">Home</a>
          <a href="playlists.php" class="nav-link">Discover</a>
          <a href="<?= isset($_SESSION['uid']) ? 'user_dashboard.php' : 'login.php' ?>" class="nav-link">Library</a>
        </nav>

        <!-- Actions -->
        <div class="flex items-center space-x-4">
          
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
            <?php if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
            <form method="POST" action="admin_dash.php">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
              <button type="submit" class="btn-edit">Admin Dashboard</button>
            </form>
            <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="hero-section">
    <div class="hero-container">
      <div class="hero-content">
        <div class="hero-badge">
          <i class="fas fa-star text-emerald-400"></i>
          <span class="hero-badge-text">Bringing music lovers together</span>
        </div>
        <h1 class="hero-title">
          SubWoofer<br>
          <span class="text-gradient">Your Favourite Playlist Hub</span>
        </h1>
        <p class="hero-description">
          Build your own playlists and share them with your friends. You can like, comment and collaborate on each others playlists, 
                    Have fun PlayListing!
        </p>
        <div class="hero-buttons">
          <a href="<?= isset($_SESSION['uid']) ? 'php_functions/add_playlist.php' : 'login.php' ?>" class="btn-primary">
            Create your Playlist!
            <i class="fas fa-arrow-right ml-2"></i>
          </a>
          <a href="playlists.php" class="btn-secondary">
            Explore Playlists
          </a>
        </div>
      </div>
      <div class="hero-visual">

          </div>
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
              <h3 class="brand-name text-white">SubWoofer</h3>
              <p class="brand-tagline text-gray-400">Playlist Hub</p>
            </div>
          </div>
          <p class="brand-description">
            Build your own playlists and share them with your friends. You can Interact with playlists by commenting and liking. Have fun PlayListing!
          </p>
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