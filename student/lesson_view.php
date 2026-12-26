<?php
// /student/lesson_view.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/session.php';
require_role('student');

$lessonId = $_GET['id'] ?? null;
if (!$lessonId) {
    header('Location: /student/dashboard.php');
    exit();
}

// Fetch lesson details
$stmt = $pdo->prepare('SELECT l.*, u.name AS teacher_name FROM lessons l JOIN users u ON l.teacher_id = u.id WHERE l.id = ?');
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch();
if (!$lesson) {
    echo '<p>Lesson not found.</p>';
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?=htmlspecialchars($lesson['title'])?> – LearnDeaf</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/theme.css">
</head>
<body>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-brand"><span>👩‍🎓</span> Student Panel</div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link">🏠 Dashboard</a></li>
            <li><a href="course_view.php" class="sidebar-link">📚 My Courses</a></li>
            <li><a href="assignments.php" class="sidebar-link">📝 My Assignments</a></li>
            <li><a href="progress.php" class="sidebar-link">🏆 My Progress</a></li>
            <li><a href="feedback.php" class="sidebar-link">💬 Teacher Feedback</a></li>
            <li style="margin-top:auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
        </ul>
    </aside>
    <main class="main-content">
        <div class="topbar">
            <h2>Lesson: <?=htmlspecialchars($lesson['title'])?></h2>
            <p>Teacher: <?=htmlspecialchars($lesson['teacher_name'])?></p>
        </div>
        <section class="card">
            <div class="card-header"><h3>Lesson Media</h3></div>
            <div class="card-body">
                <?php if (!empty($lesson['video_path'])): ?>
                    <video controls class="lesson-video" style="width:100%; max-height:500px;">
                        <source src="/<?=htmlspecialchars($lesson['video_path'])?>" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                <?php endif; ?>
                <?php if (!empty($lesson['image_path'])): ?>
                    <img src="/<?=htmlspecialchars($lesson['image_path'])?>" alt="Lesson image" class="lesson-image" style="max-width:100%; margin-top:15px;"/>
                <?php endif; ?>
                <?php if (!empty($lesson['subtitle_path'])): ?>
                    <track src="/<?=htmlspecialchars($lesson['subtitle_path'])?>" kind="subtitles" srclang="en" label="English" default>
                <?php endif; ?>
                <?php if (!empty($lesson['text_content'])): ?>
                    <div class="lesson-text" style="margin-top:15px; line-height:1.6;">
                        <?=nl2br(htmlspecialchars($lesson['text_content']))?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <section class="card" style="margin-top:20px;">
            <div class="card-header"><h3>Assignments for this Lesson</h3></div>
            <div class="card-body">
                <?php
                $stmt2 = $pdo->prepare('SELECT a.* FROM assignments a WHERE a.lesson_id = ? AND a.student_id = ?');
                $stmt2->execute([$lessonId, current_user_id()]);
                $assignments = $stmt2->fetchAll();
                if (empty($assignments)) {
                    echo '<p>No assignments assigned for this lesson.</p>';
                } else {
                    foreach ($assignments as $a) {
                        echo '<div class="assignment-item" style="margin-bottom:15px;">
                                <strong>Type:</strong> '.htmlspecialchars($a['type']).'<br/>';
                        if ($a['submitted_at']) {
                            echo '<em>Submitted on '.htmlspecialchars($a['submitted_at']).'</em><br/>';
                        } else {
                            echo '<a href="assignment_submit.php?assignment_id='.htmlspecialchars($a['id']).'" class="btn btn-primary">Submit</a><br/>';
                        }
                        echo '</div>';
                    }
                }
                ?>
            </div>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
