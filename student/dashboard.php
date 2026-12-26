<?php
// /student/dashboard.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/session.php';
require_role('student');

$pageTitle = 'Student Dashboard';

// Get student ID
$studentId = current_user_id();

// Fetch courses the student is enrolled in
$stmt = $pdo->prepare('SELECT DISTINCT c.id, c.title FROM courses c
    JOIN enrollments e ON e.course_id = c.id
    WHERE e.student_id = ?');
$stmt->execute([$studentId]);
$courses = $stmt->fetchAll();
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-brand"><span>👦 Student Panel</span></div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link active">🏠 Dashboard</a></li>
            <li><a href="course_view.php" class="sidebar-link">📚 My Courses</a></li>
            <li><a href="assignments.php" class="sidebar-link">📝 My Assignments</a></li>
            <li><a href="progress.php" class="sidebar-link">🏆 My Progress</a></li>
            <li><a href="feedback.php" class="sidebar-link">💬 Teacher Feedback</a></li>
            <li style="margin-top:auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
        </ul>
    </aside>
    <main class="main-content">
        <div class="topbar"><h2>Welcome, <?php echo htmlspecialchars(current_user()['name'] ?? 'Student'); ?></h2></div>
        <section class="card">
            <div class="card-header"><h3>Your Courses</h3></div>
            <div class="card-body">
                <?php if (count($courses) > 0): ?>
                    <ul class="list-group">
                        <?php foreach ($courses as $c): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($c['title']); ?>
                                <a href="course_view.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-primary">View Lessons</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>You are not enrolled in any courses yet. Ask your teacher to assign you a lesson.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
