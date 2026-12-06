# SupportCare Corporate IT Solutions – Help Desk Ticket Management System

## Project overview

SupportCare is a database-driven web application for receiving, tracking and responding to IT support requests. Clients can register, sign in, submit tickets with a priority and description, optionally attach a screenshot, view their own tickets and exchange messages with support staff. Support Administrators can review tickets across clients, manage users, update ticket details and status, respond to messages and delete tickets.

- **Local development URL:** `http://localhost:8080/login.php`
- **Deployment status:** The submitted project is configured for local development with Docker. It does not currently have a public HTTPS deployment URL.

## Main user roles

- **Client (`user`)** – register, sign in, create tickets, view their own tickets, attach screenshots, track ticket status and send messages on their tickets.
- **Support Administrator (`admin`)** – access the administrative dashboard, view tickets across users, manage users, update ticket details and status, reply to messages and delete tickets.

## Main features

- User registration, login and logout with password hashing.
- Role-based access and ticket ownership checks.
- Ticket creation, detail viewing, editing/status management and deletion.
- Ticket priorities: Low, Medium, High and Urgent.
- Ticket statuses: Open, In Progress, Resolved and Closed.
- Optional screenshot upload (JPEG, PNG or WEBP; maximum 5 MB, as indicated by the upload form).
- Ticket conversation history and the “No longer needed” option.
- Email notifications through PHPMailer and authenticated SMTP.
- Ticket keyword search and status filtering.
- Dashboard statistics.
- PDO database access and prepared statements.
- CSRF token helper and escaped HTML output.

## Technology stack

- PHP 8.x
- MySQL 8.0
- PDO
- Bootstrap 5-based interface components
- PHPMailer (`phpmailer/phpmailer`)
- Docker Compose
- Git

## Requirements

- Docker Desktop with Docker Compose.
- Git (recommended).
- A modern web browser.
- SMTP account/app password if email notifications are to be sent.
- Composer if dependencies need to be installed locally. The project includes `composer.json` and `composer.lock`.

## Local setup

1. Clone or download the project repository and open the project root folder.
2. Copy `.env.example` to `.env`.
3. Edit `.env` and replace the placeholders with your local development values. Do not commit `.env` or share its passwords.
4. Check that the MySQL service in `docker-compose.yml` mounts the project's `database/schema.sql` into `/docker-entrypoint-initdb.d/` if you are setting up a new database volume.
5. From the project root, build and start the containers:

   ```bash
   docker compose up -d --build
   ```

6. Open `http://localhost:8080/login.php`.
7. Register a client account through the registration page.
8. To designate a registered account as an administrator in a local/test database, connect to MySQL and update only the intended test account:

   ```sql
   UPDATE users
   SET role = 'admin'
   WHERE email = 'your-test-admin@example.com';
   ```

   Replace the email with the address of the account you registered. 

9. Sign out and sign in again using the administrator account to verify the administrator navigation and permissions.

### Database initialization and existing databases

The database/schema.sql file included in this documentation package is the complete schema for a fresh installation. It defines the three tables used by SupportCare:
- users
- tickets
- ticket_messages
It also defines the primary keys, foreign keys, and supporting indexes. The schema does not create demonstration accounts; register accounts through the application and assign the administrator role to an authorized test account as described above.

For a fresh installation, make sure the MySQL service in docker-compose.yml mounts this database/schema.sql file into /docker-entrypoint-initdb.d/. MySQL's Docker entrypoint runs initialization scripts only when it initializes a new, empty database data directory.

## Environment configuration

Use `.env.example` as the template. It contains placeholders only.

| Variable | Purpose |
|---|---|
| `DB_HOST` | MySQL service name (normally `db` in Docker Compose) |
| `DB_NAME` | Application database name |
| `DB_USER` / `DB_PASS` | Application database credentials |
| `MYSQL_ROOT_PASSWORD` | MySQL root password for the container |
| `MYSQL_DATABASE` | Database created by the MySQL image |
| `MYSQL_USER` / `MYSQL_PASSWORD` | Application database user |
| `MAIL_HOST` / `MAIL_PORT` | SMTP server and port |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | SMTP authentication credentials |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | Sender identity |
| `MAIL_ENCRYPTION` | SMTP encryption setting (`tls` or `ssl`, according to the mail configuration) |

## Demonstration accounts

Create demonstration accounts through the registration form and assign the administrator role to one test account using the SQL statement in the Local setup section. 


## Database structure

The application uses three main entities:

- **`users`** – account identity, password hash, role, activation state and account creation time.
- **`tickets`** – support requests, owner, title, description, priority, status and optional screenshot path.
- **`ticket_messages`** – messages linked to a ticket and the user who sent each message.

The entity relationship diagram is stored at `docs/SupportCare_ERD.png`. The database initialization SQL is stored at `database/schema.sql`.

## Security and validation

The application includes password hashing and verification, session handling, role and ticket-ownership checks, CSRF token helpers, output escaping, prepared database statements and upload validation. The administrator-only delete endpoint uses POST and CSRF validation.


## Testing evidence

The following browser tests were completed during development:

- Guest access to the dashboard redirects to the login page.
- Logout prevents subsequent dashboard access.
- A client cannot access another user's ticket.
- A client cannot access the administrator user-management page.
- An administrator can access Manage Users and view/manage tickets.
- Administrator ticket editing, status updates and deletion work.
- Ticket keyword search and status filters work.
- Screenshot upload succeeds and the uploaded image is visible to the administrator.
- Missing ticket title and description are blocked by required-field validation.
- Ticket messaging works between clients and administrators, and conversation history persists.
- Email notifications were verified for registration, ticket submission and ticket resolution.


## Known limitations and future work

1. The current project layout uses page-level PHP scripts and shared includes. It is modular, but it does not use fully separate `controllers/`, `models/` and `views/` directories.
2. The project is currently demonstrated in a local Docker environment and does not have a public HTTPS deployment URL.

## Third-party packages and assets

- **PHPMailer** – PHP email-sending library installed through Composer (`phpmailer/phpmailer`). The project's `composer.json` specifies the dependency. Official project and license: https://github.com/PHPMailer/PHPMailer
- **Bootstrap** – CSS/UI framework used for responsive interface components. 


## Repository contents

- `database/` – database schema and related SQL files.
- `docs/` – project documentation and the SupportCare ERD.
- `src/` – PHP application pages, shared includes and assets.
- `Dockerfile` and `docker-compose.yml` – local container configuration.
- `.env.example` – environment-variable template without real credentials.


