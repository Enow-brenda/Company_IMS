# Internship Management System (IMS)

A comprehensive web-based internship management system designed for Stevo Digital to streamline internship administration, tracking, and evaluation.

## Features

### Admin Dashboard
- Manage interns, supervisors, and departments
- Assign interns to supervisors
- Generate reports and analytics
- System configuration and user management

### Supervisor Dashboard
- View assigned interns
- Create and assign tasks
- Track intern progress and attendance
- Evaluate intern performance
- Review and approve reports

### Intern Dashboard
- View personal progress and tasks
- Submit daily attendance (check-in/check-out)
- Upload and submit reports
- Track task completion and ratings

## Technology Stack

- **Frontend**: HTML5, Tailwind CSS, JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL/MariaDB
- **Icons**: Heroicons
- **Fonts**: Inter (Google Fonts)

## Installation

1. **Clone/Download the project**
   ```bash
   git clone <repository-url>
   cd internship-management-system
   ```

2. **Set up the database**
   - Create a MySQL database named `ims`
   - Import the database schema: `database/ims.sql`
   - Update database credentials in `config/database.php`

3. **Configure web server**
   - Point your web server document root to the `public` folder
   - Ensure PHP has write permissions to the `uploads` folder

4. **Access the application**
   - Open your browser and navigate to your configured URL
   - Default admin login: admin@stevodigital.com / password

## Project Structure

```
internship-management-system/
├── public/                 # Web accessible files
│   ├── index.php          # Main entry point
│   ├── login.php          # Authentication
│   └── assets/            # CSS, JS, images
├── src/
│   ├── php/               # PHP classes and includes
│   ├── css/               # Custom CSS files
│   └── js/                # JavaScript files
├── config/                # Configuration files
├── database/              # Database schema and migrations
├── uploads/               # File uploads
│   ├── reports/           # Intern reports
│   └── documents/         # Other documents
└── assets/                # Design assets and mockups
```

## Default Users

The system comes with pre-configured users for testing:

- **Admin**: admin@stevodigital.com / admin123
- **Supervisor**: supervisor@stevodigital.com / supervisor123
- **Intern**: intern@stevodigital.com / intern123

## Security Features

- Password hashing using PHP's password_hash()
- CSRF protection for forms
- Input sanitization and validation
- Session management
- Role-based access control

## Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## License

This project is developed for Stevo Digital's internal use.

## Support

For technical support or questions, contact the development team.

