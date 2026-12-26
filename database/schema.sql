-- ============================================================
--  LearnDeaf – E-Learning Platform for Deaf Children
--  Full Database Schema + Seed Data
-- ============================================================

DROP DATABASE IF EXISTS elearning;
CREATE DATABASE elearning CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE elearning;

-- ──────────────────────────────────────────────────────────
-- CORE TABLES
-- ──────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(255) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    name        VARCHAR(255) NOT NULL,
    role        ENUM('admin','teacher','student','parent') NOT NULL,
    avatar      VARCHAR(512) NULL,
    phone       VARCHAR(20) NULL,
    bio         TEXT NULL,
    is_active   TINYINT(1) DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS courses (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(255) NOT NULL,
    description TEXT,
    subject     VARCHAR(100),
    level       ENUM('beginner','intermediate','advanced') DEFAULT 'beginner',
    cover_image VARCHAR(512) NULL,
    teacher_id  INT NOT NULL,
    is_published TINYINT(1) DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_course_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS lessons (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    course_id       INT NOT NULL,
    teacher_id      INT NOT NULL,
    title           VARCHAR(255) NOT NULL,
    description     TEXT,
    video_path      VARCHAR(512) NULL,       -- sign language video
    sign_video_url  VARCHAR(512) NULL,       -- YouTube/external sign video URL
    image_path      VARCHAR(512) NULL,
    subtitle_path   VARCHAR(512) NULL,
    text_content    TEXT,
    subtitle_text   TEXT,                   -- inline subtitle/caption text
    order_index     INT DEFAULT 0,
    duration_mins   INT DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lesson_course   FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_lesson_teacher  FOREIGN KEY (teacher_id) REFERENCES users(id)   ON DELETE CASCADE
);

-- Enrollments: which students can see which courses
CREATE TABLE IF NOT EXISTS enrollments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT NOT NULL,
    course_id   INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_enrollment (student_id, course_id),
    CONSTRAINT fk_enroll_student FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE,
    CONSTRAINT fk_enroll_course  FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE CASCADE
);

-- Lesson views / completion tracking
CREATE TABLE IF NOT EXISTS lesson_progress (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT NOT NULL,
    lesson_id   INT NOT NULL,
    watched_pct INT DEFAULT 0,
    completed   TINYINT(1) DEFAULT 0,
    last_seen   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_progress (student_id, lesson_id),
    CONSTRAINT fk_lp_student FOREIGN KEY (student_id) REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT fk_lp_lesson  FOREIGN KEY (lesson_id)  REFERENCES lessons(id)  ON DELETE CASCADE
);

-- Assignments (one per type, per lesson, assigned to student)
CREATE TABLE IF NOT EXISTS assignments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    lesson_id       INT NOT NULL,
    student_id      INT NOT NULL,
    teacher_id      INT NOT NULL,
    title           VARCHAR(255) NOT NULL,
    instructions    TEXT,
    type            ENUM('visual_quiz','video_response','file_upload','text_answer','drawing') NOT NULL,
    due_date        DATE NULL,
    status          ENUM('pending','submitted','graded') DEFAULT 'pending',
    overall_grade   INT NULL,
    overall_feedback TEXT NULL,
    submitted_at    DATETIME NULL,
    graded_at       DATETIME NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assign_lesson   FOREIGN KEY (lesson_id)  REFERENCES lessons(id) ON DELETE CASCADE,
    CONSTRAINT fk_assign_student  FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE,
    CONSTRAINT fk_assign_teacher  FOREIGN KEY (teacher_id) REFERENCES users(id)   ON DELETE CASCADE
);

-- Assignment submissions (stores uploaded file or text answer)
CREATE TABLE IF NOT EXISTS assignment_submissions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id   INT NOT NULL,
    student_id      INT NOT NULL,
    submission_text TEXT NULL,
    submission_file VARCHAR(512) NULL,
    submission_type ENUM('text', 'image', 'video') DEFAULT 'text',
    submitted_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    marks           INT DEFAULT NULL,
    feedback        TEXT DEFAULT NULL,
    graded_by       INT DEFAULT NULL,
    graded_at       TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT fk_sub_assign FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_grader FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Visual Quiz questions (for type = visual_quiz)
CREATE TABLE IF NOT EXISTS quiz_questions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id   INT NOT NULL,
    question_text   VARCHAR(512) NOT NULL,
    question_image  VARCHAR(512) NULL,
    option_a        VARCHAR(255) NOT NULL,
    option_b        VARCHAR(255) NOT NULL,
    option_c        VARCHAR(255) NULL,
    option_d        VARCHAR(255) NULL,
    option_a_image  VARCHAR(512) NULL,
    option_b_image  VARCHAR(512) NULL,
    option_c_image  VARCHAR(512) NULL,
    option_d_image  VARCHAR(512) NULL,
    correct_option  ENUM('a','b','c','d') NOT NULL,
    points          INT DEFAULT 10,
    order_index     INT DEFAULT 0,
    CONSTRAINT fk_qq_assign FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE
);

-- Student quiz answers
CREATE TABLE IF NOT EXISTS quiz_answers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id   INT NOT NULL,
    student_id      INT NOT NULL,
    question_id     INT NOT NULL,
    selected_option ENUM('a','b','c','d') NOT NULL,
    is_correct      TINYINT(1) DEFAULT 0,
    answered_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_qa_assign   FOREIGN KEY (assignment_id) REFERENCES assignments(id)    ON DELETE CASCADE,
    CONSTRAINT fk_qa_student  FOREIGN KEY (student_id)    REFERENCES users(id)          ON DELETE CASCADE,
    CONSTRAINT fk_qa_question FOREIGN KEY (question_id)   REFERENCES quiz_questions(id) ON DELETE CASCADE
);

-- Evaluation criteria for multi-dimensional grading
CREATE TABLE IF NOT EXISTS evaluation_criteria (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(255) NOT NULL,
    description TEXT,
    weight      DECIMAL(5,2) DEFAULT 1.00,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Per-criterion grade for each assignment
CREATE TABLE IF NOT EXISTS assignment_evaluations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id   INT NOT NULL,
    criterion_id    INT NOT NULL,
    evaluator_id    INT NOT NULL,
    grade           INT NOT NULL CHECK (grade BETWEEN 0 AND 100),
    feedback        TEXT,
    evaluated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_eval_assign    FOREIGN KEY (assignment_id) REFERENCES assignments(id)          ON DELETE CASCADE,
    CONSTRAINT fk_eval_criterion FOREIGN KEY (criterion_id)  REFERENCES evaluation_criteria(id) ON DELETE RESTRICT,
    CONSTRAINT fk_eval_evaluator FOREIGN KEY (evaluator_id)  REFERENCES users(id)               ON DELETE CASCADE
);

-- Parent-student link
CREATE TABLE IF NOT EXISTS student_parents (
    student_id  INT NOT NULL,
    parent_id   INT NOT NULL,
    PRIMARY KEY (student_id, parent_id),
    CONSTRAINT fk_sp_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sp_parent  FOREIGN KEY (parent_id)  REFERENCES users(id) ON DELETE CASCADE
);

-- Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    type        VARCHAR(50) DEFAULT 'general',
    title       VARCHAR(255),
    message     TEXT NOT NULL,
    link        VARCHAR(512) NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Feedback / messages between teachers and students/parents
CREATE TABLE IF NOT EXISTS feedback (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    subject     VARCHAR(255),
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    sent_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fb_sender   FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_fb_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ──────────────────────────────────────────────────────────
-- INDEXES
-- ──────────────────────────────────────────────────────────
CREATE INDEX idx_assign_student  ON assignments(student_id);
CREATE INDEX idx_assign_lesson   ON assignments(lesson_id);
CREATE INDEX idx_eval_assign     ON assignment_evaluations(assignment_id);
CREATE INDEX idx_notif_user      ON notifications(user_id);
CREATE INDEX idx_enroll_student  ON enrollments(student_id);
CREATE INDEX idx_lp_student      ON lesson_progress(student_id);

-- ══════════════════════════════════════════════════════════
-- SEED DATA (Demo accounts + sample content)
-- Passwords are bcrypt of "password123"
-- ══════════════════════════════════════════════════════════

INSERT INTO users (email, password, name, role, bio) VALUES
-- Admin
('admin@learndeaf.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alex Admin',   'admin',   'System administrator of LearnDeaf platform.'),
-- Teachers
('teacher1@learndeaf.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ms. Priya Sharma',  'teacher', 'Sign language educator with 8 years experience teaching deaf children.'),
('teacher2@learndeaf.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mr. Ravi Kumar', 'teacher', 'Mathematics specialist for hearing-impaired students.'),
-- Students
('student1@learndeaf.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ananya Patel',  'student', NULL),
('student2@learndeaf.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rohan Mehta',   'student', NULL),
('student3@learndeaf.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Meera Singh',   'student', NULL),
-- Parents
('parent1@learndeaf.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sunita Patel',  'parent',  'Parent of Ananya Patel.'),
('parent2@learndeaf.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Vijay Mehta',   'parent',  'Parent of Rohan Mehta.');

-- Link parents to students
INSERT INTO student_parents (student_id, parent_id) VALUES
(4, 7),   -- Ananya's parent: Sunita
(5, 8);   -- Rohan's parent: Vijay

-- ── Courses ──
INSERT INTO courses (title, description, subject, level, teacher_id) VALUES
('English Sign Language – Beginners',  'Learn basic English vocabulary using Indian Sign Language (ISL). Every lesson has a sign video, picture cards, and text.',         'English',     'beginner',     2),
('Numbers & Maths with Signs',         'Understand counting, addition, subtraction through visual demonstrations and sign-language explanations.',                           'Mathematics', 'beginner',     3),
('My World – General Knowledge',       'Explore animals, colours, fruits, and everyday objects using sign language videos and bright visual cards.',                        'GK',          'beginner',     2),
('Science Explorers',                  'Simple science concepts like plants, water cycle, and the human body taught using illustrated sign-language lessons.',              'Science',     'intermediate', 3);

-- ── Lessons ──
INSERT INTO lessons (course_id, teacher_id, title, description, sign_video_url, subtitle_text, text_content, order_index) VALUES
-- Course 1: English
(1, 2, 'Alphabets A–F with Signs',
 'Learn the first six letters of the alphabet using hand signs and visual cards.',
 'https://www.youtube.com/embed/tkMg8g8vVUo',
 'A – raise your hand with thumb up. B – hold four fingers together. C – curve your hand into a C shape. D – touch your index finger to your thumb. E – curl fingers together. F – touch your index finger and thumb.',
 'In this lesson we will learn the first 6 letters of the English alphabet using Indian Sign Language. Each letter has a unique hand shape. Watch the sign video carefully and try to copy the hand position.',
 1),

(1, 2, 'Common Greetings',
 'Hello, Good Morning, Thank You – learn daily greetings in sign language.',
 'https://www.youtube.com/embed/0FcwzMq4iWg',
 'HELLO – open palm, move from ear outward. GOOD MORNING – both hands move up from chin. THANK YOU – flat hand from mouth forward.',
 'Greetings are the first thing we learn in any language. In sign language, greetings are expressed with specific hand and body gestures. Practice in front of a mirror.',
 2),

(1, 2, 'Colours with Sign Language',
 'Red, Blue, Green, Yellow – learn colour signs with visual picture cards.',
 'https://www.youtube.com/embed/a-e8HkBrFKE',
 'RED – stroke your lips with your index finger. BLUE – shake the letter B handshape. GREEN – shake the letter G handshape. YELLOW – shake the letter Y handshape.',
 'Colours are all around us! In this lesson you will learn how to sign the four basic colours. Each colour sign often starts with the letter of that colour.',
 3),

-- Course 2: Maths
(2, 3, 'Counting 1 to 10 with Signs',
 'Learn to count from 1 to 10 using hand signs and visual number cards.',
 'https://www.youtube.com/embed/P7K7n0z2gx4',
 '1 – point one finger up. 2 – show two fingers (peace sign). 3 – three fingers up. 4 – four fingers up. 5 – open palm. 6 – touch pinky to thumb. 7 – touch ring finger to thumb. 8 – touch middle finger to thumb. 9 – touch index finger to thumb. 10 – thumbs up and shake.',
 'Numbers are the building blocks of mathematics. Watch carefully as we show each number 1 through 10 in sign language. Practise each sign slowly.',
 1),

(2, 3, 'Addition – Adding Small Numbers',
 'Learn to add numbers 1–5 visually with sign demonstrations.',
 'https://www.youtube.com/embed/AuX7nPBqDts',
 'PLUS sign – cross your index fingers. Combine the two number signs and then show the answer. Example: 2 + 3 = 5.',
 'Addition means putting two groups together to find the total. In this lesson we use number signs and visual examples on a board to show addition step by step.',
 2),

-- Course 3: GK
(3, 2, 'Animals and Their Signs',
 'Learn signs for common animals – dog, cat, bird, fish, elephant.',
 'https://www.youtube.com/embed/wPp3UyMEtFg',
 'DOG – pat your leg and snap fingers. CAT – pinch thumb and index near cheek and pull outward. BIRD – open and close index and thumb at mouth. FISH – wave flat hand like a swimming fish. ELEPHANT – trace trunk shape from nose downward.',
 'Animals are wonderful! Each animal has its own sign in ISL. Many animal signs look like the animal\'s most recognizable feature.',
 1),

(3, 2, 'Fruits and Vegetables',
 'Bright picture cards and sign videos for apple, banana, mango, carrot, and potato.',
 'https://www.youtube.com/embed/e0dJWfQHF8Y',
 'APPLE – twist index knuckle near cheek. BANANA – peel a pretend banana with both hands. MANGO – curved hand moving from wrist. CARROT – hold pretend carrot and bite. POTATO – tap two fingers on bent fingers.',
 'Fruits and vegetables keep us healthy. Today we learn to sign five common ones. Look at the picture card, watch the sign, then try yourself!',
 2),

-- Course 4: Science
(4, 3, 'Parts of a Plant',
 'Roots, stem, leaves, flower – learn plant parts with sign language and diagrams.',
 'https://www.youtube.com/embed/dQw4w9WgXcQ',
 'ROOT – point fingers downward (roots go underground). STEM – hold one hand vertical like a trunk. LEAF – wave flat hand side to side. FLOWER – touch fingertips together at nose and open like petals.',
 'Plants are living things! Every plant has roots, a stem, leaves, and often flowers. In this lesson we use a large diagram and sign language to label each part.',
 1);

-- ── Enrollments ──
INSERT INTO enrollments (student_id, course_id) VALUES
(4, 1),(4, 3),   -- Ananya in English + GK
(5, 1),(5, 2),   -- Rohan in English + Maths
(6, 2),(6, 3),(6, 4); -- Meera in Maths, GK, Science

-- ── Evaluation Criteria ──
INSERT INTO evaluation_criteria (name, description, weight) VALUES
('Sign Accuracy',        'How accurately the student performs or identifies signs.',     1.50),
('Understanding',        'Demonstrates comprehension of the lesson concept.',            1.00),
('Visual Presentation',  'Clarity and quality of video response or drawing.',            1.00),
('Effort & Completion',  'Whether the task was completed thoroughly and on time.',        0.50);

-- ── Assignments ──
INSERT INTO assignments (lesson_id, student_id, teacher_id, title, instructions, type, due_date, status, overall_grade, overall_feedback, submitted_at, graded_at) VALUES
-- Ananya – visual quiz on alphabets
(1, 4, 2, 'Alphabet Quiz – A to F',
 'Watch the sign video, then answer the 4 questions below. Each question shows a hand sign image and you must pick the correct letter.',
 'visual_quiz', '2026-06-20', 'graded', 85,
 'Excellent work Ananya! You got A, B, D correct. Review the sign for C again.',
 '2026-06-18 09:30:00', '2026-06-19 14:00:00'),

-- Ananya – video response for greetings
(2, 4, 2, 'Record a Greeting Video',
 'Record a short video of yourself signing HELLO, GOOD MORNING, and THANK YOU. Make sure your face and hands are clearly visible.',
 'video_response', '2026-06-22', 'submitted', NULL, NULL,
 '2026-06-20 10:00:00', NULL),

-- Rohan – text answer
(1, 5, 2, 'Alphabet – Write the Signs You Know',
 'Write down in your own words how you would sign each letter A to F. Describe the hand shape.',
 'text_answer', '2026-06-21', 'graded', 78,
 'Good effort Rohan! Your descriptions for A, B, E, F are correct. Try describing C and D again.',
 '2026-06-19 11:00:00', '2026-06-20 16:00:00'),

-- Rohan – counting quiz
(4, 5, 3, 'Number Signs Quiz 1–10',
 'Each question shows a hand sign photo. Select the correct number.',
 'visual_quiz', '2026-06-23', 'pending', NULL, NULL, NULL, NULL),

-- Meera – file upload
(5, 6, 3, 'Addition Worksheet Upload',
 'Download the worksheet, solve the addition problems (1+2, 3+1, 4+2, 5+5), then upload a photo of your completed work.',
 'file_upload', '2026-06-24', 'pending', NULL, NULL, NULL, NULL),

-- Meera – drawing assignment
(6, 6, 2, 'Draw and Label a Plant',
 'Draw a plant and label its roots, stem, leaves, and flower. You can upload a photo of your drawing.',
 'drawing', '2026-06-25', 'submitted', NULL, NULL,
 '2026-06-22 13:00:00', NULL);

-- ── Quiz Questions for Assignment 1 (Ananya – Alphabet) ──
INSERT INTO quiz_questions (assignment_id, question_text, option_a, option_b, option_c, option_d, correct_option, points, order_index) VALUES
(1, 'Which letter does this sign represent? (Thumb pointing up, fist closed)',       'A', 'B', 'C', 'D', 'a', 10, 1),
(1, 'Four fingers held straight and together, thumb folded – which letter is this?', 'C', 'D', 'B', 'F', 'c', 10, 2),
(1, 'Index finger touching thumb, forming a circle – which letter?',                 'D', 'E', 'F', 'A', 'a', 10, 3),
(1, 'All fingers curled inward touching palm – which letter?',                       'E', 'D', 'C', 'B', 'a', 10, 4);

-- ── Quiz Questions for Assignment 4 (Rohan – Numbers) ──
INSERT INTO quiz_questions (assignment_id, question_text, option_a, option_b, option_c, option_d, correct_option, points, order_index) VALUES
(4, 'One finger pointed straight up – what number?',              '1',  '2',  '3',  '4',  'a', 10, 1),
(4, 'Two fingers up like a peace sign – what number?',            '2',  '3',  '1',  '5',  'a', 10, 2),
(4, 'Open palm, all five fingers spread – what number?',          '5',  '4',  '6',  '3',  'a', 10, 3),
(4, 'Thumbs up, hand shaking slightly – what number?',            '10', '7',  '8',  '9',  'a', 10, 4);

-- ── Ananya's Quiz Answers (submitted & graded) ──
INSERT INTO quiz_answers (assignment_id, student_id, question_id, selected_option, is_correct) VALUES
(1, 4, 1, 'a', 1),
(1, 4, 2, 'c', 1),
(1, 4, 3, 'b', 0),
(1, 4, 4, 'a', 1);

-- ── Evaluations for Ananya's Alphabet Quiz ──
INSERT INTO assignment_evaluations (assignment_id, criterion_id, evaluator_id, grade, feedback) VALUES
(1, 1, 2, 90, 'Great sign recognition for most letters.'),
(1, 2, 2, 85, 'Shows clear understanding of the lesson.'),
(1, 3, 2, 80, 'N/A – quiz type, visual response not applicable.'),
(1, 4, 2, 85, 'Submitted on time, all questions answered.');

-- ── Lesson Progress ──
INSERT INTO lesson_progress (student_id, lesson_id, watched_pct, completed) VALUES
(4, 1, 100, 1),
(4, 2, 60,  0),
(4, 6, 100, 1),
(5, 1, 100, 1),
(5, 4, 45,  0),
(6, 4, 100, 1),
(6, 5, 100, 1),
(6, 6, 30,  0);

-- ── Notifications ──
INSERT INTO notifications (user_id, type, title, message, link) VALUES
(4, 'grade',      'Assignment Graded!',        'Your Alphabet Quiz has been graded. Score: 85/100.',           '/student/assignments.php'),
(4, 'reminder',   'Assignment Due Soon',       'Record a Greeting Video is due on 22 June.',                   '/student/assignments.php'),
(5, 'grade',      'Assignment Graded!',        'Your text assignment was graded. Score: 78/100.',               '/student/assignments.php'),
(7, 'progress',   "Ananya's Progress Update",  'Ananya completed the Alphabet lesson and scored 85 on her quiz.','/parent/dashboard.php'),
(8, 'progress',   "Rohan's Progress Update",   'Rohan completed the Alphabet lesson. He has a quiz due June 23.','/parent/dashboard.php'),
(2, 'submission', 'New Submission',            'Ananya Patel submitted her Greeting Video assignment.',          '/teacher/assignment_review.php');

-- ── Feedback messages ──
INSERT INTO feedback (sender_id, receiver_id, subject, message) VALUES
(2, 4, 'Great work on Alphabets!',   'Hi Ananya, you are doing wonderfully with the sign language alphabets. Keep practising the C sign!'),
(2, 7, 'Ananya Progress Report',     'Dear Sunita ji, Ananya has completed Lesson 1 and scored 85% on her quiz. She is progressing well!'),
(4, 2, 'Question about Lesson 2',    'Ms. Priya, I am confused about the THANK YOU sign. Can you show it again?'),
(3, 5, 'Keep it up Rohan!',          'Hi Rohan, good description of the signs. Please try the quiz again to improve your number signs.'),
(3, 8, 'Rohan Progress Report',      'Dear Vijay ji, Rohan has completed Lesson 1 with 78%. His number quiz is still pending. Please encourage him.');
