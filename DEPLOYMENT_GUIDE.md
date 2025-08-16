# Internship Management System - Deployment Guide

## Overview
This is a complete web-based Internship Management System built with HTML, Tailwind CSS, JavaScript, and PHP. The system provides role-based access for administrators, supervisors, and interns to manage internship programs effectively.

## Features
- **Role-based Authentication**: Admin, Supervisor, and Intern roles
- **Dashboard Analytics**: Real-time statistics and charts
- **Internship Management**: Create, track, and manage internships
- **Task Assignment**: Assign and track tasks for interns
- **Attendance Tracking**: Check-in/check-out system with supervisor approval
- **Report Submission**: File upload and approval system
- **Department Management**: Organize internships by departments
- **Responsive Design**: Works on desktop and mobile devices

## System Requirements
- PHP 8.1 or higher
- MySQL 8.0 or higher
- Web server (Apache/Nginx)
- Modern web browser

## Installation Steps

### 1. Database Setup
```sql
-- Create database
CREATE DATABASE ims;

-- Create user (recommended for security)
CREATE USER 'ims_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON ims.* TO 'ims_user'@'localhost';
FLUSH PRIVILEGES;

-- Import schema
mysql ims < database/ims.sql

-- Import sample data (optional)
mysql ims < database/seed_data.sql
```

### 2. Configuration
Update the database credentials in `config/database.php`:
```php
private $host = 'localhost';
private $db_name = 'ims';
private $username = 'ims_user';
private $password = 'your_secure_password';
```

### 3. File Permissions
Ensure the web server has read/write access to:
- `uploads/` directory (for file uploads)
- `assets/` directory (for generated content)

### 4. Web Server Configuration
Point your web server document root to the `public/` directory.

#### Apache (.htaccess included)
```apache
DocumentRoot /path/to/internship-management-system/public
```

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/internship-management-system/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## Demo Accounts
The system comes with pre-configured demo accounts:

### Administrator
- **Email**: admin@stevodigital.com
- **Password**: password123
- **Access**: Full system administration

### Supervisor
- **Email**: supervisor@stevodigital.com
- **Password**: password123
- **Access**: Manage assigned interns, approve attendance, review reports

### Intern
- **Email**: intern@stevodigital.com
- **Password**: password123
- **Access**: Submit reports, track attendance, view assigned tasks

## Security Considerations
1. **Change Default Passwords**: Update all demo account passwords in production
2. **Database Security**: Use strong passwords and limit database user privileges
3. **File Upload Security**: The system validates file types and sizes
4. **Session Security**: Sessions are properly managed with secure settings
5. **Input Validation**: All user inputs are sanitized and validated

## File Structure
```
internship-management-system/
├── public/                 # Web-accessible files
│   ├── index.php          # Main entry point
│   ├── login.php          # Login page
│   ├── logout.php         # Logout handler
│   ├── admin/             # Admin interface
│   ├── supervisor/        # Supervisor interface
│   └── intern/            # Intern interface
├── src/                   # Source code
│   └── php/               # PHP classes
├── config/                # Configuration files
├── database/              # Database schema and seeds
├── assets/                # Static assets (CSS, JS, images)
└── uploads/               # User uploaded files
```

## Troubleshooting

### Database Connection Issues
- Verify MySQL service is running
- Check database credentials in `config/database.php`
- Ensure database user has proper privileges

### File Upload Issues
- Check `uploads/` directory permissions (755 or 775)
- Verify PHP `upload_max_filesize` and `post_max_size` settings
- Ensure web server has write access to upload directory

### Session Issues
- Check PHP session configuration
- Verify session directory permissions
- Clear browser cookies if needed

## Support
For technical support or questions about the system, please refer to the documentation or contact the development team.

## License
This project is developed for educational and business purposes. Please ensure compliance with your organization's policies when deploying in production environments.

