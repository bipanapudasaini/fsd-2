<?php
// public/index.php
require_once '../config/db.php';

// Get search query if exists
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$author = isset($_GET['author']) ? clean_input($_GET['author']) : '';

// Get posts with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 3;
$offset = ($page - 1) * $limit;

// Build query for posts
$query = "SELECT p.*, u.username as author, c.name as category 
          FROM posts p 
          JOIN users u ON p.author_id = u.id 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.status = 'published'";

$params = [];

if ($search) {
    $query .= " AND (p.title LIKE ? OR p.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($author) {
    $query .= " AND u.username = ?";
    $params[] = $author;
}

$query .= " ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM posts p 
               JOIN users u ON p.author_id = u.id 
               WHERE p.status = 'published'";

if ($search) {
    $countQuery .= " AND (p.title LIKE ? OR p.content LIKE ?)";
}

if ($author) {
    $countQuery .= " AND u.username = ?";
}

$stmt = $conn->prepare($countQuery);
$stmt->execute($params);
$totalPosts = $stmt->fetch()['total'];
$totalPages = ceil($totalPosts / $limit);
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin: 2rem 0;">
        <h1>Latest Posts</h1>
        
        <div id="search-container">
            <form id="search-form" method="GET" action="" class="search-form">
                <input type="text" name="search" class="search-input" 
                       placeholder="Search posts..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="search-btn">Search</button>
            </form>
        </div>
    </div>
    
    <?php if($search): ?>
        <p id="search-results">Search results for: <strong><?php echo htmlspecialchars($search); ?></strong></p>
    <?php endif; ?>
    
    <div id="posts-container" class="grid grid-2">
        <?php if(empty($posts)): ?>
            <div class="card">
                <p>No posts found.</p>
            </div>
        <?php else: ?>
            <?php foreach($posts as $post): ?>
                <article class="post-card" id="post-<?php echo $post['id']; ?>">
                    <div class="post-content">
                        <?php if($post['category']): ?>
                            <span style="color: #2563eb; font-size: 0.875rem;"><?php echo htmlspecialchars($post['category']); ?></span>
                        <?php endif; ?>
                        
                        <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                        
                        <div class="post-excerpt">
                            <?php 
                                $excerpt = $post['excerpt'] ?: substr($post['content'], 0, 150);
                                echo htmlspecialchars($excerpt) . '...';
                            ?>
                        </div>
                        
                        <div class="post-meta">
                            <span>By <?php echo htmlspecialchars($post['author']); ?></span>
                            <span><?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                        </div>
                        
                        <a href="view.php?id=<?php echo $post['id']; ?>" class="btn btn-primary">Read More</a>
                        
                        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                            <div style="margin-top: 1rem;">
                                <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn">Edit</a>
                                <button onclick="deletePost(<?php echo $post['id']; ?>)" 
                                        class="btn btn-danger">Delete</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <div id="load-more-container" style="text-align: center; margin: 2rem 0;">
        <?php if($totalPosts > count($posts)): ?>
            <button id="load-more-btn" class="btn btn-primary" data-page="1">
                Load More Posts
            </button>
        <?php endif; ?>
    </div>
</div>

<script>
let currentPage = <?php echo $page; ?>;
let isLoading = false;

// Search form Ajax
document.getElementById('search-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const searchInput = this.querySelector('input[name="search"]');
    const searchTerm = searchInput.value.trim();
    
    if (searchTerm) {
        loadSearchResults(searchTerm);
    } else {
        window.location.href = 'index.php';
    }
});

// Load more functionality
document.getElementById('load-more-btn')?.addEventListener('click', function() {
    if (isLoading) return;
    
    isLoading = true;
    currentPage++;
    this.textContent = 'Loading...';
    this.disabled = true;
    
    fetch(`loadmore.php?page=${currentPage}&search=<?php echo urlencode($search); ?>`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const container = document.getElementById('posts-container');
            
            data.posts.forEach(post => {
                const postCard = createPostCard(post);
                container.appendChild(postCard);
            });
            
            // Update button or hide it
            if (!data.hasMore) {
                document.getElementById('load-more-container').innerHTML = '<p>No more posts to load</p>';
            } else {
                this.textContent = 'Load More Posts';
                this.disabled = false;
            }
        }
    })
    .catch(error => {
        console.error('Error loading more posts:', error);
        this.textContent = 'Error loading posts';
    })
    .finally(() => {
        isLoading = false;
    });
});

// Delete post function
function deletePost(postId) {
    if (!confirm('Are you sure you want to delete this post?')) {
        return;
    }
    
    fetch(`delete.php?id=${postId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove post from DOM
            const postElement = document.getElementById(`post-${postId}`);
            if (postElement) {
                postElement.style.transition = 'opacity 0.3s';
                postElement.style.opacity = '0';
                setTimeout(() => postElement.remove(), 300);
            }
            
            // Show success message
            showMessage(data.message, 'success');
        } else {
            showMessage(data.error, 'error');
        }
    })
    .catch(error => {
        showMessage('Error deleting post', 'error');
    });
}

// Helper functions
function createPostCard(post) {
    const article = document.createElement('article');
    article.className = 'post-card';
    article.id = `post-${post.id}`;
    
    const excerpt = post.excerpt || post.content.substring(0, 150);
    const date = new Date(post.created_at).toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric', 
        year: 'numeric' 
    });
    
    let adminControls = '';
    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
        adminControls = `
            <div style="margin-top: 1rem;">
                <a href="edit.php?id=${post.id}" class="btn">Edit</a>
                <button onclick="deletePost(${post.id})" class="btn btn-danger">Delete</button>
            </div>
        `;
    <?php endif; ?>
    
    article.innerHTML = `
        <div class="post-content">
            ${post.category ? `<span style="color: #2563eb; font-size: 0.875rem;">${post.category}</span>` : ''}
            <h3 class="post-title">${post.title}</h3>
            <div class="post-excerpt">${excerpt}...</div>
            <div class="post-meta">
                <span>By ${post.author}</span>
                <span>${date}</span>
            </div>
            <a href="view.php?id=${post.id}" class="btn btn-primary">Read More</a>
            ${adminControls}
        </div>
    `;
    
    return article;
}

function loadSearchResults(searchTerm) {
    const container = document.getElementById('posts-container');
    const loadMoreContainer = document.getElementById('load-more-container');
    
    container.innerHTML = '<div class="card"><p>Searching...</p></div>';
    
    fetch(`search_ajax.php?q=${encodeURIComponent(searchTerm)}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.results.length === 0) {
                container.innerHTML = '<div class="card"><p>No posts found.</p></div>';
                loadMoreContainer.innerHTML = '';
            } else {
                container.innerHTML = '';
                data.results.forEach(post => {
                    const postCard = createPostCard(post);
                    container.appendChild(postCard);
                });
                
                if (data.hasMore) {
                    loadMoreContainer.innerHTML = `
                        <button id="load-more-search" class="btn btn-primary" 
                                onclick="loadMoreSearch('${searchTerm}', 2)">
                            Load More Results
                        </button>
                    `;
                } else {
                    loadMoreContainer.innerHTML = '';
                }
            }
            
            // Update search results text
            const resultsText = document.getElementById('search-results') || 
                               document.createElement('p');
            resultsText.id = 'search-results';
            resultsText.innerHTML = `Search results for: <strong>${searchTerm}</strong>`;
            
            if (!document.getElementById('search-results')) {
                document.querySelector('.container').insertBefore(resultsText, container);
            }
        }
    })
    .catch(error => {
        container.innerHTML = '<div class="card"><p>Error searching posts.</p></div>';
    });
}

function loadMoreSearch(searchTerm, page) {
    fetch(`search_ajax.php?q=${encodeURIComponent(searchTerm)}&page=${page}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const container = document.getElementById('posts-container');
            data.results.forEach(post => {
                const postCard = createPostCard(post);
                container.appendChild(postCard);
            });
            
            const loadMoreBtn = document.getElementById('load-more-search');
            if (data.hasMore) {
                loadMoreBtn.setAttribute('onclick', `loadMoreSearch('${searchTerm}', ${page + 1})`);
            } else {
                document.getElementById('load-more-container').innerHTML = '';
            }
        }
    });
}

function showMessage(message, type) {
    // Create message element
    const messageDiv = document.createElement('div');
    messageDiv.className = `alert alert-${type}`;
    messageDiv.textContent = message;
    messageDiv.style.position = 'fixed';
    messageDiv.style.top = '20px';
    messageDiv.style.right = '20px';
    messageDiv.style.zIndex = '1000';
    
    document.body.appendChild(messageDiv);
    
    // Remove after 3 seconds
    setTimeout(() => {
        messageDiv.remove();
    }, 3000);
}
</script>

<?php include '../includes/footer.php'; ?>