# E-Learning Application for Deaf Children

## Project Overview
The E-Learning Application for Deaf Children is a web-based academic project designed to support digital learning for deaf children. It provides a platform with separate sections for students, teachers, parents, and administrators.

## Objectives
- Provide a digital learning platform for deaf children.
- Support interaction between students, teachers, and parents.
- Organize learning content and course information.
- Provide administrators with tools to manage users and courses.

## Technologies Used
- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MySQL

## Project Modules
- **Admin:** Course and user management.
- **Student:** Student dashboard and learning-related features.
- **Teacher:** Teacher-related features.
- **Parent:** Parent dashboard and feedback.
- **Authentication:** Login, registration, logout, and session management.

## Project Structure

```text
e-learning-application-for-deaf-children/
│
├── admin/
├── assets/
│   ├── css/
│   └── js/
├── auth/
├── config/
├── database/
├── parent/
├── partials/
├── student/
├── teacher/
├── utils/
├── config.php
├── index.php
└── upload.php
```

## Database
The project includes `database/schema.sql` for the database structure.

## How to Run the Project
1. Install XAMPP on your computer.
2. Start Apache and MySQL.
3. Create a database using phpMyAdmin.
4. Import the `database/schema.sql` file.
5. Place the project folder inside the XAMPP `htdocs` directory.
6. Check and update the database settings in `config.php`.
7. Open your browser and visit:

   `http://localhost/e-learning-application-for-deaf-children/`

## Project Type
Academic MCA Project

## Future Enhancements
- Improve accessibility and user experience.
- Add more interactive learning resources.
- Enhance learning progress tracking.
- Introduce additional communication and feedback features.
