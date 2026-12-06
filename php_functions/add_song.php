<?php
session_start();
require_once 'dbh.php';
require_once 'song_link_helpers.php';
require_once 'notification_helpers.php';

if (!isset($_SESSION['uid'])) {
    header('Location: ../login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = (int)$_SESSION['uid'];
$selectedListId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$selectedListId = $selectedListId !== false && $selectedListId > 0 ? $selectedListId : 0;
$formError = '';
$songAdded = isset($_GET['added']) && $_GET['added'] === '1';

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_song'])) {
    $listId = filter_var($_POST['listid'] ?? 0, FILTER_VALIDATE_INT);
    $songName = trim($_POST['songname'] ?? '');
    $songLink = trim($_POST['songlink'] ?? '');
    $submittedToken = $_POST['csrf_token'] ?? '';
    
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $formError = 'Invalid or expired form submission. Please refresh the page and try again.';
        $selectedListId = $listId !== false && $listId > 0 ? $listId : 0;
    } elseif ($listId === false || $listId < 1 || $songName === '' || $songLink === '') {
        $formError = 'Choose a playlist and enter both the song name and link.';
        $selectedListId = $listId !== false && $listId > 0 ? $listId : 0;
    } elseif (!isHttpSongUrl($songLink)) {
        $formError = 'Enter a complete URL beginning with http:// or https://.';
        $selectedListId = $listId;
    } else {
        if (!mysqli_begin_transaction($conn)) {
            error_log('Unable to begin add-song transaction: ' . mysqli_error($conn));
            $formError = 'Unable to add this song right now.';
        } else {
            try {
                $insertStmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO songs (songname, songlink, listid)
                     SELECT ?, ?, listid FROM playlist WHERE listid = ? AND uid = ?'
                );
                if (!$insertStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($insertStmt, 'ssii', $songName, $songLink, $listId, $userId);
                if (!mysqli_stmt_execute($insertStmt)) {
                    throw new mysqli_sql_exception(mysqli_stmt_error($insertStmt));
                }

                if (mysqli_stmt_affected_rows($insertStmt) !== 1) {
                    mysqli_stmt_close($insertStmt);
                    mysqli_rollback($conn);
                    $formError = 'Choose one of your own playlists before adding a song.';
                } else {
                    mysqli_stmt_close($insertStmt);
                    $countStmt = mysqli_prepare(
                        $conn,
                        'UPDATE playlist
                         SET songamount = (SELECT COUNT(*) FROM songs s WHERE s.listid = playlist.listid)
                         WHERE listid = ? AND uid = ?'
                    );
                    if (!$countStmt) {
                        throw new mysqli_sql_exception(mysqli_error($conn));
                    }
                    mysqli_stmt_bind_param($countStmt, 'ii', $listId, $userId);
                    if (!mysqli_stmt_execute($countStmt)) {
                        throw new mysqli_sql_exception(mysqli_stmt_error($countStmt));
                    }
                    mysqli_stmt_close($countStmt);

                    if (!mysqli_commit($conn)) {
                        throw new mysqli_sql_exception(mysqli_error($conn));
                    }
                    header('Location: add_song.php?id=' . $listId . '&added=1');
                    exit;
                }
            } catch (mysqli_sql_exception $exception) {
                mysqli_rollback($conn);
                error_log('Unable to add song or update playlist song count: ' . $exception->getMessage());
                $formError = 'Unable to add this song right now.';
            }
        }
        $selectedListId = $listId;
    }
}

$playlistsStmt = mysqli_prepare(
    $conn,
    'SELECT listid, listname FROM playlist WHERE uid = ? ORDER BY listid DESC'
);
if (!$playlistsStmt) {
    error_log('Unable to prepare user playlists query: ' . mysqli_error($conn));
    die('Unable to load your playlists.');
}
mysqli_stmt_bind_param($playlistsStmt, 'i', $userId);
if (!mysqli_stmt_execute($playlistsStmt)) {
    error_log('Unable to load user playlists: ' . mysqli_stmt_error($playlistsStmt));
    die('Unable to load your playlists.');
}
$playlistsResult = mysqli_stmt_get_result($playlistsStmt);
if (!$playlistsResult) {
    error_log('Unable to retrieve user playlists: ' . mysqli_stmt_error($playlistsStmt));
    die('Unable to load your playlists.');
}
$playlists = mysqli_fetch_all($playlistsResult, MYSQLI_ASSOC);

$selectedPlaylistExists = false;
foreach ($playlists as $playlist) {
    if ((int)$playlist['listid'] === $selectedListId) {
        $selectedPlaylistExists = true;
        break;
    }
}
if (!$selectedPlaylistExists) {
    $selectedListId = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Song</title>
    <link rel="icon" href="/images/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/style.css">
    <link rel="stylesheet" href="/adminstyle.css"> 
    <style>
        .add-song-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #022c22 100%);
            color: #f9fafb;
        }
        .add-song-page .admin-main {
            background: transparent;
        }
        .add-song-page .admin-header,
        .add-song-page .admin-form-container {
            background: #111827;
            border: 1px solid rgba(16, 185, 129, 0.25);
            color: #f9fafb;
        }
        .add-song-page .admin-header h1,
        .add-song-page .section-title {
            color: #f9fafb;
        }
        .add-song-page .welcome-text,
        .add-song-page .form-group label {
            color: #d1d5db;
        }
        .add-song-page .form-control {
            background: #0f172a;
            border-color: rgba(16, 185, 129, 0.35);
            color: #f9fafb;
        }
        .add-song-page .form-control:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }
        .add-song-page .add-song-success {
            background: linear-gradient(135deg, #064e3b 0%, #022c22 100%);
            border-left-color: #10b981;
        }
        .add-song-page .add-song-success .welcome-title {
            color: #a7f3d0;
        }
        .add-song-page .add-song-success .welcome-text {
            color: #d1fae5;
        }
        .add-song-error {
            margin-bottom: 1.5rem;
            padding: 1rem;
            border: 1px solid #f87171;
            border-radius: 0.5rem;
            background: rgba(127, 29, 29, 0.35);
            color: #fecaca;
        }
    </style>
</head>

<body class="add-song-page">
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h2>User Profile</h2>
            <ul> 
                <li> 
                    <a href="/user_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>My Dashboard</span>
                    </a>
                </li>
                <?php if (!empty($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1): ?>
                <li>
                    <a href="/admin_dash.php">
                        <i class="fas fa-user-shield"></i>
                        <span>Admin Dashboard</span>
                    </a>
                </li>
                <?php endif; ?>
                <li>
                    <a href="/index.php">
                        <i class="fas fa-home"></i>
                        <span>Home</span>
                    </a>
                </li>
                <li> 
                    <a href="add_playlist.php">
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
                <div>
                    <h1>Add New Song</h1>
                    <p style="margin:.25rem 0 0;color:#d1d5db;font-size:.8rem;">Your Favourite Playlist Hub</p>
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <?= renderNotificationBell($conn, $userId) ?>
                    <span style="color: #d1d5db; font-weight: 500;">
                        Welcome, <?= h($_SESSION['username'] ?? 'User') ?>
                    </span>
                    <a href="/user_dashboard.php" class="btn-edit">
                        <i class="fas fa-arrow-left"></i>
                        Back to Dashboard
                    </a>
                    <form method="POST" action="logout.php">
                        <button type="submit" class="logout-btn">Log out</button>
                    </form>
                </div>
            </div>

            <!-- Form Container -->
            <div class="admin-form-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2 class="section-title">Add New Song to a Playlist</h2>
                    <?php if ($selectedListId > 0): ?>
                        <a href="/playlistdetails.php?id=<?= (int)$selectedListId ?>" class="btn-edit">
                            <i class="fas fa-music"></i> View Playlist
                        </a>
                    <?php else: ?>
                        <a href="/user_dashboard.php" class="btn-edit">
                            <i class="fas fa-tachometer-alt"></i> View Dashboard
                        </a>
                    <?php endif; ?>
                </div>
                
                <p class="welcome-text" style="margin-bottom: 2rem;">Fill in the details below to add a song to your desired playlist</p>
                
                <?php if ($formError !== ''): ?>
                    <div class="add-song-error" role="alert"><?= h($formError) ?></div>
                <?php endif; ?>

                <?php if ($songAdded && $selectedListId > 0): ?>
                <div class="welcome-message add-song-success" style="margin-bottom: 2rem;">
                    <h2 class="welcome-title">
                        <i class="fas fa-check-circle"></i>
                        Song Added Successfully!
                    </h2>
                    <p class="welcome-text">The song has been added to your playlist.</p>
                    <div style="margin-top: 1rem;">
                        <a href="/playlistdetails.php?id=<?= (int)$selectedListId ?>" class="btn-submit">
                            <i class="fas fa-music"></i> View Playlist
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <form action="" method="POST" enctype="multipart/form-data" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="form-group">
                        <label for="listid">Select PlayList</label>
                        <select id="listid" name="listid" class="form-control" rows="4" required>
                            <option value="">Choose A PlayList </option>
                            <?php foreach ($playlists as $playlist): ?>
                                <option value="<?= (int)$playlist['listid'] ?>"
                                    <?= (int)$playlist['listid'] === $selectedListId ? 'selected' : '' ?>>
                                    <?= h($playlist['listname']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="songname">Song Name *</label>
                        <input type="text" id="songname" name="songname" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="songlink">Song Link *</label>
                        <input type="url" id="songlink" name="songlink" class="form-control"
                               placeholder="https://www.youtube.com/watch?v=VIDEO_ID"
                               aria-describedby="songlink-help" required>
                        <small id="songlink-help" style="display:block;margin-top:.5rem;color:#d1d5db;line-height:1.5;">
                            Enter a full URL starting with http:// or https://. You can use YouTube, Spotify, Apple Music, SoundCloud, or another song page. Paywalled services may still require a subscription.
                        </small>
                    </div>
                    
                    
                    <div class="form-group" style="margin-top: 2rem; display: flex; gap: 1rem;">
                        <button type="submit" name="add_song" class="btn-submit">
                            <i class="fas fa-save"></i>
                            Add Song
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