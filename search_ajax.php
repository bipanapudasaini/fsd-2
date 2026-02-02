<?php
// public/search_ajax.php
require_once '../config/db.php';

header('Content-Type: application/json');

$search = isset($_GET['q']) ? clean_input($_GET['q']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 6;
$offset = ($page - 1) * $limit;

if (!$search) {
    echo json_encode(['success' => false, 'error' => 'No search term provided']);
    exit();
}

try {
    // Get search results
    $stmt = $conn->prepare("SELECT p.*, u.username as author, c.name as category 
                           FROM posts p 
                           JOIN users u ON p.author_id = u.id 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.status = 'published' 
                           AND (p.title LIKE ? OR p.content LIKE ? OR u.username LIKE ?) 
                           ORDER BY p.created_at DESC 
                           LIMIT ? OFFSET ?");
    
    $searchParam = "%$search%";
    $stmt->bindValue(1, $searchParam, PDO::PARAM_STR);
    $stmt->bindValue(2, $searchParam, PDO::PARAM_STR);
    $stmt->bindValue(3, $searchParam, PDO::PARAM_STR);
    $stmt->bindValue(4, $limit, PDO::PARAM_INT);
    $stmt->bindValue(5, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $results = $stmt->fetchAll();
    
    // Get total count
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM posts p 
                                JOIN users u ON p.author_id = u.id 
                                WHERE p.status = 'published' 
                                AND (p.title LIKE ? OR p.content LIKE ? OR u.username LIKE ?)");
    $countStmt->execute([$searchParam, $searchParam, $searchParam]);
    $total = $countStmt->fetch()['total'];
    
    $hasMore = ($page * $limit) < $total;
    
    echo json_encode([
        'success' => true,
        'results' => $results,
        'hasMore' => $hasMore,
        'total' => $total
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>