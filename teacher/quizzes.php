<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
$error = '';
$success = '';

try {
    // 1. Fetch Courses for dropdowns
    $coursesStmt = $pdo->prepare("SELECT id, title FROM `courses` WHERE created_by = ? ORDER BY title ASC");
    $coursesStmt->execute([$teacher_id]);
    $courses = $coursesStmt->fetchAll();

    // 2. DETAILED QUIZ QUESTIONS BUILDER
    if ($quiz_id > 0) {
        // Verify quiz ownership
        $quizStmt = $pdo->prepare("SELECT q.*, c.title as course_title FROM `quizzes` q JOIN `courses` c ON q.course_id = c.id WHERE q.id = ? AND q.created_by = ?");
        $quizStmt->execute([$quiz_id, $teacher_id]);
        $quiz = $quizStmt->fetch();

        if (!$quiz) {
            header("Location: quizzes.php");
            exit();
        }

        // Handle Question deletion
        if (isset($_GET['delete_question'])) {
            $delete_q_id = intval($_GET['delete_question']);
            $delQ = $pdo->prepare("DELETE FROM `questions` WHERE id = ? AND quiz_id = ?");
            $delQ->execute([$delete_q_id, $quiz_id]);
            $success = 'Question deleted successfully!';
        }

        // Handle Question Creation / Updates
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_question'])) {
            $question_id = isset($_POST['question_id']) ? intval($_POST['question_id']) : 0;
            $question_text = trim($_POST['question_text'] ?? '');
            $question_image = trim($_POST['question_image'] ?? '');
            $option_a = trim($_POST['option_a'] ?? '');
            $option_b = trim($_POST['option_b'] ?? '');
            $option_c = trim($_POST['option_c'] ?? '');
            $option_d = trim($_POST['option_d'] ?? '');
            $correct_option = trim($_POST['correct_option'] ?? 'A');

            if (empty($question_text) || empty($option_a) || empty($option_b) || empty($option_c) || empty($option_d)) {
                $error = 'All question fields are required.';
            } else {
                if ($question_id > 0) {
                    $updateStmt = $pdo->prepare("UPDATE `questions` SET question_text = ?, question_image = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_option = ? WHERE id = ? AND quiz_id = ?");
                    $updateStmt->execute([$question_text, $question_image, $option_a, $option_b, $option_c, $option_d, $correct_option, $question_id, $quiz_id]);
                    $success = 'Question updated successfully!';
                } else {
                    $insertStmt = $pdo->prepare("INSERT INTO `questions` (quiz_id, question_text, question_image, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $insertStmt->execute([$quiz_id, $question_text, $question_image, $option_a, $option_b, $option_c, $option_d, $correct_option]);
                    $success = 'New question added successfully!';
                }
            }
        }

        // Fetch Questions for this Quiz
        $questionsStmt = $pdo->prepare("SELECT * FROM `questions` WHERE quiz_id = ? ORDER BY id ASC");
        $questionsStmt->execute([$quiz_id]);
        $questions = $questionsStmt->fetchAll();

        // Edit Question loader
        $edit_question = null;
        if (isset($_GET['edit_question'])) {
            $edit_q_id = intval($_GET['edit_question']);
            foreach ($questions as $q) {
                if ($q['id'] == $edit_q_id) {
                    $edit_question = $q;
                    break;
                }
            }
        }

    } else {
        // 3. MAIN QUIZ MANAGEMENT PANEL
        // Handle Quiz deletion
        if (isset($_GET['delete_quiz'])) {
            $delete_quiz_id = intval($_GET['delete_quiz']);
            $delQuiz = $pdo->prepare("DELETE FROM `quizzes` WHERE id = ? AND created_by = ?");
            $delQuiz->execute([$delete_quiz_id, $teacher_id]);
            $success = 'Quiz deleted successfully!';
        }

        // Handle Quiz Creation
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_quiz'])) {
            $quiz_title = trim($_POST['title'] ?? '');
            $video_instructions_url = trim($_POST['video_instructions_url'] ?? '');
            // Apply default placeholder URLs if none provided
            if (empty($video_instructions_url)) {
                $video_instructions_url = 'https://www.youtube.com/watch?v=placeholder';
            }
            $c_id = intval($_POST['course_id'] ?? 0);
            $l_id = isset($_POST['lesson_id']) && $_POST['lesson_id'] !== '' ? intval($_POST['lesson_id']) : null;

            if (empty($quiz_title) || $c_id <= 0) {
                $error = 'Quiz title and Subject are required.';
            } else {
                $insQuiz = $pdo->prepare("INSERT INTO `quizzes` (course_id, lesson_id, title, video_instructions_url, created_by) VALUES (?, ?, ?, ?, ?)");
                $insQuiz->execute([$c_id, $l_id, $quiz_title, $video_instructions_url, $teacher_id]);
                $success = 'New quiz created! Click "Manage Questions" below to add MCQs.';
            }
        }

        // Fetch all Quizzes created by this teacher
        $quizzesStmt = $pdo->prepare("SELECT q.*, c.title as course_title, 
            (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.id) as question_count
            FROM `quizzes` q
            JOIN `courses` c ON q.course_id = c.id
            WHERE q.created_by = ?
            ORDER BY q.created_at DESC");
        $quizzesStmt->execute([$teacher_id]);
        $quizzes = $quizzesStmt->fetchAll();
    }

} catch (\PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
                <li><a href="courses.php" class="sidebar-link">📚 Manage Courses</a></li>
                <li><a href="assignments.php" class="sidebar-link">📝 Manage Assignments</a></li>
                <li><a href="quizzes.php" class="sidebar-link active">✍️ Quizzes & MCQs</a></li>
                <li><a href="feedback.php" class="sidebar-link">💬 Chat & Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            
            <?php if ($quiz_id > 0): ?>
                <!-- DETAILED QUIZ QUESTIONS BUILDER -->
                <div class="topbar">
                    <div>
                        <a href="quizzes.php" style="font-weight: 600;">&larr; Back to Quizzes</a>
                        <h2 style="margin-top:10px;">Questions in: <?php echo htmlspecialchars($quiz['title']); ?> 📝</h2>
                        <p style="color: var(--text-muted);">Subject: <?php echo htmlspecialchars($quiz['course_title']); ?></p>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><span>✅</span> <?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><span>⚠️</span> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="grid grid-2" style="align-items: start; grid-template-columns: 1.15fr 0.85fr;">
                    
                    <!-- Left: Questions list -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">🎯 MCQ Questions (<?php echo count($questions); ?> total)</h3>
                        </div>
                        <div class="grid" style="grid-template-columns: 1fr; gap: 15px;">
                            <?php if (count($questions) > 0): ?>
                                <?php foreach ($questions as $index => $q): ?>
                                    <div class="card" style="border: 1px solid var(--border-color); padding: 18px;">
                                        <div class="flex justify-between align-center" style="margin-bottom: 10px;">
                                            <span style="font-weight: 700; color:var(--primary);">Question <?php echo $index + 1; ?></span>
                                            <div>
                                                <a href="quizzes.php?quiz_id=<?php echo $quiz_id; ?>&edit_question=<?php echo $q['id']; ?>" class="btn btn-light btn-sm" style="padding: 4px 8px; font-size:0.75rem;">✏️ Edit</a>
                                                <a href="quizzes.php?quiz_id=<?php echo $quiz_id; ?>&delete_question=<?php echo $q['id']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size:0.75rem;" onclick="return confirm('Delete this question?')">🗑 Delete</a>
                                            </div>
                                        </div>
                                        <h4 style="margin-bottom: 10px;"><?php echo htmlspecialchars($q['question_text']); ?></h4>
                                        
                                        <?php if (!empty($q['question_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($q['question_image']); ?>" style="max-height:100px; border-radius:8px; margin-bottom:10px; display:block;" alt="Helper visual">
                                        <?php endif; ?>

                                        <div class="grid grid-2" style="font-size:0.85rem; gap: 8px;">
                                            <div style="padding: 6px 10px; border-radius: 4px; background-color: <?php echo $q['correct_option'] === 'A' ? 'var(--success-light)' : 'var(--bg-main)'; ?>"><strong>A:</strong> <?php echo htmlspecialchars($q['option_a']); ?></div>
                                            <div style="padding: 6px 10px; border-radius: 4px; background-color: <?php echo $q['correct_option'] === 'B' ? 'var(--success-light)' : 'var(--bg-main)'; ?>"><strong>B:</strong> <?php echo htmlspecialchars($q['option_b']); ?></div>
                                            <div style="padding: 6px 10px; border-radius: 4px; background-color: <?php echo $q['correct_option'] === 'C' ? 'var(--success-light)' : 'var(--bg-main)'; ?>"><strong>C:</strong> <?php echo htmlspecialchars($q['option_c']); ?></div>
                                            <div style="padding: 6px 10px; border-radius: 4px; background-color: <?php echo $q['correct_option'] === 'D' ? 'var(--success-light)' : 'var(--bg-main)'; ?>"><strong>D:</strong> <?php echo htmlspecialchars($q['option_d']); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="color: var(--text-muted); text-align: center; padding: 20px;">No questions added yet. Use the builder on the right.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right: Add/Edit Question Form -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <?php echo $edit_question ? '✏️ Edit MCQ Question' : '➕ Create MCQ Question'; ?>
                            </h3>
                        </div>
                        <form action="quizzes.php?quiz_id=<?php echo $quiz_id; ?>" method="POST">
                            <input type="hidden" name="question_id" value="<?php echo $edit_question ? $edit_question['id'] : 0; ?>">
                            
                            <div class="form-group">
                                <label for="question_text" class="form-label">Question Text *</label>
                                <textarea name="question_text" id="question_text" class="form-input" style="height: 70px; resize: none;" required placeholder="e.g. Which letter hand sign is shown below?"><?php echo $edit_question ? htmlspecialchars($edit_question['question_text']) : ''; ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="question_image" class="form-label">Visual Illustration Image URL (e.g. URL to handsign image)</label>
                                <input type="url" name="question_image" id="question_image" class="form-input" placeholder="e.g. https://images.com/handsign_a.png" value="<?php echo $edit_question ? htmlspecialchars($edit_question['question_image']) : ''; ?>">
                            </div>

                            <div class="grid grid-2" style="gap:10px;">
                                <div class="form-group">
                                    <label for="option_a" class="form-label">Option A *</label>
                                    <input type="text" name="option_a" id="option_a" class="form-input" required value="<?php echo $edit_question ? htmlspecialchars($edit_question['option_a']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label for="option_b" class="form-label">Option B *</label>
                                    <input type="text" name="option_b" id="option_b" class="form-input" required value="<?php echo $edit_question ? htmlspecialchars($edit_question['option_b']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label for="option_c" class="form-label">Option C *</label>
                                    <input type="text" name="option_c" id="option_c" class="form-input" required value="<?php echo $edit_question ? htmlspecialchars($edit_question['option_c']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label for="option_d" class="form-label">Option D *</label>
                                    <input type="text" name="option_d" id="option_d" class="form-input" required value="<?php echo $edit_question ? htmlspecialchars($edit_question['option_d']) : ''; ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="correct_option" class="form-label">Correct Option *</label>
                                <select name="correct_option" id="correct_option" class="form-input form-select" required>
                                    <option value="A" <?php echo ($edit_question && $edit_question['correct_option'] === 'A') ? 'selected' : ''; ?>>Option A</option>
                                    <option value="B" <?php echo ($edit_question && $edit_question['correct_option'] === 'B') ? 'selected' : ''; ?>>Option B</option>
                                    <option value="C" <?php echo ($edit_question && $edit_question['correct_option'] === 'C') ? 'selected' : ''; ?>>Option C</option>
                                    <option value="D" <?php echo ($edit_question && $edit_question['correct_option'] === 'D') ? 'selected' : ''; ?>>Option D</option>
                                </select>
                            </div>

                            <div class="flex justify-between align-center" style="margin-top: 20px;">
                                <?php if ($edit_question): ?>
                                    <a href="quizzes.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-light">Cancel Edit</a>
                                <?php else: ?>
                                    <div></div>
                                <?php endif; ?>
                                <button type="submit" name="save_question" class="btn btn-primary">Save Question</button>
                            </div>
                        </form>
                    </div>

                </div>

            <?php else: ?>
                <!-- MAIN QUIZ MANAGEMENT PANEL -->
                <div class="topbar">
                    <div>
                        <h2>Manage Quizzes & Assessments ✍️</h2>
                        <p style="color: var(--text-muted);">Prepare quizzes and configure visual questions to evaluate your students.</p>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><span>✅</span> <?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><span>⚠️</span> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="grid grid-2" style="align-items: start;">
                    
                    <!-- Left: Quizzes list -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📝 Quizzes Overview</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Quiz Title</th>
                                        <th>Subject</th>
                                        <th>Questions</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($quizzes) > 0): ?>
                                        <?php foreach ($quizzes as $q): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($q['title']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($q['course_title']); ?></td>
                                                <td><span class="badge badge-primary"><?php echo $q['question_count']; ?></span></td>
                                                <td style="white-space: nowrap;">
                                                    <a href="quizzes.php?quiz_id=<?php echo $q['id']; ?>" class="btn btn-primary btn-sm" style="padding: 6px 12px; font-size:0.8rem;">🎯 Edit Questions</a>
                                                    <a href="quizzes.php?delete_quiz=<?php echo $q['id']; ?>" class="btn btn-danger btn-sm" style="padding: 6px 12px; font-size:0.8rem;" onclick="return confirm('Delete this quiz and all its questions?')">🗑 Delete</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: var(--text-muted);">No quizzes found. Prepare a quiz using the form on the right.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right: Add Quiz Form -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">➕ Create Quiz</h3>
                        </div>
                        <form action="quizzes.php" method="POST">
                            
                            <div class="form-group">
                                <label for="title" class="form-label">Quiz Title *</label>
                                <input type="text" name="title" id="title" class="form-input" placeholder="e.g. Alphabets A-G Quiz" required>
                            </div>

                            <div class="form-group">
                                <label for="course_id" class="form-label">Assign to Subject *</label>
                                <select name="course_id" id="course_id" class="form-input form-select" required>
                                    <option value="">-- Choose Subject --</option>
                                    <?php foreach ($courses as $c): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button type="submit" name="save_quiz" class="btn btn-primary" style="width:100%; margin-top:20px;">Create Quiz</button>
                        </form>
                    </div>

                </div>
            <?php endif; ?>

        </main>
    </div>

</body>
</html>
