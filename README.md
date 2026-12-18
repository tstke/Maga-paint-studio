# MAGA Paint Studio
Plan painting jobs, mix colour previews, save and print. PHP 8.1+, MySQL 8 / MariaDB 10.4+.

## Deploy (domain root)
1. Create a database and import `database/schema.sql` (phpMyAdmin > Import).
2. Unzip into `htdocs` / `public_html`, including the hidden files.
3. Copy `.env.example` to `.env` and fill in the DB details.
4. Enable HTTPS. Check that `/.env` and `/app/config.php` do NOT show their contents.

Local: `php -S localhost:8000 -t public`. Test: `php tests/calculator_test.php`.

## Limits
Coverage and prices in `app/config.php` are placeholders. Saved items are tied to one browser.
