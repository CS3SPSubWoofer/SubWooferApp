<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'dbh.php';

$user_id = $_SESSION['uid'];

if(isset($_POST["add_playlist"])) {
    $playlist_name = $_POST['listname'];
    $playlist_description = $_POST['description'];
    $playlist_img = $_FILES['img']['name'];

    $tmp = explode(".",$product_img);

    $newfilename = round(microtime(true)). '.' .end($tmp);

    $uploadpath = "../playlist_img/". $newfilename;

    move_uploaded_file($_FILES['img']['tmp_name'], $uploadpath);

    $playlist_name = mysqli_real_escape_string($conn, $playlist_name);
    $playlist_description = mysqli_real_escape_string($conn, $playlist_description);
    $newfilename = mysqli_real_escape_string($conn, $newfilename);

    $sql = "INSERT into playlist(uid,listname, description, img) 
    Values('$user_id','$playlist_name','$playlist_description','$newfilename')";

    $data = mysqli_query($conn,$sql);

    if($data) {
        header('location: add_playlist.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Playlist</title>
    <link rel="icon" href="/images/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/style.css">
    <link rel="stylesheet" href="/adminstyle.css"> 
</head>

<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h2>User Profile</h2>
            <ul> 
                <li> 
                    <a href="/admin_dash.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li> 
                    <a href="add_playlist.php" class="active">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Playlist</span>
                    </a>
                </li>
                <li> 
                    <a href="add_song.php" class="active">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Songs</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content Area -->
        <div class="admin-main">
            <!-- Header -->
            <div class="admin-header">
                <h1>Add New Playlist</h1>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <span style="color: #4b5563; font-weight: 500;">
                        Welcome, <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; ?>
                    </span>
                    <a href="/admin_dash.php" class="btn-edit" style="padding: 0.5rem 1rem;">
                        <i class="fas fa-arrow-left"></i>
                        Back to Dashboard
                    </a>
                    <a href="/index.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Exit Profile
                    </a>
                </div>
            </div>

            <!-- Form Container -->
            <div class="admin-form-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2 class="section-title">Add New Product to Store</h2>
                    <a href="/admin_dash.php" class="btn-edit" style="padding: 0.75rem 1.5rem;">
                        <i class="fas fa-tachometer-alt"></i>
                        View Dashboard
                    </a>
                </div>
                
                <p class="welcome-text" style="margin-bottom: 2rem;">Fill in the details below to add a new product to the LuxeHome store.</p>
                
                <?php if(isset($data) && $data): ?>
                <div class="welcome-message" style="margin-bottom: 2rem; background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);">
                    <h2 class="welcome-title" style="color: #065f46;">
                        <i class="fas fa-check-circle"></i>
                        Playlist Added Successfully!
                    </h2>
                    <p class="welcome-text" style="color: #047857;">
                        The playlist has been added to the database and is now available in the store.
                    </p>
                    <div style="margin-top: 1rem;">
                        <a href="/admin_dash.php" class="btn-submit" style="padding: 0.75rem 1.5rem;">
                            <i class="fas fa-tachometer-alt"></i>
                            Go to Dashboard
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <form action="" method="POST" enctype="multipart/form-data" class="admin-form">
                    <div class="form-group">
                        <label for="name">PlayList Name *</label>
                        <input type="text" id="listname" name="listname" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    
                    <div class="form-group">
                        <label for="img">Playlist Image *</label>
                        <input type="file" id="img" name="img" class="form-control" accept="image/*" required>
                        <small style="color: #6b7280; font-size: 0.875rem; display: block; margin-top: 0.25rem;">
                            Upload a playlist image (JPG, PNG, etc.)
                        </small>
                    </div>
                    
                    <div class="form-group" style="margin-top: 2rem; display: flex; gap: 1rem;">
                        <button type="submit" name="add_product" class="btn-submit">
                            <i class="fas fa-save"></i>
                            Add Playlist
                        </button>
                        <a href="/admin_dash.php" class="btn-edit" style="padding: 1rem 2rem; text-decoration: none;">
                            <i class="fas fa-times"></i>
                            Cancel
                        </a>
                    </div>
                </form>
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
                    <p class="brand-description">Build your own playlists and share them with your friends. Have fun PlayListing!</p>
                </div>
                <div class="footer-links">
                    <h4 class="footer-heading">Quick Links</h4>
                    <ul class="footer-list">
                        <li><a href="/index.php" class="footer-link">Home</a></li>
                        <li><a href="/playlists.php" class="footer-link">Discover</a></li>
                        <li><a href="/user_dashboard.php" class="footer-link">My Account</a></li>
                        <li><a href="add_playlist.php" class="footer-link">Create Playlist</a></li>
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
            
            const form = document.querySelector('.admin-form');
            if (form) {
                const inputs = form.querySelectorAll('input, textarea, select');
                
                inputs.forEach(input => {
                    input.addEventListener('invalid', function(e) {
                        e.preventDefault();
                        this.style.borderColor = '#ef4444';
                        this.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
                    });
                    
                    input.addEventListener('input', function() {
                        if (this.checkValidity()) {
                            this.style.borderColor = '#059669';
                            this.style.boxShadow = '0 0 0 3px rgba(5, 150, 105, 0.1)';
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>