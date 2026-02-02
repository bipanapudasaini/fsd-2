<?php
// public/admin.php
require_once '../config/db.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    $_SESSION['message'] = 'Access denied. Admin only.';
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// Get stats
$usersCount = $conn->query("SELECT COUNT(*) as count FROM users")->fetch()['count'];
$postsCount = $conn->query("SELECT COUNT(*) as count FROM posts")->fetch()['count'];

// Get recent posts
$recentPosts = $conn->query("SELECT p.*, u.username FROM posts p 
                            JOIN users u ON p.author_id = u.id 
                            ORDER BY p.created_at DESC LIMIT 5")->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <h1 style="margin: 2rem 0;">Admin Dashboard</h1>
    
    <!-- Stats Cards -->
    <div class="grid grid-3" style="margin-bottom: 2rem;">
        <div class="card" style="text-align: center;">
            <h3 id="users-count"><?php echo $usersCount; ?></h3>
            <p>Total Users</p>
            <button class="btn btn-small" onclick="refreshStats()">Refresh</button>
        </div>
        
        <div class="card" style="text-align: center;">
            <h3 id="posts-count"><?php echo $postsCount; ?></h3>
            <p>Total Posts</p>
        </div>
        
        <div class="card" style="text-align: center;">
            <h3 id="published-posts"><?php echo $conn->query("SELECT COUNT(*) as count FROM posts WHERE status = 'published'")->fetch()['count']; ?></h3>
            <p>Published Posts</p>
        </div>
    </div>
    
    <div class="grid grid-2" style="gap: 2rem;">
        <!-- Recent Posts -->
        <div class="card">
            <h3>Recent Posts</h3>
            <div id="recent-posts" style="margin-top: 1rem;">
                <?php foreach($recentPosts as $post): ?>
                    <div style="padding: 0.75rem 0; border-bottom: 1px solid #eee;">
                        <strong><?php echo htmlspecialchars($post['title']); ?></strong>
                        <div style="font-size: 0.875rem; color: #666;">
                            By <?php echo htmlspecialchars($post['username']); ?> | 
                            <?php echo date('M d', strtotime($post['created_at'])); ?>
                            <span style="float: right; color: <?php echo $post['status'] == 'published' ? '#059669' : '#dc2626'; ?>;">
                                <?php echo ucfirst($post['status']); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <a href="add.php" class="btn btn-primary" style="margin-top: 1rem;">Add New Post</a>
        </div>
        
        <!-- Quick Stats -->
        <div class="card">
            <h3>Quick Stats</h3>
            <div style="margin-top: 1rem;">
                <div style="padding: 0.75rem 0; border-bottom: 1px solid #eee;">
                    <strong>Today's Posts:</strong>
                    <span id="today-posts" style="float: right;">
                        <?php 
                            $today = date('Y-m-d');
                            echo $conn->query("SELECT COUNT(*) as count FROM posts WHERE DATE(created_at) = '$today'")->fetch()['count'];
                        ?>
                    </span>
                </div>
                <div style="padding: 0.75rem 0; border-bottom: 1px solid #eee;">
                    <strong>This Week's Posts:</strong>
                    <span id="week-posts" style="float: right;">
                        <?php 
                            $weekStart = date('Y-m-d', strtotime('this week'));
                            echo $conn->query("SELECT COUNT(*) as count FROM posts WHERE created_at >= '$weekStart'")->fetch()['count'];
                        ?>
                    </span>
                </div>
                <div style="padding: 0.75rem 0; border-bottom: 1px solid #eee;">
                    <strong>Draft Posts:</strong>
                    <span id="draft-posts" style="float: right;">
                        <?php echo $conn->query("SELECT COUNT(*) as count FROM posts WHERE status = 'draft'")->fetch()['count']; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card" style="margin-top: 2rem;">
        <h3>Quick Actions</h3>
        <div style="display: flex; gap: 1rem; margin-top: 1rem; flex-wrap: wrap;">
            <a href="add.php" class="btn btn-primary">Create New Post</a>
            <a href="index.php" class="btn">View All Posts</a>
            <button onclick="loadRecentPosts()" class="btn">Refresh Recent Posts</button>
            <button onclick="exportStats()" class="btn">Export Stats</button>
        </div>
    </div>
</div>

<script>
function refreshStats() {
    fetch('ajax_stats.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('users-count').textContent = data.usersCount;
            document.getElementById('posts-count').textContent = data.postsCount;
            document.getElementById('published-posts').textContent = data.publishedPosts;
            document.getElementById('today-posts').textContent = data.todayPosts;
            document.getElementById('week-posts').textContent = data.weekPosts;
            document.getElementById('draft-posts').textContent = data.draftPosts;
        }
    });
}

function loadRecentPosts() {
    fetch('ajax_recent_posts.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const container = document.getElementById('recent-posts');
            container.innerHTML = '';
            
            data.posts.forEach(post => {
                const postDiv = document.createElement('div');
                postDiv.style.padding = '0.75rem 0';
                postDiv.style.borderBottom = '1px solid #eee';
                
                const statusColor = post.status === 'published' ? '#059669' : '#dc2626';
                
                postDiv.innerHTML = `
                    <strong>${post.title}</strong>
                    <div style="font-size: 0.875rem; color: #666;">
                        By ${post.username} | ${post.created_at}
                        <span style="float: right; color: ${statusColor};">
                            ${post.status}
                        </span>
                    </div>
                `;
                
                container.appendChild(postDiv);
            });
        }
    });
}

function exportStats() {
    fetch('ajax_export_stats.php')
    .then(response => response.blob())
    .then(blob => {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'stats_export.json';
        document.body.appendChild(a);
        a.click();
        a.remove();
        window.URL.revokeObjectURL(url);
    });
}

// Auto-refresh stats every 30 seconds
setInterval(refreshStats, 30000);
</script>

<?php include '../includes/footer.php'; ?>