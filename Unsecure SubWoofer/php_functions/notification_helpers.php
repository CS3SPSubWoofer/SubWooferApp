<?php
function getUnreadNotificationCount(mysqli $conn, int $userId): int
{
    $stmt = mysqli_prepare(
        $conn,
        'SELECT COUNT(*) AS unread_count FROM user_notifications WHERE recipient_uid = ? AND is_read = 0'
    );
    if (!$stmt) {
        throw new mysqli_sql_exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, 'i', $userId);
    if (!mysqli_stmt_execute($stmt)) {
        throw new mysqli_sql_exception(mysqli_stmt_error($stmt));
    }
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        throw new mysqli_sql_exception(mysqli_stmt_error($stmt));
    }
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return (int)$row['unread_count'];
}

function renderNotificationBell(mysqli $conn, int $userId): string
{
    $unreadCount = getUnreadNotificationCount($conn, $userId);
    $label = $unreadCount > 0
        ? $unreadCount . ' unread notifications'
        : 'Notifications';
    $badge = $unreadCount > 0
        ? '<span class="notification-badge">' . ($unreadCount > 99 ? '99+' : $unreadCount) . '</span>'
        : '';

    return '<a class="notification-bell" href="/notifications.php" aria-label="' .
        htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '" title="Notifications">' .
        '<i class="fas fa-bell" aria-hidden="true"></i>' . $badge . '</a>';
}

function createUserNotification(
    mysqli $conn,
    int $recipientId,
    int $actorId,
    int $playlistId,
    string $eventType
): void {
    if (!in_array($eventType, ['share', 'comment', 'like'], true)) {
        throw new InvalidArgumentException('Unsupported notification event.');
    }

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO user_notifications (recipient_uid, actor_uid, listid, event_type)
         VALUES (?, ?, ?, ?)'
    );
    if (!$stmt) {
        throw new mysqli_sql_exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, 'iiis', $recipientId, $actorId, $playlistId, $eventType);
    if (!mysqli_stmt_execute($stmt)) {
        throw new mysqli_sql_exception(mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);
}
