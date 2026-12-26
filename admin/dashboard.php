<?php
require_once dirname(__DIR__) . '/config/db.php';

// Verify admin session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$error = '';
$success = '';
require_once __DIR__ . '/../partials/header.php';

// Handle approvals
if (isset($_GET['approve_user'])) {
    $approve_id = intval($_GET['approve_user']);
    try {
        $stmt = $pdo->prepare("UPDATE `users` SET is_approved = 1 WHERE id = ?");
        $stmt->execute([$approve_id]);
        $success = 'User account approved successfully!';
    } catch (\PDOException $e) {
        $error = 'Error approving user: ' . $e->getMessage();
    }
}

try {
    // 1. Fetch system statistics
    $students_count = $pdo->query("SELECT COUNT(*) FROM `users` WHERE role = 'student'")->fetchColumn();
    $teachers_count = $pdo->query("SELECT COUNT(*) FROM `users` WHERE role = 'teacher'")->fetchColumn();
    $parents_count  = $pdo->query("SELECT COUNT(*) FROM `users` WHERE role = 'parent'")->fetchColumn();
    $courses_count  = $pdo->query("SELECT COUNT(*) FROM `courses`")->fetchColumn();

    // 2. Fetch pending approvals (unapproved teachers or users)
    $stmt = $pdo->query("SELECT * FROM `users` WHERE is_approved = 0 ORDER BY created_at DESC");
    $pending_users = $stmt->fetchAll();

    // 3. Fetch recent system courses
    $stmt = $pdo->query("SELECT c.*, u.full_name as teacher_name,
        (SELECT COUNT(*) FROM `lessons` l WHERE l.course_id = c.id) as lesson_count
        FROM `courses` c 
        LEFT JOIN `users` u ON c.created_by = u.id 
        ORDER BY c.created_at DESC LIMIT 5");
    $recent_courses = $stmt->fetchAll();

} catch (\PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <span>⚙️</span> LearnDeaf Admin
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="sidebar-link active">🏠 Admin Home</a></li>
                <li><a href="users.php" class="sidebar-link">👥 Manage Users</a></li>
                <li><a href="courses.php" class="sidebar-link">📚 Moderate Courses</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <h2>System Control Center ⚙️</h2>
                    <p style="color: var(--text-muted);">Manage accounts, moderate content uploads, and view general statistics.</p>
                </div>
                <div class="user-info">
                    <span style="font-weight: 600;">Root Administrator</span>
                    <div class="avatar"><?php echo strtoupper(substr($full_name, 0, 1)); ?></div>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><span>✅</span> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><span>⚠️</span> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Admin Stats -->
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">🧒</div>
                    <div>
                        <div class="stat-num"><?php echo $students_count; ?></div>
                        <div class="stat-label">Students</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">👩‍🏫</div>
                    <div>
                        <div class="stat-num"><?php echo $teachers_count; ?></div>
                        <div class="stat-label">Teachers</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon secondary">👪</div>
                    <div>
                        <div class="stat-num"><?php echo $parents_count; ?></div>
                        <div class="stat-label">Parents</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger">📚</div>
                    <div>
                        <div class="stat-num"><?php echo $courses_count; ?></div>
                        <div class="stat-label">Total Subjects</div>
                    </div>
                </div>
            </div>

            <div class="grid grid-2" style="margin-top: 30px;">
                
                <!-- Pending Approvals -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">⏳ Pending User Approvals</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($pending_users) > 0): ?>
                                    <?php foreach ($pending_users as $u): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                                            <td><span class="badge badge-warning"><?php echo htmlspecialchars($u['role']); ?></span></td>
                                            <td>
                                                <a href="dashboard.php?approve_user=<?php echo $u['id']; ?>" class="btn btn-success btn-sm">Approve ✅</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 20px;">No pending approvals! All users are active.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Courses Panel -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📚 Course Management Overview</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Teacher</th>
                                    <th>Lessons</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recent_courses) > 0): ?>
                                    <?php foreach ($recent_courses as $c): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($c['title']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($c['teacher_name'] ?: 'None'); ?></td>
                                            <td><span class="badge badge-primary"><?php echo $c['lesson_count']; ?></span></td>
                                            <td>
                                                <span class="badge <?php echo $c['status'] === 'approved' ? 'badge-success' : 'badge-danger'; ?>">
                                                    <?php echo htmlspecialchars($c['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 20px;">No courses created yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>

</body>
</html>
