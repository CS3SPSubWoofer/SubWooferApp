<?php
session_start();

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

require_once 'php_functions/dbh.php';
require_once 'php_functions/notification_helpers.php';

if (!$conn) {
    die('Unable to connect to the database.');
}

mysqli_set_charset($conn, 'utf8mb4');

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$userUid = (int)$_SESSION['uid'];
$userResult = mysqli_query($conn, "SELECT username, email FROM users WHERE uid = $userUid LIMIT 1");
if (!$userResult) {
    error_log('Unable to load dashboard user: ' . mysqli_error($conn));
    die('Unable to load your account.');
}

$user = mysqli_fetch_assoc($userResult);
if (!$user) {
    die('User account not found.');
}

$playlistQuery = "
    SELECT p.listid, p.uid, p.listname, p.description, p.img,
           (SELECT COUNT(*) FROM songs s WHERE s.listid = p.listid) AS song_count,
           (SELECT COUNT(*) FROM playlist_likes pl WHERE pl.listid = p.listid) AS like_count,
           (SELECT COUNT(*) FROM playlist_comments pc WHERE pc.listid = p.listid) AS comment_count
    FROM playlist p
    WHERE p.uid = ?
    ORDER BY p.listid DESC
";

$playlistStmt = mysqli_prepare($conn, $playlistQuery);

if (!$playlistStmt) {
    error_log('Unable to load user playlists: ' . mysqli_error($conn));
    die('Unable to load your playlists.');
}

mysqli_stmt_bind_param($playlistStmt, "i", $userUid);

if (!mysqli_stmt_execute($playlistStmt)) {
    error_log('Unable to execute user playlists query: ' . mysqli_stmt_error($playlistStmt));
    die('Unable to load your playlists.');
}

$playlistResult = mysqli_stmt_get_result($playlistStmt);

if (!$playlistResult) {
    die('Unable to retrieve playlists: ' . mysqli_stmt_error($playlistStmt));
}

$playlists = [];
$songCount = 0;
while ($playlist = mysqli_fetch_assoc($playlistResult)) {
    $playlist['song_count'] = (int)$playlist['song_count'];
    $playlist['like_count'] = (int)$playlist['like_count'];
    $playlist['comment_count'] = (int)$playlist['comment_count'];
    $songCount += $playlist['song_count'];
    $playlists[] = $playlist;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | SubWoofer</title>
    <link rel="icon" href="images/image.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="adminstyle.css">
    <style>
        .playlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.25rem;
        }
        .playlist-card {
            overflow: hidden;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            background: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }
        .playlist-card img,
        .playlist-placeholder {
            display: flex;
            width: 100%;
            height: 170px;
            align-items: center;
            justify-content: center;
            object-fit: cover;
            background: #ecfdf5;
            color: #047857;
            font-size: 2rem;
        }
        .playlist-card-content {
            padding: 1rem;
        }
        .playlist-description {
            min-height: 3rem;
            color: #6b7280;
            line-height: 1.5;
        }
        .dashboard-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            align-items: center;
        }
        .playlist-metric {
            color: inherit;
            text-decoration: none;
        }
        .playlist-metric:hover,
        .playlist-metric:focus-visible {
            color: #6ee7b7;
            text-decoration: underline;
        }
        .dashboard-theme {
            background: linear-gradient(135deg, #0f172a 0%, #022c22 100%);
            color: #f9fafb;
        }
        .dashboard-theme .admin-main {
            background: transparent;
        }
        .dashboard-theme .admin-header,
        .dashboard-theme .dashboard-card,
        .dashboard-theme .activity-section,
        .dashboard-theme .playlist-card {
            background: #111827;
            border: 1px solid rgba(16, 185, 129, 0.25);
            color: #f9fafb;
        }
        .dashboard-theme .admin-header h1,
        .dashboard-theme .card-header h3,
        .dashboard-theme .card-stat,
        .dashboard-theme .section-title {
            color: #f9fafb;
        }
        .dashboard-theme .card-label,
        .dashboard-theme .playlist-description {
            color: #d1d5db;
        }
        .dashboard-theme .welcome-message {
            background: linear-gradient(135deg, #0f172a 0%, #022c22 100%);
            border-left-color: #10b981;
            color: #f9fafb;
        }
        .dashboard-theme .welcome-title {
            color: #6ee7b7;
        }
        .dashboard-theme .welcome-text {
            color: #d1d5db;
        }
        .dashboard-theme .card-icon,
        .dashboard-theme .playlist-placeholder {
            background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
            color: #a7f3d0;
        }
        .dashboard-theme .activity-section > p {
            color: #d1d5db;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper dashboard-theme">
        <aside class="admin-sidebar">
            <h2>My Account</h2>
            <ul>
                <li><a href="user_dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li><a href="index.php"><i class="fas fa-home"></i><span>Home</span></a></li>
                <li><a href="php_functions/add_playlist.php"><i class="fas fa-list"></i><span>Create Playlist</span></a></li>
                <li><a href="playlists.php"><i class="fas fa-compass"></i><span>Discover Playlists</span></a></li>
                <?php if (!empty($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1): ?>
                    <li><a href="admin_dash.php"><i class="fas fa-user-shield"></i><span>Admin Dashboard</span></a></li>
                <?php endif; ?>
            </ul>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <h1>My Dashboard</h1>
                    <p style="margin:.25rem 0 0;color:#d1d5db;font-size:.8rem;">Your Favourite Playlist Hub</p>
                </div>
                <div class="dashboard-actions">
                    <span style="color:#d1d5db;font-weight:500;">Welcome, <?= h($user['username']) ?></span>
                    <?= renderNotificationBell($conn, $userUid) ?>
                    <a href="index.php" class="btn-edit">Home</a>
                    <form method="POST" action="php_functions/logout.php">
                        <button type="submit" class="logout-btn">Log out</button>
                    </form>
                </div>
            </header>

            <section class="welcome-message">
                <h2 class="welcome-title">Your SubWoofer Library</h2>
                <p class="welcome-text">Manage the playlists you have created and add songs to them.</p>
            </section>

            <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
                <section class="welcome-message" role="status" style="margin-top:1rem;">
                    <h2 class="welcome-title"><i class="fas fa-check-circle"></i> Playlist deleted</h2>
                    <p class="welcome-text">The playlist and its songs have been removed from your library.</p>
                </section>
            <?php endif; ?>

            <section class="dashboard-cards" aria-label="Account overview">
                <article class="dashboard-card">
                    <div class="card-header">
                        <h3>Playlists</h3>
                        <span class="card-icon"><i class="fas fa-list"></i></span>
                    </div>
                    <p class="card-stat"><?= count($playlists) ?></p>
                    <p class="card-label">Playlists you created</p>
                </article>
                <article class="dashboard-card">
                    <div class="card-header">
                        <h3>Songs</h3>
                        <span class="card-icon"><i class="fas fa-music"></i></span>
                    </div>
                    <p class="card-stat"><?= $songCount ?></p>
                    <p class="card-label">Songs in your playlists</p>
                </article>
                <article class="dashboard-card">
                    <div class="card-header">
                        <h3>Account</h3>
                        <span class="card-icon"><i class="fas fa-user"></i></span>
                    </div>
                    <p class="card-stat" style="font-size:1.25rem;"><?= h($user['username']) ?></p>
                    <p class="card-label"><?= h($user['email']) ?></p>
                </article>
            </section>

            <section class="activity-section">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
                    <h2 class="section-title"><i class="fas fa-headphones"></i> My Playlists</h2>
                    <a href="php_functions/add_playlist.php" class="btn-submit" style="text-decoration:none;">
                        <i class="fas fa-plus"></i> Create Playlist
                    </a>
                </div>

                <?php if (!$playlists): ?>
                    <p>You have not created any playlists yet. Create one to start building your library.</p>
                <?php else: ?>
                    <div class="playlist-grid">
                        <?php foreach ($playlists as $playlist): ?>
                            <article class="playlist-card">
                                <?php if ($playlist['img'] !== ''): ?>
                                    <img src="playlist_img/<?= h($playlist['img']) ?>" alt="<?= h($playlist['listname']) ?>">
                                <?php else: ?>
                                    <div class="playlist-placeholder" aria-hidden="true"><i class="fas fa-music"></i></div>
                                <?php endif; ?>
                                <div class="playlist-card-content">
                                    <h3 class="section-title" style="margin-bottom:.5rem;"><?= h($playlist['listname']) ?></h3>
                                    <p class="playlist-description"><?= h($playlist['description']) ?></p>
                                    <p style="margin:.75rem 0;color:#6ee7b7;font-weight:600;">
                                        <?= $playlist['song_count'] ?> <?= $playlist['song_count'] === 1 ? 'song' : 'songs' ?>
                                    </p>
                                    <p style="display:flex;flex-wrap:wrap;gap:1rem;margin:.5rem 0 1rem;color:#d1d5db;">
                                        <a class="playlist-metric" href="playlistdetails.php?id=<?= (int)$playlist['listid'] ?>#likes">
                                            <i class="far fa-heart" aria-hidden="true"></i>
                                            <?= $playlist['like_count'] ?> <?= $playlist['like_count'] === 1 ? 'like' : 'likes' ?>
                                        </a>
                                        <a class="playlist-metric" href="playlistdetails.php?id=<?= (int)$playlist['listid'] ?>#comments">
                                            <i class="far fa-comment" aria-hidden="true"></i>
                                            <?= $playlist['comment_count'] ?> <?= $playlist['comment_count'] === 1 ? 'comment' : 'comments' ?>
                                        </a>
                                    </p>
                                    <div class="dashboard-actions">
                                        <a href="playlistdetails.php?id=<?= (int)$playlist['listid'] ?>" class="btn-edit">View playlist</a>
                                        <a href="php_functions/add_song.php?id=<?= (int)$playlist['listid'] ?>" class="btn-edit">Add song</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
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
                        <li><a href="user_dashboard.php" class="footer-link">Account</a></li>
                        <li><a href="php_functions/add_playlist.php" class="footer-link">Create Playlist</a></li>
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
</body>
</html>
