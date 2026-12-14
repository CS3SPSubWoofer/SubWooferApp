<?php
require_once 'php_functions/dbh.php';


require_once 'php_functions/notification_helpers.php';

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['uid'];
$errorMessage = '';
$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';
    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        $errorMessage = 'Your request could not be verified. Refresh the page and try again.';
    } elseif ($action === 'mark_all_read') {
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE user_notifications SET is_read = 1 WHERE recipient_uid = ? AND is_read = 0'
        );
        if (!$stmt) {
            error_log('Unable to prepare mark-all-read query: ' . mysqli_error($conn));
            $errorMessage = 'Unable to update notifications right now.';
        } else {
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            if (!mysqli_stmt_execute($stmt)) {
                error_log('Unable to mark all notifications read: ' . mysqli_stmt_error($stmt));
                $errorMessage = 'Unable to update notifications right now.';
            } else {
                header('Location: notifications.php');
                exit;
            }
        }
    } elseif (in_array($action, ['open_notification', 'mark_read'], true)) {
        $notificationId = filter_var($_POST['notification_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$notificationId || $notificationId < 1) {
            http_response_code(400);
            $errorMessage = 'A valid notification is required.';
        } else {
            $listId = 0;
            $findStmt = mysqli_prepare(
                $conn,
                'SELECT listid FROM user_notifications WHERE notification_id = ? AND recipient_uid = ?'
            );
            if (!$findStmt) {
                error_log('Unable to prepare notification lookup: ' . mysqli_error($conn));
                $errorMessage = 'Unable to open this notification.';
            } else {
                mysqli_stmt_bind_param($findStmt, 'ii', $notificationId, $userId);
                if (!mysqli_stmt_execute($findStmt)) {
                    error_log('Unable to look up notification: ' . mysqli_stmt_error($findStmt));
                    $errorMessage = 'Unable to open this notification.';
                } else {
                    $findResult = mysqli_stmt_get_result($findStmt);
                    if (!$findResult) {
                        error_log('Unable to retrieve notification: ' . mysqli_stmt_error($findStmt));
                        $errorMessage = 'Unable to open this notification.';
                    } else {
                        $notification = mysqli_fetch_assoc($findResult);
                        if (!$notification) {
                            http_response_code(404);
                            $errorMessage = 'Notification not found.';
                        } else {
                            $listId = (int)$notification['listid'];
                        }
                    }
                }
                mysqli_stmt_close($findStmt);
            }

            if ($errorMessage === '') {
                $readStmt = mysqli_prepare(
                    $conn,
                    'UPDATE user_notifications SET is_read = 1
                     WHERE notification_id = ? AND recipient_uid = ?'
                );
                if (!$readStmt) {
                    error_log('Unable to prepare mark-notification-read query: ' . mysqli_error($conn));
                    $errorMessage = 'Unable to update this notification.';
                } else {
                    mysqli_stmt_bind_param($readStmt, 'ii', $notificationId, $userId);
                    if (!mysqli_stmt_execute($readStmt)) {
                        error_log('Unable to mark notification read: ' . mysqli_stmt_error($readStmt));
                        $errorMessage = 'Unable to update this notification.';
                    } elseif ($action === 'open_notification') {
                        header('Location: playlistdetails.php?id=' . $listId);
                        exit;
                    } else {
                        header('Location: notifications.php');
                        exit;
                    }
                    mysqli_stmt_close($readStmt);
                }
            }
        }
    } else {
        http_response_code(400);
        $errorMessage = 'Unknown notification action.';
    }
}

$notificationsStmt = mysqli_prepare(
    $conn,
    'SELECT n.notification_id, n.event_type, n.is_read, n.created_at, n.listid,
            actor.username AS actor_username, p.listname
     FROM user_notifications n
     JOIN users actor ON actor.uid = n.actor_uid
     JOIN playlist p ON p.listid = n.listid
     WHERE n.recipient_uid = ?
     ORDER BY n.created_at DESC, n.notification_id DESC'
);
if (!$notificationsStmt) {
    error_log('Unable to prepare notifications query: ' . mysqli_error($conn));
    die('Unable to load your notifications.');
}
mysqli_stmt_bind_param($notificationsStmt, 'i', $userId);
if (!mysqli_stmt_execute($notificationsStmt)) {
    error_log('Unable to load notifications: ' . mysqli_stmt_error($notificationsStmt));
    die('Unable to load your notifications.');
}
$notificationsResult = mysqli_stmt_get_result($notificationsStmt);
if (!$notificationsResult) {
    error_log('Unable to retrieve notifications: ' . mysqli_stmt_error($notificationsStmt));
    die('Unable to load your notifications.');
}
$notifications = mysqli_fetch_all($notificationsResult, MYSQLI_ASSOC);
$unreadCount = getUnreadNotificationCount($conn, $userId);

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function notificationMessage($notification)
{
    $actor = h($notification['actor_username']);
    $playlist = h($notification['listname']);

    if ($notification['event_type'] === 'share') {
        return '<strong>' . $actor . '</strong> shared <strong>' . $playlist . '</strong> with you.';
    }
    if ($notification['event_type'] === 'comment') {
        return '<strong>' . $actor . '</strong> commented on your playlist <strong>' . $playlist . '</strong>.';
    }
    return '<strong>' . $actor . '</strong> liked your playlist <strong>' . $playlist . '</strong>.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | SubWoofer</title>
    <link rel="icon" href="images/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #022c22 100%);
            color: #f9fafb;
        }
        .notifications-header {
            background: #111827;
            border-bottom: 1px solid rgba(16, 185, 129, 0.25);
        }
        .notifications-header-inner {
            max-width: 80rem;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .notifications-brand {
            display: flex;
            flex-direction: column;
            color: #fff;
            text-decoration: none;
        }
        .notifications-brand strong { font-size: 1.25rem; }
        .notifications-brand span { color: #d1d5db; font-size: .75rem; }
        .notifications-account, .notification-actions {
            display: flex;
            align-items: center;
            gap: .75rem;
            flex-wrap: wrap;
        }
        .notifications-account > a:not(.notification-bell) {
            color: #d1d5db;
            text-decoration: none;
        }
        .notifications-main {
            width: min(100% - 2rem, 56rem);
            margin: 0 auto;
            padding: 3rem 0 4rem;
        }
        .notifications-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        .notifications-heading h1 {
            margin: 0;
            color: #fff;
            font-size: 2rem;
        }
        .notifications-heading p { margin: .4rem 0 0; color: #d1d5db; }
        .notification-list {
            display: grid;
            gap: .75rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .notification-item {
            padding: 1.25rem;
            border: 1px solid rgba(16, 185, 129, 0.25);
            border-radius: .75rem;
            background: #111827;
        }
        .notification-item.unread {
            border-left: 4px solid #10b981;
            background: #14251f;
        }
        .notification-message { color: #f3f4f6; line-height: 1.6; }
        .notification-date { margin-top: .5rem; color: #9ca3af; font-size: .85rem; }
        .notification-empty, .notification-error {
            padding: 1.25rem;
            border: 1px solid rgba(16, 185, 129, 0.25);
            border-radius: .75rem;
            background: #111827;
            color: #d1d5db;
        }
        .notification-error {
            margin-bottom: 1rem;
            border-color: #f87171;
            color: #fecaca;
        }
        .notification-actions { margin-top: 1rem; }
        .notification-read-button {
            padding: .5rem .75rem;
            border: 1px solid rgba(16, 185, 129, 0.35);
            border-radius: .5rem;
            background: transparent;
            color: #a7f3d0;
            cursor: pointer;
        }
        .notification-read-button:hover { background: rgba(16, 185, 129, 0.15); }
    </style>
</head>
<body>
    <header class="notifications-header">
        <div class="notifications-header-inner">
            <a class="notifications-brand" href="index.php">
                <strong>SubWoofer</strong>
                <span>Your Favourite Playlist Hub</span>
            </a>
            <nav class="notifications-account" aria-label="Account navigation">
                <a href="user_dashboard.php">My Profile</a>
                <?= renderNotificationBell($conn, $userId) ?>
                <form method="POST" action="php_functions/logout.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="logout-btn" type="submit">Log out</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="notifications-main">
        <?php if ($errorMessage !== ''): ?>
            <div class="notification-error" role="alert"><?= h($errorMessage) ?></div>
        <?php endif; ?>
        <div class="notifications-heading">
            <div>
                <h1><i class="fas fa-bell"></i> Notifications</h1>
                <p><?= $unreadCount ?> unread <?= $unreadCount === 1 ? 'notification' : 'notifications' ?></p>
            </div>
            <?php if ($unreadCount > 0): ?>
                <form method="POST" action="notifications.php">
                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                    <button class="btn-edit" type="submit" name="action" value="mark_all_read">Mark all as read</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($notifications): ?>
            <ul class="notification-list">
                <?php foreach ($notifications as $notification): ?>
                    <li class="notification-item <?= (int)$notification['is_read'] === 0 ? 'unread' : '' ?>">
                        <div class="notification-message"><?= notificationMessage($notification) ?></div>
                        <div class="notification-date">
                            <?= h(date('M j, Y \a\t g:i a', strtotime($notification['created_at']))) ?>
                            <?= (int)$notification['is_read'] === 0 ? ' · New' : ' · Read' ?>
                        </div>
                        <div class="notification-actions">
                            <form method="POST" action="notifications.php">
                                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="notification_id" value="<?= (int)$notification['notification_id'] ?>">
                                <button class="btn-edit" type="submit" name="action" value="open_notification">
                                    <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Open playlist
                                </button>
                            </form>
                            <?php if ((int)$notification['is_read'] === 0): ?>
                                <form method="POST" action="notifications.php">
                                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="notification_id" value="<?= (int)$notification['notification_id'] ?>">
                                    <button class="notification-read-button" type="submit" name="action" value="mark_read">Mark as read</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="notification-empty">
                <i class="far fa-bell" aria-hidden="true"></i>
                You do not have any notifications yet.
            </div>
        <?php endif; ?>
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
                        <li><a href="user_dashboard.php" class="footer-link">My Account</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="footer-copyright">© 2026 SubWoofer. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
