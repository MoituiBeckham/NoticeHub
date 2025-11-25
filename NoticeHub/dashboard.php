<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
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

    // Get user notifications with engagement data
    $stmt = $pdo->prepare("
        SELECT n.*, 
               u.name as author_name,
               (SELECT COUNT(*) FROM reactions r WHERE r.notification_id = n.id AND r.type = 'like') as likes,
               (SELECT COUNT(*) FROM reactions r WHERE r.notification_id = n.id AND r.type = 'dislike') as dislikes,
               (SELECT COUNT(*) FROM comments c WHERE c.notification_id = n.id) as comments_count,
               (SELECT type FROM reactions r WHERE r.notification_id = n.id AND r.user_id = ?) as user_reaction,
               un.is_read
        FROM notifications n
        LEFT JOIN users u ON n.author_id = u.id
        LEFT JOIN user_notifications un ON n.id = un.notification_id AND un.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $notifications = $stmt->fetchAll();

    // Get unread count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as unread_count 
        FROM user_notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $unread_count = $stmt->fetch()['unread_count'];

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - NoticeHub</title>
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
        
        .stats-card {
            background: var(--light);
            padding: 16px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }
        
        .stats-label {
            font-size: 0.875rem;
            color: var(--gray);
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
        
        .welcome-message {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border);
        }
        
        .welcome-message h2 {
            font-size: 1.25rem;
            margin-bottom: 8px;
            color: var(--dark);
        }
        
        .welcome-message p {
            color: var(--gray);
            margin-bottom: 0;
        }
        
        /* Notifications Grid */
        .notifications-grid {
            display: grid;
            gap: 20px;
        }
        
        .notification-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }
        
        .notification-card:hover {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .notification-header {
            display: flex;
            justify-content: between;
            align-items: start;
            margin-bottom: 12px;
        }
        
        .notification-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 4px;
        }
        
        .notification-meta {
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .notification-category {
            background: var(--light);
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .notification-content {
            color: var(--secondary);
            line-height: 1.6;
            margin-bottom: 16px;
        }
        
        .notification-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            border-top: 1px solid var(--light-gray);
            padding-top: 16px;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            gap: 6px;
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 6px;
            transition: all 0.2s ease;
            font-size: 0.875rem;
        }
        
        .action-btn:hover {
            background: var(--light);
            color: var(--dark);
        }
        
        .action-btn.liked {
            color: var(--success);
        }
        
        .action-btn.disliked {
            color: var(--danger);
        }
        
        .comments-section {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--light-gray);
        }
        
        .comment-form {
            display: flex;
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .comment-input {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.875rem;
        }
        
        .comment-input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .comment-btn {
            padding: 8px 16px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
        }
        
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
                    <a href="logout.php" class="btn btn-outline">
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
                    <h3>Navigation</h3>
                    <ul class="sidebar-nav">
                        <li><a href="dashboard.php" class="active">
                            <i class="fas fa-home"></i>
                            Dashboard
                        </a></li>
                        <li><a href="#">
                            <i class="fas fa-bell"></i>
                            Notifications
                            <?php if ($unread_count > 0): ?>
                                <span style="background: var(--primary); color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.75rem;">
                                    <?php echo $unread_count; ?>
                                </span>
                            <?php endif; ?>
                        </a></li>
                        <li><a href="#">
                            <i class="fas fa-bookmark"></i>
                            Saved Items
                        </a></li>
                        <li><a href="#">
                            <i class="fas fa-cog"></i>
                            Settings
                        </a></li>
                    </ul>
                </div>
                
                <div class="sidebar-section">
                    <h3>Quick Stats</h3>
                    <div class="stats-card">
                        <div class="stats-number"><?php echo count($notifications); ?></div>
                        <div class="stats-label">Total Notifications</div>
                    </div>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="main-content">
                <div class="content-header">
                    <h1>Dashboard</h1>
                </div>

                <!-- Welcome Message -->
                <div class="welcome-message">
                    <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h2>
                    <p>Here are the latest notifications and announcements from your organization.</p>
                </div>

                <!-- Notifications -->
                <div class="notifications-grid">
                    <?php if (empty($notifications)): ?>
                        <div class="empty-state">
                            <i class="fas fa-bell-slash"></i>
                            <h3>No notifications yet</h3>
                            <p>When new notifications are posted, they'll appear here.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-card">
                                <div class="notification-header">
                                    <div style="flex: 1;">
                                        <h3 class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></h3>
                                        <div class="notification-meta">
                                            <span>By <?php echo htmlspecialchars($notification['author_name'] ?? 'System'); ?></span>
                                            <span><?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?></span>
                                            <span class="notification-category"><?php echo htmlspecialchars($notification['category']); ?></span>
                                        </div>
                                    </div>
                                    <?php if (!$notification['is_read']): ?>
                                        <span style="background: var(--primary); width: 8px; height: 8px; border-radius: 50%;"></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="notification-content">
                                    <?php echo nl2br(htmlspecialchars($notification['content'])); ?>
                                </div>
                                
                                <div class="notification-actions">
                                    <button class="action-btn <?php echo $notification['user_reaction'] === 'like' ? 'liked' : ''; ?>" 
                                            onclick="react(<?php echo $notification['id']; ?>, 'like')">
                                        <i class="fas fa-thumbs-up"></i>
                                        <span><?php echo $notification['likes']; ?></span>
                                    </button>
                                    
                                    <button class="action-btn <?php echo $notification['user_reaction'] === 'dislike' ? 'disliked' : ''; ?>" 
                                            onclick="react(<?php echo $notification['id']; ?>, 'dislike')">
                                        <i class="fas fa-thumbs-down"></i>
                                        <span><?php echo $notification['dislikes']; ?></span>
                                    </button>
                                    
                                    <button class="action-btn" onclick="toggleComments(<?php echo $notification['id']; ?>)">
                                        <i class="fas fa-comment"></i>
                                        <span><?php echo $notification['comments_count']; ?></span>
                                    </button>
                                    
                                    <button class="action-btn">
                                        <i class="fas fa-bookmark"></i>
                                        <span>Save</span>
                                    </button>
                                </div>
                                
                                <!-- Comments Section (Hidden by default) -->
                                <div class="comments-section" id="comments-<?php echo $notification['id']; ?>" style="display: none;">
                                    <div class="comment-form">
                                        <input type="text" class="comment-input" placeholder="Add a comment..." id="comment-input-<?php echo $notification['id']; ?>">
                                        <button class="comment-btn" onclick="addComment(<?php echo $notification['id']; ?>)">Post</button>
                                    </div>
                                    <!-- Comments would be loaded here via AJAX -->
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Toggle comments section
        function toggleComments(notificationId) {
            const commentsSection = document.getElementById('comments-' + notificationId);
            commentsSection.style.display = commentsSection.style.display === 'none' ? 'block' : 'none';
        }
        
        // Handle reactions (like/dislike)
        function react(notificationId, type) {
            // In a real application, this would be an AJAX call to the server
            console.log('Reacting to notification ' + notificationId + ' with ' + type);
            
            // Update UI immediately for better UX
            const btn = event.target.closest('.action-btn');
            const countSpan = btn.querySelector('span');
            const currentCount = parseInt(countSpan.textContent);
            
            // Toggle reaction state
            if (btn.classList.contains(type + 'd')) {
                // Remove reaction
                btn.classList.remove(type + 'd');
                countSpan.textContent = currentCount - 1;
            } else {
                // Add reaction
                // Remove any existing reaction first
                const container = btn.parentElement;
                const otherBtn = type === 'like' ? 
                    container.querySelector('.action-btn.disliked') : 
                    container.querySelector('.action-btn.liked');
                
                if (otherBtn) {
                    const otherCountSpan = otherBtn.querySelector('span');
                    const otherCount = parseInt(otherCountSpan.textContent);
                    otherBtn.classList.remove(type === 'like' ? 'disliked' : 'liked');
                    otherCountSpan.textContent = otherCount - 1;
                }
                
                btn.classList.add(type + 'd');
                countSpan.textContent = currentCount + 1;
            }
        }
        
        // Add comment
        function addComment(notificationId) {
            const input = document.getElementById('comment-input-' + notificationId);
            const comment = input.value.trim();
            
            if (comment) {
                // In a real application, this would be an AJAX call to the server
                console.log('Adding comment to notification ' + notificationId + ': ' + comment);
                
                // Clear input
                input.value = '';
                
                // Show success message
                alert('Comment added successfully!');
            }
        }
        
        // Mark notification as read when clicked
        document.addEventListener('DOMContentLoaded', function() {
            const notificationCards = document.querySelectorAll('.notification-card');
            notificationCards.forEach(card => {
                card.addEventListener('click', function(e) {
                    if (!e.target.closest('.action-btn') && !e.target.closest('.comment-form')) {
                        // In a real application, this would be an AJAX call to mark as read
                        const unreadIndicator = this.querySelector('[style*="background: var(--primary)"]');
                        if (unreadIndicator) {
                            unreadIndicator.style.display = 'none';
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>