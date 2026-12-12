<?php
session_start();

require_once 'dbh.php';
require_once 'notification_helpers.php';

if (!isset($_SESSION['uid'], $_SESSION['is_admin']) || (int)$_SESSION['is_admin'] !== 1) {
    header('Location: /index.php');
    exit();
}

$deleteError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_playlist'])) {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';

    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        $deleteError = 'Your request could not be verified. Refresh the page and try again.';
    } else {
        $rawPlaylistId = $_POST['delete'] ?? null;
        $playlistId = (is_string($rawPlaylistId) || is_int($rawPlaylistId))
            ? filter_var($rawPlaylistId, FILTER_VALIDATE_INT)
            : false;

        if ($playlistId === false || $playlistId < 1) {
            http_response_code(400);
            $deleteError = 'A valid playlist is required.';
        } else {
            $deleteSongsStmt = null;
            $deletePlaylistStmt = null;
            try {
                if (!mysqli_begin_transaction($conn)) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }

                $deleteSongsStmt = mysqli_prepare($conn, 'DELETE FROM songs WHERE listid = ?');
                if (!$deleteSongsStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($deleteSongsStmt, 'i', $playlistId);
                if (!mysqli_stmt_execute($deleteSongsStmt)) {
                    throw new mysqli_sql_exception(mysqli_stmt_error($deleteSongsStmt));
                }

                $deletePlaylistStmt = mysqli_prepare($conn, 'DELETE FROM playlist WHERE listid = ?');
                if (!$deletePlaylistStmt) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                }
                mysqli_stmt_bind_param($deletePlaylistStmt, 'i', $playlistId);
                if (!mysqli_stmt_execute($deletePlaylistStmt)) {
                    throw new mysqli_sql_exception(mysqli_stmt_error($deletePlaylistStmt));
                }
                if (mysqli_stmt_affected_rows($deletePlaylistStmt) !== 1) {
                    mysqli_rollback($conn);
                    http_response_code(404);
                    $deleteError = 'Playlist not found.';
                } elseif (!mysqli_commit($conn)) {
                    throw new mysqli_sql_exception(mysqli_error($conn));
                } else {
                    header('Location: view_playlist.php');
                    exit();
                }
            } catch (mysqli_sql_exception $exception) {
                if (!mysqli_rollback($conn)) {
                    error_log('Unable to roll back playlist deletion: ' . mysqli_error($conn));
                }
                error_log('Unable to delete playlist ' . $playlistId . ': ' . $exception->getMessage());
                http_response_code(500);
                $deleteError = 'Unable to delete this playlist right now.';
            } finally {
                if ($deleteSongsStmt instanceof mysqli_stmt) {
                    mysqli_stmt_close($deleteSongsStmt);
                }
                if ($deletePlaylistStmt instanceof mysqli_stmt) {
                    mysqli_stmt_close($deletePlaylistStmt);
                }
            }
        }
    }
}


$sql = "SELECT * from playlist"; 
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>View Playlists - Admin Dashboard</title>
    <link rel="icon" href="/images/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/style.css">
    <link rel="stylesheet" href="/adminstyle.css">
    <style>
        /* Force body to have no margin/padding and enforce flex layout */
        body {
            margin: 0;
            padding: 0;
        }
        .admin-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }
        .admin-sidebar {
            width: 280px;
            flex-shrink: 0;
        }
        .admin-main {
            flex: 1;
        }
    </style>
</head>

<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h2>Admin Dashboard</h2>
            <ul> 
                <li><a href="/admin_dash.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li><a href="view_playlist.php" class="active"><i class="fas fa-eye"></i><span>View Products</span></a></li>
                <li><a href="admin_users.php"><i class="fas fa-users"></i><span>View All Users</span></a></li>

            </ul>
        </div>

        <!-- Main Content Area -->
        <div class="admin-main">
            <!-- Header -->
            <div class="admin-header">
                <h1>Playlist Management</h1>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <?= isset($_SESSION['uid']) ? renderNotificationBell($conn, (int)$_SESSION['uid']) : '' ?>
                    <span style="color: #4b5563; font-weight: 500;">
                        Welcome, <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; ?>
                    </span>
                    <a href="/admin_dash.php" class="btn-edit" style="padding: 0.5rem 1rem;">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <a href="/index.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <?php if ($deleteError !== ''): ?>
                <div role="alert" style="margin-bottom: 1rem; padding: 1rem; border-radius: 0.5rem; background: #fee2e2; color: #991b1b;">
                    <?= htmlspecialchars($deleteError, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <!-- Products Table -->
            <div class="admin-table-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2 class="section-title">All Playlists</h2>
                    <div style="display: flex; gap: 1rem;">
                        <a href="/admin_dash.php" class="btn-edit" style="padding: 0.75rem 1.5rem;">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </div>
                </div>

                <?php if(mysqli_num_rows($result) > 0): ?>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Song Amount</th>
                                <th>Description</th>
                                <th>Owner</th>  
                                <th>List ID</th>   
                                <th>Action</th>      				
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><img src="/playlist_img/<?php echo htmlspecialchars($row['img']); ?>" alt="<?php echo htmlspecialchars($row['listname']); ?>" class="product-image"></td>
                                <td><?php echo htmlspecialchars($row['listname']); ?></td>
                                <td><?php echo number_format($row['songamount']); ?></td>
                                <td style="max-width: 300px;"><?php echo htmlspecialchars($row['description']); ?></td>
                                <td><?php echo number_format($row['uid']); ?></td>
                                <td><?php echo number_format($row['listid']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" action="view_playlist.php" style="display:inline;">
                                            <input type="hidden" name="delete" value="<?php echo (int)$row['listid']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" name="delete_playlist" class="btn-delete">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                            </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="welcome-message" style="margin-top: 2rem; background: linear-gradient(135deg, #fef3c7 0%, #fef3c7 100%); border-left: 4px solid #f59e0b;">
                    <h2 class="welcome-title" style="color: #92400e;"><i class="fas fa-exclamation-circle"></i> No Playlists Found</h2>
                    <p class="welcome-text" style="color: #b45309;">There are no Playlists in the database yet.</p>
                </div>
                <?php endif; ?>
                
                <div style="margin-top: 2rem; padding: 1rem; background: #f9fafb; border-radius: 0.5rem;">
                    <p style="color: #6b7280; font-size: 0.875rem; margin: 0;"><i class="fas fa-info-circle" style="color: #059669; margin-right: 0.5rem;"></i> Total Playlists: <strong><?php echo mysqli_num_rows($result); ?></strong> | Last Updated: <?php echo date('F j, Y, g:i a'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.admin-sidebar a');
            navLinks.forEach(link => {
                const linkPage = link.getAttribute('href').split('/').pop();
                if (currentPage === linkPage) link.classList.add('active');
            });
            const deleteButtons = document.querySelectorAll('.btn-delete');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('You are about to delete a product. Are you sure you want to continue?')) e.preventDefault();
                });
            });
            const tableRows = document.querySelectorAll('.admin-table tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() { this.style.transform = 'translateY(-2px)'; this.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.05)'; });
                row.addEventListener('mouseleave', function() { this.style.transform = 'translateY(0)'; this.style.boxShadow = 'none'; });
            });
        });
    </script>
</body>
</html>