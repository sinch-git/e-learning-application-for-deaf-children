<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

try {
    // 1. Fetch completed lessons with details
    $lessonsStmt = $pdo->prepare("SELECT lp.completed_at, l.title as lesson_title, c.title as course_title 
        FROM `lesson_progress` lp 
        JOIN `lessons` l ON lp.lesson_id = l.id
        JOIN `courses` c ON l.course_id = c.id
        WHERE lp.student_id = ?
        ORDER BY lp.completed_at DESC");
    $lessonsStmt->execute([$student_id]);
    $completed_list = $lessonsStmt->fetchAll();

    // 2. Fetch quiz attempts
    $quizStmt = $pdo->prepare("SELECT qa.*, q.title as quiz_title, c.title as course_title
        FROM `quiz_attempts` qa
        JOIN `quizzes` q ON qa.quiz_id = q.id
        JOIN `courses` c ON q.course_id = c.id
        WHERE qa.student_id = ?
        ORDER BY qa.attempted_at DESC");
    $quizStmt->execute([$student_id]);
    $quiz_attempts = $quizStmt->fetchAll();

    // Calculate totals
    $lessons_count = count($completed_list);
    $quizzes_count = count($quiz_attempts);
    $stars = ($lessons_count * 2) + ($quizzes_count * 5);

    // Certificate eligibility check: completed all lessons of at least one course
    // Let's get courses and check progress
    $coursesStmt = $pdo->query("SELECT id, title FROM `courses` WHERE status = 'approved'");
    $courses = $coursesStmt->fetchAll();
    
    $eligible_certificates = [];
    foreach ($courses as $c) {
        $course_id = $c['id'];
        
        // Total lessons in this course
        $tStmt = $pdo->prepare("SELECT COUNT(*) FROM `lessons` WHERE course_id = ?");
        $tStmt->execute([$course_id]);
        $total = $tStmt->fetchColumn();
        
        // Completed lessons in this course
        $cStmt = $pdo->prepare("SELECT COUNT(DISTINCT lp.lesson_id) FROM `lesson_progress` lp 
            JOIN `lessons` l ON lp.lesson_id = l.id 
            WHERE lp.student_id = ? AND l.course_id = ?");
        $cStmt->execute([$student_id, $course_id]);
        $completed = $cStmt->fetchColumn();
        
        if ($total > 0 && $completed >= $total) {
            $eligible_certificates[] = [
                'course_title' => $c['title'],
                'date' => date('M d, Y')
            ];
        }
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
    <title>My Progress - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .cert-card {
            background: linear-gradient(135deg, hsl(38, 95%, 90%) 0%, hsl(245, 82%, 95%) 100%);
            border: 3px dashed var(--secondary);
            border-radius: var(--border-radius-lg);
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--box-shadow-hover);
        }
        .cert-ribbon {
            position: absolute;
            top: 20px;
            right: -30px;
            background-color: var(--secondary);
            color: #ffffff;
            padding: 8px 30px;
            transform: rotate(45deg);
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
        }
        .section-box {
            margin-top: 30px;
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
                <li><a href="course_view.php" class="sidebar-link">📚 My Courses</a></li>
                <li><a href="assignments.php" class="sidebar-link">📝 My Assignments</a></li>
                <li><a href="progress.php" class="sidebar-link active">🏆 My Progress</a></li>
                <li><a href="feedback.php" class="sidebar-link">💬 Teacher Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <h2>My Progress & Awards 🏆</h2>
                    <p style="color: var(--text-muted);">See how many stars, lessons, and certificates you have won!</p>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">⭐</div>
                    <div>
                        <div class="stat-num"><?php echo $stars; ?></div>
                        <div class="stat-label">Total Stars</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">📖</div>
                    <div>
                        <div class="stat-num"><?php echo $lessons_count; ?></div>
                        <div class="stat-label">Lessons Finished</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon secondary">📝</div>
                    <div>
                        <div class="stat-num"><?php echo $quizzes_count; ?></div>
                        <div class="stat-label">Quizzes Completed</div>
                    </div>
                </div>
            </div>

            <!-- Certificate of Completion Section (Gamified Reward) -->
            <?php if (count($eligible_certificates) > 0): ?>
                <div class="section-box">
                    <h3 style="margin-bottom: 15px;">🎓 My Certificates</h3>
                    <div class="grid grid-2">
                        <?php foreach ($eligible_certificates as $cert): ?>
                            <div class="cert-card">
                                <div class="cert-ribbon">Winner!</div>
                                <span style="font-size: 3rem; display:block; margin-bottom:10px;">📜</span>
                                <h3 style="font-family:'Outfit'; font-weight:800; color:var(--dark); margin-bottom:5px;">CERTIFICATE OF ACHIEVEMENT</h3>
                                <p style="color: var(--text-muted); font-size:0.9rem; font-style:italic;">This proudly certifies that</p>
                                <h2 style="color: var(--primary); margin: 10px 0; font-family:'Outfit';"><?php echo htmlspecialchars($full_name); ?></h2>
                                <p style="color: var(--text-muted); font-size:0.95rem; max-width: 320px; margin: 0 auto;">has successfully completed all lessons in</p>
                                <h4 style="font-size: 1.2rem; color: var(--dark); margin: 10px 0;"><?php echo htmlspecialchars($cert['course_title']); ?></h4>
                                <small style="display:block; margin-top:20px; font-weight:600; color:var(--text-muted);">Date Awarded: <?php echo $cert['date']; ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Logs / History Tables -->
            <div class="grid grid-2 section-box">
                <!-- Lessons logs -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📖 Completed Lessons History</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Lesson</th>
                                    <th>Subject</th>
                                    <th>Completed At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($completed_list) > 0): ?>
                                    <?php foreach ($completed_list as $row): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($row['lesson_title']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['course_title']); ?></td>
                                            <td><small><?php echo date('M d, Y H:i', strtotime($row['completed_at'])); ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: var(--text-muted);">Complete your first lesson to see history here!</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quiz Attempts Logs -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📝 Quiz Score Log</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Quiz</th>
                                    <th>Subject</th>
                                    <th>Score</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($quiz_attempts) > 0): ?>
                                    <?php foreach ($quiz_attempts as $row): ?>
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
                                        <td colspan="4" style="text-align: center; color: var(--text-muted);">Take your first quiz to view scores here!</td>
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
