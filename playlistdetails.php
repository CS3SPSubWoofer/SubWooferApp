<?php
session_start();
require_once 'php_functions/dbh.php';
require_once 'php_functions/song_link_helpers.php';

if (!$conn) {
    die('Unable to connect to the database.');
}

mysqli_set_charset($conn, 'utf8mb4');

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$playlistId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$playlistId || $playlistId < 1) {
    http_response_code(400);
    die('A valid playlist ID is required.');
}

if (empty($_SESSION['playlist_delete_token'])) {
    $_SESSION['playlist_delete_token'] = bin2hex(random_bytes(32));
}

$playlistStmt = mysqli_prepare(
    $conn,
    'SELECT p.listid, p.uid, p.listname, p.description, p.img, u.username
     FROM playlist p
     LEFT JOIN users u ON u.uid = p.uid
     WHERE p.listid = ?'
);
if (!$playlistStmt) {
    error_log('Unable to prepare playlist details query: ' . mysqli_error($conn));
    die('Unable to load this playlist.');
}

mysqli_stmt_bind_param($playlistStmt, 'i', $playlistId);
if (!mysqli_stmt_execute($playlistStmt)) {
    error_log('Unable to execute playlist details query: ' . mysqli_stmt_error($playlistStmt));
    die('Unable to load this playlist.');
}
$playlistResult = mysqli_stmt_get_result($playlistStmt);
if (!$playlistResult) {
    error_log('Unable to retrieve playlist details: ' . mysqli_stmt_error($playlistStmt));
    die('Unable to load this playlist.');
}
$playlist = mysqli_fetch_assoc($playlistResult);

if (!$playlist) {
    http_response_code(404);
    die('Playlist not found.');
}

$userId = isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : 0;
$isOwner = $userId > 0 && $userId === (int)$playlist['uid'];
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_playlist'])) {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';

    if (!$isOwner) {
        http_response_code(403);
        $errorMessage = 'Only the playlist owner can delete this playlist.';
    } elseif (!hash_equals($_SESSION['playlist_delete_token'], $submittedToken)) {
        http_response_code(400);
        $errorMessage = 'Your request could not be verified. Refresh the page and try again.';
    } else {
        try {
            if (!mysqli_begin_transaction($conn)) {
                error_log('Unable to begin playlist deletion transaction: ' . mysqli_error($conn));
                $errorMessage = 'Unable to delete this playlist right now.';
            } else {
                $deleteSongsStmt = mysqli_prepare($conn, 'DELETE FROM songs WHERE listid = ?');
                if (!$deleteSongsStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($deleteSongsStmt, 'i', $playlistId);
                mysqli_stmt_execute($deleteSongsStmt);
                mysqli_stmt_close($deleteSongsStmt);

                $deletePlaylistStmt = mysqli_prepare(
                    $conn,
                    'DELETE FROM playlist WHERE listid = ? AND uid = ?'
                );
                if (!$deletePlaylistStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($deletePlaylistStmt, 'ii', $playlistId, $userId);
                mysqli_stmt_execute($deletePlaylistStmt);

                if (mysqli_stmt_affected_rows($deletePlaylistStmt) !== 1) {
                    mysqli_stmt_close($deletePlaylistStmt);
                    mysqli_rollback($conn);
                    $errorMessage = 'This playlist could not be found or is no longer available to you.';
                } else {
                    mysqli_stmt_close($deletePlaylistStmt);
                    if (!mysqli_commit($conn)) {
                        throw new mysqli_sql_exception(mysqli_error($conn));
                    }
                    header('Location: user_dashboard.php?deleted=1');
                    exit;
                }
            }
        } catch (mysqli_sql_exception $exception) {
            mysqli_rollback($conn);
            error_log('Unable to delete playlist ' . $playlistId . ': ' . $exception->getMessage());
            $errorMessage = 'Unable to delete this playlist right now.';
        }
    }
}

$songsStmt = mysqli_prepare($conn, 'SELECT songname, songlink FROM songs WHERE listid = ?');
if (!$songsStmt) {
    error_log('Unable to prepare playlist songs query: ' . mysqli_error($conn));
    die('Unable to load this playlist’s songs.');
}
mysqli_stmt_bind_param($songsStmt, 'i', $playlistId);
if (!mysqli_stmt_execute($songsStmt)) {
    error_log('Unable to execute playlist songs query: ' . mysqli_stmt_error($songsStmt));
    die('Unable to load this playlist’s songs.');
}
$songsResult = mysqli_stmt_get_result($songsStmt);
if (!$songsResult) {
    error_log('Unable to retrieve playlist songs: ' . mysqli_stmt_error($songsStmt));
    die('Unable to load this playlist’s songs.');
}
$songs = mysqli_fetch_all($songsResult, MYSQLI_ASSOC);
$playlistImage = basename((string)$playlist['img']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($playlist['listname']) ?> | SubWoofer</title>
    <meta name="description" content="View playlist details and songs on SubWoofer.">
    <link rel="icon" href="images/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/accessibility.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #022c22 100%);
            color: #f9fafb;
        }
        .detail-header {
            background: #111827;
            border-bottom: 1px solid rgba(16, 185, 129, 0.25);
        }
        .detail-header-inner {
            max-width: 80rem;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .detail-brand {
            display: flex;
            flex-direction: column;
            color: #fff;
            text-decoration: none;
        }
        .detail-brand-name {
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.25;
        }
        .detail-brand-subtitle {
            color: #d1d5db;
            font-size: 0.75rem;
            font-weight: 400;
        }
        .detail-nav, .detail-account, .detail-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .detail-nav a, .detail-account a {
            color: #d1d5db;
            text-decoration: none;
        }
        .detail-nav a:hover, .detail-account a:hover {
            color: #6ee7b7;
        }
        .detail-main {
            max-width: 64rem;
            margin: 0 auto;
            padding: 3rem 1.5rem 4rem;
        }
        .playlist-panel, .songs-panel {
            background: #111827;
            border: 1px solid rgba(16, 185, 129, 0.25);
            border-radius: 1rem;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.2);
        }
        .playlist-panel {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(240px, 0.8fr);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .playlist-cover, .playlist-placeholder {
            width: 100%;
            min-height: 280px;
            object-fit: cover;
            background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
            color: #a7f3d0;
        }
        .playlist-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
        }
        .playlist-info {
            padding: 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .playlist-info h1 {
            margin: 0 0 1rem;
            font-size: clamp(1.75rem, 4vw, 2.5rem);
            color: #fff;
            overflow-wrap: anywhere;
        }
        .playlist-description, .playlist-meta {
            color: #d1d5db;
            line-height: 1.7;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .playlist-meta {
            margin-top: 1rem;
            color: #6ee7b7;
            font-weight: 600;
        }
        .detail-actions {
            margin-top: 1.5rem;
        }
        .delete-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 0;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            background: #b91c1c;
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }
        .delete-button:hover {
            background: #991b1b;
        }
        .detail-error {
            margin-bottom: 1.5rem;
            padding: 1rem;
            border: 1px solid #f87171;
            border-radius: 0.5rem;
            background: rgba(127, 29, 29, 0.35);
            color: #fecaca;
        }
        .songs-panel {
            padding: 1.5rem;
        }
        .songs-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }
        .songs-heading h2 {
            margin: 0;
            color: #fff;
            font-size: 1.5rem;
        }
        .song-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .song-list li {
            display: flex;
            justify-content: space-between;
            gap: 1.5rem;
            padding: 1rem 0;
            border-top: 1px solid rgba(209, 213, 219, 0.15);
        }
        .song-name {
            color: #fff;
            font-weight: 600;
            overflow-wrap: anywhere;
        }
        .song-link {
            max-width: 55%;
            color: #a7f3d0;
            overflow-wrap: anywhere;
            text-align: right;
        }
        a.song-link {
            text-decoration: underline;
            text-underline-offset: 0.2em;
        }
        a.song-link:hover {
            color: #6ee7b7;
        }
        .empty-songs {
            margin: 0;
            padding: 1rem 0;
            color: #d1d5db;
        }
        @media (max-width: 640px) {
            .detail-main { padding: 2rem 1rem; }
            .playlist-panel { grid-template-columns: 1fr; }
            .playlist-cover, .playlist-placeholder { min-height: 210px; max-height: 280px; }
            .playlist-info { padding: 1.5rem; }
            .songs-panel { padding: 1.25rem; }
            .song-list li { flex-direction: column; gap: 0.5rem; }
            .song-link { max-width: 100%; text-align: left; }
        }
    </style>
</head>
<body>
    <header class="detail-header">
        <div class="detail-header-inner">
            <a class="detail-brand" href="index.php">
                <span class="detail-brand-name">SubWoofer</span>
                <span class="detail-brand-subtitle">Your Favourite Playlist Hub</span>
            </a>
            <nav class="detail-nav" aria-label="Main navigation">
                <a href="index.php">Home</a>
                <a href="playlists.php">Discover</a>
                <a href="<?= $userId ? 'user_dashboard.php' : 'login.php' ?>">Library</a>
            </nav>
            <div class="detail-account">
                <?php if ($userId): ?>
                    <a href="user_dashboard.php"><?= h($_SESSION['username'] ?? 'My Account') ?></a>
                    <form method="POST" action="php_functions/logout.php">
                        <button type="submit" class="logout-btn">Log out</button>
                    </form>
                    <?php if (!empty($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1): ?>
                        <a class="btn-edit" href="admin_dash.php">Admin Dashboard</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a class="btn-edit" href="login.php">Log in</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="detail-main">
        <?php if ($errorMessage !== ''): ?>
            <div class="detail-error" role="alert"><?= h($errorMessage) ?></div>
        <?php endif; ?>

        <section class="playlist-panel" aria-labelledby="playlist-title">
            <?php if ($playlistImage !== ''): ?>
                <img class="playlist-cover" src="playlist_img/<?= h($playlistImage) ?>" alt="Cover for <?= h($playlist['listname']) ?>">
            <?php else: ?>
                <div class="playlist-placeholder" aria-hidden="true"><i class="fas fa-music"></i></div>
            <?php endif; ?>
            <div class="playlist-info">
                <h1 id="playlist-title"><?= h($playlist['listname']) ?></h1>
                <p class="playlist-description"><?= $playlist['description'] !== '' ? h($playlist['description']) : 'No description provided.' ?></p>
                <p class="playlist-meta">
                    <?= count($songs) ?> <?= count($songs) === 1 ? 'song' : 'songs' ?>
                    <?php if (!empty($playlist['username'])): ?>
                        &middot; Created by <?= h($playlist['username']) ?>
                    <?php endif; ?>
                </p>
                <div class="detail-actions">
                    <a class="btn-edit" href="playlists.php"><i class="fas fa-arrow-left"></i> Discover playlists</a>
                    <?php if ($isOwner): ?>
                        <a class="btn-edit" href="php_functions/add_song.php?id=<?= (int)$playlistId ?>"><i class="fas fa-plus"></i> Add song</a>
                        <form method="POST" action="playlistdetails.php?id=<?= (int)$playlistId ?>" onsubmit="return confirm('Delete this playlist and all of its songs? This action cannot be undone.');">
                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['playlist_delete_token']) ?>">
                            <button class="delete-button" type="submit" name="delete_playlist" value="1">
                                <i class="fas fa-trash"></i> Delete playlist
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="songs-panel" aria-labelledby="songs-title">
            <div class="songs-heading">
                <h2 id="songs-title"><i class="fas fa-headphones"></i> Songs</h2>
            </div>
            <?php if ($songs): ?>
                <ul class="song-list">
                    <?php foreach ($songs as $song): ?>
                        <li>
                            <span class="song-name"><?= h($song['songname']) ?></span>
                            <?php if (isHttpSongUrl($song['songlink'])): ?>
                                <a class="song-link" href="<?= h($song['songlink']) ?>" target="_blank" rel="noopener noreferrer">
                                    <?= h($song['songlink']) ?>
                                    <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                </a>
                            <?php else: ?>
                                <span class="song-link"><?= h($song['songlink']) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-songs">This playlist does not have any songs yet.</p>
            <?php endif; ?>
        </section>
    </main>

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
                        <li><a href="index.php" class="footer-link">Home</a></li>
                        <li><a href="playlists.php" class="footer-link">Discover</a></li>
                        <li><a href="<?= $userId ? 'user_dashboard.php' : 'login.php' ?>" class="footer-link">Account</a></li>
                        <li><a href="<?= $userId ? 'user_dashboard.php' : 'login.php' ?>" class="footer-link">My Playlists</a></li>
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
