<?php
// auth/login.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/session.php';

// Already logged in? redirect
if (is_logged_in()) {
    $r = current_user_role();
    header("Location: /$r/dashboard.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password =       $_POST['password'] ?? '';
    if ($email && $password) {
        $stmt = $pdo->prepare('SELECT id, password, role, name FROM users WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'];
            switch ($user['role']) {
                case 'admin':   header('Location: /admin/dashboard.php');   break;
                case 'teacher': header('Location: /teacher/dashboard.php'); break;
                case 'student': header('Location: /student/dashboard.php'); break;
                case 'parent':  header('Location: /parent/dashboard.php');  break;
                default:        header('Location: /index.php');
            }
            exit();
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    } else {
        $error = 'Please enter both email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login – LearnDeaf</title>
    <link rel="stylesheet" href="/assets/css/style.css"/>
    <style>
        .auth-page { min-height:100vh; display:flex; align-items:center; justify-content:center;
            background: linear-gradient(135deg, hsl(260,70%,12%) 0%, hsl(240,60%,8%) 100%); padding:20px; }
        .auth-box { width:100%; max-width:460px; background:var(--bg-card); border-radius:var(--border-radius-lg);
            padding:48px 40px; box-shadow:0 30px 60px rgba(0,0,0,0.5); border:1px solid var(--border-color); }
        .auth-logo { text-align:center; font-size:2rem; font-weight:800; color:var(--primary); margin-bottom:8px; }
        .auth-sub  { text-align:center; color:var(--text-muted); margin-bottom:32px; font-size:0.9rem; }
        .demo-box  { background:rgba(99,88,210,0.12); border:1px solid var(--primary); border-radius:var(--border-radius);
            padding:16px; margin-bottom:24px; }
        .demo-box h4 { color:var(--primary); font-size:0.85rem; margin-bottom:10px; }
        .demo-grid { display:grid; grid-template-columns:1fr 1fr; gap:6px; }
        .demo-btn  { padding:6px 10px; border:1px solid var(--border-color); border-radius:8px; font-size:0.75rem;
            cursor:pointer; background:var(--bg-main); color:var(--text-main); text-align:left; transition:var(--transition); }
        .demo-btn:hover { border-color:var(--primary); color:var(--primary); }
        .role-pills { display:flex; gap:8px; justify-content:center; margin-bottom:24px; flex-wrap:wrap; }
        .role-pill  { padding:6px 14px; border-radius:20px; font-size:0.8rem; font-weight:600; }
        label { display:block; font-weight:600; font-size:0.9rem; margin-bottom:6px; color:var(--text-main); }
        input[type=email], input[type=password] {
            width:100%; padding:14px 18px; border-radius:var(--border-radius); border:1px solid var(--border-color);
            background:var(--bg-main); color:var(--text-main); font-size:1rem; font-family:var(--font-main);
            outline:none; transition:var(--transition); margin-bottom:18px; }
        input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(99,88,210,0.2); }
        .btn-full  { width:100%; padding:15px; font-size:1rem; }
        .auth-link { text-align:center; margin-top:20px; font-size:0.9rem; color:var(--text-muted); }
        .auth-link a { color:var(--primary); }
        .err { background:var(--danger-light); color:var(--danger); padding:12px 16px; border-radius:var(--border-radius);
            margin-bottom:18px; font-size:0.9rem; }
    </style>
</head>
<body>
<div class="auth-page">
    <div class="auth-box">
        <div class="auth-logo">🤟 LearnDeaf</div>
        <p class="auth-sub">Sign in to your dashboard</p>

        <!-- Quick demo login buttons -->
        <div class="demo-box">
            <h4>🚀 Quick Demo Login (Password: <code>password</code>)</h4>
            <div class="demo-grid">
                <button class="demo-btn" onclick="fillLogin('admin@learndeaf.com')">👑 Admin</button>
                <button class="demo-btn" onclick="fillLogin('teacher1@learndeaf.com')">👩‍🏫 Ms. Priya (Teacher)</button>
                <button class="demo-btn" onclick="fillLogin('student1@learndeaf.com')">👧 Ananya (Student)</button>
                <button class="demo-btn" onclick="fillLogin('parent1@learndeaf.com')">👨‍👩‍👧 Sunita (Parent)</button>
                <button class="demo-btn" onclick="fillLogin('teacher2@learndeaf.com')">👨‍🏫 Mr. Ravi (Teacher)</button>
                <button class="demo-btn" onclick="fillLogin('student2@learndeaf.com')">👦 Rohan (Student)</button>
            </div>
        </div>

        <?php if ($error): ?>
        <div class="err">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div>
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" placeholder="your@email.com" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
            </div>
            <div>
                <label for="password">Password</label>
                <input type="password" name="password" id="password" placeholder="Enter password" required/>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Login →</button>
        </form>

        <p class="auth-link">Don't have an account? <a href="/auth/register.php">Register here</a></p>
    </div>
</div>
<script>
function fillLogin(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'password';
}
</script>
</body>
</html>
