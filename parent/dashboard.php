<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit();
}

$parent_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

try {
    // 1. Fetch linked children
    $childStmt = $pdo->prepare("SELECT u.id, u.full_name, u.username FROM `parent_student` ps 
        JOIN `users` u ON ps.student_id = u.id 
        WHERE ps.parent_id = ?");
    $childStmt->execute([$parent_id]);
    $children = $childStmt->fetchAll();

    // Select active child to view progress for
    $child_id = isset($_GET['child_id']) ? intval($_GET['child_id']) : 0;
    if ($child_id <= 0 && count($children) > 0) {
        $child_id = $children[0]['id'];
    }

    $active_child = null;
    foreach ($children as $c) {
        if ($c['id'] == $child_id) {
            $active_child = $c;
            break;
        }
    }

    // Initialize progress stats
    $completed_lessons = 0;
    $quiz_attempts = 0;
    $avg_score = 0;
    $stars = 0;
    $lesson_history = [];
    $quiz_scores = [];

    if ($active_child) {
        $child_id = $active_child['id'];

        // Get Completed Lessons Count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `lesson_progress` WHERE student_id = ?");
        $stmt->execute([$child_id]);
        $completed_lessons = $stmt->fetchColumn();

        // Get Quiz attempts Count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `quiz_attempts` WHERE student_id = ?");
        $stmt->execute([$child_id]);
        $quiz_attempts = $stmt->fetchColumn();

        // Average Quiz Score
        $stmt = $pdo->prepare("SELECT AVG((score / total_questions) * 100) FROM `quiz_attempts` WHERE student_id = ?");
        $stmt->execute([$child_id]);
        $avg_score = $stmt->fetchColumn();
        $avg_score = $avg_score ? round($avg_score) : 0;

        // Graded assignments count for child
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `assignment_submissions` WHERE student_id = ? AND marks IS NOT NULL");
        $stmt->execute([$child_id]);
        $graded_assignments = $stmt->fetchColumn();

        $stars = ($completed_lessons * 2) + ($quiz_attempts * 5) + ($graded_assignments * 10);

        // Lesson history logs
        $lessonsStmt = $pdo->prepare("SELECT lp.completed_at, l.title as lesson_title, c.title as course_title 
            FROM `lesson_progress` lp 
            JOIN `lessons` l ON lp.lesson_id = l.id
            JOIN `courses` c ON l.course_id = c.id
            WHERE lp.student_id = ?
            ORDER BY lp.completed_at DESC LIMIT 5");
        $lessonsStmt->execute([$child_id]);
        $lesson_history = $lessonsStmt->fetchAll();

        // Quiz score logs
        $quizStmt = $pdo->prepare("SELECT qa.*, q.title as quiz_title, c.title as course_title
            FROM `quiz_attempts` qa
            JOIN `quizzes` q ON qa.quiz_id = q.id
            JOIN `courses` c ON q.course_id = c.id
            WHERE qa.student_id = ?
            ORDER BY qa.attempted_at DESC LIMIT 5");
        $quizStmt->execute([$child_id]);
        $quiz_scores = $quizStmt->fetchAll();

        // Get Assignment Submissions for active child
        $assignmentSubStmt = $pdo->prepare("SELECT s.*, a.title as assignment_title, c.title as course_title, a.due_date
            FROM `assignment_submissions` s
            JOIN `assignments` a ON s.assignment_id = a.id
            JOIN `courses` c ON a.course_id = c.id
            WHERE s.student_id = ?
            ORDER BY s.submitted_at DESC");
        $assignmentSubStmt->execute([$child_id]);
        $child_assignments = $assignmentSubStmt->fetchAll();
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
    <title>Parent Dashboard - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .child-selector-box {
            background-color: #ffffff;
            border-radius: var(--border-radius);
            padding: 15px 20px;
            border: 1px solid var(--border-color);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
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
                <li><a href="dashboard.php" class="sidebar-link active">🏠 Dashboard</a></li>
                <li><a href="feedback.php" class="sidebar-link">💬 Teacher Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <h2>Parent Dashboard 👪</h2>
                    <p style="color: var(--text-muted);">Monitor your child's progress, lessons completed, and quiz grades.</p>
                </div>
                <div class="user-info">
                    <span style="font-weight: 600;">Parent Portal</span>
                    <div class="avatar"><?php echo strtoupper(substr($full_name, 0, 1)); ?></div>
                </div>
            </div>

            <!-- Child selector -->
            <div class="child-selector-box">
                <div class="flex align-center" style="gap: 12px;">
                    <span>👶</span>
                    <strong>Currently Tracking:</strong>
                    <span class="badge badge-primary">
                        <?php echo $active_child ? htmlspecialchars($active_child['full_name']) . " (" . htmlspecialchars($active_child['username']) . ")" : 'No child linked'; ?>
                    </span>
                </div>
                <?php if (count($children) > 1): ?>
                    <form action="dashboard.php" method="GET" class="flex align-center" style="gap: 8px;">
                        <label for="child_id" style="font-size:0.9rem; font-weight:600;">Switch Child:</label>
                        <select name="child_id" id="child_id" class="form-input form-select" style="padding: 6px 30px 6px 12px; font-size: 0.85rem;" onchange="this.form.submit()">
                            <?php foreach ($children as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $c['id'] == $child_id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($active_child): ?>
                <!-- Stats Grid -->
                <div class="stat-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary">⭐</div>
                        <div>
                            <div class="stat-num"><?php echo $stars; ?></div>
                            <div class="stat-label">Child Stars</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success">📖</div>
                        <div>
                            <div class="stat-num"><?php echo $completed_lessons; ?></div>
                            <div class="stat-label">Lessons Completed</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon secondary">📝</div>
                        <div>
                            <div class="stat-num"><?php echo $quiz_attempts; ?></div>
                            <div class="stat-label">Quizzes Taken</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon danger">🎯</div>
                        <div>
                            <div class="stat-num"><?php echo $avg_score; ?>%</div>
                            <div class="stat-label">Avg Quiz Score</div>
                        </div>
                    </div>
                </div>

                <!-- Detail Tables -->
                <div class="grid grid-2" style="margin-top: 30px;">
                    <!-- Lesson progress list -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📖 Recent Completed Lessons</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Lesson</th>
                                        <th>Subject</th>
                                        <th>Date completed</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($lesson_history) > 0): ?>
                                        <?php foreach ($lesson_history as $row): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($row['lesson_title']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($row['course_title']); ?></td>
                                                <td><small><?php echo date('M d, Y', strtotime($row['completed_at'])); ?></small></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" style="text-align: center; color: var(--text-muted);">No lessons completed yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Quiz progress list -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📝 Recent Quiz Scores</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Quiz</th>
                                        <th>Subject</th>
                                        <th>Score</th>
                                        <th>Date Taken</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($quiz_scores) > 0): ?>
                                        <?php foreach ($quiz_scores as $row): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($row['quiz_title']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($row['course_title']); ?></td>
                                                <td>
                                                    <span class="badge badge-success">
                                                        <?php echo $row['score']; ?> / <?php echo $row['total_questions']; ?>
                                                    </span>
                                                </td>
                                                <td><small><?php echo date('M d, Y', strtotime($row['attempted_at'])); ?></small></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: var(--text-muted);">No quizzes taken yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Homework/Assignments tracking section -->
                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h3 class="card-title">📝 Child's Homework Submissions & Grades</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Assignment</th>
                                    <th>Subject</th>
                                    <th>Status</th>
                                    <th>Response/File</th>
                                    <th>Feedback & Comments</th>
                                    <th>Date Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($child_assignments) > 0): ?>
                                    <?php foreach ($child_assignments as $row): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($row['assignment_title']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['course_title']); ?></td>
                                            <td>
                                                <?php if ($row['marks'] !== null): ?>
                                                    <span class="badge badge-success">Graded: <?php echo $row['marks']; ?>/100</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Pending Review</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($row['submission_file'])): ?>
                                                    <a href="../<?php echo htmlspecialchars($row['submission_file']); ?>" target="_blank" style="font-weight:600;">View File 📂</a>
                                                <?php else: ?>
                                                    <small style="color:var(--text-muted);">Text Only</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span style="font-size:0.9rem; font-style:italic;">
                                                    <?php echo $row['feedback'] ? htmlspecialchars($row['feedback']) : 'No feedback comments yet'; ?>
                                                </span>
                                            </td>
                                            <td><small><?php echo date('M d, Y', strtotime($row['submitted_at'])); ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: var(--text-muted);">No homework has been submitted by your child yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <?php else: ?>
                <div class="card" style="text-align: center; padding: 40px;">
                    <span style="font-size: 4rem;">👪</span>
                    <h3>No Children Linked</h3>
                    <p style="color: var(--text-muted); margin-bottom: 20px;">You haven't linked any student account to your parent account.</p>
                    <p style="font-size: 0.95rem;">Please register a student account or contact the Administrator to link a student to your account.</p>
                </div>
            <?php endif; ?>

        </main>
    </div>

</body>
</html>
