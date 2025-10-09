# SVMS Installation Guide

This guide will help you install and set up the Student Vote Management System (SVMS) on your server.

## Quick Installation

### Option 1: Automated Setup (Recommended)

#### For Linux/macOS:
```bash
# Make the setup script executable
chmod +x setup.sh

# Run the setup script
./setup.sh
```

#### For Windows:
```cmd
# Run the setup batch file
setup.bat
```

### Option 2: Manual Installation

1. **Extract Files**
   - Extract all files to your web server directory (e.g., `/var/www/html/svms` or `C:\xampp\htdocs\svms`)

2. **Set Permissions**
   ```bash
   # Linux/macOS
   chmod 755 uploads/
   chmod 755 logs/
   chmod 644 config/*.php
   ```

3. **Install Dependencies**
   ```bash
   composer install
   ```

4. **Create Database**
   ```sql
   CREATE DATABASE svms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE svms;
   SOURCE database/schema.sql;
   ```

5. **Run Web Installer**
   - Open your browser and go to: `http://your-domain/svms/install.php`
   - Follow the installation wizard

## Detailed Installation Steps

### 1. System Requirements

- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher
- **Web Server**: Apache or Nginx
- **Composer**: For PHP dependencies
- **Extensions**: PDO, PDO_MySQL, OpenSSL, cURL, GD

### 2. Server Configuration

#### Apache Configuration
The included `.htaccess` file provides:
- Security headers
- URL rewriting
- File protection
- Compression
- Browser caching

#### Nginx Configuration
Add this to your Nginx configuration:
```nginx
location /svms {
    try_files $uri $uri/ /svms/index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

### 3. Database Setup

#### Method 1: Using MySQL Command Line
```bash
mysql -u root -p
CREATE DATABASE svms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE svms;
SOURCE /path/to/svms/database/schema.sql;
```

#### Method 2: Using phpMyAdmin
1. Create a new database named `svms`
2. Import the `database/schema.sql` file
3. Set collation to `utf8mb4_unicode_ci`

#### Method 3: Using Web Installer
1. Run `install.php` in your browser
2. Follow the database configuration steps

### 4. Configuration

#### Database Configuration
Update `config/database.php` with your database credentials:
```php
private $host = 'localhost';
private $db_name = 'svms';
private $username = 'your_username';
private $password = 'your_password';
```

#### Application Configuration
Update `config/config.php` with your settings:
```php
define('APP_NAME', 'Your School Name');
define('BASE_URL', 'https://your-domain.com/svms/');
define('SMTP_HOST', 'your-smtp-server.com');
// ... other settings
```

### 5. Security Configuration

#### File Permissions
```bash
# Set proper permissions
find /path/to/svms -type d -exec chmod 755 {} \;
find /path/to/svms -type f -exec chmod 644 {} \;
chmod 755 uploads/
chmod 755 logs/
```

#### Web Server Security
1. **Disable directory browsing**
2. **Enable HTTPS** (SSL/TLS)
3. **Set up firewall rules**
4. **Regular security updates**

#### Application Security
1. **Change default passwords**
2. **Configure strong session settings**
3. **Enable audit logging**
4. **Regular backups**

### 6. Email Configuration

#### SMTP Settings
1. Go to Admin Panel → Settings → Email
2. Configure your SMTP settings:
   - **Server**: smtp.gmail.com (for Gmail)
   - **Port**: 587 (TLS) or 465 (SSL)
   - **Username**: your-email@gmail.com
   - **Password**: your-app-password

#### Gmail Setup
1. Enable 2-factor authentication
2. Generate an app password
3. Use the app password in SMTP settings

### 7. SMS Configuration

#### Pandora SMS Setup
1. Go to Admin Panel → Settings → SMS
2. Configure SMS settings:
   - **API URL**: https://www.sms.thepandoranetworks.com/API/send_sms/
   - **Username**: your-sms-username
   - **Password**: your-sms-password

### 8. Initial Data Setup

#### Organizational Structure
1. **Add Campuses**: Admin Panel → Settings
2. **Add Faculties**: Under each campus
3. **Add Departments**: Under each faculty
4. **Add Courses**: Under each department
5. **Add Intakes**: Academic cycles

#### Student Data
1. **Import Students**: Use the admin panel
2. **Set Student Roles**: Assign appropriate roles
3. **Configure Eligibility**: Set voting eligibility

### 9. Testing Installation

#### Basic Tests
1. **Login Test**: Try logging in with admin credentials
2. **Database Test**: Check if all tables are created
3. **Email Test**: Send a test email
4. **SMS Test**: Send a test SMS
5. **Voting Test**: Create a test election and vote

#### Security Tests
1. **Access Control**: Test role-based access
2. **Input Validation**: Test form inputs
3. **Session Security**: Test session management
4. **File Upload**: Test file upload security

### 10. Production Deployment

#### Pre-deployment Checklist
- [ ] Database configured and tested
- [ ] Email/SMS services working
- [ ] SSL certificate installed
- [ ] File permissions set correctly
- [ ] Security headers configured
- [ ] Backup system in place
- [ ] Monitoring set up

#### Performance Optimization
1. **Enable caching** (Redis/Memcached)
2. **Optimize database** (indexes, queries)
3. **Compress assets** (CSS, JS, images)
4. **Use CDN** for static files
5. **Monitor performance**

## Troubleshooting

### Common Issues

#### Database Connection Errors
```bash
# Check MySQL service
sudo systemctl status mysql

# Check database credentials
mysql -u username -p -h hostname
```

#### Permission Errors
```bash
# Fix file permissions
sudo chown -R www-data:www-data /path/to/svms
sudo chmod -R 755 /path/to/svms
```

#### Email Not Sending
1. Check SMTP settings
2. Verify firewall rules
3. Test with a simple email
4. Check error logs

#### SMS Not Working
1. Verify SMS credentials
2. Check phone number format
3. Ensure sufficient credits
4. Test with a simple SMS

### Log Files
- **PHP Errors**: `logs/php_errors.log`
- **Application Logs**: `logs/app.log`
- **Web Server Logs**: `/var/log/apache2/` or `/var/log/nginx/`

### Support
- Check the README.md for detailed documentation
- Review error logs for specific issues
- Contact the development team for assistance

## Maintenance

### Regular Tasks
1. **Database Backups**: Daily automated backups
2. **Log Rotation**: Weekly log cleanup
3. **Security Updates**: Monthly system updates
4. **Performance Monitoring**: Continuous monitoring

### Backup Strategy
```bash
# Database backup
mysqldump -u username -p svms > backup_$(date +%Y%m%d).sql

# File backup
tar -czf svms_backup_$(date +%Y%m%d).tar.gz /path/to/svms
```

### Updates
1. **Backup current installation**
2. **Download new version**
3. **Update files** (preserve config)
4. **Run database migrations**
5. **Test functionality**

---

**Note**: This installation guide covers the basic setup. For advanced configurations and customizations, refer to the main README.md file.
