<?php
// public/view.php
require_once '../config/db.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$post_id = (int)$_GET['id'];

// Get post details
$stmt = $conn->prepare("SELECT p.*, u.username as author, c.name as category 
                       FROM posts p 
                       JOIN users u ON p.author_id = u.id 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ? AND p.status = 'published'");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: index.php');
    exit();
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <article class="card" id="post-<?php echo $post['id']; ?>">
        <?php if($post['category']): ?>
            <span style="color: #2563eb; font-size: 0.875rem;"><?php echo htmlspecialchars($post['category']); ?></span>
        <?php endif; ?>
        
        <h1 style="margin: 1rem 0;"><?php echo htmlspecialchars($post['title']); ?></h1>
        
        <div class="post-meta" style="margin-bottom: 2rem;">
            <span>By <?php echo htmlspecialchars($post['author']); ?></span>
            <span><?php echo date('F d, Y', strtotime($post['created_at'])); ?></span>
        </div>
        
        <div style="line-height: 1.8; font-size: 1.1rem;">
            <?php echo nl2br(htmlspecialchars($post['content'])); ?>
        </div>
        
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
            <div style="margin-top: 2rem;">
                <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn">Edit Post</a>
                <button onclick="deletePost(<?php echo $post['id']; ?>)" 
                        class="btn btn-danger">Delete Post</button>
            </div>
        <?php endif; ?>
    </article>
</div>

<script>
function deletePost(postId) {
    if (!confirm('Are you sure you want to delete this post?')) {
        return;
    }
    
    fetch(`delete.php?id=${postId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.href = 'index.php';
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(error => {
        alert('Error deleting post');
    });
}
</script>

<?php include '../includes/footer.php'; ?>