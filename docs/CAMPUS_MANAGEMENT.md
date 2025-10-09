# Campus Management System

## Overview
The Campus Management System provides comprehensive CRUD (Create, Read, Update, Delete) operations for managing institutional campuses with soft delete functionality. This system ensures data integrity while allowing administrators to manage campus information effectively.

## Features

### ✅ **Core Functionality**
- **Create Campus**: Add new campuses with detailed information
- **Read Campus**: View campus details and list all campuses
- **Update Campus**: Edit existing campus information
- **Soft Delete Campus**: Remove campuses without permanent deletion
- **Restore Campus**: Restore soft-deleted campuses

### ✅ **Soft Delete Implementation**
- **Soft Delete**: Campuses are marked as deleted with timestamp and user info
- **Data Integrity**: Prevents deletion of campuses with active faculties
- **Audit Trail**: Tracks who deleted what and when
- **Reversible**: Deleted campuses can be restored
- **Visual Indicators**: Clear UI indicators for deleted campuses

### ✅ **Data Validation**
- **Required Fields**: Campus name is mandatory
- **Email Validation**: Contact email format validation
- **Unique Constraints**: Campus names must be unique
- **Dependency Checks**: Prevents deletion of campuses with active faculties

### ✅ **User Interface**
- **Responsive Design**: Works on all device sizes
- **Modal Forms**: Clean, intuitive forms for data entry
- **Status Indicators**: Visual status indicators (Active, Inactive, Deleted)
- **Search & Filter**: Easy campus discovery
- **Bulk Operations**: Efficient management of multiple campuses

## Database Schema

### Campuses Table Structure
```sql
CREATE TABLE Campuses (
    campus_id INT PRIMARY KEY AUTO_INCREMENT,
    campus_name VARCHAR(100) NOT NULL UNIQUE,
    location VARCHAR(255),
    description TEXT COMMENT 'Detailed description of the campus',
    contact_email VARCHAR(150) COMMENT 'Primary contact email for the campus',
    contact_phone VARCHAR(20) COMMENT 'Primary contact phone for the campus',
    address TEXT COMMENT 'Full physical address of the campus',
    established_date DATE COMMENT 'Date when the campus was established',
    is_active BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Whether the campus is currently active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When the campus record was created',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'When the campus record was last updated',
    deleted_at TIMESTAMP NULL COMMENT 'Soft delete timestamp - NULL means not deleted',
    deleted_by VARCHAR(50) COMMENT 'User ID who performed the soft delete',
    created_by VARCHAR(50) COMMENT 'User ID who created the campus',
    updated_by VARCHAR(50) COMMENT 'User ID who last updated the campus'
) COMMENT='Top-level organizational unit with soft delete support.';
```

## API Endpoints

### Campus Management
- **GET** `/admin/campuses.php` - List all campuses
- **GET** `/admin/campuses.php?action=edit&id={id}` - Edit campus form
- **POST** `/admin/campuses.php` - Create/Update/Delete campus

### AJAX Endpoints
- **GET** `/ajax/get_campus.php?id={id}` - Get campus details (JSON)

## Usage Guide

### 1. **Creating a Campus**
```php
// Form data structure
$campus_data = [
    'campus_name' => 'Main Campus',
    'location' => 'Kampala, Uganda',
    'description' => 'Primary campus location',
    'contact_email' => 'main@university.edu',
    'contact_phone' => '+256-XXX-XXXXXX',
    'address' => 'Full physical address',
    'established_date' => '2020-01-01',
    'is_active' => true
];
```

### 2. **Soft Deleting a Campus**
```php
// Soft delete with reason
$delete_data = [
    'campus_id' => 1,
    'delete_reason' => 'Campus closure due to restructuring'
];
```

### 3. **Restoring a Campus**
```php
// Restore soft-deleted campus
$restore_data = [
    'campus_id' => 1
];
```

## Security Features

### ✅ **Access Control**
- **Admin Only**: Campus management restricted to admin users
- **Role Verification**: Server-side role validation
- **Session Security**: Secure session management

### ✅ **Data Protection**
- **Input Sanitization**: All inputs are sanitized
- **SQL Injection Prevention**: Prepared statements used
- **XSS Protection**: Output escaping implemented
- **CSRF Protection**: Form token validation

### ✅ **Audit Logging**
- **Action Tracking**: All campus operations logged
- **User Attribution**: Tracks who performed actions
- **Timestamp Recording**: Precise timing of all changes
- **Change History**: Complete audit trail

## Error Handling

### ✅ **Validation Errors**
- **Required Field Validation**: Ensures mandatory fields are provided
- **Format Validation**: Email and phone number format checking
- **Uniqueness Validation**: Prevents duplicate campus names
- **Dependency Validation**: Checks for active faculties before deletion

### ✅ **Database Errors**
- **Connection Handling**: Graceful database connection failures
- **Transaction Safety**: Rollback on errors
- **Constraint Violations**: Clear error messages for constraint violations

### ✅ **User Experience**
- **Success Messages**: Clear confirmation of successful operations
- **Error Messages**: Descriptive error messages for failures
- **Loading States**: Visual feedback during operations
- **Confirmation Dialogs**: Prevents accidental deletions

## File Structure

```
admin/
├── campuses.php              # Main campus management interface
├── database_manager.php      # Database management tools
└── ...

ajax/
├── get_campus.php           # AJAX endpoint for campus details
└── ...

database/
├── migrations/
│   └── 001_add_soft_delete_to_campuses.sql
└── schema.sql

docs/
└── CAMPUS_MANAGEMENT.md    # This documentation
```

## Migration Guide

### 1. **Run Database Migration**
```bash
# Execute the migration
mysql -u username -p database_name < database/migrations/001_add_soft_delete_to_campuses.sql
```

### 2. **Update Existing Data**
```sql
-- Update existing campuses with default values
UPDATE Campuses SET 
    created_by = 'ADMIN001',
    updated_by = 'ADMIN001',
    is_active = TRUE
WHERE created_by IS NULL;
```

### 3. **Verify Installation**
- Access `/admin/campuses.php`
- Verify campus list displays correctly
- Test create/edit/delete operations

## Best Practices

### ✅ **Data Management**
- **Regular Backups**: Backup campus data regularly
- **Data Validation**: Always validate input data
- **Soft Delete First**: Use soft delete before permanent deletion
- **Audit Reviews**: Regularly review audit logs

### ✅ **Security**
- **Access Control**: Maintain strict admin access
- **Input Validation**: Validate all user inputs
- **Output Escaping**: Escape all output data
- **Session Security**: Use secure session management

### ✅ **Performance**
- **Indexing**: Use appropriate database indexes
- **Pagination**: Implement pagination for large datasets
- **Caching**: Cache frequently accessed data
- **Query Optimization**: Optimize database queries

## Troubleshooting

### Common Issues

1. **Campus Not Found**
   - Check if campus exists and is not soft-deleted
   - Verify campus ID is correct
   - Check database connection

2. **Cannot Delete Campus**
   - Ensure no active faculties are linked
   - Check for foreign key constraints
   - Verify user permissions

3. **Validation Errors**
   - Check required fields are provided
   - Verify email format is correct
   - Ensure campus name is unique

### Debug Mode
```php
// Enable debug mode in config
define('DEBUG_MODE', true);

// Check error logs
tail -f /var/log/apache2/error.log
```

## Future Enhancements

### Planned Features
- **Bulk Operations**: Import/export campus data
- **Advanced Search**: Search by multiple criteria
- **Campus Analytics**: Usage statistics and reports
- **API Integration**: RESTful API for external access
- **Mobile Support**: Mobile-optimized interface

### Integration Points
- **Faculty Management**: Link to faculty management system
- **Student Management**: Integration with student records
- **Reporting System**: Campus-based reporting
- **Notification System**: Campus-specific notifications

## Support

For technical support or questions about the Campus Management System:

1. **Documentation**: Check this documentation first
2. **Code Review**: Review the source code for implementation details
3. **Database Logs**: Check database error logs
4. **System Logs**: Review application logs

## Version History

- **v1.0.0** - Initial implementation with basic CRUD operations
- **v1.1.0** - Added soft delete functionality
- **v1.2.0** - Enhanced validation and error handling
- **v1.3.0** - Added audit logging and security features

---

*This documentation is part of the Student Vote Management System (SVMS) project.*
