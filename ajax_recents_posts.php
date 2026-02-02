<?php
// public/ajax_recent_posts.php
require_once '../config/db.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit();
}

try {
    // Get recent posts
    $recentPosts = $conn->query("SELECT p.*, u.username FROM posts p 
                                JOIN users u ON p.author_id = u.id 
                                ORDER BY p.created_at DESC LIMIT 5")->fetchAll();
    
    // Format dates
    foreach ($recentPosts as &$post) {
        $post['created_at'] = date('M d', strtotime($post['created_at']));
    }
    
    echo json_encode([
        'success' => true,
        'posts' => $recentPosts
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>