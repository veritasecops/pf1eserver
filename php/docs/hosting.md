## Web server

For the Apache subdirectory installation, keep both .htaccess files and open `https://www.yonkovator.com/pathkeeper`. For a dedicated host, serve the public directory at the site root. Route application requests to index.php and serve static files directly. The supplied Apache rules require mod_rewrite. See the release README for nginx and PHP settings. Configure the web server to trust only your own proxy and avoid logging private account links.

## Private files

Keep config.php outside the document root. The web and scheduled PHP processes need read access to the code and config, and write access to storage/rulebooks. The runtime database user needs SELECT, INSERT, UPDATE and DELETE.

## Scheduled tasks

Schedule the command below every minute from the application directory. Use absolute paths in cron. The worker handles queued email, expired sessions and pending rulebook file cleanup.

```sh
php bin/worker.php
```

## Rulebook processing

Upload a readable PDF using Manage rulebooks. Leave one Admin library tab open to render pages and index text. Large files require sufficient browser memory. The browser runs English OCR on scanned pages. Reopening the library resumes pending work. Reindexing keeps the previous search results available until the replacement is ready.
