# Media Tracker

Digital library of personal media (games, books, films, songs).

## Setup
1. Install XAMPP and start Apache + MySQL.
2. Put this folder in C:\xampp\htdocs\media-tracker
3. Open http://localhost/phpmyadmin > Import > choose database/schema.sql (then database/seed.sql if present).
4. Copy config.example.php to config.php and adjust if your DB credentials differ.
5. Open http://localhost/media-tracker/public/

## Rules for working together
- Every schema change goes into database/schema.sql or a numbered file in database/migrations/.
- Never commit config.php or uploaded files.