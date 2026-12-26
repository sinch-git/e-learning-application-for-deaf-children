<?php
/**
 * Partial: Header
 * Provides top navigation bar with logo, dark‑mode toggle, and user avatar.
 * Include on each page via `require_once __DIR__ . '/partials/header.php';`
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo isset($pageTitle) ? $pageTitle . ' – LearnDeaf' : 'LearnDeaf'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="assets/css/theme.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <script defer src="assets/js/theme.js"></script>
</head>
<body>
<header class="header">
    <div class="nav-container">
        <a href="/index.php" class="logo">🤟 <span>LearnDeaf</span></a>
        <ul class="nav-links">
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="/auth/logout.php" class="nav-link" style="color: var(--danger);">Logout</a></li>
                <li class="nav-link">
                    <button id="darkModeToggle" class="btn btn-light btn-sm" aria-label="Toggle dark mode">
                        <span id="darkModeIcon">🌙</span>
                    </button>
                </li>
            <?php else: ?>
                <li><a href="/auth/login.php" class="nav-link">Login</a></li>
                <li><a href="/auth/register.php" class="nav-link btn btn-primary btn-sm">Get Started</a></li>
                <li class="nav-link">
                    <button id="darkModeToggle" class="btn btn-light btn-sm" aria-label="Toggle dark mode">
                        <span id="darkModeIcon">🌙</span>
                    </button>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</header>
<div class="page-wrapper">
