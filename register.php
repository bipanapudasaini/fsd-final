<?php
// public/register.php
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = clean_input($_POST['role']);
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        try {
            // Check if user exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Username or email already exists';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hashed_password, $role]);
                
                $_SESSION['message'] = 'Registration successful! Please login.';
                $_SESSION['message_type'] = 'success';
                header('Location: login.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="card" style="max-width: 400px; margin: 2rem auto;">
        <h2 style="text-align: center; margin-bottom: 1.5rem;">Create Account</h2>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="role">Account Type</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
                <small>Note: Admin accounts can create, edit, and delete posts</small>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Register</button>
        </script>
<script>
// When page loads
document.addEventListener('DOMContentLoaded', function() {
    const username = document.getElementById('username');
    const email = document.getElementById('email');
    
    // Check if username is available
    username.addEventListener('blur', function() {
        if(username.value.length < 3) return;
        
        fetch('../api/check_username.php?username=' + username.value)
            .then(response => response.json())
            .then(data => {
                showError('username', data.exists ? 'Username already taken' : '');
            });
    });
    
    // Check if email is available
    email.addEventListener('blur', function() {
        if(!email.value.includes('@')) return;
        
        fetch('../api/check_email.php?email=' + email.value)
            .then(response => response.json())
            .then(data => {
                showError('email', data.exists ? 'Email already registered' : '');
            });
    });
    
    // Show error message under field
    function showError(fieldName, message) {
        // Remove existing error
        const oldError = document.querySelector('.' + fieldName + '-error');
        if(oldError) oldError.remove();
        
        // If no message, don't show anything
        if(!message) return;
        
        // Create and show new error
        const error = document.createElement('div');
        error.className = fieldName + '-error';
        error.textContent = message;
        error.style.color = '#dc7373';
        error.style.fontSize = '0.875rem';
        error.style.marginTop = '0.25rem';
        
        document.getElementById(fieldName).parentNode.appendChild(error);
    }
});
</script>

<!-- Form footer -->
<form>
    <!-- Your form fields here -->
</form>

<p style="text-align: center; margin-top: 1rem;">
    Already have an account? <a href="login.php">Login here</a>
</p>

<?php include '../includes/footer.php'; ?>