<?php
// config.php
// Central configuration for the e‑learning platform.

// ----- Database -----
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'elearning');   // matches schema database name
define('DB_USER', 'root');
define('DB_PASS', '');            // default XAMPP password (empty)
define('DB_CHARSET', 'utf8mb4');

// ----- Paths -----
define('BASE_URL', '/e-learning/'); // adjust if deployed in sub‑folder
define('UPLOAD_DIR', __DIR__ . '/public/uploads/');
define('UPLOAD_URL', BASE_URL . 'public/uploads/');

// ----- Email (development stub) -----
define('MAIL_FROM', 'no-reply@elearning.local');
define('MAIL_LOG', __DIR__ . '/logs/mail.log'); // emails are written here for demo
?>
