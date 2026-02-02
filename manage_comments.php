<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    $_SESSION['message'] = 'Access denied. Admin only.';
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// Handle comment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['approve_comment'])) {
        $comment_id = (int)$_POST['comment_id'];
        $stmt = $conn->prepare("UPDATE comments SET is_approved = 1 WHERE id = ?");
        $stmt->execute([$comment_id]);
        $_SESSION['message'] = 'Comment approved!';
        $_SESSION['message_type'] = 'success';
    }
    elseif(isset($_POST['delete_comment'])) {
        $comment_id = (int)$_POST['comment_id'];
        $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$comment_id]);
        $_SESSION['message'] = 'Comment deleted!';
        $_SESSION['message_type'] = 'success';
    }
    header('Location: manage_comments.php');
    exit();
}

// Get pending comments
$pending_comments = $conn->query("
    SELECT c.*, u.username, p.title as post_title 
    FROM comments c 
    LEFT JOIN users u ON c.user_id = u.id 
    JOIN posts p ON c.post_id = p.id 
    WHERE c.is_approved = 0 
    ORDER BY c.created_at DESC
")->fetchAll();

// Get all comments
$all_comments = $conn->query("
    SELECT c.*, u.username, p.title as post_title 
    FROM comments c 
    LEFT JOIN users u ON c.user_id = u.id 
    JOIN posts p ON c.post_id = p.id 
    ORDER BY c.created_at DESC LIMIT 50
")->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <h1>Manage Comments</h1>
    
    <!-- Pending Comments -->
    <div class="card" style="margin-bottom: 2rem;">
        <h2>Pending Comments (<?php echo count($pending_comments); ?>)</h2>
        
        <?php if(empty($pending_comments)): ?>
            <p>No pending comments to review.</p>
        <?php else: ?>
            <?php foreach($pending_comments as $comment): ?>
            <div style="padding: 1rem; border-bottom: 1px solid #eee;">
                <strong><?php echo htmlspecialchars($comment['username'] ?: 'Anonymous'); ?></strong>
                <span style="color: #666; font-size: 0.9rem;">
                    on "<a href="view.php?id=<?php echo $comment['post_id']; ?>"><?php echo htmlspecialchars($comment['post_title']); ?></a>"
                </span>
                <p style="margin: 0.5rem 0;"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                <div style="font-size: 0.8rem; color: #888;">
                    <?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?>
                </div>
                <div style="margin-top: 0.5rem;">
                    <form method="POST" style="display: inline-block; margin-right: 0.5rem;">
                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                        <button type="submit" name="approve_comment" class="btn btn-success">Approve</button>
                    </form>
                    <form method="POST" style="display: inline-block;">
                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                        <button type="submit" name="delete_comment" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- All Comments -->
    <div class="card">
        <h2>All Comments</h2>
        
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">User</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Post</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Comment</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Date</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Status</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($all_comments as $comment): ?>
                <tr>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;">
                        <?php echo htmlspecialchars($comment['username'] ?: 'Anonymous'); ?>
                    </td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;">
                        <a href="view.php?id=<?php echo $comment['post_id']; ?>">
                            <?php echo htmlspecialchars($comment['post_title']); ?>
                        </a>
                    </td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee; max-width: 300px;">
                        <?php echo substr(htmlspecialchars($comment['content']), 0, 100); ?>...
                    </td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;">
                        <?php echo date('M d', strtotime($comment['created_at'])); ?>
                    </td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;">
                        <span style="color: <?php echo $comment['is_approved'] ? '#059669' : '#dc2626'; ?>;">
                            <?php echo $comment['is_approved'] ? 'Approved' : 'Pending'; ?>
                        </span>
                    </td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;">
                        <form method="POST" style="display: inline-block;">
                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                            <?php if(!$comment['is_approved']): ?>
                                <button type="submit" name="approve_comment" class="btn btn-success">Approve</button>
                            <?php endif; ?>
                            <button type="submit" name="delete_comment" class="btn btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>