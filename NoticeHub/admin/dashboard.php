<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Database configuration
$host = 'localhost';
$dbname = 'noticehub';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get dashboard statistics
    $stats = [];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users WHERE role = 'user'");
    $stats['total_users'] = $stmt->fetch()['total_users'];
    
    // Total notifications
    $stmt = $pdo->query("SELECT COUNT(*) as total_notifications FROM notifications");
    $stats['total_notifications'] = $stmt->fetch()['total_notifications'];
    
    // Total comments
    $stmt = $pdo->query("SELECT COUNT(*) as total_comments FROM comments");
    $stats['total_comments'] = $stmt->fetch()['total_comments'];
    
    // Recent notifications
    $stmt = $pdo->prepare("
        SELECT n.*, u.name as author_name, 
               (SELECT COUNT(*) FROM comments c WHERE c.notification_id = n.id) as comment_count,
               (SELECT COUNT(*) FROM reactions r WHERE r.notification_id = n.id) as reaction_count
        FROM notifications n 
        LEFT JOIN users u ON n.author_id = u.id 
        ORDER BY n.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $recent_notifications = $stmt->fetchAll();

    // Recent users
    $stmt = $pdo->query("SELECT name, email, created_at FROM users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5");
    $recent_users = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - NoticeHub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #475569;
            --light: #f8fafc;
            --dark: #0f172a;
            --gray: #64748b;
            --light-gray: #e2e8f0;
            --border: #cbd5e1;
            --danger: #ef4444;
            --success: #10b981;
            --warning: #f59e0b;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        body {
            background-color: #f8fafc;
            color: var(--dark);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        header {
            background: white;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--border);
        }
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
        }
        
        .logo i {
            margin-right: 10px;
            font-size: 1.75rem;
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .user-details {
            text-align: right;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--dark);
        }
        
        .user-role {
            font-size: 0.875rem;
            color: var(--gray);
            text-transform: capitalize;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        /* Dashboard Layout */
        .dashboard {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 30px;
            padding: 30px 0;
        }
        
        /* Sidebar */
        .sidebar {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border);
            height: fit-content;
        }
        
        .sidebar-section {
            margin-bottom: 24px;
        }
        
        .sidebar-section h3 {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--gray);
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .sidebar-nav {
            list-style: none;
        }
        
        .sidebar-nav li {
            margin-bottom: 8px;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            color: var(--secondary);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.2s ease;
            font-weight: 500;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: var(--primary);
            color: white;
        }
        
        .sidebar-nav a i {
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            min-height: 80vh;
        }
        
        .content-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .content-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border);
            text-align: center;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 1.5rem;
        }
        
        .stat-icon.users { background: #dbeafe; color: var(--primary); }
        .stat-icon.notifications { background: #f0fdf4; color: var(--success); }
        .stat-icon.comments { background: #fef7cd; color: var(--warning); }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.875rem;
        }
        
        /* Recent Activity */
        .activity-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        
        .activity-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border);
        }
        
        .activity-card h3 {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: var(--dark);
        }
        
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-title {
            font-weight: 500;
            margin-bottom: 4px;
        }
        
        .activity-meta {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 2rem;
            margin-bottom: 12px;
            color: var(--light-gray);
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .sidebar {
                order: 2;
            }
            
            .main-content {
                order: 1;
            }
            
            .activity-grid {
                grid-template-columns: 1fr;
            }
            
            .user-details {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <nav class="navbar">
                <a href="dashboard.php" class="logo">
                    <i class="fas fa-bullhorn"></i>
                    <span>NoticeHub</span>
                </a>
                
                <div class="user-menu">
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                            <div class="user-role"><?php echo htmlspecialchars($_SESSION['user_role']); ?></div>
                        </div>
                    </div>
                    <a href="../logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- Dashboard Content -->
    <div class="container">
        <div class="dashboard">
            <!-- Sidebar -->
            <aside class="sidebar">
                <div class="sidebar-section">
                    <h3>Admin Panel</h3>
                    <ul class="sidebar-nav">
                        <li><a href="dashboard.php" class="active">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a></li>
                        <li><a href="notifications.php">
                            <i class="fas fa-bell"></i>
                            Manage Notifications
                        </a></li>
                        <li><a href="create-notification.php">
                            <i class="fas fa-plus"></i>
                            Create Notification
                        </a></li>
                        <li><a href="users.php">
                            <i class="fas fa-users"></i>
                            Manage Users
                        </a></li>
                        <li><a href="analytics.php">
                            <i class="fas fa-chart-bar"></i>
                            Analytics
                        </a></li>
                        <li><a href="settings.php">
                            <i class="fas fa-cog"></i>
                            Settings
                        </a></li>
                    </ul>
                </div>
                
                <div class="sidebar-section">
                    <h3>Quick Actions</h3>
                    <a href="create-notification.php" class="btn btn-primary" style="width: 100%; margin-bottom: 8px;">
                        <i class="fas fa-plus"></i>
                        New Notification
                    </a>
                    <a href="users.php" class="btn btn-outline" style="width: 100%;">
                        <i class="fas fa-user-plus"></i>
                        Add User
                    </a>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="main-content">
                <div class="content-header">
                    <h1>Admin Dashboard</h1>
                    <span class="user-role" style="background: var(--primary); color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem;">
                        Administrator
                    </span>
                </div>

                <!-- Welcome Message -->
                <div class="activity-card" style="margin-bottom: 24px;">
                    <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 🎯</h2>
                    <p style="color: var(--gray); margin-top: 8px;">You're managing the NoticeHub platform. Here's an overview of your system.</p>
                </div>

                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon users">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon notifications">
                            <i class="fas fa-bell"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['total_notifications']; ?></div>
                        <div class="stat-label">Notifications</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon comments">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['total_comments']; ?></div>
                        <div class="stat-label">Total Comments</div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="activity-grid">
                    <!-- Recent Notifications -->
                    <div class="activity-card">
                        <h3>Recent Notifications</h3>
                        <?php if (empty($recent_notifications)): ?>
                            <div class="empty-state">
                                <i class="fas fa-bell-slash"></i>
                                <p>No notifications yet</p>
                            </div>
                        <?php else: ?>
                            <ul class="activity-list">
                                <?php foreach ($recent_notifications as $notification): ?>
                                    <li class="activity-item">
                                        <div class="activity-title"><?php echo htmlspecialchars($notification['title']); ?></div>
                                        <div class="activity-meta">
                                            By <?php echo htmlspecialchars($notification['author_name']); ?> • 
                                            <?php echo date('M j, Y', strtotime($notification['created_at'])); ?>
                                        </div>
                                        <div class="activity-meta">
                                            <small>
                                                <?php echo $notification['comment_count']; ?> comments • 
                                                <?php echo $notification['reaction_count']; ?> reactions
                                            </small>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <!-- Recent Users -->
                    <div class="activity-card">
                        <h3>Recent Users</h3>
                        <?php if (empty($recent_users)): ?>
                            <div class="empty-state">
                                <i class="fas fa-user-slash"></i>
                                <p>No users yet</p>
                            </div>
                        <?php else: ?>
                            <ul class="activity-list">
                                <?php foreach ($recent_users as $user): ?>
                                    <li class="activity-item">
                                        <div class="activity-title"><?php echo htmlspecialchars($user['name']); ?></div>
                                        <div class="activity-meta">
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </div>
                                        <div class="activity-meta">
                                            <small>Joined <?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>