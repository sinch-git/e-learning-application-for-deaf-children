<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$error = '';
$success = '';

// Helper to extract YouTube video ID for previewing instructions
function getEmbedUrl($url) {
    if (empty($url)) return '';
    if (strpos($url, 'youtube.com/embed/') !== false) {
        return $url;
    }
    if (strpos($url, 'youtube.com/watch?v=') !== false) {
        parse_str(parse_url($url, PHP_URL_QUERY), $vars);
        return 'https://www.youtube.com/embed/' . ($vars['v'] ?? '');
    }
    if (strpos($url, 'youtu.be/') !== false) {
        $parts = explode('youtu.be/', $url);
        return 'https://www.youtube.com/embed/' . end($parts);
    }
    return $url;
}

// Handle Assignment creation or update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_assignment'])) {
    $assignment_id = isset($_POST['assignment_id']) ? intval($_POST['assignment_id']) : 0;
    $course_id = intval($_POST['course_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $video_instructions_url = trim($_POST['video_instructions_url'] ?? '');
    $due_date = trim($_POST['due_date'] ?? '');
    
    // Apply default placeholder for video instructions if not provided
    if (empty($video_instructions_url)) {
        $video_instructions_url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'; // placeholder video
    }
    $allowed_submission = trim($_POST['allowed_submission'] ?? 'any');
    // Validation for allowed_submission optional, default to 'any'
    $validMethods = ['any', 'text', 'image', 'video'];
    if (!in_array($allowed_submission, $validMethods)) {
        $error = 'Invalid allowed submission method.';
    } else if (empty($title) || $course_id <= 0 || empty($description)) {
        $error = 'Subject, Title, and Description are required.';
    } else {
        try {
            $formatted_due_date = !empty($due_date) ? date('Y-m-d H:i:s', strtotime($due_date)) : null;
            if ($assignment_id > 0) {
                $stmt->execute([$course_id, $title, $description, $video_instructions_url, $formatted_due_date, $assignment_id, $teacher_id]);
                $success = 'Assignment updated successfully!';
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO `assignments` (course_id, title, description, video_instructions_url, due_date, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$course_id, $title, $description, $video_instructions_url, $formatted_due_date, $teacher_id]);
                $success = 'New assignment assigned successfully!';
            }
        } catch (\PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle Assignment deletion
if (isset($_GET['delete_assignment'])) {
    $delete_id = intval($_GET['delete_assignment']);
    try {
        $stmt = $pdo->prepare("DELETE FROM `assignments` WHERE id = ? AND created_by = ?");
        $stmt->execute([$delete_id, $teacher_id]);
        $success = 'Assignment deleted successfully!';
    } catch (\PDOException $e) {
        $error = 'Error deleting assignment: ' . $e->getMessage();
    }
}

// Handle grading submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission'])) {
    $submission_id = intval($_POST['submission_id'] ?? 0);
    $marks = isset($_POST['marks']) && $_POST['marks'] !== '' ? intval($_POST['marks']) : null;
    $feedback_text = trim($_POST['feedback'] ?? '');

    if ($submission_id <= 0 || $marks === null) {
        $error = 'Submission ID and marks are required for grading.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE `assignment_submissions` SET marks = ?, feedback = ?, graded_by = ?, graded_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$marks, $feedback_text, $teacher_id, $submission_id]);
            
            // Get student info for notification
            $studentStmt = $pdo->prepare("SELECT sub.student_id, a.title FROM `assignment_submissions` sub JOIN `assignments` a ON sub.assignment_id = a.id WHERE sub.id = ?");
            $studentStmt->execute([$submission_id]);
            $sub_info = $studentStmt->fetch();
            
            if ($sub_info) {
                // Add notification for the student
                $notifStmt = $pdo->prepare("INSERT INTO `notifications` (user_id, title, message) VALUES (?, ?, ?)");
                $notifStmt->execute([
                    $sub_info['student_id'],
                    '📝 Assignment Graded!',
                    'Your submission for "' . $sub_info['title'] . '" has been graded. Marks: ' . $marks . '. Feedback: "' . substr($feedback_text, 0, 40) . '..."'
                ]);
            }
            
            $success = 'Submission graded successfully!';

            // Update overall progress for the student
            // Calculate total assignment marks
            $assignSumStmt = $pdo->prepare("SELECT COALESCE(SUM(marks),0) FROM `assignment_submissions` WHERE student_id = ?");
            $assignSumStmt->execute([$sub_info['student_id']]);
            $assignSum = $assignSumStmt->fetchColumn();
            // Calculate total quiz scores
            $quizSumStmt = $pdo->prepare("SELECT COALESCE(SUM(score),0) FROM `quiz_attempts` WHERE student_id = ?");
            $quizSumStmt->execute([$sub_info['student_id']]);
            $quizSum = $quizSumStmt->fetchColumn();
            $totalScore = $assignSum + $quizSum;
            // Upsert into overall_progress
            $upsertStmt = $pdo->prepare("INSERT INTO `overall_progress` (student_id, total_score) VALUES (?, ?) ON DUPLICATE KEY UPDATE total_score = VALUES(total_score), last_updated = CURRENT_TIMESTAMP");
            $upsertStmt->execute([$sub_info['student_id'], $totalScore]);
        } catch (\PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch teacher's courses
try {
    $coursesStmt = $pdo->prepare("SELECT id, title FROM `courses` WHERE created_by = ? ORDER BY title ASC");
    $coursesStmt->execute([$teacher_id]);
    $courses = $coursesStmt->fetchAll();
} catch (\PDOException $e) {
    $courses = [];
}

// Fetch all assignments created by this teacher
try {
    $assignmentsStmt = $pdo->prepare("SELECT a.*, c.title as course_title, 
        (SELECT COUNT(*) FROM `assignment_submissions` s WHERE s.assignment_id = a.id) as total_submissions,
        (SELECT COUNT(*) FROM `assignment_submissions` s WHERE s.assignment_id = a.id AND s.marks IS NULL) as pending_grading
        FROM `assignments` a 
        JOIN `courses` c ON a.course_id = c.id
        WHERE a.created_by = ? 
        ORDER BY a.created_at DESC");
    $assignmentsStmt->execute([$teacher_id]);
    $assignments = $assignmentsStmt->fetchAll();
} catch (\PDOException $e) {
    $assignments = [];
}

// Fetch submissions pending review / all submissions
try {
    $submissionsStmt = $pdo->prepare("SELECT s.*, u.full_name as student_name, a.title as assignment_title, c.title as course_title 
        FROM `assignment_submissions` s 
        JOIN `assignments` a ON s.assignment_id = a.id 
        JOIN `courses` c ON a.course_id = c.id 
        JOIN `users` u ON s.student_id = u.id 
        WHERE a.created_by = ? 
        ORDER BY s.marks ASC, s.submitted_at DESC");
    $submissionsStmt->execute([$teacher_id]);
    $submissions = $submissionsStmt->fetchAll();
} catch (\PDOException $e) {
    $submissions = [];
}

// Handle edit mode
$edit_assignment = null;
if (isset($_GET['edit_assignment'])) {
    $edit_id = intval($_GET['edit_assignment']);
    foreach ($assignments as $a) {
        if ($a['id'] == $edit_id) {
            $edit_assignment = $a;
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
    <title>Manage Assignments - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .submission-card {
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 20px;
            background-color: #ffffff;
            margin-bottom: 20px;
            transition: var(--transition);
        }
        .submission-card:hover {
            box-shadow: var(--box-shadow-hover);
        }
        .media-preview-box {
            background-color: var(--dark);
            border-radius: var(--border-radius-sm);
            margin: 15px 0;
            padding: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            max-height: 350px;
            overflow: hidden;
        }
        .media-preview-box img {
            max-width: 100%;
            max-height: 320px;
            object-fit: contain;
            border-radius: 4px;
        }
        .media-preview-box video {
            width: 100%;
            max-height: 320px;
            border-radius: 4px;
        }
        .tab-btn {
            background: none;
            border: none;
            font-family: var(--font-main);
            font-size: 1rem;
            font-weight: 600;
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            color: var(--text-muted);
            transition: var(--transition);
        }
        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        .tab-container {
            display: flex;
            gap: 15px;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 25px;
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
                <li><a href="courses.php" class="sidebar-link">📚 Manage Courses</a></li>
                <li><a href="assignments.php" class="sidebar-link active">📝 Manage Assignments</a></li>
                <li><a href="quizzes.php" class="sidebar-link">✍️ Quizzes & MCQs</a></li>
                <li><a href="feedback.php" class="sidebar-link">💬 Chat & Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <h2>Manage Assignments & Assessments 📝</h2>
                    <p style="color: var(--text-muted);">Assign coursework, request sign-language video submissions, and grade work.</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><span>✅</span> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><span>⚠️</span> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Navigation Tabs -->
            <div class="tab-container">
                <button class="tab-btn active" onclick="switchTab('tab-manage')">➕ Assign & Manage</button>
                <button class="tab-btn" onclick="switchTab('tab-grading')">🧒 Submissions & Grading (<?php echo count(array_filter($submissions, function($s) { return $s['marks'] === null; })); ?> Pending)</button>
            </div>

            <!-- Tab 1: Manage Assignments -->
            <div id="tab-manage" class="tab-content">
                <div class="grid grid-2" style="align-items: start; grid-template-columns: 1.1fr 0.9fr;">
                    
                    <!-- Assignments list -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📚 Active Assignments</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Subject</th>
                                        <th>Submissions</th>
                                        <th>Due Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($assignments) > 0): ?>
                                        <?php foreach ($assignments as $a): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($a['title']); ?></strong>
                                                    <?php if (!empty($a['video_instructions_url'])): ?>
                                                        <span title="Has Video Instructions">🤟🎥</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($a['course_title']); ?></td>
                                                <td>
                                                    <span class="badge badge-primary" title="Total Submitted"><?php echo $a['total_submissions']; ?></span>
                                                    <?php if ($a['pending_grading'] > 0): ?>
                                                        <span class="badge badge-warning" title="Pending Grading"><?php echo $a['pending_grading']; ?> ungraded</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <small style="font-weight: 600;">
                                                        <?php echo $a['due_date'] ? date('M d, Y H:i', strtotime($a['due_date'])) : 'No deadline'; ?>
                                                    </small>
                                                </td>
                                                <td style="white-space: nowrap;">
                                                    <a href="assignments.php?edit_assignment=<?php echo $a['id']; ?>" class="btn btn-light btn-sm" style="padding: 6px 12px; font-size:0.8rem;">✏️ Edit</a>
                                                    <a href="assignments.php?delete_assignment=<?php echo $a['id']; ?>" class="btn btn-danger btn-sm" style="padding: 6px 12px; font-size:0.8rem;" onclick="return confirm('Delete this assignment and all submissions?')">🗑 Delete</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 20px;">No assignments created yet. Complete the form to assign one.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Create/Edit Assignment Form -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <?php echo $edit_assignment ? '✏️ Edit Assignment Details' : '➕ Create New Assignment'; ?>
                            </h3>
                        </div>
                        <form action="assignments.php" method="POST">
                            <input type="hidden" name="assignment_id" value="<?php echo $edit_assignment ? $edit_assignment['id'] : 0; ?>">
                            
                            <div class="form-group">
                                <label for="course_id" class="form-label">Assign to Subject *</label>
                                <select name="course_id" id="course_id" class="form-input form-select" required>
                                    <option value="">-- Choose Subject --</option>
                                    <?php foreach ($courses as $c): ?>
                                        <option value="<?php echo $c['id']; ?>" <?php echo ($edit_assignment && $edit_assignment['course_id'] == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="title" class="form-label">Assignment Title *</label>
                                <input type="text" name="title" id="title" class="form-input" placeholder="e.g. Sign the alphabets H to L" required value="<?php echo $edit_assignment ? htmlspecialchars($edit_assignment['title']) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="description" class="form-label">Instructions / Written Description *</label>
                                <textarea name="description" id="description" class="form-input" style="height: 120px; resize: none;" required placeholder="Explain what the students need to do. Mention if they should record a video of their sign language gestures..."><?php echo $edit_assignment ? htmlspecialchars($edit_assignment['description']) : ''; ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="video_instructions_url" class="form-label">Sign Video Instructions Link (YouTube/Embed) - Optional</label>
                                <input type="url" name="video_instructions_url" id="video_instructions_url" class="form-input" placeholder="e.g. https://www.youtube.com/watch?v=..." value="<?php echo $edit_assignment ? htmlspecialchars($edit_assignment['video_instructions_url']) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="due_date" class="form-label">Due Date & Time (Optional)</label>
                                <input type="datetime-local" name="due_date" id="due_date" class="form-input" value="<?php echo ($edit_assignment && $edit_assignment['due_date']) ? date('Y-m-d\TH:i', strtotime($edit_assignment['due_date'])) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="allowed_submission" class="form-label">Allowed Submission Methods *</label>
                                <select name="allowed_submission" id="allowed_submission" class="form-input form-select" required>
                                    <option value="any" <?php echo $edit_assignment && $edit_assignment['allowed_submission']=='any' ? 'selected' : ''; ?>>Any (text, image, video)</option>
                                    <option value="text" <?php echo $edit_assignment && $edit_assignment['allowed_submission']=='text' ? 'selected' : ''; ?>>Text Only</option>
                                    <option value="image" <?php echo $edit_assignment && $edit_assignment['allowed_submission']=='image' ? 'selected' : ''; ?>>Image Only</option>
                                    <option value="video" <?php echo $edit_assignment && $edit_assignment['allowed_submission']=='video' ? 'selected' : ''; ?>>Video Only</option>
                                </select>
                            </div>

                            <div class="flex justify-between align-center" style="margin-top: 20px;">
                                <?php if ($edit_assignment): ?>
                                    <a href="assignments.php" class="btn btn-light">Cancel Edit</a>
                                <?php else: ?>
                                    <div></div>
                                <?php endif; ?>
                                <button type="submit" name="save_assignment" class="btn btn-primary">
                                    <?php echo $edit_assignment ? 'Save Assignment' : 'Assign to Students 🤟'; ?>
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>

            <!-- Tab 2: Submissions & Grading -->
            <div id="tab-grading" class="tab-content" style="display: none;">
                <h3 style="margin-bottom: 20px;">🧒 Student Submissions</h3>
                
                <?php if (count($submissions) > 0): ?>
                    <div class="grid" style="grid-template-columns: 1fr; gap: 20px;">
                        <?php foreach ($submissions as $sub): ?>
                            <div class="submission-card <?php echo $sub['marks'] === null ? 'pending' : 'graded'; ?>" style="<?php echo $sub['marks'] === null ? 'border-left: 5px solid var(--secondary);' : 'border-left: 5px solid var(--success);'; ?>">
                                <div class="flex justify-between align-center" style="margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                                    <div>
                                        <h4 style="margin: 0; color: var(--primary);"><?php echo htmlspecialchars($sub['student_name']); ?></h4>
                                        <small style="color: var(--text-muted);">
                                            Subject: <strong><?php echo htmlspecialchars($sub['course_title']); ?></strong> | 
                                            Assignment: <strong><?php echo htmlspecialchars($sub['assignment_title']); ?></strong>
                                        </small>
                                    </div>
                                    <div style="text-align: right;">
                                        <span class="badge <?php echo $sub['marks'] === null ? 'badge-warning' : 'badge-success'; ?>">
                                            <?php echo $sub['marks'] === null ? 'Ungraded' : 'Graded: ' . $sub['marks'] . ' pts'; ?>
                                        </span>
                                        <br>
                                        <small style="color: var(--text-muted);">Submitted: <?php echo date('M d, Y H:i', strtotime($sub['submitted_at'])); ?></small>
                                    </div>
                                </div>

                                <!-- Text Submission Content -->
                                <?php if (!empty($sub['submission_text'])): ?>
                                    <div style="background-color: var(--bg-main); padding: 15px; border-radius: var(--border-radius-sm); margin-bottom: 15px;">
                                        <strong>Student Message/Response:</strong>
                                        <p style="margin-top: 5px; white-space: pre-wrap; font-size: 0.95rem;"><?php echo htmlspecialchars($sub['submission_text']); ?></p>
                                    </div>
                                <?php endif; ?>

                                <!-- Uploaded File Support -->
                                <?php if (!empty($sub['submission_file'])): ?>
                                    <?php 
                                    $filePath = '../' . $sub['submission_file'];
                                    $fileExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                                    $isImage = in_array($fileExt, ['png', 'jpg', 'jpeg', 'gif']);
                                    $isVideo = in_array($fileExt, ['mp4', 'webm', 'ogg', 'mov']);
                                    ?>
                                    <div style="margin-bottom: 15px;">
                                        <strong>Uploaded Response File:</strong>
                                        
                                        <?php if ($isImage): ?>
                                            <div class="media-preview-box">
                                                <img src="<?php echo htmlspecialchars($filePath); ?>" alt="Student image upload">
                                            </div>
                                        <?php elseif ($isVideo): ?>
                                            <div class="media-preview-box">
                                                <video controls>
                                                    <source src="<?php echo htmlspecialchars($filePath); ?>" type="video/<?php echo $fileExt === 'mov' ? 'mp4' : $fileExt; ?>">
                                                    Your browser does not support the video tag.
                                                </video>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <a href="<?php echo htmlspecialchars($filePath); ?>" target="_blank" class="btn btn-light btn-sm" style="margin-top: 5px;">
                                            📂 Download / Open Full File: <?php echo htmlspecialchars(basename($sub['submission_file'])); ?>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <!-- Grading Form -->
                                <div style="border-top: 1px dashed var(--border-color); padding-top: 15px; margin-top: 15px; background-color: var(--primary-light); border-radius: var(--border-radius-sm); padding: 15px;">
                                    <h5 style="margin-bottom: 10px; color: var(--primary);">Assessment & Grading</h5>
                                    
                                    <form action="assignments.php" method="POST" class="flex" style="flex-direction: column; gap: 10px;">
                                        <input type="hidden" name="submission_id" value="<?php echo $sub['id']; ?>">
                                        
                                        <div class="flex" style="gap: 15px; flex-wrap: wrap;">
                                            <div style="flex: 1; min-width: 150px;">
                                                <label class="form-label" style="font-size:0.85rem;">Assign Score (out of 100) *</label>
                                                <input type="number" name="marks" min="0" max="100" class="form-input" style="padding: 10px;" required placeholder="e.g. 90" value="<?php echo $sub['marks']; ?>">
                                            </div>
                                            <div style="flex: 3; min-width: 280px;">
                                                <label class="form-label" style="font-size:0.85rem;">Feedback Notes</label>
                                                <input type="text" name="feedback" class="form-input" style="padding: 10px;" placeholder="Great job signing! Be careful with thumb placement next time." value="<?php echo htmlspecialchars($sub['feedback'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div style="text-align: right;">
                                            <button type="submit" name="grade_submission" class="btn btn-primary btn-sm">Submit Assessment & Send Grade ✅</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        <span style="font-size: 3rem;">🎉</span>
                        <h3>No Student Submissions Yet</h3>
                        <p>When students submit files or text homework responses, they will appear here for you to grade.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <script>
        function switchTab(tabId) {
            // Hide all tab content
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(c => c.style.display = 'none');
            
            // Remove active from tab buttons
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(b => b.classList.remove('active'));
            
            // Show selected and activate button
            document.getElementById(tabId).style.display = 'block';
            
            // Find button that has the onclick matching tabId
            buttons.forEach(b => {
                if (b.getAttribute('onclick').includes(tabId)) {
                    b.classList.add('active');
                }
            });
        }
    </script>
</body>
</html>
