<?php
// student/assignment_submit.php – submit an assignment (video/file upload or visual quiz)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/session.php';
require_role('student');

$studentId = current_user_id();
$assignmentId = $_GET['assignment_id'] ?? null;
if (!$assignmentId) {
    header('Location: assignments.php');
    exit();
}

// Fetch assignment details
$stmt = $pdo->prepare('SELECT a.*, l.title AS lesson_title, c.title AS course_title FROM assignments a JOIN lessons l ON a.lesson_id = l.id JOIN courses c ON l.course_id = c.id WHERE a.id = ? AND a.student_id = ?');
$stmt->execute([$assignmentId, $studentId]);
$assignment = $stmt->fetch();
if (!$assignment) {
    echo '<p>Assignment not found or not assigned to you.</p>';
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($assignment['type'] === 'visual_quiz') {
        // Expect answers as array of selected option indexes
        $answers = $_POST['answer'] ?? [];
        // Retrieve stored quiz JSON
        $stmtQuiz = $pdo->prepare('SELECT quiz_json FROM assignment_contents WHERE assignment_id = ?');
        $stmtQuiz->execute([$assignmentId]);
        $row = $stmtQuiz->fetch();
        $quiz = json_decode($row['quiz_json'] ?? '[]', true);
        $score = 0;
        foreach ($quiz as $idx => $q) {
            if (isset($answers[$idx]) && (int)$answers[$idx] === (int)$q['correct']) {
                $score++;
            }
        }
        $total = count($quiz);
        $grade = $total ? round(($score / $total) * 100, 2) : 0;
        // Store submission (grade only, no file)
        $stmtInsert = $pdo->prepare('INSERT INTO student_submissions (assignment_id, student_id, grade, feedback, submitted_at) VALUES (?, ?, ?, ?, NOW())');
        $stmtInsert->execute([$assignmentId, $studentId, $grade, "Quiz score: $score/$total");
        // Optional notification for parent (handled elsewhere)
        header('Location: ../student/assignments.php');
        exit();
    } else {
        // Expect file upload
        if (!isset($_FILES['file'])) {
            $error = 'Please select a file to upload.';
        } else {
            // Reuse upload logic (similar to upload.php) – simplified inline
            $allowed = ['video/mp4', 'video/webm', 'video/ogg', 'image/jpeg', 'image/png', 'application/pdf'];
            $maxSize = 100 * 1024 * 1024; // 100 MB
            $file = $_FILES['file'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Upload error code ' . $file['error'];
            } elseif ($file['size'] > $maxSize) {
                $error = 'File exceeds 100 MB limit.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                if (!in_array($mime, $allowed)) {
                    $error = 'Unsupported file type: ' . $mime;
                } else {
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $uniq = uniqid() . '.' . $ext;
                    $destDir = __DIR__ . '/../uploads/assignments';
                    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                    $dest = $destDir . '/' . $uniq;
                    if (!move_uploaded_file($file['tmp_name'], $dest)) {
                        $error = 'Failed to move uploaded file.';
                    } else {
                        $relativePath = 'uploads/assignments/' . $uniq;
                        // Store submission record
                        $stmtInsert = $pdo->prepare('INSERT INTO student_submissions (assignment_id, student_id, submission_path, submitted_at) VALUES (?, ?, ?, NOW())');
                        $stmtInsert->execute([$assignmentId, $studentId, $relativePath]);
                        // Notify parent (later)
                        header('Location: ../student/assignments.php');
                        exit();
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Assignment – LearnDeaf</title>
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
        <div class="topbar"><h2>Submit: <?=htmlspecialchars($assignment['title'])?></h2></div>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
        <?php endif; ?>
        <section class="card" style="margin-top:20px;">
            <div class="card-header"><h3>Assignment Details</h3></div>
            <div class="card-body">
                <p><strong>Course:</strong> <?=htmlspecialchars($assignment['course_title'])?></p>
                <p><strong>Lesson:</strong> <?=htmlspecialchars($assignment['lesson_title'])?></p>
                <p><strong>Description:</strong> <?=nl2ff(htmlspecialchars($assignment['description']))?></p>
                <?php if ($assignment['type'] === 'visual_quiz'): ?>
                    <?php
                    $stmtQuiz = $pdo->prepare('SELECT quiz_json FROM assignment_contents WHERE assignment_id = ?');
                    $stmtQuiz->execute([$assignmentId]);
                    $quizRow = $stmtQuiz->fetch();
                    $quiz = json_decode($quizRow['quiz_json'] ?? '[]', true);
                    ?>
                    <form method="post">
                        <?php foreach ($quiz as $i => $q): ?>
                            <div class="mb-3">
                                <p><strong>Q<?= $i+1 ?>:</strong> <?=htmlspecialchars($q['question'])?></p>
                                <?php foreach ($q['options'] as $optIdx => $opt): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="answer[<?= $i ?>]" value="<?= $optIdx ?>" required>
                                        <label class="form-check-label"><?=htmlspecialchars($opt)?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-primary">Submit Quiz</button>
                    </form>
                <?php else: ?>
                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label" for="file">Upload File (video, image, PDF)</label>
                            <input type="file" name="file" id="file" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Assignment</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
