<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$error = '';
$success = '';

if ($course_id <= 0) {
    header("Location: courses.php");
    exit();
}

try {
    // Verify course belongs to this teacher
    $courseStmt = $pdo->prepare("SELECT * FROM `courses` WHERE id = ? AND created_by = ?");
    $courseStmt->execute([$course_id, $teacher_id]);
    $course = $courseStmt->fetch();

    if (!$course) {
        header("Location: courses.php");
        exit();
    }

    // Handle Lesson deletion
    if (isset($_GET['delete'])) {
        $delete_id = intval($_GET['delete']);
        $delStmt = $pdo->prepare("DELETE FROM `lessons` WHERE id = ? AND course_id = ?");
        $delStmt->execute([$delete_id, $course_id]);
        $success = 'Lesson deleted successfully!';
    }

    // Handle Lesson Creation / Updates
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $lesson_id = isset($_POST['lesson_id']) ? intval($_POST['lesson_id']) : 0;
        $title = trim($_POST['title'] ?? '');
        $content_text = trim($_POST['content_text'] ?? '');
        $video_url = trim($_POST['video_url'] ?? '');
        $sign_video_url = trim($_POST['sign_video_url'] ?? '');
        // Apply default placeholder URLs if none provided
        if (empty($video_url)) {
            $video_url = 'https://www.youtube.com/watch?v=placeholder';
        }
        if (empty($sign_video_url)) {
            $sign_video_url = 'https://www.youtube.com/watch?v=placeholder_sign';
        }
        $captions_text = trim($_POST['captions_text'] ?? '');
        $image_url = trim($_POST['image_url'] ?? '');
        $animation_url = trim($_POST['animation_url'] ?? '');
        // Apply default placeholder URLs if none provided
        if (empty($video_url)) {
            $video_url = 'https://www.youtube.com/watch?v=placeholder';
        }
        if (empty($sign_video_url)) {
            $sign_video_url = 'https://www.youtube.com/watch?v=placeholder_sign';
        }
        if (empty($animation_url)) {
            $animation_url = 'https://example.com/placeholder_animation.gif';
        }


        if (empty($title)) {
            $error = 'Lesson title is required.';
        } else {
            if ($lesson_id > 0) {
                // Update
                $stmt = $pdo->prepare("UPDATE `lessons` SET title = ?, content_text = ?, video_url = ?, sign_video_url = ?, captions_text = ?, image_url = ? WHERE id = ? AND course_id = ?");
                $stmt->execute([$title, $content_text, $video_url, $sign_video_url, $captions_text, $image_url, $lesson_id, $course_id]);
                $success = 'Lesson updated successfully!';
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO `lessons` (course_id, title, content_text, video_url, sign_video_url, captions_text, image_url, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$course_id, $title, $content_text, $video_url, $sign_video_url, $captions_text, $image_url, $teacher_id]);
                $success = 'New lesson added successfully!';
            }
        }
    }

    // Fetch lessons for this course
    $stmt = $pdo->prepare("SELECT * FROM `lessons` WHERE course_id = ? ORDER BY id ASC");
    $stmt->execute([$course_id]);
    $lessons = $stmt->fetchAll();

} catch (\PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Edit Lesson details
$edit_lesson = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    foreach ($lessons as $l) {
        if ($l['id'] == $edit_id) {
            $edit_lesson = $l;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Lessons: <?php echo htmlspecialchars($course['title']); ?> - LearnDeaf</title>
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
                <li><a href="courses.php" class="sidebar-link active">📚 Manage Courses</a></li>
                <li><a href="assignments.php" class="sidebar-link">📝 Manage Assignments</a></li>
                <li><a href="quizzes.php" class="sidebar-link">✍️ Quizzes & MCQs</a></li>
                <li><a href="feedback.php" class="sidebar-link">💬 Chat & Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <a href="courses.php" style="font-weight: 600;">&larr; Back to Subjects</a>
                    <h2 style="margin-top:10px;">Subject: <?php echo htmlspecialchars($course['title']); ?> 🎬</h2>
                    <p style="color: var(--text-muted);">Upload lessons, link sign-language YouTube translations, and write transcripts.</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><span>✅</span> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><span>⚠️</span> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="grid grid-2" style="align-items: start; grid-template-columns: 1.1fr 0.9fr;">
                
                <!-- Left Panel: Lesson List -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📖 Lessons Uploaded</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Video URLs</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($lessons) > 0): ?>
                                    <?php foreach ($lessons as $l): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($l['title']); ?></strong>
                                            </td>
                                            <td>
                                                <div style="font-size:0.8rem;">
                                                    <span style="color:var(--primary); font-weight:600;">Standard:</span> <?php echo !empty($l['video_url']) ? '✅' : '❌'; ?><br>
                                                    <span style="color:var(--secondary); font-weight:600;">Sign Language:</span> <?php echo !empty($l['sign_video_url']) ? '✅' : '❌'; ?>
                                                </div>
                                            </td>
                                            <td style="white-space: nowrap;">
                                                <a href="lessons.php?course_id=<?php echo $course_id; ?>&edit=<?php echo $l['id']; ?>" class="btn btn-light btn-sm" style="padding: 6px 12px; font-size:0.8rem;">✏️ Edit</a>
                                                <a href="lessons.php?course_id=<?php echo $course_id; ?>&delete=<?php echo $l['id']; ?>" class="btn btn-danger btn-sm" style="padding: 6px 12px; font-size:0.8rem;" onclick="return confirm('Are you sure you want to delete this lesson?')">🗑 Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: var(--text-muted);">No lessons created yet. Create the first lesson!</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right Panel: Create/Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <?php echo $edit_lesson ? '✏️ Edit Lesson' : '➕ Add Lesson to Course'; ?>
                        </h3>
                    </div>
                    <form action="lessons.php?course_id=<?php echo $course_id; ?>" method="POST">
                        <input type="hidden" name="lesson_id" value="<?php echo $edit_lesson ? $edit_lesson['id'] : 0; ?>">
                        
                        <div class="form-group">
                            <label for="title" class="form-label">Lesson Title *</label>
                            <input type="text" name="title" id="title" class="form-input" placeholder="e.g. Lesson 1: Alphabets A to G" required value="<?php echo $edit_lesson ? htmlspecialchars($edit_lesson['title']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="video_url" class="form-label">Standard Lesson Video URL (YouTube/Embed)</label>
                            <input type="url" name="video_url" id="video_url" class="form-input" placeholder="e.g. https://www.youtube.com/watch?v=..." value="<?php echo $edit_lesson ? htmlspecialchars($edit_lesson['video_url']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="sign_video_url" class="form-label">Sign Language Interpreter Video URL (YouTube/Embed)</label>
                            <input type="url" name="sign_video_url" id="sign_video_url" class="form-input" placeholder="e.g. https://www.youtube.com/watch?v=..." value="<?php echo $edit_lesson ? htmlspecialchars($edit_lesson['sign_video_url']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="captions_text" class="form-label">Subtitles / Sign Explanations (Captions Box)</label>
                            <textarea name="captions_text" id="captions_text" class="form-input" style="height: 90px; resize: none;" placeholder="Explain the signs here. Subtitles appear clearly below both videos..."><?php echo $edit_lesson ? htmlspecialchars($edit_lesson['captions_text']) : ''; ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="content_text" class="form-label">Lesson Notes / Written Explanations</label>
                            <textarea name="content_text" id="content_text" class="form-input" style="height: 120px; resize: none;" placeholder="Write detailed lesson descriptions or tips for students and parents..."><?php echo $edit_lesson ? htmlspecialchars($edit_lesson['content_text']) : ''; ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="image_url" class="form-label">Visual Support Image URL (Optional)</label>
                            <input type="text" name="image_url" id="image_url" class="form-input" placeholder="e.g. https://images.org/handsign.jpg" value="<?php echo $edit_lesson ? htmlspecialchars($edit_lesson['image_url']) : ''; ?>">
                        </div>

                        <div class="flex justify-between align-center" style="margin-top: 20px;">
                            <?php if ($edit_lesson): ?>
                                <a href="lessons.php?course_id=<?php echo $course_id; ?>" class="btn btn-light">Cancel Edit</a>
                            <?php else: ?>
                                <div></div>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary">
                                <?php echo $edit_lesson ? 'Save Lesson Changes' : 'Publish Lesson'; ?>
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </main>
    </div>

</body>
</html>
