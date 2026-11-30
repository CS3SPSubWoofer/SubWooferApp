<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'dbh.php';


if (!isset($_SESSION['uid'])) {
    die("You must be logged in to add a song.");
}

$user_id = intval($_SESSION['uid']);

$selected_list_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if(isset($_POST["add_song"])) {
    $song_name = $_POST['songname'];
    $song_link = $_POST['songlink'];

    $song_name = mysqli_real_escape_string($conn, $song_name);
    $song_link = mysqli_real_escape_string($conn, $song_link);
    $list_id   = intval($_POST['listid']);

    $sql = "INSERT into songs(songname,songlink, listid) 
    Values('$song_name','$song_link','$list_id')";

    $data = mysqli_query($conn,$sql);

    if($data) {
        header('location: add_song.php');
    }
}

$playlists_sql = "SELECT * FROM playlist WHERE uid = $user_id"; 
$playlists_result = mysqli_query($conn, $playlists_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Playlist - Admin Dashboard</title>
    <link rel="icon" href="/images/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/style.css">
    <link rel="stylesheet" href="/adminstyle.css"> 
</head>

<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h2>Admin Dashboard</h2>
            <ul> 
                <li> 
                    <a href="/admin_dash.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li> 
                    <a href="add_product.php" class="active">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Products</span>
                    </a>
                </li>
                <li> 
                    <a href="view_product.php">
                        <i class="fas fa-eye"></i>
                        <span>View Products</span>
                    </a>
                </li>
                <li> 
                    <a href="/admin_users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li> 
                    <a href="/admin_warranty.php">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Warranty</span>
                    </a>
                </li>
                <li> 
                    <a href="#">
                        <i class="fas fa-chart-bar"></i>
                        <span>Analytics</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content Area -->
        <div class="admin-main">
            <!-- Header -->
            <div class="admin-header">
                <h1>Add New Product</h1>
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
                        Logout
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
                        Product Added Successfully!
                    </h2>
                    <p class="welcome-text" style="color: #047857;">
                        The product has been added to the database and is now available in the store.
                    </p>
                    <div style="margin-top: 1rem;">
                        <a href="view_product.php" class="btn-edit" style="margin-right: 0.5rem;">
                            <i class="fas fa-eye"></i>
                            View All Products
                        </a>
                        <a href="/admin_dash.php" class="btn-submit" style="padding: 0.75rem 1.5rem;">
                            <i class="fas fa-tachometer-alt"></i>
                            Go to Dashboard
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <form action="" method="POST" enctype="multipart/form-data" class="admin-form">
                    
                    <div class="form-group">
                        <label for="listid">Select PlayList</label>
                        <select id="listid" name="listid" class="form-control" rows="4" required>
                            <option value="">Choose A PlayList </option>
                            <?php while ($pl = mysqli_fetch_assoc($playlists_result)): ?>
                                <option value="<?php echo $pl['listid'];?>"
                                    <?php if ($pl['listid'] == $selected_list_id) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($pl['listname']); ?>
                                </option>
                            <?php endwhile; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="songname">Song Name *</label>
                        <input type="text" id="songname" name="songname" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="songlink">Song Link</label>
                        <textarea id="songlink" name="songlink" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    
                    <div class="form-group" style="margin-top: 2rem; display: flex; gap: 1rem;">
                        <button type="submit" name="add_song" class="btn-submit">
                            <i class="fas fa-save"></i>
                            Add Song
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