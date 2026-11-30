<?php 
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if user is logged in
$logged_in = false;
$username = "";

if (isset($_SESSION['username'])) {
  $logged_in = true;
  $username = $_SESSION['username'];
}

require_once 'php_functions/dbh.php';


if (isset($_GET['id'])) {
  $id = intval($_GET['id']);

  $playlist_sql = "SELECT * FROM playlist WHERE listid = $id"; 
  $playlist_res = mysqli_query($conn, $playlist_sql);

  if (mysqli_num_rows($playlist_res) == 0) {
    die("Playlist not found");
  }

 
  $sql = "SELECT * FROM songs WHERE listid = $id";
  $result = mysqli_query($conn, $sql);

} else {
  die("No playlist ID Provided");
}



?> 

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Product Details | LuxeHome</title>
  <meta name="description" content="Product details and images for LuxeHome smart home products." />
  
  <!-- Favicon -->
  <link rel="icon" href="images/image.png">
  
  <!-- Tailwind & Font Awesome -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <!-- CSS Files -->
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="css/accessibility.css">
  <link rel="stylesheet" href="adminstyle.css">
  
  <style>
    .logo-img{ 
        width:48px; 
        height:48px; 
        border-radius:50%; 
        object-fit:cover;
    }
    
    .nav-link {
        font-size: 0.875rem;
        font-weight: 500;
        color: #4b5563;
        transition: color 0.3s ease;
    }
    
    .nav-link.active {
        color: #047857;
        border-bottom: 2px solid #047857;
        padding-bottom: 0.25rem;
    }
    
    .nav-link:hover {
        color: #047857;
    }
    
    .action-btn {
        color: #4b5563;
        transition: color 0.3s ease;
    }
    
    .action-btn:hover {
        color: #047857;
    }
    
  </style>
</head>
<body class="bg-gray-50">

<!-- Header -->
  <header class="bg-white shadow-sm sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex justify-between items-center py-4">
        <a href="index.php" class="flex items-center space-x-3">
          <img src="images/image.png" alt="LuxeHome logo" class="logo-img">
          <div>
            <h1 class="text-xl font-bold text-gray-900">LuxeHome</h1>
            <p class="text-xs text-gray-500">Smart Living Elevated</p>
          </div>
        </a>
  
  	    <!-- Navigation -->
        <nav class="hidden md:flex space-x-8">
          <a href="index.php" class="nav-link">Home</a>
          <a href="products.php" class="nav-link active">Shop</a>
          <a href="about_us.php" class="nav-link">About us</a>
          <a href="contact.php" class="nav-link">Contact</a>
        </nav>

        <div class="flex items-center space-x-4">
          <a href="products.php" class="nav-link hover:text-emerald-600">Back to PlayLists</a>
          
          <?php if ($logged_in): ?>
            <span class="text-gray-900 font-semibold"><?php echo htmlspecialchars($username) ?>!</span>
          <?php else: ?>
            <a href="login.php" class="action-btn">
              <i class="fas fa-user"></i>
            </a>
          <?php endif; ?>
        </div>
        
        <?php if ($logged_in): ?>
          <div class="flex items-center space-x-2 ml-4">
            <form method="POST" action="php_functions/logout.php">
              <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 text-sm">Log out</button>
            </form>
            <form method="POST" action="admin_dash.php">
              <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 text-sm">Admin Dash</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </header>

      <!-- Products Table -->
          <div class="admin-table-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2 class="section-title">All Songs</h2>
                    <div style="display: flex; gap: 1rem;">
                        <a href="/admin_dash.php" class="btn-edit" style="padding: 0.75rem 1.5rem;">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                        <a href="add_song.php" class="btn-submit" style="padding: 0.75rem 1.5rem;">
                            <i class="fas fa-plus"></i>
                            Add New Songs
                        </a>
                    </div>
                </div>

                <?php if(mysqli_num_rows($result) > 0): ?>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Link</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['songname']); ?></td>
                                <td style="max-width: 300px;"><?php echo htmlspecialchars($row['songlink']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a onclick="return confirm('You are about to delete a song. Are you sure you want to continue?');" 
                                           href="view_product.php?id=<?php echo $row['songname']; ?>" 
                                           class="btn-delete">
                                            <i class="fas fa-trash"></i>
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="welcome-message" style="margin-top: 2rem; background: linear-gradient(135deg, #fef3c7 0%, #fef3c7 100%); border-left: 4px solid #f59e0b;">
                    <h2 class="welcome-title" style="color: #92400e;">
                        <i class="fas fa-exclamation-circle"></i>
                        No Songs Found
                    </h2>
                    <p class="welcome-text" style="color: #b45309;">
                        Click Add Song to get started
                    </p>
                    <div style="margin-top: 1rem;">
                        <a href="add_song.php" class="btn-submit" style="padding: 0.75rem 1.5rem;">
                            <i class="fas fa-plus"></i>
                            Add Song
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>


  <!-- Footer -->
  <footer class="footer">
    <div class="footer-container">
      <div class="footer-grid">
        <div class="footer-brand">
          <div class="brand-logo">
            <img src="images/image.png" alt="LuxeHome Logo" class="logo-img">
            <div>
              <h3 class="brand-name">LuxeHome</h3>
              <p class="brand-tagline">Smart Living Elevated</p>
            </div>
          </div>
          <p class="brand-description">
            Experience the pinnacle of intelligent living with our curated collection of premium smart home technology designed for modern lifestyles.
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
            <li><a href="products.php" class="footer-link">Shop</a></li>
            <li><a href="about_us.php" class="footer-link">About us</a></li>
            <li><a href="contact.php" class="footer-link">Contact</a></li>
          </ul>
        </div>
        
        <div class="footer-contact">
          <h4 class="footer-heading">Contact</h4>
          <ul class="footer-list">
            <li>hello@luxehome.com</li>
            <li>1-800-LUXE-HOME</li>
            <li>Mon-Fri: 9am-6pm EST</li>
          </ul>
        </div>
      </div>
      
      <div class="footer-bottom">
        <p class="footer-copyright">
          © 2023 LuxeHome. All rights reserved. | 
          <a href="#" class="footer-legal-link">Privacy Policy</a> | 
          <a href="#" class="footer-legal-link">Terms of Service</a>
        </p>
      </div>
    </div>
  </footer>
</body>
</html>