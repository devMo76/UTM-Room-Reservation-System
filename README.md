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
- **Report Generation**: Generate PDF/PPTX reports with booking analytics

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

- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10.4+
- Apache/Nginx web server
- Composer (for dependency management)
- SMTP server for email functionality

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/ahmadazfar02/RoomBookingSystem.git
cd RoomBookingSystem
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

Copy the example environment file and configure your settings:

```bash
cp .env.example .env
```

Edit `.env` with your configuration:

```env
# Database Configuration
DB_HOST=localhost
DB_NAME=room_reservation_db
DB_USER=your_username
DB_PASS=your_password

# Mail Configuration
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email@gmail.com
MAIL_PASSWORD=your_app_password
MAIL_ENCRYPTION=tls

# Application Settings
SITE_URL=http://localhost/RoomBookingSystem
ADMIN_EMAIL=admin@example.com
APP_DEBUG=false
```

### 4. Set Up Database

Import the database schema:

```bash
mysql -u your_username -p room_reservation_db < database/room_reservation_db.sql
```

Or use phpMyAdmin to import `database/room_reservation_db.sql`.

### 5. Configure Web Server

For Apache, ensure `mod_rewrite` is enabled. The project can be placed in:
- XAMPP: `C:\xampp\htdocs\RoomBookingSystem`
- LAMP: `/var/www/html/RoomBookingSystem`

### 6. Set Permissions (Linux/Mac)

```bash
chmod 755 -R .
chmod 777 -R logs/
```

## Project Structure

```
RoomBookingSystem/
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
│   ├── csrf.php            # CSRF protection
│   └── admin_helpers.php   # Admin utilities
├── libs/                   # Third-party libraries
│   └── fpdf/               # PDF generation
├── logs/                   # Application logs
├── vendor/                 # Composer dependencies
├── .env.example            # Environment template
├── .gitignore
├── composer.json
├── index.php               # Entry point
├── LICENSE
└── README.md
```

## Default Accounts

After importing the database, these accounts are available:

| Role | Username | Password |
|------|----------|----------|
| Super Admin | superadmin | Admin123* |
| User | user | user1234 |

**Important**: Change these credentials immediately in production!

## Security Features

- **Prepared Statements**: All database queries use parameterized queries
- **XSS Protection**: Output escaping with `htmlspecialchars()`
- **CSRF Protection**: Token-based form protection
- **Password Hashing**: bcrypt algorithm for password storage
- **Session Security**: Secure session configuration
- **Environment Variables**: Sensitive data stored in `.env` file

## API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/get_rooms.php` | GET | List all available rooms |
| `/api/get_week_schedule.php` | GET | Get weekly timetable for a room |
| `/api/process_request.php` | POST | Process booking approval/rejection |
| `/api/generate_reports_action.php` | POST | Generate PDF/PPTX reports |

## Configuration Options

### Email Configuration

For Gmail SMTP, you need to:
1. Enable 2-Factor Authentication
2. Generate an App Password
3. Use the App Password in `MAIL_PASSWORD`

### Time Slots

Default time slots are 50-minute periods from 08:00 to 23:50. Modify in the JavaScript files if needed.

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
- Check `logs/` for error messages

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
