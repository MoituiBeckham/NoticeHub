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

$success = '';
$error = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Handle bulk actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['bulk_action']) && isset($_POST['selected_notifications'])) {
            $selected_ids = $_POST['selected_notifications'];
            $action = $_POST['bulk_action'];
            
            if (!empty($selected_ids)) {
                $placeholders = str_repeat('?,', count($selected_ids) - 1) . '?';
                
                switch ($action) {
                    case 'delete':
                        // Delete notifications and related data
                        $pdo->beginTransaction();
                        
                        // Delete reactions
                        $stmt = $pdo->prepare("DELETE FROM reactions WHERE notification_id IN ($placeholders)");
                        $stmt->execute($selected_ids);
                        
                        // Delete comments
                        $stmt = $pdo->prepare("DELETE FROM comments WHERE notification_id IN ($placeholders)");
                        $stmt->execute($selected_ids);
                        
                        // Delete user notifications
                        $stmt = $pdo->prepare("DELETE FROM user_notifications WHERE notification_id IN ($placeholders)");
                        $stmt->execute($selected_ids);
                        
                        // Delete notifications
                        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id IN ($placeholders)");
                        $stmt->execute($selected_ids);
                        
                        $pdo->commit();
                        $success = "Successfully deleted " . count($selected_ids) . " notification(s)";
                        break;
                        
                    case 'archive':
                        // You can implement archive functionality here
                        $success = "Archived " . count($selected_ids) . " notification(s)";
                        break;
                }
            }
        }
    }

    // Handle single delete action
    if (isset($_GET['delete'])) {
        try {
            $notification_id = $_GET['delete'];
            
            $pdo->beginTransaction();
            
            // Delete related data first
            $stmt = $pdo->prepare("DELETE FROM reactions WHERE notification_id = ?");
            $stmt->execute([$notification_id]);
            
            $stmt = $pdo->prepare("DELETE FROM comments WHERE notification_id = ?");
            $stmt->execute([$notification_id]);
            
            $stmt = $pdo->prepare("DELETE FROM user_notifications WHERE notification_id = ?");
            $stmt->execute([$notification_id]);
            
            // Delete the notification
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
            $stmt->execute([$notification_id]);
            
            $pdo->commit();
            $success = "Notification deleted successfully";
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error deleting notification: " . $e->getMessage();
        }
    }

    // Get filter parameters
    $category_filter = $_GET['category'] ?? '';
    $date_filter = $_GET['date'] ?? '';
    $search_query = $_GET['search'] ?? '';
    
    // Build query with filters
    $query = "
        SELECT n.*, 
               u.name as author_name,
               (SELECT COUNT(*) FROM comments c WHERE c.notification_id = n.id) as comment_count,
               (SELECT COUNT(*) FROM reactions r WHERE r.notification_id = n.id AND r.type = 'like') as like_count,
               (SELECT COUNT(*) FROM reactions r WHERE r.notification_id = n.id AND r.type = 'dislike') as dislike_count,
               (SELECT COUNT(*) FROM user_notifications un WHERE un.notification_id = n.id) as sent_count,
               (SELECT COUNT(*) FROM user_notifications un WHERE un.notification_id = n.id AND un.is_read = 1) as read_count
        FROM notifications n 
        LEFT JOIN users u ON n.author_id = u.id 
        WHERE 1=1
    ";
    
    $params = [];
    
    if (!empty($category_filter)) {
        $query .= " AND n.category = ?";
        $params[] = $category_filter;
    }
    
    if (!empty($date_filter)) {
        $query .= " AND DATE(n.created_at) = ?";
        $params[] = $date_filter;
    }
    
    if (!empty($search_query)) {
        $query .= " AND (n.title LIKE ? OR n.content LIKE ?)";
        $params[] = "%$search_query%";
        $params[] = "%$search_query%";
    }
    
    $query .= " ORDER BY n.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $notifications = $stmt->fetchAll();

    // Get statistics for sidebar
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM notifications");
    $total_notifications = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as today FROM notifications WHERE DATE(created_at) = CURDATE()");
    $today_notifications = $stmt->fetch()['today'];
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT author_id) as authors FROM notifications");
    $total_authors = $stmt->fetch()['authors'];

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Notifications - NoticeHub Admin</title>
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
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.75rem;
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
        
        .stats-grid {
            display: grid;
            gap: 12px;
        }
        
        .stat-card {
            background: var(--light);
            padding: 16px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        /* Main Content */
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .table-header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .header-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        /* Filters */
        .filters {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            padding: 16px;
            background: var(--light);
            border-radius: 8px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        
        .filter-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--dark);
        }
        
        .filter-select, .filter-input {
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.875rem;
            background: white;
        }
        
        /* Bulk Actions */
        .bulk-actions {
            display: none;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            background: var(--light);
            border-radius: 8px;
            margin-bottom: 16px;
        }
        
        .bulk-actions.show {
            display: flex;
        }
        
        /* Table Styles */
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        
        .table th,
        .table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .table th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .table tr:hover {
            background: var(--light);
        }
        
        .table tr.selected {
            background: #e0f2fe;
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
        
        .priority-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .priority-low { background: #f0fdf4; color: var(--success); }
        .priority-normal { background: #dbeafe; color: var(--primary); }
        .priority-high { background: #fef7cd; color: var(--warning); }
        .priority-urgent { background: #fef2f2; color: var(--danger); }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 6px;
        }
        
        .engagement-stats {
            display: flex;
            gap: 12px;
            font-size: 0.75rem;
            color: var(--gray);
            flex-wrap: wrap;
        }
        
        .engagement-stat {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .delivery-stats {
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        /* Alerts */
        .alert {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.875rem;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: var(--success);
        }
        
        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: var(--danger);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 16px;
            color: var(--light-gray);
        }
        
        .empty-state h3 {
            font-size: 1.25rem;
            margin-bottom: 8px;
            color: var(--dark);
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--light-gray);
        }
        
        .pagination-info {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .pagination-controls {
            display: flex;
            gap: 8px;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                order: 2;
            }
            
            .table-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .header-actions {
                justify-content: space-between;
            }
        }
        
        @media (max-width: 768px) {
            .table {
                display: block;
                overflow-x: auto;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-direction: column;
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
                        <li><a href="notifications.php" class="active">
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
                    </ul>
                </div>
                
                <div class="sidebar-section">
                    <h3>Notification Stats</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $total_notifications; ?></div>
                            <div class="stat-label">Total Notifications</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $today_notifications; ?></div>
                            <div class="stat-label">Today</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $total_authors; ?></div>
                            <div class="stat-label">Authors</div>
                        </div>
                    </div>
                </div>
                
                <div class="sidebar-section">
                    <h3>Quick Actions</h3>
                    <a href="create-notification.php" class="btn btn-primary" style="width: 100%; margin-bottom: 8px;">
                        <i class="fas fa-plus"></i>
                        New Notification
                    </a>
                    <a href="analytics.php" class="btn btn-outline" style="width: 100%;">
                        <i class="fas fa-chart-bar"></i>
                        View Analytics
                    </a>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="main-content">
                <div class="table-container">
                    <div class="table-header">
                        <h1>Manage Notifications</h1>
                        <div class="header-actions">
                            <a href="create-notification.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i>
                                New Notification
                            </a>
                            <button type="button" id="exportBtn" class="btn btn-outline">
                                <i class="fas fa-download"></i>
                                Export
                            </button>
                        </div>
                    </div>

                    <!-- Alerts -->
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Success!</strong> <?php echo $success; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            <div>
                                <strong>Error!</strong> <?php echo $error; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Bulk Actions -->
                    <div class="bulk-actions" id="bulkActions">
                        <span id="selectedCount">0 notifications selected</span>
                        <select id="bulkActionSelect" class="filter-select">
                            <option value="">Bulk Actions</option>
                            <option value="delete">Delete Selected</option>
                            <option value="archive">Archive Selected</option>
                        </select>
                        <button type="button" id="applyBulkAction" class="btn btn-danger btn-sm">
                            Apply
                        </button>
                        <button type="button" id="clearSelection" class="btn btn-outline btn-sm">
                            Clear
                        </button>
                    </div>

                    <!-- Filters -->
                    <form method="GET" class="filters">
                        <div class="filter-group">
                            <label class="filter-label">Search</label>
                            <input type="text" name="search" class="filter-input" placeholder="Search notifications..." value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <div class="filter-group">
                            <label class="filter-label">Category</label>
                            <select name="category" class="filter-select">
                                <option value="">All Categories</option>
                                <option value="memo" <?php echo $category_filter === 'memo' ? 'selected' : ''; ?>>Memo</option>
                                <option value="news" <?php echo $category_filter === 'news' ? 'selected' : ''; ?>>News</option>
                                <option value="announcement" <?php echo $category_filter === 'announcement' ? 'selected' : ''; ?>>Announcement</option>
                                <option value="alert" <?php echo $category_filter === 'alert' ? 'selected' : ''; ?>>Alert</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label class="filter-label">Date</label>
                            <input type="date" name="date" class="filter-input" value="<?php echo htmlspecialchars($date_filter); ?>">
                        </div>
                        <div class="filter-group" style="align-self: end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i>
                                Apply Filters
                            </button>
                            <a href="notifications.php" class="btn btn-outline">Clear</a>
                        </div>
                    </form>

                    <!-- Notifications Table -->
                    <form method="POST" id="bulkForm">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th width="30">
                                        <input type="checkbox" id="selectAll">
                                    </th>
                                    <th>Title & Content</th>
                                    <th>Category & Priority</th>
                                    <th>Author</th>
                                    <th>Date</th>
                                    <th>Engagement</th>
                                    <th>Delivery</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($notifications)): ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <i class="fas fa-bell-slash"></i>
                                                <h3>No notifications found</h3>
                                                <p><?php echo !empty($search_query) || !empty($category_filter) || !empty($date_filter) ? 'Try adjusting your filters' : 'Create your first notification to get started'; ?></p>
                                                <a href="create-notification.php" class="btn btn-primary" style="margin-top: 16px;">
                                                    <i class="fas fa-plus"></i>
                                                    Create Notification
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notification): 
                                        $read_percentage = $notification['sent_count'] > 0 ? round(($notification['read_count'] / $notification['sent_count']) * 100) : 0;
                                    ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="selected_notifications[]" value="<?php echo $notification['id']; ?>" class="notification-checkbox">
                                            </td>
                                            <td>
                                                <div style="font-weight: 500; margin-bottom: 4px;"><?php echo htmlspecialchars($notification['title']); ?></div>
                                                <div style="font-size: 0.75rem; color: var(--gray); line-height: 1.4;">
                                                    <?php echo substr(htmlspecialchars($notification['content']), 0, 120); ?>
                                                    <?php echo strlen($notification['content']) > 120 ? '...' : ''; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                                    <span class="badge badge-<?php echo $notification['category']; ?>">
                                                        <?php echo htmlspecialchars($notification['category']); ?>
                                                    </span>
                                                    <span class="priority-badge priority-<?php echo $notification['priority'] ?? 'normal'; ?>">
                                                        <?php echo ucfirst($notification['priority'] ?? 'normal'); ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="font-weight: 500;"><?php echo htmlspecialchars($notification['author_name']); ?></div>
                                            </td>
                                            <td>
                                                <div style="font-size: 0.75rem;">
                                                    <div><?php echo date('M j, Y', strtotime($notification['created_at'])); ?></div>
                                                    <div style="color: var(--gray);"><?php echo date('g:i A', strtotime($notification['created_at'])); ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="engagement-stats">
                                                    <span class="engagement-stat" title="Likes">
                                                        <i class="fas fa-thumbs-up" style="color: var(--success);"></i>
                                                        <?php echo $notification['like_count']; ?>
                                                    </span>
                                                    <span class="engagement-stat" title="Dislikes">
                                                        <i class="fas fa-thumbs-down" style="color: var(--danger);"></i>
                                                        <?php echo $notification['dislike_count']; ?>
                                                    </span>
                                                    <span class="engagement-stat" title="Comments">
                                                        <i class="fas fa-comment" style="color: var(--primary);"></i>
                                                        <?php echo $notification['comment_count']; ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="delivery-stats">
                                                    <div>Sent: <?php echo $notification['sent_count']; ?></div>
                                                    <div>Read: <?php echo $notification['read_count']; ?></div>
                                                    <div style="font-weight: 500; color: var(--primary);">
                                                        <?php echo $read_percentage; ?>% read rate
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="edit-notification.php?id=<?php echo $notification['id']; ?>" class="btn btn-outline btn-sm">
                                                        <i class="fas fa-edit"></i>
                                                        Edit
                                                    </a>
                                                    <a href="notifications.php?delete=<?php echo $notification['id']; ?>" 
                                                       class="btn btn-danger btn-sm"
                                                       onclick="return confirm('Are you sure you want to delete this notification? This action cannot be undone.')">
                                                        <i class="fas fa-trash"></i>
                                                        Delete
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <!-- Hidden bulk action field -->
                        <input type="hidden" name="bulk_action" id="bulkActionField">
                    </form>

                    <!-- Pagination -->
                    <div class="pagination">
                        <div class="pagination-info">
                            Showing <?php echo count($notifications); ?> of <?php echo $total_notifications; ?> notifications
                        </div>
                        <div class="pagination-controls">
                            <button class="btn btn-outline btn-sm" disabled>
                                <i class="fas fa-chevron-left"></i>
                                Previous
                            </button>
                            <button class="btn btn-outline btn-sm">
                                Next
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Bulk selection functionality
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.notification-checkbox');
        const bulkActions = document.getElementById('bulkActions');
        const selectedCount = document.getElementById('selectedCount');
        const bulkActionSelect = document.getElementById('bulkActionSelect');
        const applyBulkAction = document.getElementById('applyBulkAction');
        const clearSelection = document.getElementById('clearSelection');
        const bulkActionField = document.getElementById('bulkActionField');

        // Select all functionality
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBulkActions();
        });

        // Individual checkbox changes
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', updateBulkActions);
        });

        // Update bulk actions UI
        function updateBulkActions() {
            const selectedCountValue = document.querySelectorAll('.notification-checkbox:checked').length;
            
            if (selectedCountValue > 0) {
                bulkActions.classList.add('show');
                selectedCount.textContent = `${selectedCountValue} notification${selectedCountValue > 1 ? 's' : ''} selected`;
                
                // Update row selection styling
                checkboxes.forEach(checkbox => {
                    const row = checkbox.closest('tr');
                    if (checkbox.checked) {
                        row.classList.add('selected');
                    } else {
                        row.classList.remove('selected');
                    }
                });
            } else {
                bulkActions.classList.remove('show');
                checkboxes.forEach(checkbox => {
                    checkbox.closest('tr').classList.remove('selected');
                });
            }
            
            // Update select all checkbox
            selectAll.checked = selectedCountValue === checkboxes.length && checkboxes.length > 0;
            selectAll.indeterminate = selectedCountValue > 0 && selectedCountValue < checkboxes.length;
        }

        // Apply bulk action
        applyBulkAction.addEventListener('click', function() {
            const action = bulkActionSelect.value;
            if (!action) {
                alert('Please select a bulk action');
                return;
            }
            
            if (action === 'delete') {
                if (!confirm(`Are you sure you want to delete the selected notifications? This action cannot be undone.`)) {
                    return;
                }
            }
            
            bulkActionField.value = action;
            document.getElementById('bulkForm').submit();
        });

        // Clear selection
        clearSelection.addEventListener('click', function() {
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            updateBulkActions();
        });

        // Export functionality
        document.getElementById('exportBtn').addEventListener('click', function() {
            alert('Export functionality would be implemented here. This could export to CSV or PDF.');
        });

        // Initialize
        updateBulkActions();
    </script>
</body>
</html>