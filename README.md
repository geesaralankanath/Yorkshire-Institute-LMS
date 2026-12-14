# Yorkshire Institute LMS

Yorkshire Institute LMS is a PHP and MySQL learning management system with separate portals for students, lecturers, and administrators.

## Features

- **Student portal:** PDO-backed sign-in, role-protected sessions, profile editing and photo uploads, student-specific dashboard data, courses, and email-based password recovery.
- **Lecturer portal:** dashboard, courses, students, assignments, announcements, attendance, schedule, profile, and settings.
- **Admin portal:** dashboard, student and faculty management, courses, class schedules, attendance, examinations, finance, announcements, and settings.
- **Password recovery:** reset links expire after 30 minutes and require an emailed 8-character verification code. Reset emails are sent through PHPMailer and SMTP.
- **Responsive interfaces:** PHP-rendered pages, JavaScript interactions, project CSS, and Tailwind CSS for the student sign-in interface.

## Requirements

- PHP 8.1 or later with `pdo_mysql` enabled.
- MySQL or MariaDB.
- Composer.
- Node.js and npm (needed to build the Tailwind CSS output).

## Setup

1. **Get the project and install PHP dependencies.**

   ```sh
   composer install
   ```

2. **Create the database.**

   The MySQL Workbench model is in [`yorkshire_db.mwb`](./yorkshire_db.mwb). Use MySQL Workbench to open the model, create/forward-engineer the schema into your MySQL server, and create the database named `yorkshire-institute_db` (or use the database name you configure for the application).

   This repository does not include a `.sql` schema dump. If you have an existing database dump, import it into your MySQL server instead.

3. **Configure the database connection.**

   Configure the `DB_USER` and `DB_PASSWORD` environment variables for the PHP process. The optional `DB_HOST`, `DB_PORT`, and `DB_NAME` variables default to `localhost`, `3306`, and `yorkshire-institute_db`. Keep credentials out of source control. The shared connection uses PDO with native prepared statements and `utf8mb4`.

   For local XAMPP development when Apache or PHP CLI cannot inherit environment variables, create the Git-ignored `config/database.local.php` file returning an array with `host`, `port`, `database`, `username`, and `password` keys. This fallback is loaded only for localhost requests or PHP CLI running under XAMPP on Windows, and is disabled when `APP_ENV` is set to anything other than `local`. Environment variables take precedence. Set `APP_ENV=production` in deployed Apache and CLI processes.

4. **Build the Tailwind CSS file.**

   ```sh
   npm install
   npm run build:css
   ```

   The build writes `dist/tailwind.css`, which is ignored by Git and must be generated locally.

5. **Configure password-reset email (optional).**

   Create a private `config/mail.php` file. This file is ignored by Git. It must return an array with these keys:

   ```php
   <?php
   return [
       'smtpHost' => 'smtp.example.com',
       'smtpPort' => 587,
       'smtpUsername' => 'your-sender@example.com',
       'smtpAppPassword' => 'your-private-smtp-app-password',
       'fromName' => 'Yorkshire Institute',
       'appBaseUrl' => 'http://localhost/Yorkshire-Institute-LMS',
       'adminPasswordResetSecret' => 'replace-with-a-random-secret-at-least-32-characters-long',
   ];
   ```

   Use your SMTP provider’s settings and a long, randomly generated reset secret. For Gmail, use its SMTP host and an app password; do not use your normal account password. The `appBaseUrl` must point to the project’s public base URL. Plain HTTP is accepted only for local development; use HTTPS in production.

6. **Run the application locally.**

   For an Apache/PHP installation such as XAMPP, place the project under the web root and open:

   - Student sign-in: `http://localhost/Yorkshire-Institute-LMS/student/signin.php`
   - Lecturer portal: `http://localhost/Yorkshire-Institute-LMS/lecturer/`
   - Admin sign-in: `http://localhost/Yorkshire-Institute-LMS/admin/signin.php`

   Adjust the URL if your web-server document root or project folder differs.

## Development

- Main styles: [`styles.css`](./styles.css)
- Tailwind input: [`src/tailwind.css`](./src/tailwind.css)
- Tailwind build command: `npm run build:css`
- PHP mail dependency: PHPMailer (managed by Composer)
- Database model: [`Yorkshire-LMS.mwb`](./Yorkshire-LMS.mwb)

The application expects the database tables and relationships represented by the Workbench model. Sign-in pages and reset flows require a working database connection. Password reset additionally requires valid SMTP settings, Composer dependencies, and a reachable `appBaseUrl`.

The student dashboard shows empty states when the live database has no enrollment, class, assignment, attendance, announcement, or finance records. The current schema has no grading scale or tuition-charge ledger, so GPA and an outstanding tuition balance are not inferred from payment transactions. Remember-me uses a persistent, HttpOnly PHP session cookie and requires no additional database table.

## Security notes

- Do not commit `config/mail.php`, SMTP credentials, database passwords, reset links, or verification codes.
- Lecturer sign-in requires an active `users` account, a `user_credential.password_hash` created with PHP `password_hash()`, and a matching `lecturer_profiles.users_id` record.
- Use a unique random reset-signing secret and HTTPS outside local development.
- Student profile images are restricted to validated JPG, PNG, and WEBP uploads under `student/uploads/profile-photos`.
- Rotate credentials if they have been exposed in chat, logs, screenshots, or source control.
- Configure production database users with only the permissions the application needs.
