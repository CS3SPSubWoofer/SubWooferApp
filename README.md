# SubWoofer – Secure Playlist Sharing Application

## 1. Project Overview

SubWoofer is a web-based playlist-sharing application developed using PHP, MySQL, HTML, CSS and JavaScript.

Users can create and manage playlists, add songs, explore playlists shared by others, and interact through comments and likes. The application also includes user authentication, notifications and administrative functionality.

Developed as part of the CS3SP Secure Programming module at Aston University, the project focuses on identifying security vulnerabilities, implementing appropriate security controls and evaluating the application's security through testing.

## 2. Technologies Used

- **Frontend:** HTML, CSS and JavaScript
- **Backend:** PHP
- **Database:** MySQL / MariaDB
- **Database connectivity:** MySQLi
- **Development environment:** XAMPP
- **Version control:** Git and GitHub
- **Security testing:** Semgrep and OWASP ZAP

## 3. Main Features

- User registration and login.
- Personal user dashboards and profiles.
- Playlist creation and management.
- Adding songs to playlists.
- Browsing and searching public playlists.
- Playlist comments and likes.
- Playlist sharing between users.
- User notifications.
- Administrative dashboard and user management.

## 4. Database Configuration

The application uses a MySQL database named `subwoofer`. Database connection settings are defined in `php_functions/dbh.php`.

The current local development configuration uses:

- **Host:** `127.0.0.1`
- **Database:** `subwoofer`
- **Username:** `root`
- **Password:** Empty (default XAMPP configuration).

The application uses MySQLi to establish the database connection and sets the connection character set to `utf8mb4`.

**Note:** The default XAMPP database credentials are intended for local development only. A dedicated database account with a strong password and restricted privileges should be configured before production deployment.

## 5. Running the Application

Start Apache and MySQL through the XAMPP Control Panel.

Access SubWoofer through:

`http://localhost/SubWooferApp/`

Register a new account or use one of the provided test accounts to access the application.

## 6. Test Accounts

The following demonstration accounts are provided for testing the application's functionality.

| Role | Username | Email | Password |
|---|---|---|---|
| Administrator | lucky | lucky@gmail.com | 123 |
| Test User 1 | usertest1 | usertest1@test.com | usertest1 |
| Test User 2 | usertest2 | usertest2@test.com | usertest2 |

These accounts can be used to test authentication, playlist management, sharing, notifications and administrative functionality.

**Note:** These credentials are intended for local testing only and must not be used in a production environment.

## 7. Security Measures

The secure implementation incorporates several security controls:

- **Password hashing:** Passwords are hashed using PHP's password-hashing functions before being stored.
- **Prepared statements:** Parameterised SQL queries separate SQL instructions from user input, reducing SQL injection risks.
- **Output encoding:** User-generated content is escaped using `htmlspecialchars()` before being displayed, reducing XSS risks.
- **CSRF protection:** CSRF tokens are used to validate sensitive requests and prevent unauthorised actions.
- **Session security:** Session IDs are regenerated after successful authentication, and CSRF tokens are rotated.
- **Access control:** Server-side ownership checks and permission validation restrict access to user-specific resources and administrative functionality.
- **Error handling:** Technical errors are logged internally, while generic error messages are displayed to users to avoid exposing sensitive information.

## 8. Security Testing

The application is evaluated through manual and automated security testing.

The following areas are included:

- **SQL Injection (SQLi):** Testing whether user input can manipulate database queries.
- **Cross-Site Scripting (XSS):** Testing whether user-generated content can execute unintended scripts.
- **Insecure Direct Object Reference (IDOR):** Testing whether users can access or modify resources belonging to other users.
- **Cross-Site Request Forgery (CSRF):** Testing whether unauthorised requests can perform actions using an authenticated session.
- **Dynamic Application Security Testing (DAST):** OWASP ZAP is used to identify potential security issues while the application is running.
- **Static Application Security Testing (SAST):** Semgrep is used to identify potentially insecure coding practices in the PHP source code.
- **Unit testing:** Selected application components and functions are tested individually.

SAST findings are reviewed to distinguish genuine security weaknesses from potential false positives. Identified issues are assessed and addressed where appropriate.

Vulnerability testing is conducted in a controlled local environment. Temporary vulnerable code is used only when necessary to demonstrate an attack and compare the effectiveness of its mitigation. These changes are kept separate from the final secure implementation.

## 9. Project Structure

The project contains PHP application pages, backend functions, database scripts, frontend stylesheets and supporting documentation.

| File / Directory | Description |
|---|---|
| `php_functions/` | Backend functionality and database operations. |
| `index.php` | Application homepage. |
| `login.php` | User login. |
| `register.php` | User registration. |
| `playlists.php` | Playlist browsing and searching. |
| `playlistdetails.php` | Playlist details and interactions. |
| `user_dashboard.php` | User dashboard. |
| `admin_dash.php` | Administrative dashboard. |
| `subwoofer.sql` | Main database schema and initial data. |
| `playlist_feedback_migration.sql` | Additional database migration. |
| `style.css` | Application styling. |

## 10. Development Team

**Module:** CS3SP – Secure Programming

**Project:** SubWoofer

- Saja Alsharaf
- Asjad Zafar

Both team members contributed to the application's development, security improvements and testing.
