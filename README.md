# Bookmark Manager

Simple PHP + MySQL bookmark manager.

## Setup

1. Create the database and tables:
   ```bash
   mysql -u root -p < schema.sql
   ```
2. Copy the credentials template:
   ```bash
   cp config.local.php.example config.local.php
   ```
3. Edit `config.local.php` and set your database host, name, user, and password.
4. Serve the directory with a PHP web server (e.g. `php -S localhost:8000` or via Docker/Apache/Nginx).

`config.local.php` is listed in `.gitignore` and should never be committed.

## Files

- `index.html` / `add.html` — frontend
- `*.php` — API endpoints
- `config.php` — loads credentials and creates the PDO connection
- `helpers.php` — shared utilities
