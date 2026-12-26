<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

try {
    if ($course_id > 0) {
        // DETAILED COURSE VIEW
        // 1. Fetch Course details
        $stmt = $pdo->prepare("SELECT c.*, u.full_name as teacher_name FROM `courses` c LEFT JOIN `users` u ON c.created_by = u.id WHERE c.id = ? AND c.status = 'approved'");
        $stmt->execute([$course_id]);
        $course = $stmt->fetch();

        if (!$course) {
            header("Location: course_view.php");
            exit();
        }

        // 2. Fetch Lessons
        $lessonsStmt = $pdo->prepare("SELECT l.*, 
            (SELECT COUNT(*) FROM `lesson_progress` lp WHERE lp.student_id = ? AND lp.lesson_id = l.id) as is_completed
            FROM `lessons` l 
            WHERE l.course_id = ? 
            ORDER BY l.id ASC");
        $lessonsStmt->execute([$student_id, $course_id]);
        $lessons = $lessonsStmt->fetchAll();

        // 3. Fetch Quizzes
        $quizzesStmt = $pdo->prepare("SELECT q.*,
            (SELECT score FROM `quiz_attempts` qa WHERE qa.student_id = ? AND qa.quiz_id = q.id ORDER BY qa.attempted_at DESC LIMIT 1) as latest_score,
            (SELECT total_questions FROM `quiz_attempts` qa WHERE qa.student_id = ? AND qa.quiz_id = q.id ORDER BY qa.attempted_at DESC LIMIT 1) as total_q
            FROM `quizzes` q
            WHERE q.course_id = ?
            ORDER BY q.id ASC");
        $quizzesStmt->execute([$student_id, $student_id, $course_id]);
        $quizzes = $quizzesStmt->fetchAll();

        // 4. Fetch Assignments for this Course
        $assignmentsStmt = $pdo->prepare("SELECT a.*,
            (SELECT marks FROM `assignment_submissions` s WHERE s.assignment_id = a.id AND s.student_id = ? LIMIT 1) as submission_marks,
            (SELECT id FROM `assignment_submissions` s WHERE s.assignment_id = a.id AND s.student_id = ? LIMIT 1) as submission_id,
            (SELECT submitted_at FROM `assignment_submissions` s WHERE s.assignment_id = a.id AND s.student_id = ? LIMIT 1) as submission_time
            FROM `assignments` a
            WHERE a.course_id = ?
            ORDER BY a.due_date ASC, a.id ASC");
        $assignmentsStmt->execute([$student_id, $student_id, $student_id, $course_id]);
        $course_assignments = $assignmentsStmt->fetchAll();

    } else {
        // LIST ALL COURSES VIEW
        $coursesStmt = $pdo->query("SELECT c.*, u.full_name as teacher_name,
            (SELECT COUNT(*) FROM `lessons` l WHERE l.course_id = c.id) as total_lessons
            FROM `courses` c 
            LEFT JOIN `users` u ON c.created_by = u.id 
            WHERE c.status = 'approved'");
        $courses = $coursesStmt->fetchAll();
    }
} catch (\PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $course_id > 0 ? htmlspecialchars($course['title']) . " - LearnDeaf" : "My Courses - LearnDeaf"; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .lesson-list-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 24px;
            border-radius: var(--border-radius);
            background-color: #ffffff;
            border: 1px solid var(--border-color);
            transition: var(--transition);
            margin-bottom: 12px;
        }
        .lesson-list-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--box-shadow-hover);
        }
        .completed-badge {
            background-color: var(--success-light);
            color: var(--success);
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        .pending-badge {
            background-color: var(--border-color);
            color: var(--text-muted);
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
    </style>
</head>
<body>

    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <span>🤟</span> LearnDeaf
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="sidebar-link">🏠 Dashboard</a></li>
                <li><a href="course_view.php" class="sidebar-link active">📚 My Courses</a></li>
                <li><a href="assignments.php" class="sidebar-link">📝 My Assignments</a></li>
                <li><a href="progress.php" class="sidebar-link">🏆 My Progress</a></li>
                <li><a href="feedback.php" class="sidebar-link">💬 Teacher Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            
            <?php if ($course_id > 0): ?>
                <!-- DETAILED COURSE VIEW -->
                <div class="topbar">
                    <div>
                        <a href="course_view.php" style="font-weight: 600;">&larr; Back to Subjects</a>
                        <h2 style="margin-top: 10px;"><?php echo htmlspecialchars($course['title']); ?> 📚</h2>
                        <p style="color: var(--text-muted);"><?php echo htmlspecialchars($course['description']); ?></p>
                        <p style="font-size: 0.9rem; margin-top: 5px;"><strong>Teacher:</strong> <?php echo htmlspecialchars($course['teacher_name'] ?: 'Not Assigned'); ?></p>
                    </div>
                </div>

                <div class="grid grid-2" style="align-items: start;">
                    <!-- Lessons Column -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📖 Lessons List</h3>
                        </div>
                        <div>
                            <?php if (count($lessons) > 0): ?>
                                <?php foreach ($lessons as $index => $lesson): ?>
                                    <div class="lesson-list-item">
                                        <div class="flex align-center" style="gap: 15px;">
                                            <?php if ($lesson['is_completed'] > 0): ?>
                                                <div class="completed-badge">✓</div>
                                            <?php else: ?>
                                                <div class="pending-badge"><?php echo $index + 1; ?></div>
                                            <?php endif; ?>
                                            <div>
                                                <h4 style="margin: 0; font-size: 1.1rem;"><?php echo htmlspecialchars($lesson['title']); ?></h4>
                                                <small style="color: var(--text-muted);">Interactive Video Lesson</small>
                                            </div>
                                        </div>
                                        <a href="lesson_view.php?id=<?php echo $lesson['id']; ?>" class="btn btn-primary btn-sm">Watch Lesson 🤟</a>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="color: var(--text-muted); text-align: center; padding: 20px;">No lessons uploaded yet for this subject.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quizzes Column -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📝 Subject Quizzes</h3>
                        </div>
                        <div class="grid" style="grid-template-columns: 1fr; gap: 15px;">
                            <?php if (count($quizzes) > 0): ?>
                                <?php foreach ($quizzes as $quiz): ?>
                                    <div class="card" style="border: 2px solid var(--border-color); padding: 15px;">
                                        <div class="flex justify-between align-center">
                                            <div>
                                                <h4 style="margin: 0;"><?php echo htmlspecialchars($quiz['title']); ?></h4>
                                                <?php if ($quiz['latest_score'] !== null): ?>
                                                    <span class="badge badge-success" style="margin-top: 5px;">
                                                        Score: <?php echo $quiz['latest_score']; ?> / <?php echo $quiz['total_q']; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning" style="margin-top: 5px;">Not Taken</span>
                                                <?php endif; ?>
                                            </div>
                                            <a href="quiz_view.php?id=<?php echo $quiz['id']; ?>" class="btn btn-secondary btn-sm">Take Quiz ✍️</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="color: var(--text-muted); text-align: center; padding: 20px;">No quizzes available yet for this subject.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Assignments Card -->
                <div class="card" style="margin-top: 30px;">
                    <div class="card-header flex justify-between align-center">
                        <h3 class="card-title">📝 Subject Homework Assignments</h3>
                        <a href="assignments.php" class="btn btn-light btn-sm">See My Homework Tab</a>
                    </div>
                    <div class="grid" style="grid-template-columns: 1fr; gap: 15px;">
                        <?php if (count($course_assignments) > 0): ?>
                            <?php foreach ($course_assignments as $ca): ?>
                                <div class="card" style="border: 2px solid var(--border-color); padding: 15px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                                    <div>
                                        <h4 style="margin: 0;"><?php echo htmlspecialchars($ca['title']); ?></h4>
                                        <div style="margin-top: 5px;">
                                            <?php if ($ca['submission_id'] === null): ?>
                                                <span class="badge badge-danger">Not Submitted</span>
                                            <?php elseif ($ca['submission_marks'] !== null): ?>
                                                <span class="badge badge-success">Graded: <?php echo $ca['submission_marks']; ?>/100</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Pending Review</span>
                                            <?php endif; ?>
                                            
                                            <?php if ($ca['due_date']): ?>
                                                <small style="color: var(--text-muted); margin-left: 10px;">Due: <?php echo date('M d, Y H:i', strtotime($ca['due_date'])); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <a href="assignments.php" class="btn btn-secondary btn-sm">
                                        <?php echo $ca['submission_id'] === null ? 'Submit 🤟' : 'View Submission 📂'; ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: var(--text-muted); text-align: center; padding: 10px;">🎉 No homework set for this subject yet!</p>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- LIST ALL COURSES VIEW -->
                <div class="topbar">
                    <div>
                        <h2>Choose a Subject to Learn 📚</h2>
                        <p style="color: var(--text-muted);">Pick any course below to start watching lessons in sign language.</p>
                    </div>
                </div>

                <div class="grid grid-3">
                    <?php if (count($courses) > 0): ?>
                        <?php foreach ($courses as $c): ?>
                            <div class="card course-card">
                                <div>
                                    <span class="badge badge-primary" style="margin-bottom: 10px;">Subject</span>
                                    <h3 style="margin-top: 5px;"><?php echo htmlspecialchars($c['title']); ?></h3>
                                    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 20px;">
                                        <?php echo htmlspecialchars(substr($c['description'], 0, 100)) . (strlen($c['description']) > 100 ? '...' : ''); ?>
                                    </p>
                                </div>
                                <div style="border-top: 1px solid var(--border-color); padding-top: 15px; margin-top: 15px;" class="flex justify-between align-center">
                                    <small style="color: var(--text-muted);">📖 <?php echo $c['total_lessons']; ?> Lessons</small>
                                    <a href="course_view.php?id=<?php echo $c['id']; ?>" class="btn btn-primary btn-sm">Start Subject 🤟</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: span 3; text-align: center; padding: 40px;" class="card">
                            <p style="font-size: 3rem;">📚</p>
                            <h3>No Subjects Available</h3>
                            <p style="color: var(--text-muted);">A teacher will create and publish courses soon.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </main>
    </div>

</body>
</html>
