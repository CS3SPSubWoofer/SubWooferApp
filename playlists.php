<?php
require_once 'php_functions/dbh.php';


$logged_in = false;
$username = "";

if (isset($_SESSION['username'])) {
  $logged_in = true;
  $username = $_SESSION['username'];
}


require_once 'php_functions/notification_helpers.php';

$search = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// If user typed something in the search bar
if (isset($_GET['search']) && is_string($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = trim($_GET['search']);
    $searchParam = "%" . $search . "%";
    $sql = "SELECT * FROM playlist WHERE listname LIKE ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $searchParam);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
  $sql = "SELECT * from playlist";
  $result = mysqli_query($conn, $sql);
}

$hasResults = mysqli_num_rows($result) > 0;

?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Playlists | SubWoofer</title>
  <meta name="description" content="Your new favourite playlist hub where you can create playlists with songs you love, share it with the public, and discover everyone else's playlists!" />
  <link rel="icon" href="images/image.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="css/accessibility.css">
  <style>
    .logo-img{ 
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
    
    .cart-badge {
        position: absolute;
        top: -0.5rem;
        right: -0.5rem;
        background: #059669;
        color: white;
        font-size: 0.75rem;
        border-radius: 50%;
        width: 1.25rem;
        height: 1.25rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .playlist-page {
        min-height: 100vh;
        background: linear-gradient(135deg, #0f172a 0%, #022c22 100%);
        color: #f9fafb;
    }
    .playlist-search {
        background: transparent;
    }
    .playlist-search-panel {
        background: #111827;
        border: 1px solid rgba(16, 185, 129, 0.25);
        transition: all 0.3s ease;
    }
    .playlist-search-panel:hover {
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25);
    }
    .playlist-search-input {
        background: #0f172a;
        border-color: rgba(16, 185, 129, 0.35);
        color: #f9fafb;
    }
    .playlist-search-input::placeholder {
        color: #9ca3af;
    }
    .playlist-card {
        overflow: hidden;
        border: 1px solid rgba(16, 185, 129, 0.25);
        background: #111827;
        transition: all 0.3s ease;
    }
    .playlist-card:hover {
        transform: translateY(-0.5rem);
        border-color: rgba(16, 185, 129, 0.6);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
    }
    .playlist-name {
        color: #f9fafb;
    }
    .playlist-image-placeholder {
        display: flex;
        width: 100%;
        height: 12rem;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.75rem;
        border-radius: 0.375rem;
        background: linear-gradient(135deg, #064e3b 0%, #022c22 100%);
        color: #a7f3d0;
        font-size: 2rem;
    }
    .playlist-description {
        color: #d1d5db;
    }
    .playlist-empty-state {
        border: 1px solid rgba(16, 185, 129, 0.25);
        border-radius: 0.75rem;
        background: #111827;
        color: #d1d5db;
    }
    @media (prefers-reduced-motion: reduce) {
        .playlist-card,
        .playlist-search-panel {
            transition: none;
        }
        .playlist-card:hover {
            transform: none;
        }
    }
  </style>
</head>
<body class="playlist-page">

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
          <a href="index.php" class="nav-link">Home</a>
          <a href="playlistsphp" class="nav-link active">Discover</a>
          <a href="<?= isset($_SESSION['uid']) ? 'user_dashboard.php' : 'login.php' ?>" class="nav-link">Library</a>
        </nav>

        <!-- Actions -->
        <div class="flex items-center space-x-4">
          <!-- <button class="action-btn">
            <i class="fas fa-search"></i>
          </button> -->
          
          <?php if ($logged_in): ?>
            <?= isset($_SESSION['uid']) ? renderNotificationBell($conn, (int)$_SESSION['uid']) : '' ?>
            <span class="text-white font-semibold"><?php echo htmlspecialchars($username) ?>!</span>
          <?php else: ?>
            <a href="login.php" class="action-btn">
              <i class="fas fa-user"></i>
            </a>
          <?php endif; ?>
        </div>
        
        <?php if ($logged_in): ?>
        <div class="flex items-center space-x-2">
          <form method="POST" action="php_functions/logout.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="logout-btn">Log out</button>
          </form>
          
          <form method="POST" action="user_dashboard.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="btn-edit">Profile</button>
          </form>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main id="main-content" class="max-w-7xl mx-auto px-4 py-8">
    <!-- Search Bar -->
    <section class="playlist-search py-8">
      <div class="max-w-6xl mx-auto px-4">
        <form action="" method="GET">
          <div class="playlist-search-panel rounded-xl shadow-sm p-6 flex gap-4 items-center">
            
            <!-- Search -->
            <input 
              id="searchInput" 
              type="text" 
              name="search"
              placeholder="Search Playlists!"
              value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
              class="playlist-search-input w-full p-3 border rounded-md focus:ring-emerald-500 focus:border-emerald-500"
            />

            <button 
              type="submit" 
              class="bg-emerald-600 text-white px-4 py-3 rounded-md hover:bg-emerald-700 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg"
            >
              Search
            </button>

          </div>
        </form>
      </div>
    </section>

    <!-- Products Grid with php -->
    <div class="py-8">
      <h2 class="text-2xl font-semibold mb-6 text-white">Playlists</h2>
      <div id="productsGrid" class="grid gap-6 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">

        <?php if ($hasResults): ?>
          <?php while($row = mysqli_fetch_assoc($result)) { ?>
          <article class="playlist-card rounded-xl shadow p-4">
            <a href="playlistdetails.php?id=<?php echo $row['listid']; ?>" class="block">
                <?php if (!empty($row['img'])): ?>
                    <img src="playlist_img/<?php echo htmlspecialchars($row['img'], ENT_QUOTES, 'UTF-8'); ?>"
                         alt="<?php echo htmlspecialchars($row['listname'], ENT_QUOTES, 'UTF-8'); ?>"
                         class="w-full h-48 object-cover rounded-md mb-3">
                <?php else: ?>
                    <div class="playlist-image-placeholder" aria-hidden="true"><i class="fas fa-music"></i></div>
                <?php endif; ?>

                <h3 class="playlist-name font-semibold text-lg"><?php echo htmlspecialchars($row['listname']); ?></h3>

                <p class="playlist-description text-sm mb-2">
                    <?php echo htmlspecialchars(substr($row['description'], 0, 60)) . "..."; ?>
                </p>

                
            </a>
          </article>
          <?php } ?>
        <?php else: ?>
          <div class="playlist-empty-state col-span-full rounded-xl p-8 text-center" role="status" aria-live="polite">
            <i class="fas fa-search text-3xl text-emerald-400" aria-hidden="true"></i>
            <h3 class="mt-4 text-xl font-semibold text-white">
              <?= $search !== '' ? 'No results found' : 'No playlists available yet' ?>
            </h3>
            <p class="mt-2">
              <?php if ($search !== ''): ?>
                No playlists matched "<strong><?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?></strong>". Try a different name or description.
              <?php else: ?>
                There are no playlists to show right now. Please check back later.
              <?php endif; ?>
            </p>
            <?php if ($search !== ''): ?>
              <a href="playlists.php" class="btn-edit mt-5">Browse all playlists</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </main>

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