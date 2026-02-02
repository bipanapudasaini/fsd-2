<?php
// public/edit.php
require_once '../config/db.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    $_SESSION['message'] = 'Access denied. Admin only.';
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$post_id = (int)$_GET['id'];

// Get post details
$stmt = $conn->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: index.php');
    exit();
}

// Get categories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = clean_input($_POST['title']);
    $content = clean_input($_POST['content']);
    $excerpt = clean_input($_POST['excerpt']);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $status = clean_input($_POST['status']);
    
    if (empty($title) || empty($content)) {
        echo json_encode(['success' => false, 'error' => 'Title and content are required']);
        exit();
    } else {
        try {
            $stmt = $conn->prepare("UPDATE posts SET title = ?, content = ?, excerpt = ?, 
                                   category_id = ?, status = ?, updated_at = NOW() 
                                   WHERE id = ?");
            $stmt->execute([$title, $content, $excerpt, $category_id, $status, $post_id]);
            
            echo json_encode(['success' => true, 'message' => 'Post updated successfully!', 'post_id' => $post_id]);
            exit();
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="card" style="max-width: 800px; margin: 2rem auto;">
        <h2 style="margin-bottom: 1.5rem;">Edit Post</h2>
        
        <div id="form-message" style="display: none;"></div>
        
        <form id="edit-post-form" method="POST" action="">
            <div class="form-group">
                <label for="title">Title *</label>
                <input type="text" id="title" name="title" class="form-control" 
                       value="<?php echo htmlspecialchars($post['title']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="excerpt">Excerpt (Optional)</label>
                <textarea id="excerpt" name="excerpt" class="form-control" rows="3"><?php echo htmlspecialchars($post['excerpt']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="content">Content *</label>
                <textarea id="content" name="content" class="form-control" rows="10" required><?php echo htmlspecialchars($post['content']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-control">
                    <option value="">Select Category</option>
                    <?php foreach($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                                <?php echo $category['id'] == $post['category_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="published" <?php echo $post['status'] == 'published' ? 'selected' : ''; ?>>Published</option>
                    <option value="draft" <?php echo $post['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary">Update Post</button>
                <a href="view.php?id=<?php echo $post_id; ?>" class="btn">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('edit-post-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    
    submitBtn.textContent = 'Updating...';
    submitBtn.disabled = true;
    
    fetch('edit.php?id=<?php echo $post_id; ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const messageDiv = document.getElementById('form-message');
        messageDiv.style.display = 'block';
        
        if (data.success) {
            messageDiv.className = 'alert alert-success';
            messageDiv.textContent = data.message;
            
            // Redirect after 2 seconds
            setTimeout(() => {
                window.location.href = 'view.php?id=' + data.post_id;
            }, 2000);
        } else {
            messageDiv.className = 'alert alert-error';
            messageDiv.textContent = data.error;
        }
    })
    .catch(error => {
        document.getElementById('form-message').className = 'alert alert-error';
        document.getElementById('form-message').textContent = 'An error occurred. Please try again.';
        document.getElementById('form-message').style.display = 'block';
    })
    .finally(() => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
});
</script>

<?php include '../includes/footer.php'; ?>