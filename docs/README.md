# Hotel Financial Management System

A comprehensive PHP-based financial management system designed specifically for hotels, featuring modules for disbursements, budget management, collections, general ledger, and financial reporting.

## Features

- **Dashboard**: Real-time financial overview with key metrics and alerts
- **Disbursement Management**: Track and manage outgoing payments
- **Budget Management**: Create and monitor departmental budgets
- **Collection Management**: Handle incoming payments and receivables
- **General Ledger**: Double-entry bookkeeping system
- **Accounts Payable/Receivable**: Manage vendor and customer accounts
- **Financial Reports**: Generate comprehensive financial reports
- **User Authentication**: Secure login system with role-based access
- **Activity Logging**: Track all user actions and system changes

## Technology Stack

- **Backend**: PHP 7.4+, MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Database**: MySQL with comprehensive financial schema
- **Security**: CSRF protection, password hashing, input sanitization
- **UI/UX**: Responsive design with modern interface

## Installation & Setup

### Prerequisites
- XAMPP, WAMP, or similar local server environment
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser (Chrome, Firefox, Safari, Edge)

### Installation Steps

1. **Download and Extract**
   ```bash
   # Extract the project files to your web server directory
   # For XAMPP: C:\xampp\htdocs\financials2
   # For WAMP: C:\wamp64\www\financials2
   ```

2. **Database Setup**
   - Start your local server (XAMPP/WAMP)
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `financial_management`
   - Import the `financial_management.sql` file to create all tables

3. **Configure Database Connection**
   - Edit `config/database.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'financial_management');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Your MySQL password
   ```

4. **Initialize Admin User**
   - Navigate to `http://localhost/financials2/setup.php`
   - This will create the default admin user
   - Default credentials: username: `admin`, password: `password`

5. **Access the System**
   - Go to `http://localhost/financials2/login.php`
   - Login with the admin credentials
   - Change the default password after first login

## File Structure

```
financials2/
├── config/
│   └── database.php          # Database configuration
├── includes/
│   └── auth.php              # Authentication functions
├── api/
│   ├── disbursements.php     # Disbursement API endpoints
│   ├── budgets.php           # Budget API endpoints
│   ├── collections.php       # Collection API endpoints
│   └── ledger.php            # Ledger API endpoints
├── index.php                 # Main application file
├── login.php                 # Login page
├── logout.php                # Logout handler
├── setup.php                 # Initial setup script
├── styles.css                # CSS styles and responsive design
├── script.js                 # JavaScript functionality
├── financial_management.sql  # Database schema
└── README.md                 # This file
```

## Usage Guide

### Authentication
- Secure login system with session management
- Role-based access control (admin, manager, user)
- Automatic logout on session timeout
- Activity logging for audit trails

### Dashboard
- Real-time financial metrics from database
- Budget utilization tracking
- Recent transaction overview
- System alerts and notifications

### Disbursement Management
- Create and track outgoing payments
- Multiple payment methods (cash, check, bank transfer, credit card)
- Status tracking (pending, approved, completed, rejected)
- Vendor management and search functionality

### Budget Management
- Create departmental budgets with date ranges
- Visual progress tracking with utilization percentages
- Category-based budget organization
- Real-time spending monitoring

### Collection Management
- Record incoming payments from customers
- Track payment methods and reference numbers
- Status management (pending, verified, completed)
- Customer information management

### General Ledger
- Double-entry bookkeeping system
- Manual journal entry creation
- Chart of accounts integration
- Transaction filtering and search

### Accounts Payable/Receivable
- Vendor invoice management
- Customer receivable tracking
- Aging report generation
- Payment status monitoring

### Reports
- Income statement generation
- Balance sheet creation
- Cash flow analysis
- Budget variance reports
- Aging reports for receivables/payables

## Security Features

- **CSRF Protection**: All forms include CSRF tokens
- **Password Hashing**: Secure password storage using PHP's password_hash()
- **Input Sanitization**: All user inputs are sanitized and validated
- **SQL Injection Prevention**: Prepared statements for all database queries
- **Session Management**: Secure session handling with timeout
- **Activity Logging**: Complete audit trail of user actions

## Customization

### Adding New Modules
1. Create API endpoint in `api/` directory
2. Add module content to `index.php`
3. Update JavaScript functions in `script.js`
4. Add corresponding database tables

### Modifying UI
- Edit `styles.css` for visual changes
- Update HTML structure in `index.php`
- Modify JavaScript in `script.js` for functionality

### Database Schema
- All tables follow standard accounting practices
- Foreign key relationships maintain data integrity
- Indexes optimize query performance
- Audit fields track record creation and updates

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database name exists

2. **Login Issues**
   - Run `setup.php` to create admin user
   - Check database connection
   - Verify session configuration

3. **Permission Errors**
   - Ensure web server has write permissions
   - Check file ownership and permissions
   - Verify PHP error reporting is enabled

### Error Logging
- Check PHP error logs in your server environment
- Database errors are logged to PHP error log
- User activities are logged in `activity_logs` table

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## License

This project is open source and available under the MIT License.

## Support

For technical support or feature requests, please refer to the project documentation or contact the development team.