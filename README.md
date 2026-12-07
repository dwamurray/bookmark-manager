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
4. (Optional) Enable login protection:
   ```bash
   php -r "echo password_hash('your-chosen-password', PASSWORD_DEFAULT), PHP_EOL;"
   ```
   Paste the hash into `$auth_password_hash` in `config.local.php`.
   You can also set `$allowed_ips` to restrict by IP address.
5. Serve the directory with a PHP web server.

`config.local.php` is listed in `.gitignore` and should never be committed.

## Files

- `index.html` / `add.html` — frontend
- `*.php` — API endpoints
- `config.php` — loads credentials and creates the PDO connection
- `helpers.php` — shared utilities
