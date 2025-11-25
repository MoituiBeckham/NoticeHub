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

    // Get date range from filters or use default (last 30 days)
    $date_range = $_GET['date_range'] ?? '30days';
    $start_date = '';
    $end_date = date('Y-m-d');
    
    switch ($date_range) {
        case '7days':
            $start_date = date('Y-m-d', strtotime('-7 days'));
            break;
        case '30days':
            $start_date = date('Y-m-d', strtotime('-30 days'));
            break;
        case '90days':
            $start_date = date('Y-m-d', strtotime('-90 days'));
            break;
        case 'year':
            $start_date = date('Y-m-d', strtotime('-1 year'));
            break;
        default:
            $start_date = date('Y-m-d', strtotime('-30 days'));
    }

    // Platform Overview Statistics
    $stats = [];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    // Active users (users with any engagement in date range)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) as active_users 
        FROM (
            SELECT user_id FROM reactions WHERE created_at >= ?
            UNION 
            SELECT user_id FROM comments WHERE created_at >= ?
        ) as engaged_users
    ");
    $stmt->execute([$start_date, $start_date]);
    $stats['active_users'] = $stmt->fetch()['active_users'];
    
    // Total notifications
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM notifications");
    $stats['total_notifications'] = $stmt->fetch()['total'];
    
    // Notifications in date range
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE created_at >= ?");
    $stmt->execute([$start_date]);
    $stats['recent_notifications'] = $stmt->fetch()['count'];
    
    // Total engagement
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM reactions) as total_reactions,
            (SELECT COUNT(*) FROM comments) as total_comments
    ");
    $engagement = $stmt->fetch();
    $stats['total_engagement'] = $engagement['total_reactions'] + $engagement['total_comments'];
    
    // Recent engagement
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM reactions WHERE created_at >= ?) as recent_reactions,
            (SELECT COUNT(*) FROM comments WHERE created_at >= ?) as recent_comments
    ");
    $stmt->execute([$start_date, $start_date]);
    $recent_engagement = $stmt->fetch();
    $stats['recent_engagement'] = $recent_engagement['recent_reactions'] + $recent_engagement['recent_comments'];

    // Most engaged notifications
    $stmt = $pdo->prepare("
        SELECT n.id, n.title, n.category, n.created_at,
               (SELECT COUNT(*) FROM reactions r WHERE r.notification_id = n.id AND r.created_at >= ?) as reaction_count,
               (SELECT COUNT(*) FROM comments c WHERE c.notification_id = n.id AND c.created_at >= ?) as comment_count,
               (SELECT COUNT(*) FROM user_notifications un WHERE un.notification_id = n.id AND un.is_read = 1) as read_count,
               (SELECT COUNT(*) FROM user_notifications un WHERE un.notification_id = n.id) as sent_count
        FROM notifications n 
        WHERE n.created_at >= ?
        ORDER BY (reaction_count + comment_count) DESC 
        LIMIT 10
    ");
    $stmt->execute([$start_date, $start_date, $start_date]);
    $top_notifications = $stmt->fetchAll();

    // User engagement stats
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email,
               (SELECT COUNT(*) FROM reactions r WHERE r.user_id = u.id AND r.created_at >= ?) as reaction_count,
               (SELECT COUNT(*) FROM comments c WHERE c.user_id = u.id AND c.created_at >= ?) as comment_count,
               (SELECT COUNT(*) FROM user_notifications un WHERE un.user_id = u.id AND un.is_read = 1) as read_count
        FROM users u 
        WHERE u.role = 'user'
        ORDER BY (reaction_count + comment_count) DESC 
        LIMIT 10
    ");
    $stmt->execute([$start_date, $start_date]);
    $top_users = $stmt->fetchAll();

    // Category distribution with engagement
    $stmt = $pdo->prepare("
        SELECT n.category, 
               COUNT(*) as notification_count,
               SUM((SELECT COUNT(*) FROM reactions r WHERE r.notification_id = n.id AND r.created_at >= ?)) as total_reactions,
               SUM((SELECT COUNT(*) FROM comments c WHERE c.notification_id = n.id AND c.created_at >= ?)) as total_comments
        FROM notifications n
        WHERE n.created_at >= ?
        GROUP BY n.category
        ORDER BY notification_count DESC
    ");
    $stmt->execute([$start_date, $start_date, $start_date]);
    $categories = $stmt->fetchAll();

    // Daily engagement trends (last 14 days)
    $stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as engagement_count,
            'reaction' as type
        FROM reactions 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
        GROUP BY DATE(created_at)
        
        UNION ALL
        
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as engagement_count,
            'comment' as type
        FROM comments 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
        GROUP BY DATE(created_at)
        
        ORDER BY date DESC
        LIMIT 14
    ");
    $stmt->execute();
    $engagement_trends = $stmt->fetchAll();

    // Notification performance metrics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_notifications,
            AVG((SELECT COUNT(*) FROM reactions r WHERE r.notification_id = n.id)) as avg_reactions,
            AVG((SELECT COUNT(*) FROM comments c WHERE c.notification_id = n.id)) as avg_comments,
            AVG((SELECT COUNT(*) FROM user_notifications un WHERE un.notification_id = n.id AND un.is_read = 1) / 
                GREATEST((SELECT COUNT(*) FROM user_notifications un WHERE un.notification_id = n.id), 1)) as avg_read_rate
        FROM notifications n
        WHERE n.created_at >= ?
    ");
    $stmt->execute([$start_date]);
    $performance_metrics = $stmt->fetch();

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - NoticeHub Admin</title>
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
            --info: #06b6d4;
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
            max-width: 1400px;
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
        
        /* Dashboard Layout */
        .dashboard {
            display: grid;
            grid-template-columns: 280px 1fr;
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
        
        /* Main Content */
        .main-content {
            min-height: 80vh;
        }
        
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .content-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        /* Date Range Filter */
        .date-filter {
            display: flex;
            gap: 12px;
            align-items: center;
            background: white;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        
        .date-filter select {
            padding: 6px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: white;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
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
        .stat-icon.active { background: #f0fdf4; color: var(--success); }
        .stat-icon.notifications { background: #fef7cd; color: var(--warning); }
        .stat-icon.engagement { background: #fae8ff; color: #c026d3; }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.875rem;
            margin-bottom: 8px;
        }
        
        .stat-trend {
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .trend-up { color: var(--success); }
        .trend-down { color: var(--danger); }
        
        /* Analytics Grid */
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }
        
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .chart-header h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .chart-actions {
            display: flex;
            gap: 8px;
        }
        
        /* List Styles */
        .analytics-list {
            list-style: none;
        }
        
        .analytics-item {
            padding: 16px 0;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        
        .analytics-item:last-child {
            border-bottom: none;
        }
        
        .item-info {
            flex: 1;
        }
        
        .item-title {
            font-weight: 500;
            margin-bottom: 4px;
            color: var(--dark);
        }
        
        .item-meta {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .item-stats {
            text-align: right;
        }
        
        .item-value {
            font-weight: 600;
            color: var(--dark);
        }
        
        .item-detail {
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        /* Badges */
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .badge-memo { background: #dbeafe; color: var(--primary); }
        .badge-news { background: #f0fdf4; color: var(--success); }
        .badge-announcement { background: #fef7cd; color: var(--warning); }
        .badge-alert { background: #fef2f2; color: var(--danger); }
        
        /* Engagement bars */
        .engagement-bar {
            height: 6px;
            background: var(--light-gray);
            border-radius: 3px;
            margin: 8px 0;
            overflow: hidden;
        }
        
        .engagement-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 3px;
        }
        
        /* Performance Metrics */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }
        
        .metric-card {
            background: var(--light);
            padding: 16px;
            border-radius: 8px;
            text-align: center;
        }
        
        .metric-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }
        
        .metric-label {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        /* Empty State */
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
        
        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                order: 2;
            }
            
            .analytics-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .content-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .date-filter {
                flex-direction: column;
                align-items: stretch;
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
                        <li><a href="dashboard.php">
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
                        <li><a href="analytics.php" class="active">
                            <i class="fas fa-chart-bar"></i>
                            Analytics
                        </a></li>
                    </ul>
                </div>
                
                <div class="sidebar-section">
                    <h3>Quick Stats</h3>
                    <div style="font-size: 0.875rem; color: var(--gray);">
                        <div style="margin-bottom: 8px;">
                            <strong>Period:</strong> <?php echo ucfirst(str_replace('days', ' days', $date_range)); ?>
                        </div>
                        <div style="margin-bottom: 8px;">
                            <strong>Active Users:</strong> <?php echo $stats['active_users']; ?>
                        </div>
                        <div style="margin-bottom: 8px;">
                            <strong>Notifications:</strong> <?php echo $stats['recent_notifications']; ?>
                        </div>
                        <div>
                            <strong>Engagement:</strong> <?php echo $stats['recent_engagement']; ?>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="main-content">
                <div class="content-header">
                    <h1>Analytics Dashboard</h1>
                    <form method="GET" class="date-filter">
                        <span style="font-weight: 500; color: var(--dark);">Date Range:</span>
                        <select name="date_range" onchange="this.form.submit()">
                            <option value="7days" <?php echo $date_range === '7days' ? 'selected' : ''; ?>>Last 7 days</option>
                            <option value="30days" <?php echo $date_range === '30days' ? 'selected' : ''; ?>>Last 30 days</option>
                            <option value="90days" <?php echo $date_range === '90days' ? 'selected' : ''; ?>>Last 90 days</option>
                            <option value="year" <?php echo $date_range === 'year' ? 'selected' : ''; ?>>Last year</option>
                        </select>
                        <button type="button" class="btn btn-outline" onclick="exportAnalytics()">
                            <i class="fas fa-download"></i>
                            Export
                        </button>
                    </form>
                </div>

                <!-- Platform Overview -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon users">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                        <div class="stat-label">Total Users</div>
                        <div class="stat-trend trend-up">
                            <?php echo $stats['active_users']; ?> active
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon active">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['active_users']; ?></div>
                        <div class="stat-label">Active Users</div>
                        <div class="stat-trend">
                            <?php echo $stats['total_users'] > 0 ? round(($stats['active_users'] / $stats['total_users']) * 100) : 0; ?>% of total
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon notifications">
                            <i class="fas fa-bell"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['recent_notifications']; ?></div>
                        <div class="stat-label">Notifications</div>
                        <div class="stat-trend">
                            <?php echo $stats['total_notifications']; ?> total
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon engagement">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['recent_engagement']; ?></div>
                        <div class="stat-label">Engagements</div>
                        <div class="stat-trend">
                            <?php echo $stats['total_engagement']; ?> total
                        </div>
                    </div>
                </div>

                <!-- Performance Metrics -->
                <div class="chart-container">
                    <div class="chart-header">
                        <h3>Performance Metrics</h3>
                    </div>
                    <div class="metrics-grid">
                        <div class="metric-card">
                            <div class="metric-value">
                                <?php echo round($performance_metrics['avg_reactions'] ?? 0, 1); ?>
                            </div>
                            <div class="metric-label">Avg Reactions</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">
                                <?php echo round($performance_metrics['avg_comments'] ?? 0, 1); ?>
                            </div>
                            <div class="metric-label">Avg Comments</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">
                                <?php echo round(($performance_metrics['avg_read_rate'] ?? 0) * 100, 1); ?>%
                            </div>
                            <div class="metric-label">Avg Read Rate</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">
                                <?php echo $performance_metrics['total_notifications'] ?? 0; ?>
                            </div>
                            <div class="metric-label">Total Notifications</div>
                        </div>
                    </div>
                </div>

                <!-- Analytics Grid -->
                <div class="analytics-grid">
                    <!-- Most Engaged Notifications -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Top Performing Notifications</h3>
                        </div>
                        <?php if (empty($top_notifications)): ?>
                            <div class="empty-state">
                                <i class="fas fa-bell-slash"></i>
                                <p>No notification data available</p>
                            </div>
                        <?php else: ?>
                            <ul class="analytics-list">
                                <?php foreach ($top_notifications as $notification): 
                                    $total_engagement = $notification['reaction_count'] + $notification['comment_count'];
                                    $read_rate = $notification['sent_count'] > 0 ? ($notification['read_count'] / $notification['sent_count']) * 100 : 0;
                                ?>
                                    <li class="analytics-item">
                                        <div class="item-info">
                                            <div class="item-title"><?php echo htmlspecialchars($notification['title']); ?></div>
                                            <div class="item-meta">
                                                <span class="badge badge-<?php echo $notification['category']; ?>">
                                                    <?php echo htmlspecialchars($notification['category']); ?>
                                                </span>
                                                • <?php echo date('M j', strtotime($notification['created_at'])); ?>
                                            </div>
                                            <div class="engagement-bar">
                                                <div class="engagement-fill" style="width: <?php echo min($read_rate, 100); ?>%"></div>
                                            </div>
                                            <div class="item-meta"><?php echo round($read_rate); ?>% read rate</div>
                                        </div>
                                        <div class="item-stats">
                                            <div class="item-value"><?php echo $total_engagement; ?></div>
                                            <div class="item-detail">
                                                <?php echo $notification['reaction_count']; ?> reactions<br>
                                                <?php echo $notification['comment_count']; ?> comments
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <!-- Most Active Users -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Most Active Users</h3>
                        </div>
                        <?php if (empty($top_users)): ?>
                            <div class="empty-state">
                                <i class="fas fa-user-slash"></i>
                                <p>No user activity data available</p>
                            </div>
                        <?php else: ?>
                            <ul class="analytics-list">
                                <?php foreach ($top_users as $user): 
                                    $total_engagement = $user['reaction_count'] + $user['comment_count'];
                                ?>
                                    <li class="analytics-item">
                                        <div class="item-info">
                                            <div class="item-title"><?php echo htmlspecialchars($user['name']); ?></div>
                                            <div class="item-meta"><?php echo htmlspecialchars($user['email']); ?></div>
                                            <div class="engagement-bar">
                                                <div class="engagement-fill" style="width: <?php echo min(($total_engagement / max(1, max(array_column($top_users, 'reaction_count')) + max(array_column($top_users, 'comment_count'))) * 100), 100); ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="item-stats">
                                            <div class="item-value"><?php echo $total_engagement; ?></div>
                                            <div class="item-detail">
                                                <?php echo $user['reaction_count']; ?> reactions<br>
                                                <?php echo $user['comment_count']; ?> comments
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <!-- Category Performance -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Category Performance</h3>
                        </div>
                        <?php if (empty($categories)): ?>
                            <div class="empty-state">
                                <i class="fas fa-tags"></i>
                                <p>No category data available</p>
                            </div>
                        <?php else: ?>
                            <ul class="analytics-list">
                                <?php foreach ($categories as $category): 
                                    $total_engagement = $category['total_reactions'] + $category['total_comments'];
                                ?>
                                    <li class="analytics-item">
                                        <div class="item-info">
                                            <span class="badge badge-<?php echo $category['category']; ?>">
                                                <?php echo htmlspecialchars($category['category']); ?>
                                            </span>
                                            <div class="engagement-bar">
                                                <div class="engagement-fill" style="width: <?php echo min(($category['notification_count'] / max(1, max(array_column($categories, 'notification_count'))) * 100), 100); ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="item-stats">
                                            <div class="item-value"><?php echo $category['notification_count']; ?></div>
                                            <div class="item-detail">
                                                <?php echo $total_engagement; ?> engagements<br>
                                                <?php echo round($total_engagement / max(1, $category['notification_count']), 1); ?> per notification
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <!-- Engagement Trends -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Engagement Trends</h3>
                        </div>
                        <?php if (empty($engagement_trends)): ?>
                            <div class="empty-state">
                                <i class="fas fa-chart-line"></i>
                                <p>No engagement trend data available</p>
                            </div>
                        <?php else: ?>
                            <ul class="analytics-list">
                                <?php 
                                $grouped_trends = [];
                                foreach ($engagement_trends as $trend) {
                                    $date = $trend['date'];
                                    if (!isset($grouped_trends[$date])) {
                                        $grouped_trends[$date] = 0;
                                    }
                                    $grouped_trends[$date] += $trend['engagement_count'];
                                }
                                krsort($grouped_trends);
                                $max_engagement = max($grouped_trends);
                                ?>
                                <?php foreach ($grouped_trends as $date => $count): ?>
                                    <li class="analytics-item">
                                        <div class="item-info">
                                            <div class="item-title"><?php echo date('M j', strtotime($date)); ?></div>
                                            <div class="engagement-bar">
                                                <div class="engagement-fill" style="width: <?php echo min(($count / max(1, $max_engagement)) * 100, 100); ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="item-stats">
                                            <div class="item-value"><?php echo $count; ?></div>
                                            <div class="item-detail">engagements</div>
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

    <script>
        function exportAnalytics() {
            alert('Export functionality would generate a PDF/CSV report of the current analytics data.');
            // In a real implementation, this would make an AJAX call to generate and download a report
        }

        // Auto-refresh data every 5 minutes
        setInterval(() => {
            // In a real implementation, this would refresh the data without page reload
            console.log('Auto-refreshing analytics data...');
        }, 300000);
    </script>
</body>
</html>