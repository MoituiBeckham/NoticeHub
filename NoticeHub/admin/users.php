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
        if (isset($_POST['bulk_action']) && isset($_POST['selected_users'])) {
            $selected_ids = $_POST['selected_users'];
            $action = $_POST['bulk_action'];
            
            if (!empty($selected_ids)) {
                $placeholders = str_repeat('?,', count($selected_ids) - 1) . '?';
                
                switch ($action) {
                    case 'delete':
                        // Prevent self-deletion
                        if (in_array($_SESSION['user_id'], $selected_ids)) {
                            $error = "You cannot delete your own account";
                        } else {
                            $pdo->beginTransaction();
                            
                            // Delete user data from related tables
                            $stmt = $pdo->prepare("DELETE FROM reactions WHERE user_id IN ($placeholders)");
                            $stmt->execute($selected_ids);
                            
                            $stmt = $pdo->prepare("DELETE FROM comments WHERE user_id IN ($placeholders)");
                            $stmt->execute($selected_ids);
                            
                            $stmt = $pdo->prepare("DELETE FROM user_notifications WHERE user_id IN ($placeholders)");
                            $stmt->execute($selected_ids);
                            
                            // Delete users
                            $stmt = $pdo->prepare("DELETE FROM users WHERE id IN ($placeholders) AND id != ?");
                            $selected_ids[] = $_SESSION['user_id']; // Add current user ID to prevent self-deletion
                            $stmt->execute($selected_ids);
                            
                            $pdo->commit();
                            $success = "Successfully deleted " . (count($selected_ids) - 1) . " user(s)";
                        }
                        break;
                        
                    case 'make_admin':
                        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id IN ($placeholders) AND id != ?");
                        $selected_ids[] = $_SESSION['user_id']; // Prevent modifying own role
                        $stmt->execute($selected_ids);
                        $success = "Updated " . (count($selected_ids) - 1) . " user(s) to admin role";
                        break;
                        
                    case 'make_user':
                        $stmt = $pdo->prepare("UPDATE users SET role = 'user' WHERE id IN ($placeholders) AND id != ?");
                        $selected_ids[] = $_SESSION['user_id']; // Prevent modifying own role
                        $stmt->execute($selected_ids);
                        $success = "Updated " . (count($selected_ids) - 1) . " user(s) to user role";
                        break;
                }
            }
        }
    }

    // Handle single delete action
    if (isset($_GET['delete'])) {
        $user_id = $_GET['delete'];
        
        if ($user_id == $_SESSION['user_id']) {
            $error = "You cannot delete your own account";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Delete user data from related tables
                $stmt = $pdo->prepare("DELETE FROM reactions WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                $stmt = $pdo->prepare("DELETE FROM comments WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                $stmt = $pdo->prepare("DELETE FROM user_notifications WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                // Delete the user
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                
                $pdo->commit();
                $success = "User deleted successfully";
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Error deleting user: " . $e->getMessage();
            }
        }
    }

    // Handle role change
    if (isset($_GET['change_role'])) {
        $user_id = $_GET['change_role'];
        $new_role = $_GET['role'];
        
        if ($user_id == $_SESSION['user_id']) {
            $error = "You cannot change your own role";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$new_role, $user_id]);
            $success = "User role updated successfully";
        }
    }

    // Get filter parameters
    $role_filter = $_GET['role'] ?? '';
    $search_query = $_GET['search'] ?? '';
    
    // Build query with filters
    $query = "
        SELECT u.*,
               (SELECT COUNT(*) FROM reactions r WHERE r.user_id = u.id) as reaction_count,
               (SELECT COUNT(*) FROM comments c WHERE c.user_id = u.id) as comment_count,
               (SELECT COUNT(*) FROM user_notifications un WHERE un.user_id = u.id AND un.is_read = 1) as read_count,
               (SELECT COUNT(*) FROM user_notifications un WHERE un.user_id = u.id) as notification_count
        FROM users u 
        WHERE 1=1
    ";
    
    $params = [];
    
    if (!empty($role_filter)) {
        $query .= " AND u.role = ?";
        $params[] = $role_filter;
    }
    
    if (!empty($search_query)) {
        $query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
        $params[] = "%$search_query%";
        $params[] = "%$search_query%";
    }
    
    $query .= " ORDER BY u.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    // Get user statistics for sidebar
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $total_users = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as admins FROM users WHERE role = 'admin'");
    $admin_count = $stmt->fetch()['admins'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as regular FROM users WHERE role = 'user'");
    $user_count = $stmt->fetch()['regular'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as today FROM users WHERE DATE(created_at) = CURDATE()");
    $today_users = $stmt->fetch()['today'];

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - NoticeHub Admin</title>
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
        
        .btn-warning {
            background: var(--warning);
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
        
        /* User Avatar */
        .user-avatar-table {
            width: 40px;
            height: 40px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .user-info-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-details-table {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 500;
            margin-bottom: 2px;
        }
        
        .user-email {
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
        
        .badge-admin { background: #fef2f2; color: var(--danger); border: 1px solid #fecaca; }
        .badge-user { background: #dbeafe; color: var(--primary); border: 1px solid #bfdbfe; }
        
        /* Engagement Stats */
        .engagement-stats {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        .engagement-stat {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 6px;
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
            
            .bulk-actions {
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
                        <li><a href="users.php" class="active">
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
                    <h3>User Statistics</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $total_users; ?></div>
                            <div class="stat-label">Total Users</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $admin_count; ?></div>
                            <div class="stat-label">Administrators</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $user_count; ?></div>
                            <div class="stat-label">Regular Users</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $today_users; ?></div>
                            <div class="stat-label">Joined Today</div>
                        </div>
                    </div>
                </div>
                
                <div class="sidebar-section">
                    <h3>Quick Actions</h3>
                    <a href="create-user.php" class="btn btn-primary" style="width: 100%; margin-bottom: 8px;">
                        <i class="fas fa-user-plus"></i>
                        Add New User
                    </a>
                    <a href="export-users.php" class="btn btn-outline" style="width: 100%;">
                        <i class="fas fa-download"></i>
                        Export Users
                    </a>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="main-content">
                <div class="table-container">
                    <div class="table-header">
                        <h1>Manage Users</h1>
                        <div class="header-actions">
                            <a href="create-user.php" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i>
                                Add User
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
                        <span id="selectedCount">0 users selected</span>
                        <select id="bulkActionSelect" class="filter-select">
                            <option value="">Bulk Actions</option>
                            <option value="make_admin">Make Administrator</option>
                            <option value="make_user">Make Regular User</option>
                            <option value="delete">Delete Selected</option>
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
                            <input type="text" name="search" class="filter-input" placeholder="Search users..." value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <div class="filter-group">
                            <label class="filter-label">Role</label>
                            <select name="role" class="filter-select">
                                <option value="">All Roles</option>
                                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                <option value="user" <?php echo $role_filter === 'user' ? 'selected' : ''; ?>>Regular User</option>
                            </select>
                        </div>
                        <div class="filter-group" style="align-self: end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i>
                                Apply Filters
                            </button>
                            <a href="users.php" class="btn btn-outline">Clear</a>
                        </div>
                    </form>

                    <!-- Users Table -->
                    <form method="POST" id="bulkForm">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th width="30">
                                        <input type="checkbox" id="selectAll">
                                    </th>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Engagement</th>
                                    <th>Joined</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <i class="fas fa-user-slash"></i>
                                                <h3>No users found</h3>
                                                <p><?php echo !empty($search_query) || !empty($role_filter) ? 'Try adjusting your filters' : 'No users have registered yet'; ?></p>
                                                <a href="create-user.php" class="btn btn-primary" style="margin-top: 16px;">
                                                    <i class="fas fa-user-plus"></i>
                                                    Add First User
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): 
                                        $total_engagement = $user['reaction_count'] + $user['comment_count'];
                                        $read_rate = $user['notification_count'] > 0 ? round(($user['read_count'] / $user['notification_count']) * 100) : 0;
                                        $is_current_user = $user['id'] == $_SESSION['user_id'];
                                    ?>
                                        <tr>
                                            <td>
                                                <?php if (!$is_current_user): ?>
                                                    <input type="checkbox" name="selected_users[]" value="<?php echo $user['id']; ?>" class="user-checkbox">
                                                <?php else: ?>
                                                    <i class="fas fa-user" style="color: var(--gray);"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="user-info-cell">
                                                    <div class="user-avatar-table">
                                                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                                    </div>
                                                    <div class="user-details-table">
                                                        <div class="user-name">
                                                            <?php echo htmlspecialchars($user['name']); ?>
                                                            <?php if ($is_current_user): ?>
                                                                <span style="color: var(--primary); font-size: 0.75rem;">(You)</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?php echo $user['role']; ?>">
                                                    <?php echo htmlspecialchars($user['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="engagement-stats">
                                                    <div class="engagement-stat">
                                                        <i class="fas fa-thumbs-up" style="color: var(--success);"></i>
                                                        <?php echo $user['reaction_count']; ?> reactions
                                                    </div>
                                                    <div class="engagement-stat">
                                                        <i class="fas fa-comment" style="color: var(--primary);"></i>
                                                        <?php echo $user['comment_count']; ?> comments
                                                    </div>
                                                    <div class="engagement-stat">
                                                        <i class="fas fa-eye" style="color: var(--info);"></i>
                                                        <?php echo $read_rate; ?>% read rate
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="font-size: 0.75rem;">
                                                    <div><?php echo date('M j, Y', strtotime($user['created_at'])); ?></div>
                                                    <div style="color: var(--gray);"><?php echo date('g:i A', strtotime($user['created_at'])); ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <span style="color: var(--success); font-size: 0.75rem; font-weight: 500;">
                                                    <i class="fas fa-circle" style="font-size: 0.5rem;"></i>
                                                    Active
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <?php if (!$is_current_user): ?>
                                                        <?php if ($user['role'] === 'user'): ?>
                                                            <a href="users.php?change_role=<?php echo $user['id']; ?>&role=admin" 
                                                               class="btn btn-warning btn-sm"
                                                               onclick="return confirm('Make this user an administrator?')">
                                                                <i class="fas fa-shield-alt"></i>
                                                                Make Admin
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="users.php?change_role=<?php echo $user['id']; ?>&role=user" 
                                                               class="btn btn-outline btn-sm"
                                                               onclick="return confirm('Remove administrator privileges?')">
                                                                <i class="fas fa-user"></i>
                                                                Make User
                                                            </a>
                                                        <?php endif; ?>
                                                        
                                                        <a href="edit-user.php?id=<?php echo $user['id']; ?>" class="btn btn-outline btn-sm">
                                                            <i class="fas fa-edit"></i>
                                                            Edit
                                                        </a>
                                                        
                                                        <a href="users.php?delete=<?php echo $user['id']; ?>" 
                                                           class="btn btn-danger btn-sm"
                                                           onclick="return confirm('Are you sure you want to delete this user? This will permanently delete all their data.')">
                                                            <i class="fas fa-trash"></i>
                                                            Delete
                                                        </a>
                                                    <?php else: ?>
                                                        <span style="color: var(--gray); font-size: 0.75rem;">Current User</span>
                                                    <?php endif; ?>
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
                </div>
            </main>
        </div>
    </div>

    <script>
        // Bulk selection functionality
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.user-checkbox');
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
            const selectedCountValue = document.querySelectorAll('.user-checkbox:checked').length;
            
            if (selectedCountValue > 0) {
                bulkActions.classList.add('show');
                selectedCount.textContent = `${selectedCountValue} user${selectedCountValue > 1 ? 's' : ''} selected`;
                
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
            
            let confirmMessage = '';
            switch (action) {
                case 'delete':
                    confirmMessage = 'Are you sure you want to delete the selected users? This action cannot be undone.';
                    break;
                case 'make_admin':
                    confirmMessage = 'Make the selected users administrators?';
                    break;
                case 'make_user':
                    confirmMessage = 'Remove administrator privileges from selected users?';
                    break;
            }
            
            if (!confirm(confirmMessage)) {
                return;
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
            alert('Export functionality would download a CSV file with all user data.');
        });

        // Initialize
        updateBulkActions();
    </script>
</body>
</html>