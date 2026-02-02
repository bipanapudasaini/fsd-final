<?php

require_once '../config/db.php';


// Get search query if exists
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$author = isset($_GET['author']) ? clean_input($_GET['author']) : '';


$limit = 3;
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

$query .= " ORDER BY p.created_at DESC LIMIT $limit";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$posts = $stmt->fetchAll();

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
        
        <form method="GET" action="" class="search-form">
            <input type="text" name="search" class="search-input" 
                   placeholder="Search posts..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="search-btn">Search</button>
        </form>
    </div>
    
    <?php if($search): ?>
        <p>Search results for: <strong><?php echo htmlspecialchars($search); ?></strong></p>
    <?php endif; ?>
    
    
    <div id="posts-container" class="grid grid-2">
        <?php if(empty($posts)): ?>
            <div class="card">
                <p>No posts found.</p>
            </div>
        <?php else: ?>
            <?php foreach($posts as $post): ?>
                <article class="post-card">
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
                                <a href="delete.php?id=<?php echo $post['id']; ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    
    <?php if($totalPosts > $limit): ?>
        <div style="text-align: center; margin: 2rem 0;">
            <button id="load-more-btn" class="btn btn-primary">
                Load More Posts
            </button>
            <div id="loading" style="display: none; margin-top: 1rem;">
                Loading more posts...
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Track which page we're on and if we can load more
let currentPage = 1;
let loading = false;
let canLoadMore = <?php echo ($totalPosts > $limit) ? 'true' : 'false'; ?>;
const search = "<?php echo addslashes($search); ?>";
const author = "<?php echo addslashes($author); ?>";

// Load more posts when button is clicked
async function loadMorePosts() {
    // Don't do anything if already loading or no more posts
    if (loading || !canLoadMore) return;
    
    loading = true;
    currentPage++;
    
    // Show loading, hide button
    document.getElementById('load-more-btn').style.display = 'none';
    document.getElementById('loading').style.display = 'block';
    
    try {
        // Prepare data to send to server
        const dataToSend = new URLSearchParams({
            page: currentPage,
            limit: 3
        });
        
        // Add search and author if they exist
        if (search) dataToSend.append('search', search);
        if (author) dataToSend.append('author', author);
        
        // Ask server for more posts
        const response = await fetch(`loadmore.php?${dataToSend.toString()}`);
        const result = await response.json();
        
        console.log('Server response:', result);
        
        if (result.success && result.posts.length > 0) {
            // Add new posts to the page
            const postsContainer = document.getElementById('posts-container');
            
            result.posts.forEach(post => {
                // Create HTML for each post
                const postHTML = `
                    <article class="post-card">
                        <div class="post-content">
                            ${post.category ? `<span style="color: #2563eb; font-size: 0.875rem;">${post.category}</span>` : ''}
                            <h3 class="post-title">${post.title}</h3>
                            <div class="post-excerpt">
                                ${post.excerpt || post.content.substring(0, 150)}...
                            </div>
                            <div class="post-meta">
                                <span>By ${post.author}</span>
                                <span>${post.created_at}</span>
                            </div>
                            <a href="view.php?id=${post.id}" class="btn btn-primary">Read More</a>
                            <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                            <div style="margin-top: 1rem;">
                                <a href="edit.php?id=${post.id}" class="btn">Edit</a>
                                <a href="delete.php?id=${post.id}" class="btn btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </article>
                `;
                
                // Add the post to container
                postsContainer.insertAdjacentHTML('beforeend', postHTML);
            });
            
            // Update if we can load more
            canLoadMore = result.hasMore;
            
            // Show button again if there are more posts
            if (result.hasMore) {
                document.getElementById('load-more-btn').style.display = 'inline-block';
            }
        } else {
            // No more posts or error
            canLoadMore = false;
            document.getElementById('load-more-btn').style.display = 'none';
            
            if (result.error) {
                console.error('Error:', result.error);
            }
        }
        
    } catch (error) {
        console.error('Failed to load posts:', error);
        canLoadMore = false;
        document.getElementById('load-more-btn').style.display = 'none';
    } finally {
        // Reset loading state
        loading = false;
        document.getElementById('loading').style.display = 'none';
    }
}

// Set up the button when page loads
document.addEventListener('DOMContentLoaded', function() {
    const loadButton = document.getElementById('load-more-btn');
    if (loadButton) {
        loadButton.addEventListener('click', loadMorePosts);
        console.log('Ready to load more posts');
    }
});
</script>

<?php include '../includes/footer.php'; ?>