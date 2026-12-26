<?php
// /teacher/dashboard.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/session.php';
require_role('teacher');

$pageTitle = 'Teacher Dashboard';

// Fetch teacher's courses
$teacherId = current_user_id();
$stmt = $pdo->prepare('SELECT * FROM courses WHERE teacher_id = ?');
$stmt->execute([$teacherId]);
$courses = $stmt->fetchAll();
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span>👩‍🏫</span> Teacher Panel
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link active">🏠 Dashboard</a></li>
            <li><a href="courses.php" class="sidebar-link">📚 Manage Courses</a></li>
            <li><a href="assignments.php" class="sidebar-link">📝 Manage Assignments</a></li>
            <li><a href="quizzes.php" class="sidebar-link">✍️ Quizzes & MCQs</a></li>
            <li><a href="feedback.php" class="sidebar-link">💬 Chat & Feedback</a></li>
            <li style="margin-top:auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
        </ul>
    </aside>
    <main class="main-content">
        <div class="topbar">
            <h2>Welcome, <?php echo htmlspecialchars(current_user()['name'] ?? 'Teacher'); ?></h2>
        </div>
        <section class="card">
            <div class="card-header"><h3>Your Courses</h3></div>
            <div class="card-body">
                <?php if (count($courses) > 0): ?>
                <ul class="list-group">
                    <?php foreach ($courses as $c): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?php echo htmlspecialchars($c['title']); ?>
                        <a href="/teacher/course_edit.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p>No courses yet. <a href="course_create.php">Create one now</a>.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
