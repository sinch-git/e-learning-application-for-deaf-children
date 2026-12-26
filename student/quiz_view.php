<?php
require_once dirname(__DIR__) . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$quiz_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($quiz_id <= 0) {
    header("Location: course_view.php");
    exit();
}

try {
    // 1. Fetch Quiz & Course Info
    $stmt = $pdo->prepare("SELECT q.*, c.title as course_title, c.id as course_id 
                           FROM `quizzes` q 
                           JOIN `courses` c ON q.course_id = c.id 
                           WHERE q.id = ?");
    $stmt->execute([$quiz_id]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        header("Location: course_view.php");
        exit();
    }

    // 2. Fetch Questions
    $qStmt = $pdo->prepare("SELECT * FROM `questions` WHERE quiz_id = ? ORDER BY id ASC");
    $qStmt->execute([$quiz_id]);
    $questions = $qStmt->fetchAll();

    // 3. Handle Quiz Submission POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_score'])) {
        $score = intval($_POST['score'] ?? 0);
        $total_questions = count($questions);

        $insertStmt = $pdo->prepare("INSERT INTO `quiz_attempts` (student_id, quiz_id, score, total_questions) VALUES (?, ?, ?, ?)");
        $insertStmt->execute([$student_id, $quiz_id, $score, $total_questions]);

            // Update overall progress for the student
            $assignSumStmt = $pdo->prepare("SELECT COALESCE(SUM(marks),0) FROM `assignment_submissions` WHERE student_id = ?");
            $assignSumStmt->execute([$student_id]);
            $assignSum = $assignSumStmt->fetchColumn();
            $quizSumStmt = $pdo->prepare("SELECT COALESCE(SUM(score),0) FROM `quiz_attempts` WHERE student_id = ?");
            $quizSumStmt->execute([$student_id]);
            $quizSum = $quizSumStmt->fetchColumn();
            $totalScore = $assignSum + $quizSum;
            $upsertStmt = $pdo->prepare("INSERT INTO `overall_progress` (student_id, total_score) VALUES (?, ?) ON DUPLICATE KEY UPDATE total_score = VALUES(total_score), last_updated = CURRENT_TIMESTAMP");
            $upsertStmt->execute([$student_id, $totalScore]);

        // Add Notification
        $notifStmt = $pdo->prepare("INSERT INTO `notifications` (user_id, title, message) VALUES (?, ?, ?)");
        $notifStmt->execute([$student_id, '📝 Quiz Attempt Saved!', 'You completed the quiz "' . $quiz['title'] . '" and scored ' . $score . '/' . $total_questions . '!']);

        header("Location: course_view.php?id=" . $quiz['course_id'] . "&quiz_success=1");
        exit();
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
    <title>Quiz: <?php echo htmlspecialchars($quiz['title']); ?> - LearnDeaf</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .quiz-intro-card {
            text-align: center;
            padding: 40px;
        }
        .btn-option {
            text-align: left;
            width: 100%;
        }
        .correct-box {
            display: none;
            margin-top: 20px;
            padding: 15px;
            border-radius: var(--border-radius);
            font-weight: 600;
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
                <li><a href="course_view.php" class="sidebar-link active">📚 My Courses</a></li>
                <li><a href="assignments.php" class="sidebar-link">📝 My Assignments</a></li>
                <li><a href="progress.php" class="sidebar-link">🏆 My Progress</a></li>
                <li><a href="feedback.php" class="sidebar-link">💬 Teacher Feedback</a></li>
                <li style="margin-top: auto;"><a href="../auth/logout.php" class="sidebar-link" style="color: var(--danger);">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <div>
                    <a href="course_view.php?id=<?php echo $quiz['course_id']; ?>" style="font-weight: 600;">&larr; Exit Quiz</a>
                    <h2 style="margin-top: 10px;">Quiz: <?php echo htmlspecialchars($quiz['title']); ?> 📝</h2>
                    <p style="color: var(--text-muted);">Subject: <?php echo htmlspecialchars($quiz['course_title']); ?></p>
                </div>
            </div>

            <div class="quiz-wrapper">
                
                <!-- 1. Intro Screen -->
                <div id="quiz-intro" class="card quiz-intro-card">
                    <span style="font-size: 4rem; display: block; margin-bottom: 20px;">🎯</span>
                    <h3>Ready to test your skills?</h3>
                    <p style="color: var(--text-muted); margin-bottom: 30px;">This quiz has <strong><?php echo count($questions); ?></strong> questions. Take your time and look at the images carefully!</p>
                    
                    <?php if (count($questions) > 0): ?>
                        <button class="btn btn-primary btn-lg" onclick="startQuiz()">Start Quiz Now 🚀</button>
                    <?php else: ?>
                        <p style="color: var(--danger); font-weight: 600;">This quiz has no questions yet. Check back later!</p>
                    <?php endif; ?>
                </div>

                <!-- 2. Question Play Screen -->
                <div id="quiz-play" style="display: none;">
                    <!-- Progress Bar -->
                    <div class="quiz-progress-bar">
                        <div class="quiz-progress-fill" id="quiz-progress-bar-fill"></div>
                    </div>
                    
                    <div class="question-card">
                        <span id="question-number" style="font-weight: 700; color: var(--primary); text-transform: uppercase; letter-spacing: 1px;">Question 1 of 5</span>
                        <h2 id="question-text" style="margin-top: 15px; margin-bottom: 20px;">What letter is this?</h2>
                        
                        <!-- Visual support image -->
                        <div id="question-image-box" style="display: none;">
                            <img src="" id="question-image-src" class="quiz-image" alt="Question illustration">
                        </div>

                        <!-- Options grid -->
                        <div class="options-grid">
                            <div class="option-card" id="opt-A" onclick="selectOption('A')">
                                <div class="option-letter">A</div>
                                <span id="opt-text-A">Option A</span>
                            </div>
                            <div class="option-card" id="opt-B" onclick="selectOption('B')">
                                <div class="option-letter">B</div>
                                <span id="opt-text-B">Option B</span>
                            </div>
                            <div class="option-card" id="opt-C" onclick="selectOption('C')">
                                <div class="option-letter">C</div>
                                <span id="opt-text-C">Option C</span>
                            </div>
                            <div class="option-card" id="opt-D" onclick="selectOption('D')">
                                <div class="option-letter">D</div>
                                <span id="opt-text-D">Option D</span>
                            </div>
                        </div>

                        <!-- Feedback boxes -->
                        <div class="correct-box alert-success" id="feedback-correct">
                            🎉 Awesome! You got it right!
                        </div>
                        <div class="correct-box alert-danger" id="feedback-incorrect">
                            ❌ Oops! The correct answer was <span id="correct-answer-letter">A</span>. Keep trying!
                        </div>

                        <!-- Action controls -->
                        <div style="margin-top: 30px; display: flex; justify-content: flex-end;">
                            <button id="btn-next" class="btn btn-secondary" onclick="nextQuestion()" disabled>Check Answer &rarr;</button>
                        </div>
                    </div>
                </div>

                <!-- 3. Result Screen & Form Submit -->
                <div id="quiz-results" class="card quiz-intro-card" style="display: none;">
                    <span style="font-size: 5rem; display: block; margin-bottom: 20px;">🏆</span>
                    <h2>Good Job! Quiz Completed!</h2>
                    <h1 style="font-size: 4rem; color: var(--primary); margin: 20px 0;"><span id="result-score">0</span> / <span id="result-total">0</span></h1>
                    <p style="color: var(--text-muted); margin-bottom: 30px;">Your score is recorded. You did an amazing job learning today! 🤟</p>
                    
                    <form action="quiz_view.php?id=<?php echo $quiz_id; ?>" method="POST">
                        <input type="hidden" name="score" id="submit-score-input" value="0">
                        <button type="submit" name="submit_score" class="btn btn-primary">Save Scores & Go Back 🤟</button>
                    </form>
                </div>

            </div>
        </main>
    </div>

    <!-- Interactive Quiz Engine -->
    <script>
        // Pass PHP questions array to JavaScript
        const questions = <?php echo json_encode($questions); ?>;
        let currentQuestionIndex = 0;
        let score = 0;
        let selectedOption = null;
        let answered = false;

        function startQuiz() {
            document.getElementById('quiz-intro').style.display = 'none';
            document.getElementById('quiz-play').style.display = 'block';
            loadQuestion();
        }

        function loadQuestion() {
            answered = false;
            selectedOption = null;
            
            // Hide feedback boxes
            document.getElementById('feedback-correct').style.display = 'none';
            document.getElementById('feedback-incorrect').style.display = 'none';
            
            // Disable next button until answered
            const nextBtn = document.getElementById('btn-next');
            nextBtn.textContent = 'Check Answer';
            nextBtn.disabled = true;
            nextBtn.onclick = checkAnswer;

            // Load values
            const q = questions[currentQuestionIndex];
            document.getElementById('question-number').textContent = `Question ${currentQuestionIndex + 1} of ${questions.length}`;
            document.getElementById('question-text').textContent = q.question_text;
            
            // Load option texts
            document.getElementById('opt-text-A').textContent = q.option_a;
            document.getElementById('opt-text-B').textContent = q.option_b;
            document.getElementById('opt-text-C').textContent = q.option_c;
            document.getElementById('opt-text-D').textContent = q.option_d;

            // Handle optional image
            const imgBox = document.getElementById('question-image-box');
            if (q.question_image && q.question_image.trim() !== '') {
                document.getElementById('question-image-src').src = q.question_image;
                imgBox.style.display = 'block';
            } else {
                imgBox.style.display = 'none';
            }

            // Reset option cards styles
            const options = ['A', 'B', 'C', 'D'];
            options.forEach(opt => {
                const card = document.getElementById('opt-' + opt);
                card.className = 'option-card';
            });

            // Update Progress Bar
            const percent = ((currentQuestionIndex) / questions.length) * 100;
            document.getElementById('quiz-progress-bar-fill').style.width = percent + '%';
        }

        function selectOption(letter) {
            if (answered) return; // Prevent changing after verification
            
            selectedOption = letter;
            
            // Highlight selected
            const options = ['A', 'B', 'C', 'D'];
            options.forEach(opt => {
                const card = document.getElementById('opt-' + opt);
                if (opt === letter) {
                    card.classList.add('selected');
                } else {
                    card.classList.remove('selected');
                }
            });

            // Enable check button
            document.getElementById('btn-next').disabled = false;
        }

        function checkAnswer() {
            if (answered || !selectedOption) return;
            
            answered = true;
            const q = questions[currentQuestionIndex];
            const correctOpt = q.correct_option.trim().toUpperCase();
            
            // Visual indicators on option cards
            const options = ['A', 'B', 'C', 'D'];
            options.forEach(opt => {
                const card = document.getElementById('opt-' + opt);
                card.classList.remove('selected');
                
                if (opt === correctOpt) {
                    card.classList.add('correct');
                } else if (opt === selectedOption) {
                    card.classList.add('incorrect');
                }
            });

            // Display Feedback Box
            if (selectedOption === correctOpt) {
                score++;
                document.getElementById('feedback-correct').style.display = 'block';
            } else {
                document.getElementById('correct-answer-letter').textContent = correctOpt + ' (' + getOptionText(correctOpt, q) + ')';
                document.getElementById('feedback-incorrect').style.display = 'block';
            }

            // Update button to Next
            const nextBtn = document.getElementById('btn-next');
            if (currentQuestionIndex === questions.length - 1) {
                nextBtn.textContent = 'See Results 🏆';
            } else {
                nextBtn.textContent = 'Next Question &rarr;';
            }
            nextBtn.onclick = triggerNextOrFinish;
        }

        function getOptionText(opt, q) {
            if (opt === 'A') return q.option_a;
            if (opt === 'B') return q.option_b;
            if (opt === 'C') return q.option_c;
            if (opt === 'D') return q.option_d;
            return '';
        }

        function triggerNextOrFinish() {
            if (currentQuestionIndex < questions.length - 1) {
                currentQuestionIndex++;
                loadQuestion();
            } else {
                // Show finish results screen
                document.getElementById('quiz-play').style.display = 'none';
                document.getElementById('quiz-results').style.display = 'block';
                document.getElementById('result-score').textContent = score;
                document.getElementById('result-total').textContent = questions.length;
                document.getElementById('submit-score-input').value = score;
                
                // Completed progress bar full
                document.getElementById('quiz-progress-bar-fill').style.width = '100%';
            }
        }
    </script>
</body>
</html>
