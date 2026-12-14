<?php
require_once 'dbh.php';
require_once 'notification_helpers.php';

// Restrict access to admins only
if (!isset($_SESSION['uid']) || (int)($_SESSION['is_admin'] ?? 0) !== 1) {
    header('Location: /index.php');
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $user_id = filter_var($_GET['delete'], FILTER_VALIDATE_INT);

    if ($user_id !== false && $user_id > 0) {
        $checkStmt = mysqli_prepare($conn, "SELECT listid FROM playlist WHERE uid = ? LIMIT 1");
        mysqli_stmt_bind_param($checkStmt, "i", $user_id);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);

        if (mysqli_num_rows($checkResult) > 0) {
            mysqli_stmt_close($checkStmt);
            $error = "Cannot delete user with existing Content. Please Delete their content first.";
        } else {
            mysqli_stmt_close($checkStmt);

            $delStmt = mysqli_prepare($conn, "DELETE FROM users WHERE uid = ?");
            mysqli_stmt_bind_param($delStmt, "i", $user_id);
            mysqli_stmt_execute($delStmt);
            mysqli_stmt_close($delStmt);

            header('Location: admin_users.php');
            exit();
        }
    }
}

$users = mysqli_query($conn, "SELECT uid, username, email FROM users ORDER BY uid DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Admin</title>
    <link rel="icon" href="images/image.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/style.css">
    <link rel="stylesheet" href="/adminstyle.css">
</head>
<body>
    <div class="admin-wrapper">
        <div class="admin-sidebar">
            <h2>Admin Dashboard</h2>
            <ul>
                <li><a href="/admin_dash.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                <li><a href="view_playlist.php"><i class="fas fa-eye"></i> <span>View All Playlist</span></a></li>
                <li><a href="admin_users.php" class="active"><i class="fas fa-users"></i> <span>View All Users</span></a></li>
            </ul>
        </div>

        <div class="admin-main">
            <div class="admin-header">
                <h1>User Management</h1>
                <div style="display:flex;align-items:center;gap:1rem;">
                    <?= isset($_SESSION['uid']) ? renderNotificationBell($conn, (int)$_SESSION['uid']) : '' ?>
                    <a href="/index.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Exit Profile</a>
                </div>
            </div>

            <div class="admin-table-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h2 class="section-title">All Users</h2>
                </div>

                <?php if (isset($error)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4"><?php echo $error; ?></div>
                <?php endif; ?>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td>#<?php echo $row['uid']; ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="admin_users.php?delete=<?php echo $row['uid']; ?>" 
                                       onclick="return confirm('Are you sure you want to delete this user?')" 
                                       class="btn-delete">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>