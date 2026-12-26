# Pathkeeper for PHP and MySQL

## Install at https://yonkovator.com/pathkeeper

Copy the **contents** of this folder into the site's `pathkeeper/` directory, including both hidden `.htaccess` files. The layout should include the following files.

```text
pathkeeper/
    .htaccess
    bootstrap.php
    public/
        .htaccess
        index.php
        static/
    app/
    bin/
    data/
    vendor/
    views/
```

The outer .htaccess sends requests to public/index.php and serves /pathkeeper/static/ from public/static/. Direct requests for private files and /pathkeeper/public/ are blocked. Apache may add a trailing slash to /pathkeeper. No change to the main domain's document root is required.

**Before uploading credentials or private data**, confirm Apache 2.4.8+ honors .htaccess with mod_rewrite and AllowOverride FileInfo Options. Open `/pathkeeper/help` and confirm `/pathkeeper/schema.sql` and `/pathkeeper/app/routes.json` return 403 or 404. If either file downloads, stop and fix the hosting configuration. If the main site's rewrite rules intercept these requests, add the following exception to the main site's .htaccess after RewriteEngine On and before its catch-all rule. Use L here so the subdirectory rules still run.

```apache
RewriteRule ^pathkeeper(?:/|$) - [L]
```

Set **Application Base URL** in Administration → Email Configuration to `https://yonkovator.com/pathkeeper`. Use the same URL in migration.php. All commands below run from the directory containing bootstrap.php.

The server runs PHP and MySQL. The PHP libraries and browser assets are included. Deployment needs no package manager, build step, Python, Node.js, or external PDF programs.

## 1. Prepare the server

Use PHP 8.2 or newer, with the same extensions for CLI and web requests. Enable PDO MySQL, mbstring, intl, GD (JPEG, PNG, WebP), EXIF, OpenSSL, Sodium, cURL, fileinfo and Argon2id password support. Use MySQL 8 with InnoDB, utf8mb4 and FULLTEXT support. The integration tests here used PHP 8.6 and MariaDB 13.1. Use a current desktop browser for large rulebooks.

Run commands from the copied directory. On shared hosting, use the hosting console or an SSH terminal. Test PHP and the bundled catalogs before installing.

```sh
php -d memory_limit=512M bin/check.php
php bin/configure.php
```

The second command writes a private `config.php` with a random encryption key. It leaves any existing config intact. Back up the key with the database. It protects authenticator secrets, SMTP credentials and queued mail. Do not regenerate it when deploying updates.

## 2. Create an empty database

Use your hosting provider's database panel or run the following as a MySQL operator. Replace the password and match the account host to the PHP host. Choose a unique database name. The app only initializes an empty database.

```sql
CREATE DATABASE pathkeeper_php CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pathkeeper_php'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_LONG_RANDOM_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, INDEX, REFERENCES
ON pathkeeper_php.* TO 'pathkeeper_php'@'localhost';
```

Edit `config.php`. Set `dsn` to `mysql:host=localhost;dbname=pathkeeper_php;charset=utf8mb4` for local socket access or `mysql:host=127.0.0.1;port=3306;dbname=pathkeeper_php;charset=utf8mb4` for local TCP. Set `user` and `password` to the matching account. Leave `secure_cookies` true for HTTPS. Use false only for a local HTTP trial. Leave `key` unchanged.

Make `config.php` readable only by the operator, PHP and the scheduled task. Make `storage/rulebooks/` writable by PHP and the scheduled task. Run the following as the PHP service account, or adjust the owner and group for your host.

```sh
mkdir -p storage/rulebooks
chmod 700 storage storage/rulebooks
```

## 3. Initialize the trial or a fresh installation

```sh
php bin/install.php
php bin/create-admin.php admin@example.com 'Table Admin'
```

The installer creates the tables in `schema.sql` and seeds the catalog and settings. The second command prints a temporary password once. Sign in, change the password, enroll your authenticator and store the recovery codes privately. Public registration only creates Players.

After initialization the runtime account needs SELECT, INSERT, UPDATE and DELETE. If you granted the example privileges, remove setup privileges as the operator.

```sql
REVOKE CREATE, INDEX, REFERENCES ON pathkeeper_php.* FROM 'pathkeeper_php'@'localhost';
```

**For migration**, keep the trial database separate. Use an empty second database and `php bin/install.php --schema-only` in step 5. The importer preserves original user IDs, so trial accounts and production accounts cannot share the target.

## 4. Serve and verify

For the Yonkovator installation, use the subdirectory instructions above. The following dedicated-host configuration is optional. Only for a separate host serving the app at its root, set the document root to the absolute path ending in `/php/public`. On Apache enable mod_rewrite and allow the supplied .htaccess rules (Options and FileInfo). On nginx point PHP-FPM at `public/index.php`, serve `/static/` directly, and route other paths to that front controller. Deny dotfiles. Example nginx directives inside the HTTPS server block follow. Adjust the root and PHP socket for your host.

```nginx
root /srv/pathkeeper/public;
client_max_body_size 501m;
location ~ /\. { deny all; }
location /static/ { try_files $uri =404; }
location / { try_files $uri /index.php?$query_string; }
index index.php;
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    fastcgi_pass unix:/run/php/php-fpm.sock;
}
```

Ensure .mjs files have a JavaScript MIME type and .wasm files use application/wasm. PHP-FPM can read `public/.user.ini`. For other setups configure memory_limit=512M, max_input_vars=3500, upload_max_filesize=500M, post_max_size=501M and display_errors=Off. Match proxy and hosting limits to the largest PDF you plan to upload. Keep request URLs for account and invitation links out of access logs. Configure trusted proxy handling on the web server, since rate limiting reads REMOTE_ADDR.

For local testing only, from this folder, run the following and open http://127.0.0.1:8080/login.

```sh
php -d memory_limit=512M -d max_input_vars=3500 -d upload_max_filesize=500M -d post_max_size=501M -S 127.0.0.1:8080 -t public public/index.php
```

Check `https://yonkovator.com/pathkeeper/health` (or `/health` on a dedicated host) for JSON with status ok. Test login, create a campaign, finish a character, change a sheet field, reload and confirm it persisted. Check that another Player cannot open that character.

- **Mail and cleanup**. Run `php bin/worker.php` once a minute with cron as the application account. Example cron entry follows. The worker takes a database lock, processes up to 25 messages, retries file cleanup and clears expired sessions. Review the Application Base URL before enabling delivery in Administration. Send a test only to an address you control.
- **Rulebooks**. Upload a PDF as an Admin. Keep one Admin library tab open until preparation finishes. The browser uses local PDF.js and Tesseract.js assets to render pages, extract text and perform English OCR. Reopen the library to resume. The server retains private originals, page JPEGs, covers and the MySQL search index. Allow extra disk space for page images. The browser processes the PDF in memory. A 500 MB file may exceed the browser's available memory. Search indexes the first 16,000 characters of each page.

```cron
* * * * * /usr/bin/php /absolute/path/to/pathkeeper/bin/worker.php
```

## Optional migration from a legacy Python installation

The DreamHost installation has already been migrated. For a separate legacy installation, use [MIGRATION.md](MIGRATION.md) after the trial succeeds. It covers backup, a dry run, import, verification and rollback. The PHP port uses its own encryption key and a separate database. Do not point the PHP app at the original database.

## Maintenance

Back up the database, `storage/` and `config.php` together. Keep backups encrypted and off the public web server. Test a restore on an isolated host. Update code without replacing these private files. The two PHP dependencies are locked in `composer.lock`. Their sources and licenses are in `vendor/`. Browser library versions are listed in [THIRD_PARTY.md](THIRD_PARTY.md).

Pause writes, browser indexing and cron before a complete backup. Run `php bin/backup.php /private/backups` with an existing private directory outside the app. The new directory contains database.sql, the key-bearing config.php and storage files. Keep it encrypted. A .partial file indicates an unfinished backup. Restore database.sql into an empty database with the MySQL client, restore storage and the matching config.php, then adjust the DSN. Login sessions and throttle records are omitted.

For authorized local account recovery, run `php bin/recover.php reset-password EMAIL` or `php bin/recover.php reset-totp EMAIL`. Confirm the email at the prompt. Both revoke the account's sessions. Use the Admin reindex control to regenerate a rulebook cover and its reader pages.
