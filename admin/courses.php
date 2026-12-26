<?php
require_once dirname(__DIR__) . '/config/db.php';

// Verify admin session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = 'Moderate Courses';
require_once __DIR__ . '/../partials/header.php';

$admin_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle actions (Approve, Reject, Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $target_id = intval($_GET['id']);
    try {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE `courses` SET status = 'approved' WHERE id = ?");
            $stmt->execute([$target_id]);
            $success = 'Subject approved successfully!';
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE `courses` SET status = 'pending' WHERE id = ?");
            $stmt->execute([$target_id]);
            $success = 'Subject moved to pending/moderation queue.';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM `courses` WHERE id = ?");
            $stmt->execute([$target_id]);
            $success = 'Subject deleted successfully!';
        }
    } catch (\PDOException $e) {
        $error = 'System error: ' . $e->getMessage();
    }
}

try {
    $coursesStmt = $pdo->query("SELECT c.*, u.full_name as teacher_name,
        (SELECT COUNT(*) FROM `lessons` l WHERE l.course_id = c.id) as lesson_count,
        (SELECT COUNT(*) FROM `quizzes` q WHERE q.course_id = c.id) as quiz_count
        FROM `courses` c
        LEFT JOIN `users` u ON c.created_by = u.id
        ORDER BY c.status ASC, c.title ASC");
    $courses = $coursesStmt->fetchAll();
} catch (\PDOException $e) {
    die('Database error: ' . $e->getMessage());
}
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span>⚙️</span> LearnDeaf Admin
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link">🏠 Admin Home</a></li>
            <li><a href="users.php" class="sidebar-link">👥 Manage Users</a></li>
            <li><a href="courses.php" class="sidebar-link active">📚 Moderate Courses</a></li>
            <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="topbar">
            <div>
                <h2>Moderate Subjects & Content 📚</h2>
                <p style="color: var(--text-muted);">Review and approve subjects submitted by teachers or delete unwanted courses.</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><span>✅</span> <?=htmlspecialchars($success)?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><span>⚠️</span> <?=htmlspecialchars($error)?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">📚 Subject Moderation List</h3>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Teacher</th>
                            <th>Lessons</th>
                            <th>Quizzes</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($courses) > 0): ?>
                            <?php foreach ($courses as $c): ?>
                                <tr>
                                    <td>
                                        <strong><?=htmlspecialchars($c['title'])?></strong>
                                        <p style="font-size:0.8rem; color:var(--text-muted); margin-top:2px;">
                                            <?=htmlspecialchars(substr($c['description'],0,80))?>
                                            <?=strlen($c['description'])>80?'...':''?>
                                        </p>
                                    </td>
                                    <td><?=htmlspecialchars($c['teacher_name'] ?: 'System / Admin')?></td>
                                    <td><span class="badge badge-primary"><?=$c['lesson_count']?></span></td>
                                    <td><span class="badge badge-warning"><?=$c['quiz_count']?></span></td>
                                    <td><span class="badge <?= $c['status']==='approved' ? 'badge-success' : 'badge-danger' ?>"><?=htmlspecialchars($c['status'])?></span></td>
                                    <td style="white-space: nowrap;">
                                        <?php if ($c['status'] === 'approved'): ?>
                                            <a href="courses.php?action=reject&id=<?=$c['id']?>" class="btn btn-light btn-sm" style="color: var(--danger); border-color: var(--danger);">Suspend</a>
                                        <?php else: ?>
                                            <a href="courses.php?action=approve&id=<?=$c['id']?>" class="btn btn-success btn-sm">Approve</a>
                                        <?php endif; ?>
                                        <a href="courses.php?action=delete&id=<?=$c['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Deleting this subject will permanently remove all lessons and quizzes connected to it. Proceed?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 20px;">No subjects found in the database.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
