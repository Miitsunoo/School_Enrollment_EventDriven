# Pinaasa National High School Online Enrollment

A PHP and MySQL enrollment portal for students and administrators.

## Local setup

1. Use PHP with the `mysqli` extension and a MySQL/MariaDB database.
2. Create and select a database named `online_enroll`, then import `online_enroll (2).sql`.
3. Configure `ONLINE_ENROLL_DB_HOST`, `ONLINE_ENROLL_DB_USER`, `ONLINE_ENROLL_DB_PASSWORD`, and `ONLINE_ENROLL_DB_NAME` in the PHP web-server environment. Defaults are `localhost`, `root`, an empty password, and `online_enroll`.
4. For an existing database, run `migrations/20261202_password_hash_capacity.sql` before using the portal. It expands the password column for modern password hashes and enables transactions on account/enrollment tables.
5. Serve the `Online_enroll_for_sharing` directory through a PHP-enabled web server and open `index.php`.

Older accounts with plain-text passwords are upgraded to PHP password hashes after a successful sign-in. New student accounts and password changes are saved as hashes.

## phpMyAdmin / XAMPP database setup

The SQL dump creates tables but does not create or select the database. If phpMyAdmin reports `#1046 - No database selected`, create the database and select it in the left sidebar before importing the dump.

1. In phpMyAdmin, open the **SQL** tab and create the database:

   ```sql
   CREATE DATABASE IF NOT EXISTS online_enroll
     CHARACTER SET utf8
     COLLATE utf8_general_ci;
   ```

2. Click `online_enroll` in the left sidebar, then import `online_enroll (2).sql`. If tables already exist, inspect or back up the database before importing again; the dump also inserts sample records.
3. While `online_enroll` is selected, apply the schema migration. Either import `migrations/20261202_password_hash_capacity.sql`, or run:

   ```sql
   ALTER TABLE usertbl MODIFY password VARCHAR(255) NOT NULL;
   ALTER TABLE usertbl ENGINE=InnoDB;
   ALTER TABLE studenttbl ENGINE=InnoDB;
   ALTER TABLE student_subject ENGINE=InnoDB;
   ```

4. Create a database-only account for the PHP app. Replace the example password with a strong password of your own:

   ```sql
   CREATE USER 'enroll_app'@'localhost'
     IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';

   GRANT SELECT, INSERT, UPDATE, DELETE
     ON online_enroll.*
     TO 'enroll_app'@'localhost';
   ```

   If that user already exists, use `ALTER USER 'enroll_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';` instead of `CREATE USER`, then run the `GRANT` statement.
5. Set the PHP environment variables to `ONLINE_ENROLL_DB_HOST=localhost`, `ONLINE_ENROLL_DB_USER=enroll_app`, `ONLINE_ENROLL_DB_PASSWORD` to the password you chose, and `ONLINE_ENROLL_DB_NAME=online_enroll`. Restart Apache so PHP receives the updated environment.

Do not grant this application account global privileges or commit its password to the repository.

## Enrollment flow

Students choose subjects for their course, review the calculated unit and fee estimate, then send an enrollment request. They can follow its Pending/Approved state from **Enrollment Status**. Administrators review and approve submissions from **Enrollments**.

The fee estimate uses the existing rates in `student/showsubs.php` (296 per unit, plus the configured fixed and lab/tutorial charges); confirm those rates with the registrar before using them for actual billing. The legacy schema does not record an enrollment term or submission timestamp, so the status page shows request order rather than dates.

The portal uses the included Pinaasa National High School campus, brochure, and seal images for its school-themed interface.
