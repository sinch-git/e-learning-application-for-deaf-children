<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

$contact_id = isset($_GET['contact_id']) ? intval($_GET['contact_id']) : 0;
$error = '';

try {
    // 1. Fetch Students and Parents
    $contactsStmt = $pdo->query("SELECT id, full_name, role, email FROM `users` WHERE role IN ('student', 'parent') AND is_approved = 1 ORDER BY role DESC, full_name ASC");
    $contacts = $contactsStmt->fetchAll();

    // Default contact to the first one in the list
    if ($contact_id <= 0 && count($contacts) > 0) {
        $contact_id = $contacts[0]['id'];
    }

    $active_contact = null;
    foreach ($contacts as $c) {
        if ($c['id'] == $contact_id) {
            $active_contact = $c;
            break;
        }
    }

    // 2. Handle sending reply message
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg']) && $contact_id > 0) {
        $msg = trim($_POST['message'] ?? '');
        if (!empty($msg)) {
            $sendStmt = $pdo->prepare("INSERT INTO `feedback` (sender_id, recipient_id, message) VALUES (?, ?, ?)");
            $sendStmt->execute([$teacher_id, $contact_id, $msg]);
            
            // Add notification alert for recipient
            $notifStmt = $pdo->prepare("INSERT INTO `notifications` (user_id, title, message) VALUES (?, ?, ?)");
            $notifStmt->execute([$contact_id, '💬 New Message from Teacher', 'Ms. ' . explode(' ', $full_name)[count(explode(' ', $full_name)) - 1] . ' sent you a message: "' . substr($msg, 0, 50) . '..."']);

            header("Location: feedback.php?contact_id=" . $contact_id);
            exit();
        }
    }

    // 3. Get message history
    $messages = [];
    if ($contact_id > 0) {
        $msgStmt = $pdo->prepare("SELECT f.*, u.full_name as sender_name 
            FROM `feedback` f
            JOIN `users` u ON f.sender_id = u.id
            WHERE (f.sender_id = ? AND f.recipient_id = ?) 
               OR (f.sender_id = ? AND f.recipient_id = ?)
            ORDER BY f.created_at ASC");
        $msgStmt->execute([$teacher_id, $contact_id, $contact_id, $teacher_id]);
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
    <title>Teacher Feedback Center - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .messenger-layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 20px;
            height: 550px;
        }
        @media (max-width: 768px) {
            .messenger-layout {
                grid-template-columns: 1fr;
                height: auto;
            }
            .contacts-panel {
                height: 180px;
                overflow-y: auto;
            }
        }
        .contacts-panel {
            background-color: #ffffff;
            border-radius: var(--border-radius);
            border: 1px solid var(--border-color);
            padding: 15px;
            overflow-y: auto;
        }
        .contact-item {
            padding: 12px 16px;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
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
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            border: 1px solid var(--primary);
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
                <li><a href="assignments.php" class="sidebar-link">📝 Manage Assignments</a></li>
                <li><a href="quizzes.php" class="sidebar-link">✍️ Quizzes & MCQs</a></li>
                <li><a href="feedback.php" class="sidebar-link active">💬 Chat & Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <h2>Feedback & Communication Center 💬</h2>
                    <p style="color: var(--text-muted);">Answer student learning questions or discuss details with parents.</p>
                </div>
            </div>

            <div class="messenger-layout">
                
                <!-- Contacts Panel -->
                <div class="contacts-panel">
                    <h3 style="font-size: 1.1rem; margin-bottom: 15px;">👶 Students & parents</h3>
                    <?php if (count($contacts) > 0): ?>
                        <?php foreach ($contacts as $c): ?>
                            <a href="feedback.php?contact_id=<?php echo $c['id']; ?>" class="contact-item <?php echo $c['id'] == $contact_id ? 'active' : ''; ?>" style="color: inherit; text-decoration: none;">
                                <div class="contact-avatar"><?php echo strtoupper(substr($c['full_name'], 0, 1)); ?></div>
                                <div style="flex-grow: 1;">
                                    <h4 style="display: flex; align-items: center; justify-content: space-between;">
                                        <span><?php echo htmlspecialchars($c['full_name']); ?></span>
                                        <span class="badge <?php echo $c['role'] === 'parent' ? 'badge-warning' : 'badge-primary'; ?>" style="font-size:0.6rem; padding: 2px 6px;">
                                            <?php echo htmlspecialchars($c['role']); ?>
                                        </span>
                                    </h4>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: var(--text-muted); font-size:0.9rem;">No students or parents in system.</p>
                    <?php endif; ?>
                </div>

                <!-- Chat Box Panel -->
                <div class="chat-container">
                    <?php if ($active_contact): ?>
                        <div class="chat-header">
                            <div class="avatar" style="width: 35px; height: 35px; font-size: 0.9rem;">
                                <?php echo strtoupper(substr($active_contact['full_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h4 style="margin: 0; font-size: 1.05rem;">
                                    <?php echo htmlspecialchars($active_contact['full_name']); ?>
                                    <span class="badge <?php echo $active_contact['role'] === 'parent' ? 'badge-warning' : 'badge-primary'; ?>" style="font-size: 0.65rem; margin-left: 8px;">
                                        <?php echo ucfirst($active_contact['role']); ?>
                                    </span>
                                </h4>
                                <small style="color: var(--text-muted);"><?php echo htmlspecialchars($active_contact['email'] ?: 'No email address'); ?></small>
                            </div>
                        </div>

                        <div class="chat-body" id="chat-box">
                            <?php if (count($messages) > 0): ?>
                                <?php foreach ($messages as $msg): ?>
                                    <?php $isMine = ($msg['sender_id'] == $teacher_id); ?>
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
                                    <p>Start your conversation! Type a feedback comment or support note below.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="chat-footer">
                            <form action="feedback.php?contact_id=<?php echo $contact_id; ?>" method="POST" style="display: flex; width: 100%; gap: 10px;">
                                <input type="text" name="message" class="chat-input" placeholder="Type message here..." required autocomplete="off">
                                <button type="submit" name="send_msg" class="btn btn-primary">Send Message</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; margin: auto; padding: 20px; color: var(--text-muted);">
                            <p style="font-size: 3rem;">💬</p>
                            <h3>No Contact Selected</h3>
                            <p>Please select a student or parent from the list to message.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>

    <script>
        window.onload = function() {
            const chatBox = document.getElementById('chat-box');
            if (chatBox) {
                chatBox.scrollTop = chatBox.scrollHeight;
            }
        };
    </script>
</body>
</html>
