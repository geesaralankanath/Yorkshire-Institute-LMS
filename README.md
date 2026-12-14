# Yorkshire Institute LMS

Yorkshire Institute LMS is a PHP and MySQL learning management system with separate portals for students, lecturers, and administrators.

## Features

- **Student portal:** sign-in, dashboard, courses, and email-based password recovery.
- **Lecturer portal:** dashboard, courses, students, assignments, announcements, attendance, schedule, profile, and settings.
- **Admin portal:** dashboard, student and faculty management, courses, class schedules, attendance, examinations, finance, announcements, and settings.
- **Password recovery:** reset links expire after 30 minutes and require an emailed 8-character verification code. Reset emails are sent through PHPMailer and SMTP.
- **Responsive interfaces:** PHP-rendered pages, JavaScript interactions, project CSS, and Tailwind CSS for the student sign-in interface.

## Requirements

- PHP 8.1 or later with `mysqli` and `mysqlnd` enabled.
- MySQL or MariaDB.
- Composer.
- Node.js and npm (needed to build the Tailwind CSS output).

## Setup

1. **Get the project and install PHP dependencies.**

   ```sh
   composer install
   ```

2. **Create the database.**

   The MySQL Workbench model is in [`Yorkshire-LMS.mwb`](./Yorkshire-LMS.mwb). Use MySQL Workbench to open the model, create/forward-engineer the schema into your MySQL server, and create the database named `yorkshire-institute_db` (or use the database name you configure for the application).

   This repository does not include a `.sql` schema dump. If you have an existing database dump, import it into your MySQL server instead.

3. **Configure the database connection.**

   Update the host, username, password, database name, and port used by the `Database` class in [`config/connection.php`](./config/connection.php) to match your MySQL server. Keep real credentials private and do not commit them.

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

## Security notes

- Do not commit `config/mail.php`, SMTP credentials, database passwords, reset links, or verification codes.
- Lecturer sign-in requires an active `users` account, a `user_credential.password_hash` created with PHP `password_hash()`, and a matching `lecturer_profiles.users_id` record.
- Use a unique random reset-signing secret and HTTPS outside local development.
- Rotate credentials if they have been exposed in chat, logs, screenshots, or source control.
- Configure production database users with only the permissions the application needs.
