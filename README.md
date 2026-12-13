# SubWoofer – Secure Playlist Sharing Application

## 1. Project Overview

SubWoofer is a web-based playlist-sharing application developed using PHP, MySQL, HTML, CSS and JavaScript.

Users can create and manage playlists, add songs, explore playlists shared by others, and interact through comments and likes. The application also includes user authentication, notifications and administrative functionality.

Developed as part of the CS3SP Secure Programming module at Aston University, this project focuses on identifying security vulnerabilities, implementing security controls and evaluating the application's security through testing.

## 2. Technologies Used

- **Frontend:** HTML, CSS and JavaScript
- **Backend:** PHP
- **Database:** MySQL / MariaDB
- **Database connectivity:** MySQLi
- **Development environment:** XAMPP
- **Security testing:** Manual testing, DAST and SAST tools

## 3. Main Features

- User registration and login.
- Personal user dashboards.
- Playlist creation and management.
- Adding songs to playlists.
- Browsing and searching public playlists.
- Playlist comments and likes.
- User notifications.
- Administrative dashboard and user management.

## 4. Database Configuration

The application connects to the `subwoofer` database through `php_functions/dbh.php`.

For security, database credentials should be supplied through environment variables rather than hard-coded in the source code.

Configure the following variables:

- `SUBWOOFER_DB_USER`
- `SUBWOOFER_DB_PASSWORD`

Use a dedicated MySQL account with only the permissions required by the application. Avoid using the MySQL root account.

Restart Apache after configuring the environment variables.

## 5. Running the Application

Once the database and application are configured, open:

`http://localhost/SubWooferApp/`

Register a new account or log in to access the application.

## 6. Test Accounts

The following accounts are provided for testing the application's functionality.

| Role | Username | Email | Password |
|---|---|---|---|
| Administrator | lucky | lucky@gmail.com | 123 |
| Test User 1 | usertest1 | usertest1@test.com | usertest1 |
| Test User 2 | usertest2 | usertest2@test.com | usertest2 |

These accounts can be used to test user authentication, playlist functionality, interactions and administrative features.

**Note:** These are demonstration credentials intended for local testing only. Do not use these passwords in a production environment.

## 7. Security Measures

The secure implementation incorporates several security controls:

- **Password hashing:** Passwords are hashed using PHP's password-hashing functions before being stored.
- **Prepared statements:** Parameterised SQL queries help prevent SQL injection by separating SQL instructions from user input.
- **Output encoding:** User-generated content is escaped before being displayed to reduce cross-site scripting (XSS) risks.
- **CSRF protection:** CSRF tokens are used to validate sensitive requests and prevent unauthorised actions.
- **Session security:** Session IDs are regenerated after successful authentication, and CSRF tokens are rotated.
- **Access control:** Ownership checks and permission validation restrict access to user-specific resources and administrative functionality.
- **Database security:** Credentials are stored outside the source code, and the application uses a dedicated database account rather than root.
- **Error handling:** Technical errors are logged internally, while users receive generic error messages to avoid exposing sensitive information.

## 8. Security Testing

The application is evaluated using a range of security tests:

- SQL Injection (SQLi).
- Cross-Site Scripting (XSS).
- Insecure Direct Object Reference (IDOR).
- Cross-Site Request Forgery (CSRF).
- Dynamic Application Security Testing (DAST).
- Static Application Security Testing (SAST).
- Unit testing of selected application components.

Vulnerability testing is conducted in a controlled local environment. Temporary vulnerable implementations are used only where necessary to demonstrate attacks and compare the effectiveness of security improvements. These changes are kept separate from the final secure implementation.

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
