<?php
// student/assignments.php – list assignments for the logged‑in student
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/session.php';
require_role('student');

$studentId = current_user_id();

// Fetch assignments (joined with lesson and course for context)
$stmt = $pdo->prepare(
    'SELECT a.id, a.type, a.title, a.description, a.submitted_at, l.title AS lesson_title, c.title AS course_title'
    . ' FROM assignments a'
    . ' JOIN lessons l ON a.lesson_id = l.id'
    . ' JOIN courses c ON l.course_id = c.id'
    . ' WHERE a.student_id = ?'
    . ' ORDER BY a.submitted_at DESC'
);
$stmt->execute([$studentId]);
$assignments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Assignments – LearnDeaf</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/theme.css">
</head>
<body>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-brand"><span>👦 Student Panel</span></div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link">🏠 Dashboard</a></li>
            <li><a href="assignments.php" class="sidebar-link active">📝 My Assignments</a></li>
            <li style="margin-top:auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
        </ul>
    </aside>
    <main class="main-content">
        <div class="topbar"><h2>My Assignments</h2></div>
        <?php if (empty($assignments)): ?>
            <p>No assignments assigned yet.</p>
        <?php else: ?>
            <ul class="list-group">
                <?php foreach ($assignments as $a): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong><?=htmlspecialchars($a['title'] ?? $a['type'])?></strong><br/>
                            <?=htmlspecialchars($a['course_title'])?> &raquo; <?=htmlspecialchars($a['lesson_title'])?>
                        </div>
                        <div>
                            <?php if ($a['submitted_at']): ?>
                                <span class="badge bg-success">Submitted</span>
                            <?php else: ?>
                                <a href="assignment_submit.php?assignment_id=<?= $a['id'] ?>" class="btn btn-primary btn-sm">Submit</a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
