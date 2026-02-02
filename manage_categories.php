<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    $_SESSION['message'] = 'Access denied. Admin only.';
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// Handle category 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['add_category'])) {
        $name = clean_input($_POST['name']);
        $slug = strtolower(str_replace(' ', '-', $name));
        
        if(!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
            $_SESSION['message'] = 'Category added!';
            $_SESSION['message_type'] = 'success';
        }
    }
    elseif(isset($_POST['delete_category'])) {
        $id = (int)$_POST['category_id'];
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['message'] = 'Category deleted!';
        $_SESSION['message_type'] = 'success';
    }
    header('Location: manage_categories.php');
    exit();
}

// Get all categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="card">
        <h2>Manage Categories</h2>
        
        
        <form method="POST" class="form-inline" style="margin: 1rem 0;">
            <div class="form-group" style="display: flex; gap: 0.5rem;">
                <input type="text" name="name" class="form-control" placeholder="New category name" required>
                <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
            </div>
        </form>
        
        
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">ID</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Name</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Slug</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($categories as $category): ?>
                <tr>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;"><?php echo $category['id']; ?></td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($category['name']); ?></td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($category['slug']); ?></td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                            <button type="submit" name="delete_category" class="btn btn-danger" 
                                    onclick="return confirm('Delete this category? All posts will become uncategorized.')">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>