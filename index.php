<?php
require_once __DIR__ . '/partials/header.php';
?>

<style>
        .content-wrapper {
            display: flex;
            gap: 2rem;
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        .dashboard-panel {
            flex: 0 0 320px;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(12px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow-lg);
            padding: 1.5rem;
            height: fit-content;
        }
        .widget {
            margin-bottom: 1.5rem;
        }
        .widget h3 {
            margin: 0 0 0.5rem;
            font-size: 1.1rem;
            color: var(--primary);
        }
        .widget ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .widget li {
            padding: 0.4rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        header {
            background-color: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .logo {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
            list-style: none;
        }
        .nav-link {
            font-weight: 600;
            color: var(--text-main);
        }
        .nav-link:hover {
            color: var(--primary);
        }
        .footer {
            background-color: var(--dark);
            color: #ffffff;
            padding: 40px 20px;
            text-align: center;
            margin-top: 60px;
        }
        .footer p {
            color: #a0aec0;
        }
        .hero-img {
            max-width: 100%;
            height: auto;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow-hover);
        }
    </style>
</head>
<body>



    <!-- Main Content with Sidebar -->
    <div class="content-wrapper">
        <main class="container">
        
        <!-- Hero Section -->
        <section class="hero-section">
    <div class="hero-content">
        <span class="badge badge-primary" style="margin-bottom: 15px;">Inclusive Digital Education</span>
        <h1 class="hero-title">Visual Learning for Bright Minds</h1>
        <p class="hero-subtitle">An e‑learning platform designed specifically for deaf and hard‑of‑hearing children. Study with sign‑language instruction, captions, and fun interactive activities.</p>
        <div class="flex" style="gap: 15px;">
            <a href="auth/register.php" class="btn btn-primary" id="btn-start-learning">Start Learning 🤟</a>
            <a href="auth/login.php" class="btn btn-light" id="btn-login">Login to Dashboard</a>
        </div>
    </div>
    <div>
        <img class="hero-img" src="/assets/images/hero_banner.png" alt="Hero banner" />
    </div>
</section>
</main>
<!-- Right Sidebar Dashboard -->

</div> <!-- end content-wrapper -->
        <!-- Features Section -->
        <section id="features" class="features-section">
            <div class="section-header">
                <h2>Specially Designed Features</h2>
                <p style="color: var(--text-muted);">Making digital classrooms interactive, visual, and accessible for everyone.</p>
            </div>
            
            <div class="grid grid-3" style="padding: 0 30px;">
                <div class="card feature-card">
                    <div class="feature-icon">🤟</div>
                    <h3>Sign Language Videos</h3>
                    <p style="color: var(--text-muted);">Lessons include side-by-side standard and sign-language interpreter videos to help students follow along naturally.</p>
                </div>
                
                <div class="card feature-card">
                    <div class="feature-icon">💬</div>
                    <h3>Smart Text Captions</h3>
                    <p style="color: var(--text-muted);">Accurate, child-friendly captions translate verbal definitions into easy-to-read, visual sign explanations.</p>
                </div>

                <div class="card feature-card">
                    <div class="feature-icon">🎮</div>
                    <h3>Visual Interactive Quizzes</h3>
                    <p style="color: var(--text-muted);">Kids test their knowledge with fun, image-based quizzes, receiving instant feedback and progress badges.</p>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section id="how-it-works" style="padding: 40px 0;">
            <div class="section-header">
                <h2>Four Integrated Dashboards</h2>
                <p style="color: var(--text-muted);">An ecosystem linking students, parents, teachers, and school administrators.</p>
            </div>

            <div class="grid grid-4">
                <div class="card">
                    <span class="badge badge-primary" style="margin-bottom:10px;">Students</span>
                    <h3 style="margin-top:5px;">Study & Play</h3>
                    <p style="color: var(--text-muted); font-size:0.9rem;">Learn subjects via videos, read interactive notes, complete quizzes, and collect learning stars.</p>
                </div>
                <div class="card">
                    <span class="badge badge-success" style="margin-bottom:10px;">Parents</span>
                    <h3 style="margin-top:5px;">Track Progress</h3>
                    <p style="color: var(--text-muted); font-size:0.9rem;">Monitor completed lessons, check quiz scores, read teacher feedback, and support study at home.</p>
                </div>
                <div class="card">
                    <span class="badge badge-warning" style="margin-bottom:10px;">Teachers</span>
                    <h3 style="margin-top:5px;">Upload & Guide</h3>
                    <p style="color: var(--text-muted); font-size:0.9rem;">Publish courses, upload sign-videos and captions, create interactive quizzes, and provide student feedback.</p>
                </div>
                <div class="card">
                    <span class="badge badge-danger" style="margin-bottom:10px;">Admins</span>
                    <h3 style="margin-top:5px;">Manage System</h3>
                    <p style="color: var(--text-muted); font-size:0.9rem;">Moderate student/teacher accounts, approve courses, link parents to children, and view learning metrics.</p>
                </div>
            </div>
        </section>

    <?php require_once __DIR__ . '/partials/footer.php'; ?>
