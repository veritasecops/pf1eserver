# Cut over from the existing Pathkeeper service

The importer expects the current schema represented by this checkout. It uses a read-only source transaction and a separate empty destination. No credentials, real data, or production backup are included. Run the trial first. Keep the old service available for rollback.

## Rehearse with a backup

1. On the existing server, back up the database, the matching `.env` and `storage/rulebooks/`. The original application's backup command below writes a private archive containing the standard database and storage directory. If PF_STORAGE was customized, copy that directory separately. Transfer backups over a private channel. Keep them outside all web roots.
2. Restore `database.sql` into a separate MariaDB staging database, using a compatible MariaDB client. Create a SELECT-only account for the staging database. You can also connect via a private tunnel to a stopped-for-writes original database. Keep the database listener private. Do not restore the legacy SQL dump into the PHP target.
3. Make a separate private copy of the PHP folder for cutover. Use a **new empty MySQL database**, for example `pathkeeper_live`, and an empty `storage/rulebooks/`. Follow the database and file-permission steps in README.md. Keep the web server and scheduled worker pointed at the trial until verification. In the cutover copy run the commands below. Do not create a trial Admin here. Existing accounts come from the source.
4. Set `migration.php` to the source DSN, SELECT-only user and password. Set `source_key` to the original PF_ENCRYPTION_KEY value from the matching .env. Set `rulebooks` to the absolute path of the restored folder containing one subdirectory per book and `public_base_url` to `https://www.yonkovator.com/pathkeeper`. Keep the new key in config.php. Never paste either key into chat or a command line.

Original server backup command, using the existing installation's management utility

```sh
cd /opt/pf1eserver
sudo .venv/bin/python -m pathkeeper.manage backup
```

Example restore into an already-created private, empty staging database

```sh
mariadb -u staging_operator -p pathkeeper_source < /private/backup/database.sql
```

New server commands, from the cutover copy

```sh
php bin/install.php --schema-only
cp migration.example.php migration.php
chmod 600 migration.php
```

After editing migration.php, run the rehearsal. Allow enough disk space for the import, transaction logs and rendered rulebook images. Increase MySQL max_allowed_packet if the largest character or catalog row exceeds the server limit.

```sh
php -d memory_limit=512M bin/migrate.php --check
```

The check performs real test inserts, verifies counts, parses JSON, verifies and re-encrypts stored secrets, checks source files and rolls back. No rows are retained. InnoDB can advance auto-increment counters during a rollback. A missing column means the legacy schema needs review before proceeding. A failed secret check requires the original key that matches the backup.

## Final migration

1. Stop writes to the old service. Drain its automatic email queue and pause the original mail and rulebook workers. Queued emails can contain old URLs. Refresh the backup and staging copy after writes stop. Keep both PHP web traffic and its worker off the destination.
2. Repeat `--check` on the final snapshot. Review counts. Run the command below once. It refuses a populated destination or existing destination book folders. It checks copied PDFs and covers with SHA-256 before commit. A failed import rolls back the database. If the connection or process dies, inspect the destination before retrying. Use a fresh empty destination if the commit outcome is uncertain.

```sh
php -d memory_limit=512M bin/migrate.php --apply
```

3. Compare the printed counts with the source. Check original Admin and Player logins, authenticator codes, roles, memberships, campaigns, an NPC, a portrait, an edited character, a saved draft, equipment, treasure history and catalog changes. Verify the Application Base URL and delivery settings. The importer preserves password hashes, recovery codes, account tokens, invitations, audit and mail history. It converts Fernet-protected secrets to Sodium using the PHP instance key. Existing sessions, throttle buckets, abandoned index generations and pending file deletions are excluded. Everyone signs in again. Old emailed URLs still point at the old hostname, so preserve that hostname or issue new links.
4. Open Manage rulebooks as an Admin and keep that tab open. Existing published search pages remain available while the browser regenerates reader images and indexes from private PDFs. Check a page, an OCR result and role restrictions before inviting users.
5. Back up the new database, storage and config.php. Remove migration.php and staging credentials from the deployed copy, revoke the temporary SELECT account and remove setup privileges. Switch the pathkeeper directory to the cutover copy, including the outer and inner .htaccess files. Verify /pathkeeper/health and sign-in over HTTPS, then enable the PHP worker. Keep the original service stopped and the old backup secure.

## Rollback

Before reopening writes, switch the host back to the original service and restart only its workers. If the new site has accepted changes, first freeze it and back up its database, config.php and storage. Reconcile those changes before switching back. The migration is one-way and cannot merge divergent databases.
