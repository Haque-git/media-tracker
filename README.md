# Media Tracker

Digital library of personal media (games, books, films, songs).

## Setup
1. Install XAMPP and start Apache + MySQL.
2. Put this folder in C:\xampp\htdocs\media-tracker
3. Open http://localhost/phpmyadmin > Import > choose database/schema.sql, then database/seed.sql.
4. Import database/seed_more.sql for the expanded sample catalog and tier lists.
5. Optionally import database/seed_passwords.sql to set the sample users' password to password123.
6. Copy config.example.php to config.php and adjust if your DB credentials differ.
7. Open http://localhost/media-tracker/public/

## Features
- Track media as wishlist, in progress, finished, or abandoned; rate and review items.
- Build private or public tier lists from finished items.
- View a personal dashboard with clickable status summaries that open full library category pages, alongside recent reviews, followed-user activity, and recommendations.
- Recommendations match a user's tracked and reviewed genres, weighted by tracking status and rating. New users without genre preferences see popular, well-rated public catalog items.
- Use the warm editorial light theme by default, with the original dark theme available from the theme toggle.
- Same-site page transitions animate where supported, with reduced-motion preferences respected.

## Rules for working together
- Every schema change goes into database/schema.sql or a numbered file in database/migrations/.
- Never commit config.php or uploaded files.