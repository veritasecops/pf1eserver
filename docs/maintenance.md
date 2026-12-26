## Check service health

Open /pathkeeper/health on Yonkovator or /health on a dedicated host to verify the database connection. Inspect the PHP error log and scheduled worker log for errors. Public help works independently of the database.

## Backups and recovery

Back up the MySQL database, config.php and the complete storage directory together. Protect the backups as carefully as the application itself. Losing the instance key makes encrypted secrets unreadable. Test recovery on a private host with scheduled delivery disabled. Confirm a login, a saved character and a rulebook page.

## Account recovery

Use a saved recovery code or ask another Admin to reset the authenticator. If no Admin can sign in, a trusted server operator can create a temporary Admin with a unique email using the command below. Sign in, change the password, enroll an authenticator, recover the original Admin account, and remove the temporary account after confirming access.

```sh
php bin/create-admin.php recovery@example.com 'Recovery Admin'
```

## Updates

Keep config.php and storage intact when replacing application files. Run the deployment checks and review the release notes for schema changes. The installer is for empty databases.
