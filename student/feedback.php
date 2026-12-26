<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

$teacher_id = isset($_GET['teacher_id']) ? intval($_GET['teacher_id']) : 0;
$error = '';

try {
    // 1. Get all teachers
    $teachersStmt = $pdo->query("SELECT id, full_name, email FROM `users` WHERE role = 'teacher' AND is_approved = 1 ORDER BY full_name ASC");
    $teachers = $teachersStmt->fetchAll();

    // Default to the first teacher if none selected
    if ($teacher_id <= 0 && count($teachers) > 0) {
        $teacher_id = $teachers[0]['id'];
    }

    $active_teacher = null;
    foreach ($teachers as $t) {
        if ($t['id'] == $teacher_id) {
            $active_teacher = $t;
            break;
        }
    }

    // 2. Handle sending feedback message
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg']) && $teacher_id > 0) {
        $msg = trim($_POST['message'] ?? '');
        if (!empty($msg)) {
            $sendStmt = $pdo->prepare("INSERT INTO `feedback` (sender_id, recipient_id, message) VALUES (?, ?, ?)");
            $sendStmt->execute([$student_id, $teacher_id, $msg]);
            
            // Add alert notification for the teacher
            $notifStmt = $pdo->prepare("INSERT INTO `notifications` (user_id, title, message) VALUES (?, ?, ?)");
            $notifStmt->execute([$teacher_id, '💬 New Message from Student', $full_name . ' sent you a message: "' . substr($msg, 0, 50) . '..."']);

            header("Location: feedback.php?teacher_id=" . $teacher_id);
            exit();
        }
    }

    // 3. Get messaging history
    $messages = [];
    if ($teacher_id > 0) {
        $msgStmt = $pdo->prepare("SELECT f.*, u.full_name as sender_name 
            FROM `feedback` f
            JOIN `users` u ON f.sender_id = u.id
            WHERE (f.sender_id = ? AND f.recipient_id = ?) 
               OR (f.sender_id = ? AND f.recipient_id = ?)
            ORDER BY f.created_at ASC");
        $msgStmt->execute([$student_id, $teacher_id, $teacher_id, $student_id]);
        $messages = $msgStmt->fetchAll();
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
    <title>Teacher Feedback - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .messenger-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 20px;
            height: 550px;
        }
        @media (max-width: 768px) {
            .messenger-layout {
                grid-template-columns: 1fr;
                height: auto;
            }
            .contacts-panel {
                height: 150px;
                overflow-y: auto;
            }
        }
        .contacts-panel {
            background-color: #ffffff;
            border-radius: var(--border-radius);
            border: 1px solid var(--border-color);
            padding: 15px;
        }
        .contact-item {
            padding: 12px 16px;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
        }
        .contact-item:hover, .contact-item.active {
            background-color: var(--primary-light);
            color: var(--primary);
        }
        .contact-item h4 {
            margin: 0;
            font-size: 0.95rem;
        }
        .contact-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: justify;
            font-weight: 700;
            font-size: 0.85rem;
            border: 1px solid var(--primary);
            justify-content: center;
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
                <li><a href="progress.php" class="sidebar-link">🏆 My Progress</a></li>
                <li><a href="feedback.php" class="sidebar-link active">💬 Teacher Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <h2>Teacher Communication Board 💬</h2>
                    <p style="color: var(--text-muted);">Ask questions, get feedback on lessons, or message your teacher.</p>
                </div>
            </div>

            <div class="messenger-layout">
                <!-- Contacts Panel (List of Teachers) -->
                <div class="contacts-panel">
                    <h3 style="font-size: 1.1rem; margin-bottom: 15px;">👩‍🏫 My Teachers</h3>
                    <?php if (count($teachers) > 0): ?>
                        <?php foreach ($teachers as $t): ?>
                            <a href="feedback.php?teacher_id=<?php echo $t['id']; ?>" class="contact-item <?php echo $t['id'] == $teacher_id ? 'active' : ''; ?>" style="color: inherit; text-decoration: none;">
                                <div class="contact-avatar"><?php echo strtoupper(substr($t['full_name'], 0, 1)); ?></div>
                                <div>
                                    <h4><?php echo htmlspecialchars($t['full_name']); ?></h4>
                                    <small style="color: var(--text-muted); font-size:0.75rem;">Teacher</small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: var(--text-muted); font-size: 0.9rem;">No teachers registered yet.</p>
                    <?php endif; ?>
                </div>

                <!-- Chat Box Panel -->
                <div class="chat-container">
                    <?php if ($active_teacher): ?>
                        <div class="chat-header">
                            <div class="avatar" style="width: 35px; height: 35px; font-size: 0.9rem;">
                                <?php echo strtoupper(substr($active_teacher['full_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h4 style="margin: 0; font-size: 1.05rem;"><?php echo htmlspecialchars($active_teacher['full_name']); ?></h4>
                                <small style="color: var(--text-muted);"><?php echo htmlspecialchars($active_teacher['email'] ?: 'No email'); ?></small>
                            </div>
                        </div>

                        <div class="chat-body" id="chat-box">
                            <?php if (count($messages) > 0): ?>
                                <?php foreach ($messages as $msg): ?>
                                    <?php $isMine = ($msg['sender_id'] == $student_id); ?>
                                    <div class="chat-bubble <?php echo $isMine ? 'mine' : 'other'; ?>">
                                        <div style="font-weight: 700; font-size:0.8rem; margin-bottom: 2px;">
                                            <?php echo htmlspecialchars($isMine ? 'You' : $msg['sender_name']); ?>
                                        </div>
                                        <div><?php echo htmlspecialchars($msg['message']); ?></div>
                                        <div class="chat-meta"><?php echo date('M d, H:i', strtotime($msg['created_at'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align: center; margin: auto; color: var(--text-muted);">
                                    <span style="font-size: 3rem;">👋</span>
                                    <p>Start your conversation! Type a message below.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="chat-footer">
                            <form action="feedback.php?teacher_id=<?php echo $teacher_id; ?>" method="POST" style="display: flex; width: 100%; gap: 10px;">
                                <input type="text" name="message" class="chat-input" placeholder="Type message to teacher here..." required autocomplete="off">
                                <button type="submit" name="send_msg" class="btn btn-primary">Send 🤟</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; margin: auto; padding: 20px; color: var(--text-muted);">
                            <p style="font-size: 3rem;">💬</p>
                            <h3>No Teacher Selected</h3>
                            <p>Please select a teacher from the list to message.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>

    <script>
        // Scroll chat-body to bottom on load
        window.onload = function() {
            const chatBox = document.getElementById('chat-box');
            if (chatBox) {
                chatBox.scrollTop = chatBox.scrollHeight;
            }
        };
    </script>
</body>
</html>
