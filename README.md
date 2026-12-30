# UTM Room Reservation System

**A campus booking and room operations portal for Universiti Teknologi Malaysia (UTM).** Students, staff, and lecturers can see room availability and request time. Administrators review those requests against the schedule and coordinate maintenance when a room needs attention.

![PHP 8.x](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL and MariaDB](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-SQL-31536A?style=flat-square&logo=mariadb&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=flat-square&logo=javascript&logoColor=222222)

[Booking demo](#booking-demo) · [Engineering highlights](#engineering-highlights) · [Architecture](#architecture) · [Run locally](#run-locally)

## Booking demo

![Animated walkthrough of a student selecting two room slots, submitting a request, an administrator approving it, and the student seeing Approved in My Bookings](docs/media/booking-workflow.gif)

A student requests two slots for a project workshop. The administrator reviews them together in the request queue, and the student sees the decision under **My Bookings**. The walkthrough uses a local instance with sample rooms and fictional accounts. [View the timetable as a still image](docs/media/room-timetable.png).

## What the system brings together

| Role | Workflow |
| --- | --- |
| **Campus member** | Check the weekly timetable, request one or more slots, track or cancel a reservation, and report a problem with a room. |
| **Booking administrator** | Review and approve or reject requests, inspect room schedules, manage users, and export records for operational review. |
| **Maintenance team** | Review room reports, use maintenance slots to account for room downtime, and let assigned technicians update work through a task link. |

![Administrator dashboard showing room totals, recent requests, and the upcoming activity feed after a booking is approved](docs/media/admin-dashboard.png)

## Engineering highlights

- **One decision for a multi-slot request.** The [booking endpoint](api/book_slot.php) groups slot rows under a shared session ID and checks for pending, booked, or maintenance records before inserting each slot. The [approval endpoint](api/process_request.php) locks the session rows in a transaction when processing a decision.
- **Maintenance is part of the room schedule.** The [admin timetable](admin/admin_timetable.php) supports linking an issue to a maintenance block and assigning a technician. The [technician page](admin/technician_task.php) records completion against the assigned task.
- **Operational records can be exported.** The [admin logbook](admin/admin_logbook.php) supports filtering and CSV export. The [report generator](api/generate_reports_action.php) builds booking summaries, room usage, user activity, and admin log reports as PDF, CSV, or PowerPoint files.

## Architecture

The browser uses server-rendered PHP pages and HTML views that call PHP endpoints with `fetch`. PHP sessions carry the signed-in user's role, and MySQL or MariaDB stores rooms, booking sessions, maintenance reports, and audit records.

```mermaid
flowchart LR
    U["Campus members"] --> W["Browser views"]
    A["Administrators and technicians"] --> W
    W --> P["PHP pages and JSON endpoints"]
    P --> S["PHP sessions and role checks"]
    P --> D[("MySQL or MariaDB")]
    P --> M["PHPMailer via SMTP"]
    P --> R["PDF, CSV and PPTX exports"]
```

| Layer | Implementation |
| --- | --- |
| Interface | HTML, CSS, vanilla JavaScript, Font Awesome |
| Application | PHP 8.x, PHP sessions, MySQLi prepared statements |
| Data | [MySQL or MariaDB schema](database/room_reservation_db.sql) with InnoDB tables, foreign keys, and sample rooms |
| Integration | PHPMailer for SMTP, FPDF for PDF, PHP streams for CSV, ZipArchive for PPTX |

Start with the [user timetable](timetable.html), [admin request queue](admin/reservation_request.php), or [database schema](database/room_reservation_db.sql) to trace the workflow in code.

## Run locally

The GIF above is the shareable demo. The local application runs at [http://127.0.0.1:8000](http://127.0.0.1:8000) after setup.

**Prerequisites.** PHP 8.x with `mysqli`, a running MySQL or MariaDB instance, and its command-line client. Enable PHP's `zip` extension for PowerPoint exports. The repository includes the PHPMailer and FPDF files used by the app. SMTP credentials are needed for email delivery.

**1. Clone the project and configure the app.** These commands use Bash, including Git Bash on Windows.

```bash
git clone https://github.com/devMo76/UTM-Room-Reservation-System.git
cd UTM-Room-Reservation-System
cp .env.example .env
```

In `.env`, set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` for your local database. Set `SITE_URL=http://127.0.0.1:8000` and `APP_DEBUG=false`. The commands below assume the database name from the template.

**2. Create the database and import the sample rooms.** Use a database account with permission to create and import the schema. Substitute `mariadb` if your installation uses that client name.

```bash
mysql -u root -p -e "CREATE DATABASE room_reservation_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
mysql -u root -p room_reservation_db < database/room_reservation_db.sql
```

<details>
<summary>Database setup for the booking walkthrough</summary>

On a fresh import, the weekly timetable and approval handler expect columns missing from the bundled schema. The recording used these one-time adjustments on its isolated demo database. Run them in the freshly imported database to reproduce the walkthrough.

```sql
ALTER TABLE recurring_bookings ADD COLUMN tel VARCHAR(20) NULL;

ALTER TABLE email_logs
    MODIFY COLUMN recipient VARCHAR(255) NULL,
    ADD COLUMN admin_log_id INT NULL,
    ADD COLUMN recipient_email VARCHAR(255) NULL,
    ADD COLUMN recipient_role VARCHAR(20) NULL,
    ADD COLUMN message_id VARCHAR(255) NULL,
    ADD COLUMN in_reply_to VARCHAR(255) NULL;
```

Select a seeded room from the timetable dropdown. The separate [room finder](api/find_rooms.php) still references legacy columns that the bundled schema does not define.

</details>

**3. Create the first administrator and start the server.** PHP needs write access to its session directory and the project's `logs/` directory.

```bash
export SETUP_ADMIN_USERNAME=local-admin
export SETUP_ADMIN_EMAIL=admin@example.com
read -r -s -p "Admin password: " SETUP_ADMIN_PASSWORD
printf '\n'
export SETUP_ADMIN_PASSWORD
php scripts/create_first_admin.php
unset SETUP_ADMIN_USERNAME SETUP_ADMIN_EMAIL SETUP_ADMIN_PASSWORD
php -S 127.0.0.1:8000
```

Open [the local login page](http://127.0.0.1:8000), then sign in with the administrator username and password you created. To follow both sides of the demo, register a campus account with a UTM email address through the sign-in page and use a separate browser session for each role.

## License

Released under the [MIT License](LICENSE).
