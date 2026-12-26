## Prepare PHP and MySQL

Copy the complete PHP release, including hidden files, data, vendor and public assets. For the Yonkovator site place the complete release under pathkeeper/ and follow the .htaccess checks in README.md before adding credentials. Use PHP 8.2 or later and MySQL 8 with InnoDB. Run these commands from the application folder to check the PHP extensions and generate a private instance key.

```sh
php -d memory_limit=512M bin/check.php
php bin/configure.php
```

## Connect a new database

Create an empty utf8mb4 database and a dedicated database user. Set the DSN, username and password in config.php. Keep the generated key. Protect this file and limit read access to the application account and operator. See the release README.md for SQL and web configuration examples.

## Initialize a new site

For a fresh installation, create tables, seed the catalogs and create the first Admin.

```sh
php bin/install.php
php bin/create-admin.php admin@example.com 'Table Admin'
```

Sign in with the printed temporary password, change it and set up an authenticator. See [hosting](/help/hosting) for the scheduled worker and permissions.

## Move existing records

Use the separate migration guide in MIGRATION.md. Rehearse on a backup, use a separate empty destination, run the schema-only installer and check the import before applying it. The importer brings over the original accounts. Keep trial records separate.
