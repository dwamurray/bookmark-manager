# Bookmark Manager

Simple PHP + MySQL bookmark manager.

## Setup

1. Copy the credentials template and fill in real values:
   ```bash
   cp config.local.php.example config.local.php
   # edit config.local.php with your MySQL host, database name, user, and password
   ```
2. Run the bootstrap script (creates the database and tables if they do not exist, and seeds sample data when empty):
   ```bash
   php bootstrap.php
   ```
   Or visit `http://your-host/bootstrap.php` once in a browser.
3. Serve the directory with a PHP web server (e.g. `php -S localhost:8000` or via Docker/Apache/Nginx).

`config.local.php` is listed in `.gitignore` and should never be committed.

## Files

- `index.html` / `add.html` — frontend
- `*.php` — API endpoints
- `config.php` — loads credentials and creates the PDO connection
- `helpers.php` — shared utilities
