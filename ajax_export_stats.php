<?php
// public/ajax_export_stats.php
require_once '../config/db.php';

header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="stats_export.json"');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit();
}

try {
    // Get comprehensive stats
    $stats = [];
    
    // User stats
    $stats['users'] = [
        'total' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch()['count'],
        'admins' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch()['count'],
        'regular' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch()['count']
    ];
    
    // Post stats
    $stats['posts'] = [
        'total' => $conn->query("SELECT COUNT(*) as count FROM posts")->fetch()['count'],
        'published' => $conn->query("SELECT COUNT(*) as count FROM posts WHERE status = 'published'")->fetch()['count'],
        'draft' => $conn->query("SELECT COUNT(*) as count FROM posts WHERE status = 'draft'")->fetch()['count']
    ];
    
    // Category stats
    $categoryStats = $conn->query("SELECT c.name, COUNT(p.id) as post_count 
                                  FROM categories c 
                                  LEFT JOIN posts p ON c.id = p.category_id 
                                  GROUP BY c.id, c.name")->fetchAll();
    
    $stats['categories'] = $categoryStats;
    
    // Recent activity
    $stats['recent_posts'] = $conn->query("SELECT title, created_at, status 
                                          FROM posts 
                                          ORDER BY created_at DESC LIMIT 10")->fetchAll();
    
    $stats['export_date'] = date('Y-m-d H:i:s');
    $stats['exported_by'] = $_SESSION['username'];
    
    echo json_encode($stats, JSON_PRETTY_PRINT);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>