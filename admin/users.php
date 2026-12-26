<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle actions (Approve, Block, Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $target_id = intval($_GET['id']);
    
    // Prevent self-deletion/blocking
    if ($target_id === $admin_id) {
        $error = 'You cannot change your own admin account status!';
    } else {
        try {
            if ($action === 'approve') {
                $stmt = $pdo->prepare("UPDATE `users` SET is_approved = 1 WHERE id = ?");
                $stmt->execute([$target_id]);
                $success = 'User account approved!';
            } elseif ($action === 'block') {
                $stmt = $pdo->prepare("UPDATE `users` SET is_approved = 0 WHERE id = ?");
                $stmt->execute([$target_id]);
                $success = 'User account blocked successfully!';
            } elseif ($action === 'delete') {
                $stmt = $pdo->prepare("DELETE FROM `users` WHERE id = ?");
                $stmt->execute([$target_id]);
                $success = 'User deleted successfully!';
            }
        } catch (\PDOException $e) {
            $error = 'System error: ' . $e->getMessage();
        }
    }
}

// Handle Parent-Student linkage
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['link_users'])) {
    $parent_id = intval($_POST['parent_id'] ?? 0);
    $student_id = intval($_POST['student_id'] ?? 0);

    if ($parent_id <= 0 || $student_id <= 0) {
        $error = 'Please select both a parent and a student child.';
    } else {
        try {
            // Check if already linked
            $check = $pdo->prepare("SELECT COUNT(*) FROM `parent_student` WHERE parent_id = ? AND student_id = ?");
            $check->execute([$parent_id, $student_id]);
            if ($check->fetchColumn() > 0) {
                $error = 'These accounts are already linked!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO `parent_student` (parent_id, student_id) VALUES (?, ?)");
                $stmt->execute([$parent_id, $student_id]);
                $success = 'Parent-Student link created successfully!';
            }
        } catch (\PDOException $e) {
            $error = 'Linkage error: ' . $e->getMessage();
        }
    }
}

// Handle Link deletion
if (isset($_GET['unlink_parent']) && isset($_GET['unlink_student'])) {
    $p_id = intval($_GET['unlink_parent']);
    $s_id = intval($_GET['unlink_student']);
    try {
        $stmt = $pdo->prepare("DELETE FROM `parent_student` WHERE parent_id = ? AND student_id = ?");
        $stmt->execute([$p_id, $s_id]);
        $success = 'Parent-Student link removed successfully.';
    } catch (\PDOException $e) {
        $error = 'Error unlinking users: ' . $e->getMessage();
    }
}

try {
    // 1. Fetch all users
    $usersStmt = $pdo->query("SELECT * FROM `users` ORDER BY role ASC, full_name ASC");
    $users = $usersStmt->fetchAll();

    // Split lists for dropdowns
    $parents = [];
    $students = [];
    foreach ($users as $u) {
        if ($u['role'] === 'parent' && $u['is_approved'] == 1) {
            $parents[] = $u;
        } elseif ($u['role'] === 'student' && $u['is_approved'] == 1) {
            $students[] = $u;
        }
    }

    // 2. Fetch linked relationships
    $linksStmt = $pdo->query("SELECT ps.*, p.full_name as parent_name, s.full_name as student_name 
        FROM `parent_student` ps 
        JOIN `users` p ON ps.parent_id = p.id
        JOIN `users` s ON ps.student_id = s.id
        ORDER BY p.full_name ASC");
    $links = $linksStmt->fetchAll();

} catch (\PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <span>⚙️</span> LearnDeaf Admin
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="sidebar-link">🏠 Admin Home</a></li>
                <li><a href="users.php" class="sidebar-link active">👥 Manage Users</a></li>
                <li><a href="courses.php" class="sidebar-link">📚 Moderate Courses</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <h2>Manage Users & Family Links 👥</h2>
                    <p style="color: var(--text-muted);">Moderate registered accounts, toggle approval statuses, and link parents to students.</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><span>✅</span> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><span>⚠️</span> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Main user listings -->
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header">
                    <h3 class="card-title">👥 All Registered Users</h3>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td><?php echo htmlspecialchars($u['email'] ?: 'No Email'); ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            if($u['role'] === 'admin') echo 'badge-danger';
                                            elseif($u['role'] === 'teacher') echo 'badge-success';
                                            elseif($u['role'] === 'parent') echo 'badge-warning';
                                            else echo 'badge-primary';
                                        ?>">
                                            <?php echo htmlspecialchars($u['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $u['is_approved'] == 1 ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $u['is_approved'] == 1 ? 'Active' : 'Blocked'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($u['id'] !== $admin_id): ?>
                                            <?php if ($u['is_approved'] == 1): ?>
                                                <a href="users.php?action=block&id=<?php echo $u['id']; ?>" class="btn btn-light btn-sm" style="color: var(--danger); border-color: var(--danger);">Block</a>
                                            <?php else: ?>
                                                <a href="users.php?action=approve&id=<?php echo $u['id']; ?>" class="btn btn-success btn-sm">Approve</a>
                                            <?php endif; ?>
                                            <a href="users.php?action=delete&id=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to permanently delete this user account?')">Delete</a>
                                        <?php else: ?>
                                            <small style="color:var(--text-muted);">Current Account</small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-2" style="align-items: start;">
                <!-- Parent child linker -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">🔗 Link Parent to Child</h3>
                    </div>
                    <form action="users.php" method="POST">
                        <div class="form-group">
                            <label for="parent_id" class="form-label">Select Parent *</label>
                            <select name="parent_id" id="parent_id" class="form-input form-select" required>
                                <option value="">-- Select Parent --</option>
                                <?php foreach ($parents as $p): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['full_name']); ?> (<?php echo htmlspecialchars($p['username']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="student_id" class="form-label">Select Student Child *</label>
                            <select name="student_id" id="student_id" class="form-input form-select" required>
                                <option value="">-- Select Student --</option>
                                <?php foreach ($students as $s): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['full_name']); ?> (<?php echo htmlspecialchars($s['username']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" name="link_users" class="btn btn-primary" style="width: 100%; margin-top:15px;">Create Linkage 🔗</button>
                    </form>
                </div>

                <!-- Existing relationships -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">👪 Linked Family Accounts</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Parent</th>
                                    <th>Child (Student)</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($links) > 0): ?>
                                    <?php foreach ($links as $link): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($link['parent_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($link['student_name']); ?></td>
                                            <td>
                                                <a href="users.php?unlink_parent=<?php echo $link['parent_id']; ?>&unlink_student=<?php echo $link['student_id']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size:0.75rem;" onclick="return confirm('Remove this link?')">Unlink ❌</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 15px;">No active family links. Use the connector panel to link parents with students.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php require_once __DIR__ . '/../partials/footer.php'; ?>
    </main>
    </div>

</body>
</html>
