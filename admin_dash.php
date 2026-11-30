<?php
session_start();
require_once 'php_functions/dbh.php';

// Restrict access to admins only
if (!isset($_SESSION['uid']) || $_SESSION['is_admin'] != 1) {
    header('Location: login.php');
    exit();
}

$username = $_SESSION['username'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | LuxeHome</title>
    <link rel="icon" href="images/image.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="adminstyle.css">
    <link rel="stylesheet" href="css/accessibility.css">
    <style>
        .logo-img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h2>Admin Dashboard</h2>
            <ul>
                <li><a href="admin_dash.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                <li><a href="php_functions/add_product.php"><i class="fas fa-plus-circle"></i> <span>Add Products</span></a></li>
                <li><a href="php_functions/view_product.php"><i class="fas fa-eye"></i> <span>View Products</span></a></li>
                <li><a href="admin_users.php"><i class="fas fa-users"></i> <span>Users</span></a></li>
                <li><a href="admin_warranty.php"><i class="fas fa-clipboard-list"></i> <span>Warranty</span></a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="admin-main">
            <div class="admin-header">
                <h1>Dashboard Overview</h1>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <span style="color: #4b5563; font-weight: 500;">
                        Welcome, <?php echo htmlspecialchars($username); ?>
                    </span>
                    <a href="index.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <div class="welcome-message">
                <h2 class="welcome-title">Welcome Back, Admin! 👋</h2>
                <p class="welcome-text">
                    Here's what's happening with your store today. All numbers are live from the database.
                </p>
            </div>

            <!-- Dashboard Stats Cards -->
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Total Products</h3>
                        <div class="card-icon"><i class="fas fa-box"></i></div>
                    </div>
                    <div class="card-stat"><?php echo $product_count; ?></div>
                    <div class="card-label">Premium smart home items</div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Active Users</h3>
                        <div class="card-icon"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-stat"><?php echo $user_count; ?></div>
                    <div class="card-label">Registered customers</div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Total Orders</h3>
                        <div class="card-icon"><i class="fas fa-shopping-cart"></i></div>
                    </div>
                    <div class="card-stat"><?php echo $order_count; ?></div>
                    <div class="card-label">All time</div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Revenue</h3>
                        <div class="card-icon"><i class="fas fa-dollar-sign"></i></div>
                    </div>
                    <div class="card-stat">&pound;<?php echo number_format($total_revenue, 2); ?></div>
                    <div class="card-label">Total sales revenue</div>
                </div>

                <!-- Pending Warranty Card -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Pending Warranty</h3>
                        <div class="card-icon"><i class="fas fa-clipboard-list"></i></div>
                    </div>
                    <div class="card-stat"><?php echo $pending_warranty; ?></div>
                    <div class="card-label">Claims awaiting review</div>
                    <a href="admin_warranty.php" class="text-sm text-emerald-600 hover:underline">View claims →</a>
                </div>
            </div>

            <!-- Recent Activity Section -->
            <div class="activity-section">
                <h3 class="section-title">Recent Activity</h3>

                <div style="display: flex; gap: 2rem; flex-wrap: wrap;">
                    <!-- Recent Products -->
                    <div style="flex: 1; min-width: 250px;">
                        <h4 style="color: #111827; margin-bottom: 1rem; font-size: 1rem;">
                            <i class="fas fa-box" style="color: #059669; margin-right: 0.5rem;"></i> Recently Added Products
                        </h4>
                        <ul class="activity-list">
                            <?php if (mysqli_num_rows($recent_products) > 0): ?>
                                <?php while ($p = mysqli_fetch_assoc($recent_products)): ?>
                                <li class="activity-item" style="border-bottom: none; padding: 0.5rem 0;">
                                    <div class="activity-icon" style="width: 2rem; height: 2rem; font-size: 0.875rem;">
                                        <i class="fas fa-cube"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($p['name']); ?></div>
                                    </div>
                                </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li class="activity-item">No products yet</li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- Recent Orders -->
                    <div style="flex: 1; min-width: 250px;">
                        <h4 style="color: #111827; margin-bottom: 1rem; font-size: 1rem;">
                            <i class="fas fa-shopping-cart" style="color: #059669; margin-right: 0.5rem;"></i> Recent Orders
                        </h4>
                        <ul class="activity-list">
                            <?php if (mysqli_num_rows($recent_orders) > 0): ?>
                                <?php while ($o = mysqli_fetch_assoc($recent_orders)): ?>
                                <li class="activity-item" style="border-bottom: none; padding: 0.5rem 0;">
                                    <div class="activity-icon" style="width: 2rem; height: 2rem; font-size: 0.875rem; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                                        <i class="fas fa-receipt"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">Order #<?php echo $o['order_id']; ?> - &pound;<?php echo number_format($o['total'], 2); ?></div>
                                        <div class="activity-time"><?php echo date('M j, Y', strtotime($o['order_date'])); ?></div>
                                    </div>
                                </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li class="activity-item">No orders yet</li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- Recent Users -->
                    <div style="flex: 1; min-width: 250px;">
                        <h4 style="color: #111827; margin-bottom: 1rem; font-size: 1rem;">
                            <i class="fas fa-user-plus" style="color: #059669; margin-right: 0.5rem;"></i> New Users
                        </h4>
                        <ul class="activity-list">
                            <?php if (mysqli_num_rows($recent_users) > 0): ?>
                                <?php while ($u = mysqli_fetch_assoc($recent_users)): ?>
                                <li class="activity-item" style="border-bottom: none; padding: 0.5rem 0;">
                                    <div class="activity-icon" style="width: 2rem; height: 2rem; font-size: 0.875rem; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($u['username']); ?></div>
                                    </div>
                                </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li class="activity-item">No users yet</li>
                            <?php endif; ?>
                        </ul>
                    </div>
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
                if (currentPage === linkPage) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>