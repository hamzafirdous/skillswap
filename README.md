# SkillSwap, Student Skill Exchange Platform

A real database-driven academic project built with Core PHP 8+, MySQL, HTML5, CSS3, Bootstrap 5, Vanilla JavaScript, and Font Awesome. No framework, AI service, Firebase, Node backend, or external API is required.

## Features

- Session authentication for students and administrators
- Secure password hashing, prepared statements, CSRF tokens, role guards, output escaping, and image validation
- Student profiles with avatar, city, bio, teaching skills, learning goals, ratings, and reviews
- Searchable discovery with name, skill, city, rating, and sorting filters
- Transparent reciprocal skill matching percentage
- Exchange requests with pending, accepted, rejected, cancelled, and completed workflow
- Active exchange workspaces with progress, notes, task checklist, and partner messaging
- Internal conversations, unread counts, notifications, and review submission
- Admin dashboard with user, skill, category, request, exchange, review, and report management
- Responsive dark black and gold startup-style interface

## XAMPP installation

1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy the `skillswap` folder into `C:\xampp\htdocs\skillswap`.
3. Open `http://localhost/phpmyadmin`.
4. Import `database.sql`. It creates the `skillswap` database, tables, demo users, skills, requests, and an active exchange.
5. If your MySQL credentials differ, edit only `config/database.php`.
6. Open `http://localhost/skillswap/`.

## Demo credentials

- Admin: `admin@skillswap.local` or `admin`, password: `password`
- Student: `hamza@skillswap.local` or `hamza`, password: `password`
- Other students: `ali`, `ahmed`, `sara`, `ayesha`, `usman`, all with password `password`

If the seeded password does not verify on a very old PHP/MySQL setup, create a temporary password with `password_hash('password', PASSWORD_DEFAULT)` in PHP and replace the hash in the SQL import, then re-import.

## Matching algorithm

`calculateMatchPercentage()` compares two directions:

1. Skills the current student can teach against skills the other student wants to learn.
2. Skills the current student wants to learn against skills the other student can teach.

The score is `(forward matches + reverse matches) / current user's total listed skills * 100`, capped at 100. `findSkillMatches()` calculates the score for every active student, attaches matched skills, and sorts by the best reciprocal fit.

## Folder map

- `config/`: PDO database connection
- `includes/`: session guards, reusable queries, layout, navigation, flash messages, matching logic
- `assets/`: responsive CSS and small vanilla JS enhancements
- `admin/`: role-protected management console
- `uploads/profiles/`: validated profile image uploads
- `database.sql`: schema plus realistic demo data

## Viva-friendly explanation

The application follows a simple request/response architecture. PHP pages validate form input, use PDO prepared statements for MySQL operations, set session state, and redirect with friendly flash messages. Foreign keys keep relationships consistent. The match percentage is deliberately deterministic and explainable, which makes it easy to demonstrate without any AI or API dependency.

## Troubleshooting

- **Database connection error:** start MySQL, confirm the database was imported, and verify `config/database.php`.
- **Profile uploads fail:** make sure `uploads/profiles` is writable by Apache and the file is JPG, PNG, or WEBP under 2 MB.
- **Blank page:** check Apache's PHP error log, then enable PHP error logging in your local XAMPP configuration only while debugging.
- **Admin redirect:** the account must have `role = 'admin'` and `is_active = 1` in the `users` table.
