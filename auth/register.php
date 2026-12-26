<?php
// auth/register.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/session.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    if ($name && $email && $password && $role) {
        // Basic validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else if (!in_array($role, ['student', 'teacher', 'parent'])) {
            $error = 'Invalid role selected.';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, $hash, $role]);
                // Auto‑login after registration
                $userId = $pdo->lastInsertId();
                $_SESSION['user_id'] = $userId;
                $_SESSION['role'] = $role;
                // Redirect based on role
                switch ($role) {
                    case 'admin':
                        header('Location: /admin/dashboard.php');
                        break;
                    case 'teacher':
                        header('Location: /teacher/dashboard.php');
                        break;
                    case 'student':
                        header('Location: /student/dashboard.php');
                        break;
                    case 'parent':
                        header('Location: /parent/dashboard.php');
                        break;
                }
                exit();
            }
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register – LearnDeaf</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/theme.css">
</head>
<body>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<div class="container" style="max-width: 500px; margin: 80px auto;">
    <h2 class="text-center">Create Account</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" name="name" id="name" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="role">I am a</label>
            <select name="role" id="role" class="form-control" required>
                <option value="">-- Choose role --</option>
                <option value="student">Student</option>
                <option value="teacher">Teacher</option>
                <option value="parent">Parent</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Register</button>
    </form>
    <p class="mt-3 text-center">Already have an account? <a href="/auth/login.php">Login here</a></p>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
