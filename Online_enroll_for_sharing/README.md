# John Paul College Online Enrollment

A PHP and MySQL enrollment portal for students and administrators.

## Local setup

1. Use PHP with the `mysqli` extension and a MySQL/MariaDB database.
2. Import `online_enroll (2).sql` into a database named `online_enroll`.
3. Configure `ONLINE_ENROLL_DB_HOST`, `ONLINE_ENROLL_DB_USER`, `ONLINE_ENROLL_DB_PASSWORD`, and `ONLINE_ENROLL_DB_NAME` in the PHP web-server environment. Defaults are `localhost`, `root`, an empty password, and `online_enroll`.
4. For an existing database, run `migrations/20261202_password_hash_capacity.sql` before using the portal. It expands the password column for modern password hashes and enables transactions on account/enrollment tables.
5. Serve the `Online_enroll_for_sharing` directory through a PHP-enabled web server and open `index.php`.

Older accounts with plain-text passwords are upgraded to PHP password hashes after a successful sign-in. New student accounts and password changes are saved as hashes.

## Enrollment flow

Students choose subjects for their course, review the calculated unit and fee estimate, then send an enrollment request. They can follow its Pending/Approved state from **Enrollment Status**. Administrators review and approve submissions from **Enrollments**.

The fee estimate uses the existing rates in `student/showsubs.php` (296 per unit, plus the configured fixed and lab/tutorial charges); confirm those rates with the registrar before using them for actual billing. The legacy schema does not record an enrollment term or submission timestamp, so the status page shows request order rather than dates.

The portal uses the included campus and crest images for its school-themed interface.
