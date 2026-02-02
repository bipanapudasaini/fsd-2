<?php
// public/delete.php
require_once '../config/db.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'error' => 'Access denied. Admin only.']);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'No post ID provided']);
    exit();
}

$post_id = (int)$_GET['id'];

try {
    $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    
    echo json_encode(['success' => true, 'message' => 'Post deleted successfully!']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Error deleting post: ' . $e->getMessage()]);
}
?>