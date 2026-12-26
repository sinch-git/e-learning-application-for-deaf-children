<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Course deletion
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM `courses` WHERE id = ? AND created_by = ?");
        $stmt->execute([$delete_id, $teacher_id]);
        $success = 'Subject deleted successfully!';
    } catch (\PDOException $e) {
        $error = 'Error deleting subject: ' . $e->getMessage();
    }
}

// Handle Course creation/updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($title)) {
        $error = 'Subject title is required.';
    } else {
        try {
            if ($course_id > 0) {
                // Update
                $stmt = $pdo->prepare("UPDATE `courses` SET title = ?, description = ? WHERE id = ? AND created_by = ?");
                $stmt->execute([$title, $description, $course_id, $teacher_id]);
                $success = 'Subject updated successfully!';
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO `courses` (title, description, created_by, status) VALUES (?, ?, ?, 'approved')");
                $stmt->execute([$title, $description, $teacher_id]);
                $success = 'New subject added successfully!';
            }
        } catch (\PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get all courses created by this teacher
try {
    $stmt = $pdo->prepare("SELECT c.*, 
        (SELECT COUNT(*) FROM `lessons` l WHERE l.course_id = c.id) as lesson_count,
        (SELECT COUNT(*) FROM `quizzes` q WHERE q.course_id = c.id) as quiz_count
        FROM `courses` c 
        WHERE c.created_by = ?
        ORDER BY c.title ASC");
    $stmt->execute([$teacher_id]);
    $courses = $stmt->fetchAll();
} catch (\PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Edit Course Details
$edit_course = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    foreach ($courses as $c) {
        if ($c['id'] == $edit_id) {
            $edit_course = $c;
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
    <title>Manage Courses - LearnDeaf</title>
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
                    <h2>Manage Subjects & Courses 📚</h2>
                    <p style="color: var(--text-muted);">Create new learning paths and upload dual sign-language video lessons.</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><span>✅</span> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><span>⚠️</span> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="grid grid-2" style="align-items: start;">
                
                <!-- Left panel: List subjects -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📚 Course List</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Lessons</th>
                                    <th>Quizzes</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($courses) > 0): ?>
                                    <?php foreach ($courses as $c): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($c['title']); ?></strong>
                                                <p style="font-size:0.8rem; color:var(--text-muted); margin-top:2px;">
                                                    <?php echo htmlspecialchars(substr($c['description'], 0, 60)) . (strlen($c['description']) > 60 ? '...' : ''); ?>
                                                </p>
                                            </td>
                                            <td><span class="badge badge-primary"><?php echo $c['lesson_count']; ?></span></td>
                                            <td><span class="badge badge-warning"><?php echo $c['quiz_count']; ?></span></td>
                                            <td style="white-space: nowrap;">
                                                <a href="lessons.php?course_id=<?php echo $c['id']; ?>" class="btn btn-primary btn-sm" style="padding: 6px 12px; font-size:0.8rem;">🎬 Lessons</a>
                                                <a href="courses.php?edit=<?php echo $c['id']; ?>" class="btn btn-light btn-sm" style="padding: 6px 12px; font-size:0.8rem;">✏️ Edit</a>
                                                <a href="courses.php?delete=<?php echo $c['id']; ?>" class="btn btn-danger btn-sm" style="padding: 6px 12px; font-size:0.8rem;" onclick="return confirm('Are you sure you want to delete this course and all its lessons?')">🗑 Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: var(--text-muted);">No courses found. Add a subject using the form.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right panel: Create / Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <?php echo $edit_course ? '✏️ Edit Subject Detail' : '➕ Add New Subject'; ?>
                        </h3>
                    </div>
                    <form action="courses.php" method="POST">
                        <input type="hidden" name="course_id" value="<?php echo $edit_course ? $edit_course['id'] : 0; ?>">
                        
                        <div class="form-group">
                            <label for="title" class="form-label">Subject Title *</label>
                            <input type="text" name="title" id="title" class="form-input" placeholder="e.g. Basic Sign Language" required value="<?php echo $edit_course ? htmlspecialchars($edit_course['title']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="description" class="form-label">Description</label>
                            <textarea name="description" id="description" class="form-input" style="height: 120px; resize: none;" placeholder="Explain what the children will learn in this subject..."><?php echo $edit_course ? htmlspecialchars($edit_course['description']) : ''; ?></textarea>
                        </div>

                        <div class="flex justify-between align-center" style="margin-top: 20px;">
                            <?php if ($edit_course): ?>
                                <a href="courses.php" class="btn btn-light">Cancel Edit</a>
                            <?php else: ?>
                                <div></div>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary">
                                <?php echo $edit_course ? 'Save Subject Details' : 'Create Subject'; ?>
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </main>
    </div>

</body>
</html>
