# UTM Room Booking System

A comprehensive web-based room reservation system designed for Universiti Teknologi Malaysia (UTM). This system allows students, staff, and lecturers to book rooms while providing administrators with powerful management tools.

## Features

### User Features
- **Room Booking**: Browse available rooms and book time slots
- **Booking Status**: Track and manage personal bookings
- **Cancel Bookings**: Cancel reservations with optional reason
- **Problem Reporting**: Report room issues directly to maintenance

### Admin Features
- **Dashboard**: Overview of system statistics and pending actions
- **Request Management**: Approve or reject booking requests
- **Timetable View**: Visual calendar of all room bookings
- **Recurring Bookings**: Set up repeating reservations
- **Problem Management**: Track and assign maintenance tasks
- **User Management**: Manage user accounts and permissions
- **Report Generation**: Generate PDF, CSV, and PPTX reports with booking analytics

### Technical Admin Features
- **Task Portal**: Receive and update maintenance task status
- **Issue Tracking**: Report problems encountered during maintenance

## Technology Stack

- **Backend**: PHP 8.x
- **Database**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Email**: PHPMailer for SMTP-based notifications
- **PDF Generation**: FPDF library
- **Icons**: Font Awesome 6

## Requirements

- PHP 8.0 or higher with `mysqli`. Enable `zip` for PPTX exports.
- MySQL or MariaDB
- An SMTP account if you want to send email

## Installation

### 1. Configure the application

Copy `.env.example` to `.env`. Set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`
to match your local database. Set `SITE_URL` to your local site address and
`APP_DEBUG` to `false`.

PHPMailer and FPDF are bundled in the repository. PHP can read the environment
file without installing additional Composer packages.

### 2. Create and import the database

From the repository root, run the following with a MySQL or MariaDB account
that can create the database. Replace `root` and the database name as needed
to match your local setup.

```sh
mysql -u root -p -e "CREATE DATABASE room_reservation_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
mysql -u root -p room_reservation_db -e "source database/room_reservation_db.sql"
```

You can also create the database and import `database/room_reservation_db.sql`
in phpMyAdmin. The SQL file seeds rooms.

### 3. Create the first administrator

Set `SETUP_ADMIN_USERNAME`, `SETUP_ADMIN_EMAIL`, and `SETUP_ADMIN_PASSWORD` in
your shell environment. Use a unique password and clear the setup variables
after running the command. Run this from the repository root:

```sh
php scripts/create_first_admin.php
```

The script creates a SuperAdmin account and is available only from the command line.

### 4. Start the local website

Make sure PHP can write to the `logs/` directory and its configured session
directory. From the repository root, run:

```sh
php -S 127.0.0.1:8000
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000) and sign in with the account you created.

## Project Structure

```
UTM-Room-Reservation-System/
├── admin/                  # Admin dashboard pages
│   ├── index-admin.php     # Admin dashboard
│   ├── reservation_request.php
│   ├── admin_timetable.php
│   ├── admin_problems.php
│   ├── manage_users.php
│   └── generate_reports.php
├── api/                    # API endpoints
│   ├── get_rooms.php
│   ├── get_week_schedule.php
│   ├── process_request.php
│   └── generate_reports_action.php
├── assets/
│   ├── css/               # Stylesheets
│   ├── images/            # Images and icons
│   └── js/                # JavaScript files
├── auth/                   # Authentication pages
│   ├── login.php
│   ├── register.php
│   ├── forgot_password.php
│   └── logout.php
├── database/               # Database schema
│   └── room_reservation_db.sql
├── includes/               # PHP includes
│   ├── bootstrap.php       # Application bootstrap
│   ├── config.php          # Configuration
│   ├── db_connect.php      # Database connection
│   ├── functions.php       # Helper functions
│   ├── csrf.php            # CSRF helper functions
│   └── admin_helpers.php   # Admin utilities
├── libs/                   # Third-party libraries
│   └── fpdf/               # PDF generation
├── logs/                   # Local application logs
├── scripts/                # Command-line administrator setup
├── vendor/                 # Bundled dependencies
├── .env.example            # Environment template
├── .gitignore
├── composer.json
├── index.php               # Entry point
├── LICENSE
└── README.md
```

## Authentication

The application uses PHP sessions for sign-in. The administrator setup script
stores passwords as bcrypt hashes. Password reset tokens have an expiration time.

## API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/get_rooms.php` | GET | List all available rooms |
| `/api/get_week_schedule.php` | GET | Get weekly timetable for a room |
| `/api/process_request.php` | POST | Process booking approval/rejection |
| `/api/generate_reports_action.php` | GET | Generate PDF, CSV, and PPTX reports |

## Configuration Options

### Email Configuration

For Gmail SMTP, you need to:
1. Enable 2-Factor Authentication
2. Generate an App Password
3. Use the App Password in `MAIL_PASSWORD`

### Time Slots

The timetable displays 50-minute slots starting on the hour, from 08:00 to 23:50.

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## Troubleshooting

### Common Issues

**Database Connection Error**
- Verify `.env` credentials match your MySQL setup
- Ensure MySQL service is running

**Email Not Sending**
- Check SMTP credentials in `.env`
- For Gmail, ensure App Password is used
- Check the PHP error log for mail errors

**Permission Denied**
- Ensure `logs/` directory is writable
- Check file ownership on Linux servers

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Acknowledgments

- [PHPMailer](https://github.com/PHPMailer/PHPMailer) - Email sending library
- [FPDF](http://www.fpdf.org/) - PDF generation library
- [Font Awesome](https://fontawesome.com/) - Icon library
- [Inter Font](https://fonts.google.com/specimen/Inter) - UI typography

## Contact

For questions or support, please open an issue on GitHub.

---

**UTM Room Booking System** - Simplifying room reservations for the university community.
