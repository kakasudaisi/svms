# Student Vote Management System (SVMS)

A comprehensive, secure, and modern student vote management system built with PHP, MySQL, HTML, CSS, Tailwind CSS, JavaScript, jQuery, and AJAX.

## Features

### 🔐 Security & Authentication
- **Two-Factor Authentication (2FA)** with OTP via email
- **Secure password hashing** using bcrypt
- **Session management** with timeout protection
- **Role-based access control** (Admin, Student, Voter Agent)
- **Audit logging** for all critical actions

### 🗳️ Election Management
- **Flexible election scoping** (Campus, Faculty, Department, Course, Institution-wide)
- **Candidate management** with CGPA requirements
- **Real-time election status** tracking
- **Secure voting process** with OTP verification
- **One-vote-per-student** guarantee

### 📊 Analytics & Reporting
- **Comprehensive reports** (Election results, Voter lists, Audit logs)
- **Export functionality** (CSV format)
- **Real-time statistics** dashboard
- **Voting analytics** and insights

### 📧 Communication
- **Bulk email notifications** to students and candidates
- **SMS integration** for critical alerts
- **Automated OTP delivery** via email and SMS
- **Customizable email templates**

### 🎨 Modern UI/UX
- **Responsive design** with Tailwind CSS
- **Professional interface** with consistent styling
- **Mobile-friendly** navigation
- **Interactive components** with smooth animations
- **Accessibility features**

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (for PHP dependencies)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd svms
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Database Setup**
   - Create a MySQL database named `svms`
   - Import the provided SQL schema
   - Update database credentials in `config/database.php`

4. **Configuration**
   - Update `config/config.php` with your settings
   - Configure email settings in `admin/settings.php`
   - Set up SMS API credentials

5. **File Permissions**
   ```bash
   chmod 755 uploads/
   chmod 644 config/*.php
   ```

## Database Schema

The system uses a comprehensive database schema with the following main modules:

### 1. Institutional Hierarchy Management (IHM)
- `Campuses` - Top-level organizational units
- `Faculties` - Second-level units under campuses
- `Departments` - Third-level units under faculties
- `Courses` - Academic programs
- `Intakes` - Admission cycles

### 2. User & Role Management (URMM)
- `Users` - Central authentication table
- `Students` - Student profiles and enrollment data
- `Staff` - Administrative staff profiles
- `LoginAuthorizations` - 2FA OTP management

### 3. Election Configuration (ECM)
- `Elections` - Election definitions and parameters
- `Candidates` - Candidate applications and approvals
- `CandidateAgents` - Candidate monitoring agents

### 4. Voting & Security (VISM/VTRM)
- `VoteAuthorizations` - Vote verification codes
- `Votes` - Immutable vote records

### 5. Audit & Compliance (ACM)
- `VoterEligibilitySnapshots` - Eligibility audit trails
- `AuditLog` - System activity logging

### 6. Configuration
- `SchoolSettings` - System-wide settings
- `DevelopmentTeam` - Project attribution

## Usage

### Admin Functions
1. **Election Management**
   - Create and configure elections
   - Set eligibility requirements
   - Manage election scopes

2. **Candidate Management**
   - Review candidate applications
   - Approve/reject candidates
   - Monitor candidate agents

3. **Reporting**
   - Generate election reports
   - Export data in CSV format
   - View audit logs

4. **Notifications**
   - Send bulk emails
   - Send SMS alerts
   - Configure notification settings

### Student Functions
1. **Voting**
   - View active elections
   - Cast secure votes with OTP
   - View voting history

2. **Candidacy**
   - Apply as candidate
   - Upload manifesto
   - Track application status

3. **Results**
   - View election results
   - Download result reports

## Security Features

### Authentication Security
- **Password Requirements**: Minimum complexity requirements
- **Account Lockout**: Protection against brute force attacks
- **Session Security**: Secure session management
- **2FA Implementation**: OTP-based two-factor authentication

### Voting Security
- **One Vote Per Student**: Database constraints prevent duplicate votes
- **OTP Verification**: Every vote requires OTP verification
- **Audit Trail**: Complete logging of all voting activities
- **Eligibility Verification**: Real-time eligibility checking

### Data Protection
- **Input Sanitization**: All user inputs are sanitized
- **SQL Injection Prevention**: Prepared statements used throughout
- **XSS Protection**: Output escaping implemented
- **CSRF Protection**: Form tokens for state-changing operations

## API Integration

### Email Service
- **SMTP Configuration**: Configurable SMTP settings
- **Template System**: Customizable email templates
- **Bulk Sending**: Efficient bulk email delivery

### SMS Service
- **Pandora SMS Integration**: Ready-to-use SMS API
- **Bulk SMS**: Mass SMS notifications
- **Delivery Tracking**: SMS delivery status monitoring

## Customization

### UI Customization
- **Tailwind CSS**: Easy styling modifications
- **Component Library**: Reusable UI components
- **Theme Support**: Custom color schemes

### Functionality Extension
- **Modular Design**: Easy to add new features
- **Plugin Architecture**: Extensible system design
- **API Endpoints**: RESTful API for integrations

## Troubleshooting

### Common Issues

1. **Database Connection Errors**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Email Not Sending**
   - Verify SMTP settings in admin panel
   - Check firewall settings
   - Test with a simple email first

3. **SMS Not Working**
   - Verify SMS API credentials
   - Check phone number format
   - Ensure sufficient SMS credits

4. **File Upload Issues**
   - Check file permissions on `uploads/` directory
   - Verify PHP upload settings
   - Check file size limits

### Performance Optimization

1. **Database Optimization**
   - Add indexes on frequently queried columns
   - Regular database maintenance
   - Query optimization

2. **Caching**
   - Implement Redis/Memcached for session storage
   - Cache frequently accessed data
   - Optimize image loading

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- Create an issue in the repository
- Contact the development team
- Check the documentation

## Changelog

### Version 1.0.0
- Initial release
- Complete election management system
- 2FA authentication
- Modern UI with Tailwind CSS
- Comprehensive reporting system
- Email and SMS integration

---

**Student Vote Management System (SVMS)** - Empowering democratic participation in educational institutions.
