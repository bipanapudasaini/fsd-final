<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    $_SESSION['message'] = 'Access denied. Admin only.';
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// Handle user operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['update_role'])) {
        $user_id = (int)$_POST['user_id'];
        $role = clean_input($_POST['role']);
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$role, $user_id]);
        $_SESSION['message'] = 'User role updated!';
        $_SESSION['message_type'] = 'success';
    }
    elseif(isset($_POST['delete_user'])) {
        $user_id = (int)$_POST['user_id'];
        if($user_id != $_SESSION['user_id']) { // Can't delete yourself
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['message'] = 'User deleted!';
            $_SESSION['message_type'] = 'success';
        }
    }
    header('Location: manage_users.php');
    exit();
}

// Get all users
$users = $conn->query("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="card">
        <h2>Manage Users</h2>
        
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">ID</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Username</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Email</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Role</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Joined</th>
                    <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #eee;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                <tr>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;"><?php echo $user['id']; ?></td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($user['username']); ?></td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($user['email']); ?></td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;">
                        <form method="POST" style="display: flex; gap: 0.5rem;">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <select name="role" class="form-control" style="width: auto;">
                                <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                            <button type="submit" name="update_role" class="btn btn-primary">Update</button>
                        </form>
                    </td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #eee;">
                        <?php if($user['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" name="delete_user" class="btn btn-danger" 
                                    onclick="return confirm('Delete this user? All their posts will also be deleted.')">
                                Delete
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>