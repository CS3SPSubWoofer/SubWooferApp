<?php
session_start();
require_once 'php_functions/dbh.php';
require_once 'php_functions/song_link_helpers.php';
require_once 'php_functions/notification_helpers.php';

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
if (empty($_SESSION['playlist_action_token'])) {
    $_SESSION['playlist_action_token'] = bin2hex(random_bytes(32));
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
$successMessage = '';
$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['comment', 'like', 'unlike', 'share'], true)) {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';

    if ($userId < 1) {
        http_response_code(403);
        $errorMessage = 'Please log in to comment or like a playlist.';
    } elseif ($isOwner && $action !== 'share') {
        http_response_code(403);
        $errorMessage = 'You cannot like or comment on your own playlist.';
    } elseif (!hash_equals($_SESSION['playlist_action_token'], $submittedToken)) {
        http_response_code(400);
        $errorMessage = 'Your request could not be verified. Refresh the page and try again.';
    } elseif ($action === 'comment') {
        $commentText = isset($_POST['comment_text']) && is_string($_POST['comment_text'])
            ? trim($_POST['comment_text'])
            : '';

        if ($commentText === '') {
            $errorMessage = 'Write a comment before submitting.';
        } elseif (preg_match('/\A.{1,2000}\z/us', $commentText) !== 1) {
            $errorMessage = 'Comments must be 2,000 characters or fewer.';
        } else {
            try {
                if (!mysqli_begin_transaction($conn)) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                $commentStmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO playlist_comments (listid, uid, comment_text)
                     VALUES (?, ?, ?)'
                );
                if (!$commentStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($commentStmt, 'iis', $playlistId, $userId, $commentText);
                if (!mysqli_stmt_execute($commentStmt)) {
                    throw new mysqli_sql_exception(mysqli_stmt_error($commentStmt));
                }
                mysqli_stmt_close($commentStmt);
                createUserNotification($conn, (int)$playlist['uid'], $userId, $playlistId, 'comment');
                if (!mysqli_commit($conn)) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                header('Location: playlistdetails.php?id=' . $playlistId . '&comment=added');
                exit;
            } catch (mysqli_sql_exception $exception) {
                mysqli_rollback($conn);
                error_log('Unable to add playlist comment: ' . $exception->getMessage());
                $errorMessage = 'Unable to add your comment right now.';
            }
        }
    } elseif ($action === 'share') {
        $recipientUsername = isset($_POST['recipient_username']) && is_string($_POST['recipient_username'])
            ? trim($_POST['recipient_username'])
            : '';
        if ($recipientUsername === '') {
            $errorMessage = 'Enter the username of the person you want to share with.';
        } else {
            try {
                $recipientStmt = mysqli_prepare($conn, 'SELECT uid FROM users WHERE username = ? LIMIT 1');
                if (!$recipientStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($recipientStmt, 's', $recipientUsername);
                if (!mysqli_stmt_execute($recipientStmt)) {
                    throw new mysqli_sql_exception(mysqli_stmt_error($recipientStmt));
                }
                $recipientResult = mysqli_stmt_get_result($recipientStmt);
                if (!$recipientResult) {
                    throw new mysqli_sql_exception(mysqli_stmt_error($recipientStmt));
                }
                $recipient = mysqli_fetch_assoc($recipientResult);
                mysqli_stmt_close($recipientStmt);

                if (!$recipient) {
                    $errorMessage = 'No user was found with that username.';
                } elseif ((int)$recipient['uid'] === $userId) {
                    $errorMessage = 'You cannot share a playlist with yourself.';
                } else {
                    createUserNotification($conn, (int)$recipient['uid'], $userId, $playlistId, 'share');
                    header('Location: playlistdetails.php?id=' . $playlistId . '&shared=1');
                    exit;
                }
            } catch (mysqli_sql_exception $exception) {
                error_log('Unable to share playlist: ' . $exception->getMessage());
                $errorMessage = 'Unable to share this playlist right now.';
            }
        }
    } else {
        try {
            if ($action === 'like') {
                if (!mysqli_begin_transaction($conn)) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                $likeStmt = mysqli_prepare(
                    $conn,
                    'INSERT IGNORE INTO playlist_likes (listid, uid) VALUES (?, ?)'
                );
                if (!$likeStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($likeStmt, 'ii', $playlistId, $userId);
                if (!mysqli_stmt_execute($likeStmt)) {
                    throw new mysqli_sql_exception(mysqli_stmt_error($likeStmt));
                }
                $newLike = mysqli_stmt_affected_rows($likeStmt) === 1;
                mysqli_stmt_close($likeStmt);
                if ($newLike) {
                    createUserNotification($conn, (int)$playlist['uid'], $userId, $playlistId, 'like');
                }
                if (!mysqli_commit($conn)) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                header('Location: playlistdetails.php?id=' . $playlistId . '&liked=1');
            } else {
                $unlikeStmt = mysqli_prepare(
                    $conn,
                    'DELETE FROM playlist_likes WHERE listid = ? AND uid = ?'
                );
                if (!$unlikeStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($unlikeStmt, 'ii', $playlistId, $userId);
                if (!mysqli_stmt_execute($unlikeStmt)) {
                    throw new mysqli_sql_exception(mysqli_stmt_error($unlikeStmt));
                }
                mysqli_stmt_close($unlikeStmt);
                header('Location: playlistdetails.php?id=' . $playlistId . '&liked=0');
            }
            exit;
        } catch (mysqli_sql_exception $exception) {
            mysqli_rollback($conn);
            error_log('Unable to update playlist like: ' . $exception->getMessage());
            $errorMessage = 'Unable to update your like right now.';
        }
    }
}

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

$likeCountStmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS like_count FROM playlist_likes WHERE listid = ?');
if (!$likeCountStmt) {
    error_log('Unable to prepare playlist like count query: ' . mysqli_error($conn));
    die('Unable to load playlist likes.');
}
mysqli_stmt_bind_param($likeCountStmt, 'i', $playlistId);
if (!mysqli_stmt_execute($likeCountStmt)) {
    error_log('Unable to load playlist like count: ' . mysqli_stmt_error($likeCountStmt));
    die('Unable to load playlist likes.');
}
$likeCountResult = mysqli_stmt_get_result($likeCountStmt);
if (!$likeCountResult) {
    error_log('Unable to retrieve playlist like count: ' . mysqli_stmt_error($likeCountStmt));
    die('Unable to load playlist likes.');
}
$likeCount = (int)mysqli_fetch_assoc($likeCountResult)['like_count'];
$likersStmt = mysqli_prepare(
    $conn,
    'SELECT u.username
     FROM playlist_likes pl
     JOIN users u ON u.uid = pl.uid
     WHERE pl.listid = ?
     ORDER BY pl.created_at DESC, u.username'
);
if (!$likersStmt) {
    error_log('Unable to prepare playlist likers query: ' . mysqli_error($conn));
    die('Unable to load who liked this playlist.');
}
mysqli_stmt_bind_param($likersStmt, 'i', $playlistId);
if (!mysqli_stmt_execute($likersStmt)) {
    error_log('Unable to load playlist likers: ' . mysqli_stmt_error($likersStmt));
    die('Unable to load who liked this playlist.');
}
$likersResult = mysqli_stmt_get_result($likersStmt);
if (!$likersResult) {
    error_log('Unable to retrieve playlist likers: ' . mysqli_stmt_error($likersStmt));
    die('Unable to load who liked this playlist.');
}
$likers = mysqli_fetch_all($likersResult, MYSQLI_ASSOC);

$userLiked = false;
if ($userId > 0) {
    $userLikeStmt = mysqli_prepare($conn, 'SELECT 1 FROM playlist_likes WHERE listid = ? AND uid = ?');
    if (!$userLikeStmt) {
        error_log('Unable to prepare user playlist like query: ' . mysqli_error($conn));
        die('Unable to load your playlist like.');
    }
    mysqli_stmt_bind_param($userLikeStmt, 'ii', $playlistId, $userId);
    if (!mysqli_stmt_execute($userLikeStmt)) {
        error_log('Unable to load user playlist like: ' . mysqli_stmt_error($userLikeStmt));
        die('Unable to load your playlist like.');
    }
    $userLikeResult = mysqli_stmt_get_result($userLikeStmt);
    if (!$userLikeResult) {
        error_log('Unable to retrieve user playlist like: ' . mysqli_stmt_error($userLikeStmt));
        die('Unable to load your playlist like.');
    }
    $userLiked = mysqli_num_rows($userLikeResult) > 0;
}

$commentsStmt = mysqli_prepare(
    $conn,
    'SELECT c.comment_text, c.created_at, u.username
     FROM playlist_comments c
     JOIN users u ON u.uid = c.uid
     WHERE c.listid = ?
     ORDER BY c.created_at DESC, c.comment_id DESC'
);
if (!$commentsStmt) {
    error_log('Unable to prepare playlist comments query: ' . mysqli_error($conn));
    die('Unable to load playlist comments.');
}
mysqli_stmt_bind_param($commentsStmt, 'i', $playlistId);
if (!mysqli_stmt_execute($commentsStmt)) {
    error_log('Unable to load playlist comments: ' . mysqli_stmt_error($commentsStmt));
    die('Unable to load playlist comments.');
}
$commentsResult = mysqli_stmt_get_result($commentsStmt);
if (!$commentsResult) {
    error_log('Unable to retrieve playlist comments: ' . mysqli_stmt_error($commentsStmt));
    die('Unable to load playlist comments.');
}
$comments = mysqli_fetch_all($commentsResult, MYSQLI_ASSOC);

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
    <title><?= h($playlist['listname']) ?> | SubWoofer</title>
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
                    <a href="user_dashboard.php"><?= h($_SESSION['username'] ?? 'My Account') ?></a>
                    <form method="POST" action="php_functions/logout.php">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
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
        <?php if ($successMessage !== ''): ?>
            <div class="detail-success" role="status"><?= h($successMessage) ?></div>
        <?php endif; ?>

        <section class="playlist-panel" aria-labelledby="playlist-title">
            <?php if ($playlistImage !== ''): ?>
                <img class="playlist-cover" src="playlist_img/<?= h($playlistImage) ?>" alt="Cover for <?= h($playlist['listname']) ?>">
            <?php else: ?>
                <div class="playlist-placeholder" aria-hidden="true"><i class="fas fa-music"></i></div>
            <?php endif; ?>
            <div class="playlist-info">
                <h1 id="playlist-title"><?= h($playlist['listname']) ?></h1>
                <p class="playlist-description"><?= h($playlist['description']) !== '' ? h($playlist['description']) : 'No description provided.' ?></p>
                <p class="playlist-meta">
                    <?= count($songs) ?> <?= count($songs) === 1 ? 'song' : 'songs' ?>
                    <?php if (!empty($playlist['username'])): ?>
                        &middot; Created by <?= h($playlist['username']) ?>
                    <?php endif; ?>
                </p>
                <div class="detail-actions">
                    <a class="btn-edit" href="playlists.php"><i class="fas fa-arrow-left"></i> Discover playlists</a>
                    <?php if ($userId > 0 && !$isOwner): ?>
                        <form class="like-form" method="POST" action="playlistdetails.php?id=<?= (int)$playlistId ?>">
                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['playlist_action_token']) ?>">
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
                    <?php elseif ($isOwner): ?>
                        <span class="like-button" aria-disabled="true">
                            <i class="fas fa-heart" aria-hidden="true"></i> Likes (<?= $likeCount ?>)
                        </span>
                    <?php else: ?>
                        <a class="like-button" href="login.php">♡ Like (<?= $likeCount ?>)</a>
                    <?php endif; ?>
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
                <?php if ($userId > 0): ?>
                    <form class="share-form" method="POST" action="playlistdetails.php?id=<?= (int)$playlistId ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['playlist_action_token']) ?>">
                        <label for="share-recipient">Share this playlist with a username</label>
                        <div class="share-form-controls">
                            <input id="share-recipient" name="recipient_username" type="text" maxlength="255" required>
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

        <section class="likes-panel" id="likes" aria-labelledby="likes-title">
            <h2 id="likes-title"><i class="fas fa-heart"></i> Liked by (<?= $likeCount ?>)</h2>
            <?php if ($likers): ?>
                <ul class="liker-list">
                    <?php foreach ($likers as $liker): ?>
                        <li><i class="fas fa-heart" aria-hidden="true"></i><?= h($liker['username']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-likes">No one has liked this playlist yet.</p>
            <?php endif; ?>
        </section>

        <section class="comments-panel" id="comments" aria-labelledby="comments-title">
            <h2 id="comments-title"><i class="fas fa-comments"></i> Comments (<?= count($comments) ?>)</h2>
            <?php if ($userId > 0 && !$isOwner): ?>
                <form class="comment-form" method="POST" action="playlistdetails.php?id=<?= (int)$playlistId ?>">
                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['playlist_action_token']) ?>">
                    <label for="comment-text">Leave a comment</label>
                    <textarea id="comment-text" name="comment_text" maxlength="2000" required><?= h($commentText ?? '') ?></textarea>
                    <button class="btn-submit" type="submit" name="action" value="comment">
                        <i class="fas fa-paper-plane"></i> Post comment
                    </button>
                </form>
            <?php elseif ($isOwner): ?>
                <p class="login-to-comment">You can view comments, but cannot comment on your own playlist.</p>
            <?php else: ?>
                <p class="login-to-comment"><a href="login.php">Log in</a> to leave a comment or like this playlist.</p>
            <?php endif; ?>

            <?php if ($comments): ?>
                <ul class="comment-list">
                    <?php foreach ($comments as $comment): ?>
                        <li class="comment-item">
                            <div class="comment-meta">
                                <strong><?= h($comment['username']) ?></strong>
                                <time datetime="<?= h(date(DATE_ATOM, strtotime($comment['created_at']))) ?>">
                                    <?= h(date('M j, Y \a\t g:i a', strtotime($comment['created_at']))) ?>
                                </time>
                            </div>
                            <p class="comment-text"><?= h($comment['comment_text']) ?></p>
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
