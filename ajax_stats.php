<?php
// public/ajax_stats.php
require_once '../config/db.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit();
}

try {
    // Get all stats
    $usersCount = $conn->query("SELECT COUNT(*) as count FROM users")->fetch()['count'];
    $postsCount = $conn->query("SELECT COUNT(*) as count FROM posts")->fetch()['count'];
    $publishedPosts = $conn->query("SELECT COUNT(*) as count FROM posts WHERE status = 'published'")->fetch()['count'];
    
    $today = date('Y-m-d');
    $todayPosts = $conn->query("SELECT COUNT(*) as count FROM posts WHERE DATE(created_at) = '$today'")->fetch()['count'];
    
    $weekStart = date('Y-m-d', strtotime('this week'));
    $weekPosts = $conn->query("SELECT COUNT(*) as count FROM posts WHERE created_at >= '$weekStart'")->fetch()['count'];
    
    $draftPosts = $conn->query("SELECT COUNT(*) as count FROM posts WHERE status = 'draft'")->fetch()['count'];
    
    echo json_encode([
        'success' => true,
        'usersCount' => $usersCount,
        'postsCount' => $postsCount,
        'publishedPosts' => $publishedPosts,
        'todayPosts' => $todayPosts,
        'weekPosts' => $weekPosts,
        'draftPosts' => $draftPosts
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>