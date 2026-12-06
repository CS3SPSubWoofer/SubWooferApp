<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'dbh.php';
require_once 'notification_helpers.php';

if (!isset($_SESSION['uid'])) {
    header('Location: ../login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


$userId = (int)$_SESSION['uid'];
$playlistAdded = isset($_GET['added']) && $_GET['added'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_playlist'])) {
    $playlistName = trim($_POST['listname'] ?? '');
    $playlistDescription = trim($_POST['description'] ?? '');
    $imageFilename = '';
    $uploadedPath = '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        die('Invalid or expired form submission. Please refresh the page and try again.');
    }
    if ($playlistName === '') {
        die('Please enter a playlist name.');
    }

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO playlist (uid, listname, songamount, description, img) VALUES (?, ?, 0, ?, ?)'
    );
    if (!$stmt) {
        error_log('Unable to prepare playlist insert: ' . mysqli_error($conn));
        die('Unable to create the playlist.');
    }

    if (!mysqli_stmt_bind_param($stmt, 'isss', $userId, $playlistName, $playlistDescription, $imageFilename)) {
        error_log('Unable to bind playlist insert: ' . mysqli_stmt_error($stmt));
        die('Unable to create the playlist.');
    }

    $imageUpload = $_FILES['img'] ?? null;
    if ($imageUpload && $imageUpload['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($imageUpload['error'] !== UPLOAD_ERR_OK) {
            die('The image upload failed.');
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($imageUpload['tmp_name']);
        $allowedImageTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        if (!isset($allowedImageTypes[$mimeType])) {
            die('Please upload a valid JPG, PNG, GIF, or WebP image.');
        }

        $imageFilename = bin2hex(random_bytes(16)) . '.' . $allowedImageTypes[$mimeType];
        $uploadDirectory = __DIR__ . '/../playlist_img';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            die('Unable to prepare the image upload directory.');
        }

        $uploadedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $imageFilename;
        if (!move_uploaded_file($imageUpload['tmp_name'], $uploadedPath)) {
            die('Unable to save the uploaded image.');
        }
    }

    if (!mysqli_stmt_execute($stmt)) {
        error_log('Unable to insert playlist: ' . mysqli_stmt_error($stmt));
        if ($uploadedPath !== '' && !unlink($uploadedPath)) {
            error_log('Unable to remove unused uploaded image: ' . $uploadedPath);
        }
        die('Unable to create the playlist.');
    }

    mysqli_stmt_close($stmt);
    header('Location: add_playlist.php?added=1');
    exit;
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
    <style>
        .add-playlist-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #022c22 100%);
            color: #f9fafb;
        }
        .add-playlist-page .admin-main {
            background: transparent;
        }
        .add-playlist-page .admin-header,
        .add-playlist-page .admin-form-container {
            background: #111827;
            border: 1px solid rgba(16, 185, 129, 0.25);
            color: #f9fafb;
        }
        .add-playlist-page .admin-header h1,
        .add-playlist-page .section-title {
            color: #f9fafb;
        }
        .add-playlist-page .welcome-text,
        .add-playlist-page .form-group label {
            color: #d1d5db;
        }
        .add-playlist-page .form-control {
            background: #0f172a;
            border-color: rgba(16, 185, 129, 0.35);
            color: #f9fafb;
        }
        .add-playlist-page .form-control:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }
        .add-playlist-page .add-playlist-success {
            background: linear-gradient(135deg, #064e3b 0%, #022c22 100%);
            border-left-color: #10b981;
        }
        .add-playlist-page .add-playlist-success .welcome-title {
            color: #a7f3d0;
        }
        .add-playlist-page .add-playlist-success .welcome-text {
            color: #d1fae5;
        }
    </style>
</head>

<body class="add-playlist-page">
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h2>User Profile</h2>
                       <ul>
                <li><a href="/user_dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li><a href="/index.php"><i class="fas fa-home"></i><span>Home</span></a></li>
                <li><a href="add_playlist.php"><i class="fas fa-list"></i><span>Create Playlist</span></a></li>
                <li><a href="/playlists.php"><i class="fas fa-compass"></i><span>Discover Playlists</span></a></li>
                <?php if (!empty($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1): ?>
                    <li><a href="/admin_dash.php"><i class="fas fa-user-shield"></i><span>Admin Dashboard</span></a></li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Main Content Area -->
        <div class="admin-main">
            <!-- Header -->
            <div class="admin-header">
                <div>
                    <h1>Add New Playlist</h1>
                    <p style="margin:.25rem 0 0;color:#d1d5db;font-size:.8rem;">Your Favourite Playlist Hub</p>
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <?= renderNotificationBell($conn, $userId) ?>
                    <span style="color: #d1d5db; font-weight: 500;">
                        Welcome, <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; ?>
                    </span>
                    <a href="/user_dashboard.php" class="btn-edit" style="padding: 0.5rem 1rem;">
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
                    <h2 class="section-title">Create a Playlist</h2>
                    <a href="/user_dashboard.php" class="btn-edit" style="padding: 0.75rem 1.5rem;">
                        <i class="fas fa-tachometer-alt"></i>
                        View Dashboard
                    </a>
                </div>
                
                <p class="welcome-text" style="margin-bottom: 2rem;">Add a name and description for your playlist. You can upload an image if you want.</p>
                
                <?php if ($playlistAdded): ?>
                <div class="welcome-message add-playlist-success" style="margin-bottom: 2rem;">
                    <h2 class="welcome-title">
                        <i class="fas fa-check-circle"></i>
                        Playlist Added Successfully!
                    </h2>
                    <p class="welcome-text">
                        Your playlist has been added and is available to discover.
                    </p>
                    <div style="margin-top: 1rem;">
                        <a href="/user_dashboard.php" class="btn-submit" style="padding: 0.75rem 1.5rem;">
                            <i class="fas fa-tachometer-alt"></i>
                            Go to Dashboard
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <form action="" method="POST" enctype="multipart/form-data" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="form-group">
                        <label for="name">PlayList Name *</label>
                        <input type="text" id="listname" name="listname" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    
                    <div class="form-group">
                        <label for="img">Playlist Image (optional)</label>
                        <input type="file" id="img" name="img" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                        <small style="color: #d1d5db; font-size: 0.875rem; display: block; margin-top: 0.25rem;">
                            Optional: JPG, PNG, GIF, or WebP
                        </small>
                    </div>
                    
                    <div class="form-group" style="margin-top: 2rem; display: flex; gap: 1rem;">
                        <button type="submit" name="add_playlist" class="btn-submit">
                            <i class="fas fa-save"></i>
                            Add Playlist
                        </button>
                        <a href="/user_dashboard.php" class="btn-edit" style="padding: 1rem 2rem; text-decoration: none;">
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
                    <p class="brand-description">Build your own playlists and share them with your friends. You can Interact with playlists by commenting and liking. Have fun PlayListing!</p>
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