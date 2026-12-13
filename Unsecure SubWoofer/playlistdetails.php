<?php
session_start();
require_once 'php_functions/dbh.php';
require_once 'php_functions/song_link_helpers.php';
require_once 'php_functions/notification_helpers.php';

if (!$conn) {
    die('Unable to connect to the database.');
}

mysqli_set_charset($conn, 'utf8mb4');

$playlistId = $_GET['id'] ?? '';

$playlistResult = mysqli_query(
    $conn,
    "SELECT p.listid, p.uid, p.listname, p.description, p.img, u.username
     FROM playlist p
     LEFT JOIN users u ON u.uid = p.uid
     WHERE p.listid = '$playlistId'"
);
$playlist = $playlistResult ? mysqli_fetch_assoc($playlistResult) : null;

if (!$playlist) {
    http_response_code(404);
    die('Playlist not found.');
}

$userId = isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : 0;
$errorMessage = '';
$successMessage = '';
$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['comment', 'like', 'unlike', 'share'], true)) {
    if ($action === 'comment') {
        $commentText = $_POST['comment_text'] ?? '';
        if ($commentText === '') {
            $errorMessage = 'Write a comment before submitting.';
        } else {
            mysqli_query(
                $conn,
                "INSERT INTO playlist_comments (listid, uid, comment_text)
                 VALUES ('$playlistId', '$userId', '$commentText')"
            );
            createUserNotification($conn, (int)$playlist['uid'], $userId, $playlistId, 'comment');
            header('Location: playlistdetails.php?id=' . $playlistId . '&comment=added');
            exit;
        }
    } elseif ($action === 'share') {
        $recipientUsername = $_POST['recipient_username'] ?? '';
        if ($recipientUsername === '') {
            $errorMessage = 'Enter the username of the person you want to share with.';
        } else {
            $recipientResult = mysqli_query($conn, "SELECT uid FROM users WHERE username = '$recipientUsername' LIMIT 1");
            $recipient = $recipientResult ? mysqli_fetch_assoc($recipientResult) : null;
            if (!$recipient) {
                $errorMessage = 'No user was found with that username.';
            } else {
                createUserNotification($conn, (int)$recipient['uid'], $userId, $playlistId, 'share');
                header('Location: playlistdetails.php?id=' . $playlistId . '&shared=1');
                exit;
            }
        }
    } else {
        if ($action === 'like') {
            mysqli_query($conn, "INSERT IGNORE INTO playlist_likes (listid, uid) VALUES ('$playlistId', '$userId')");
            createUserNotification($conn, (int)$playlist['uid'], $userId, $playlistId, 'like');
            header('Location: playlistdetails.php?id=' . $playlistId . '&liked=1');
            exit;
        } else {
            mysqli_query($conn, "DELETE FROM playlist_likes WHERE listid = '$playlistId' AND uid = '$userId'");
            header('Location: playlistdetails.php?id=' . $playlistId . '&liked=0');
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_playlist'])) {
    mysqli_query($conn, "DELETE FROM songs WHERE listid = '$playlistId'");
    mysqli_query($conn, "DELETE FROM playlist WHERE listid = '$playlistId'");
    header('Location: user_dashboard.php?deleted=1');
    exit;
}

$songsResult = mysqli_query($conn, "SELECT songname, songlink FROM songs WHERE listid = '$playlistId'");
$songs = $songsResult ? mysqli_fetch_all($songsResult, MYSQLI_ASSOC) : [];

$likeCountResult = mysqli_query($conn, "SELECT COUNT(*) AS like_count FROM playlist_likes WHERE listid = '$playlistId'");
$likeCount = (int)mysqli_fetch_assoc($likeCountResult)['like_count'];

$likersResult = mysqli_query(
    $conn,
    "SELECT u.username
     FROM playlist_likes pl
     JOIN users u ON u.uid = pl.uid
     WHERE pl.listid = '$playlistId'
     ORDER BY pl.created_at DESC, u.username"
);
$likers = $likersResult ? mysqli_fetch_all($likersResult, MYSQLI_ASSOC) : [];

$userLiked = false;
if ($userId > 0) {
    $userLikeResult = mysqli_query($conn, "SELECT 1 FROM playlist_likes WHERE listid = '$playlistId' AND uid = '$userId'");
    $userLiked = $userLikeResult ? mysqli_num_rows($userLikeResult) > 0 : false;
}

$commentsResult = mysqli_query(
    $conn,
    "SELECT c.comment_text, c.created_at, u.username
     FROM playlist_comments c
     JOIN users u ON u.uid = c.uid
     WHERE c.listid = '$playlistId'
     ORDER BY c.created_at DESC, c.comment_id DESC"
);
$comments = $commentsResult ? mysqli_fetch_all($commentsResult, MYSQLI_ASSOC) : [];

if (isset($_GET['comment']) && $_GET['comment'] === 'added') {
    $successMessage = 'Your comment was added.';
} elseif (isset($_GET['liked']) && $_GET['liked'] === '1') {
    $successMessage = 'You liked this playlist.';
} elseif (isset($_GET['liked']) && $_GET['liked'] === '0') {
    $successMessage = 'Your like was removed.';
} elseif (isset($_GET['shared']) && $_GET['shared'] === '1') {
    $successMessage = 'Playlist shared. The user will find it in their notifications.';
}
$playlistImage = basename((string)$playlist['img']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $playlist['listname'] ?> | SubWoofer</title>
    <meta name="description" content="View playlist details and songs on SubWoofer.">
    <link rel="icon" href="images/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/accessibility.css">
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
                    <?= renderNotificationBell($conn, $userId) ?>
                    <a href="user_dashboard.php"><?= $_SESSION['username'] ?? 'My Account' ?></a>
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
            <div class="detail-error" role="alert"><?= $errorMessage ?></div>
        <?php endif; ?>
        <?php if ($successMessage !== ''): ?>
            <div class="detail-success" role="status"><?= $successMessage ?></div>
        <?php endif; ?>

        <section class="playlist-panel" aria-labelledby="playlist-title">
            <?php if ($playlistImage !== ''): ?>
                <img class="playlist-cover" src="playlist_img/<?= $playlistImage ?>" alt="Cover for <?= $playlist['listname'] ?>">
            <?php else: ?>
                <div class="playlist-placeholder" aria-hidden="true"><i class="fas fa-music"></i></div>
            <?php endif; ?>
            <div class="playlist-info">
                <h1 id="playlist-title"><?= $playlist['listname'] ?></h1>
                <p class="playlist-description"><?= $playlist['description'] !== '' ? $playlist['description'] : 'No description provided.' ?></p>
                <p class="playlist-meta">
                    <?= count($songs) ?> <?= count($songs) === 1 ? 'song' : 'songs' ?>
                    <?php if (!empty($playlist['username'])): ?>
                        &middot; Created by <?= $playlist['username'] ?>
                    <?php endif; ?>
                </p>
                <div class="detail-actions">
                    <a class="btn-edit" href="playlists.php"><i class="fas fa-arrow-left"></i> Discover playlists</a>
                    <?php if ($userId > 0): ?>
                        <form class="like-form" method="POST" action="playlistdetails.php?id=<?= (int)$playlistId ?>">
                            <?php if ($userLiked): ?>
                                <button class="like-button is-liked" type="submit" name="action" value="unlike" aria-label="Unlike playlist">
                                    <i class="fas fa-heart" aria-hidden="true"></i> Liked (<?= $likeCount ?>)
                                </button>
                            <?php else: ?>
                                <button class="like-button" type="submit" name="action" value="like" aria-label="Like playlist">
                                    <i class="far fa-heart" aria-hidden="true"></i> Like (<?= $likeCount ?>)
                                </button>
                            <?php endif; ?>
                        </form>
                    <?php else: ?>
                        <a class="like-button" href="login.php">♡ Like (<?= $likeCount ?>)</a>
                    <?php endif; ?>
                    <?php if ($userId > 0): ?>
                        <a class="btn-edit" href="php_functions/add_song.php?id=<?= (int)$playlistId ?>"><i class="fas fa-plus"></i> Add song</a>
                        <form method="POST" action="playlistdetails.php?id=<?= (int)$playlistId ?>" onsubmit="return confirm('Delete this playlist and all of its songs? This action cannot be undone.');">
                            <button class="delete-button" type="submit" name="delete_playlist" value="1">
                                <i class="fas fa-trash"></i> Delete playlist
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php if ($userId > 0): ?>
                    <form class="share-form" method="POST" action="playlistdetails.php?id=<?= (int)$playlistId ?>">
                        <label for="share-recipient">Share this playlist with a username</label>
                        <div class="share-form-controls">
                            <input id="share-recipient" name="recipient_username" type="text">
                            <button class="btn-edit" type="submit" name="action" value="share">
                                <i class="fas fa-share" aria-hidden="true"></i> Share
                            </button>
                        </div>
                        <p class="share-hint">They will get a notification with a view-only link.</p>
                    </form>
                <?php else: ?>
                    <p class="share-hint" style="margin-top:1.5rem;">
                        <a href="login.php" style="color:#6ee7b7;">Log in</a> to share this playlist with another user.
                    </p>
                <?php endif; ?>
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
                            <span class="song-name"><?= $song['songname'] ?></span>
                            <?php if (isHttpSongUrl($song['songlink'])): ?>
                                <a class="song-link" href="<?= $song['songlink'] ?>" target="_blank" rel="noopener noreferrer">
                                    <?= $song['songlink'] ?>
                                    <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                </a>
                            <?php else: ?>
                                <span class="song-link"><?= $song['songlink'] ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-songs">This playlist does not have any songs yet.</p>
            <?php endif; ?>
        </section>

        <section class="likes-panel" id="likes" aria-labelledby="likes-title">
            <h2 id="likes-title"><i class="fas fa-heart"></i> Liked by (<?= $likeCount ?>)</h2>
            <?php if ($likers): ?>
                <ul class="liker-list">
                    <?php foreach ($likers as $liker): ?>
                        <li><i class="fas fa-heart" aria-hidden="true"></i><?= $liker['username'] ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-likes">No one has liked this playlist yet.</p>
            <?php endif; ?>
        </section>

        <section class="comments-panel" id="comments" aria-labelledby="comments-title">
            <h2 id="comments-title"><i class="fas fa-comments"></i> Comments (<?= count($comments) ?>)</h2>
            <?php if ($userId > 0): ?>
                <form class="comment-form" method="POST" action="playlistdetails.php?id=<?= (int)$playlistId ?>">
                    <label for="comment-text">Leave a comment</label>
                    <textarea id="comment-text" name="comment_text"><?= $commentText ?? '' ?></textarea>
                    <button class="btn-submit" type="submit" name="action" value="comment">
                        <i class="fas fa-paper-plane"></i> Post comment
                    </button>
                </form>
            <?php else: ?>
                <p class="login-to-comment"><a href="login.php">Log in</a> to leave a comment or like this playlist.</p>
            <?php endif; ?>

            <?php if ($comments): ?>
                <ul class="comment-list">
                    <?php foreach ($comments as $comment): ?>
                        <li class="comment-item">
                            <div class="comment-meta">
                                <strong><?= $comment['username'] ?></strong>
                                <time datetime="<?= date(DATE_ATOM, strtotime($comment['created_at'])) ?>">
                                    <?= date('M j, Y \a\t g:i a', strtotime($comment['created_at'])) ?>
                                </time>
                            </div>
                            <p class="comment-text"><?= $comment['comment_text'] ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-comments">No comments yet. Start the conversation.</p>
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
                    <p class="brand-description">Build your own playlists and share them with your friends. You can Interact with playlists by commenting and liking. Have fun PlayListing!</p>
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
