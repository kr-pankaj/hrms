# HRMS - Human Resource Management System

A complete, scalable, and modular Human Resource Management System (HRMS) built as a SaaS application using Laravel (backend, RESTful API) and Vue.js (CDN for frontend).

## 🚀 Features

### Core Modules
- **Employee Management**: Complete employee profiles, contact information, documents, department and designation hierarchy
- **Time & Attendance**: Daily check-in/out with IP/device verification, attendance logs, shift scheduling
- **Leave Management**: Leave request and approval workflows, leave calendar, policy configuration
- **Payroll & Payslip**: Salary structure management, payroll processing, downloadable payslips (PDF)
- **Asset Management**: Assign and track company assets (laptops, phones, etc.)
- **Notification System**: In-app notifications, email notifications, SMS integration
- **Dashboard & Reporting**: Comprehensive analytics and reporting

### SaaS Features
- **Multi-tenant Architecture**: Complete tenant isolation with Stancl Tenancy
- **Subscription Management**: Stripe integration for billing and invoicing
- **Role-based Access Control**: Dynamic roles and permissions system
- **Superadmin Dashboard**: Tenant onboarding and management
- **API-driven**: RESTful APIs for web, mobile, and third-party integrations

## 🛠 Tech Stack

### Backend
- **Framework**: Laravel 10+
- **Database**: SQLite (development) / MySQL/PostgreSQL (production)
- **Authentication**: Laravel Sanctum
- **Multi-tenancy**: Stancl Tenancy
- **Queue System**: Laravel Queue for background jobs
- **File Storage**: Laravel Storage

### Frontend
- **Framework**: Vue.js 3 (CDN)
- **HTTP Client**: Axios
- **UI Framework**: Bootstrap 5
- **Icons**: Bootstrap Icons
- **Notifications**: SweetAlert2
- **Charts**: Chart.js
- **Date Handling**: Moment.js

### SaaS & Payments
- **Billing**: Custom subscription management
- **Notifications**: Laravel Mail, Queue system
- **API Documentation**: Custom OpenAPI documentation

## 📋 Requirements

- PHP 8.1+
- Composer
- Node.js 16+ (for frontend assets)
- SQLite/MySQL/PostgreSQL
- Web server (Apache/Nginx)

## 🚀 Installation

### 1. Clone the Repository
```bash
git clone <repository-url>
cd hrms-saas
```

### 2. Install Dependencies
```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies (if needed)
npm install
```

### 3. Environment Configuration
```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure database in .env file
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database.sqlite

# Configure mail settings
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourapp.com
MAIL_FROM_NAME="HRMS"

# Configure Stripe (optional)
STRIPE_KEY=your-stripe-publishable-key
STRIPE_SECRET=your-stripe-secret-key
```

### 4. Database Setup
```bash
# Create database file (for SQLite)
touch database/database.sqlite

# Run migrations
php artisan migrate

# Seed the database with sample data
php artisan db:seed
```

### 5. Storage Setup
```bash
# Create storage link
php artisan storage:link
```

### 6. Start the Application
```bash
# Start Laravel development server
php artisan serve

# Start queue worker (in separate terminal)
php artisan queue:work
```

The application will be available at `http://localhost:8000/frontend`

## 👤 Default Login Credentials

### Admin User
- **Email**: admin@hrms.com
- **Password**: password

### HR User
- **Email**: hr@hrms.com
- **Password**: password

### Employee User
- **Email**: employee@hrms.com
- **Password**: password

## 📚 API Documentation

The HRMS system provides a comprehensive RESTful API. Access the API documentation at:
- **API Base URL**: `http://localhost:8000/api/v1`
- **Documentation**: `http://localhost:8000/api/v1/docs`

### Authentication
All API endpoints require authentication using Laravel Sanctum tokens.

```bash
# Login to get token
POST /api/v1/auth/login
{
    "email": "admin@hrms.com",
    "password": "password"
}

# Use token in subsequent requests
Authorization: Bearer {token}
```

### Key API Endpoints

#### Authentication
- `POST /api/v1/auth/login` - User login
- `POST /api/v1/auth/logout` - User logout
- `GET /api/v1/auth/user` - Get authenticated user

#### Employee Management
- `GET /api/v1/employees` - List employees
- `POST /api/v1/employees` - Create employee
- `GET /api/v1/employees/{id}` - Get employee details
- `PUT /api/v1/employees/{id}` - Update employee
- `DELETE /api/v1/employees/{id}` - Delete employee

#### Attendance
- `GET /api/v1/attendance` - List attendance records
- `POST /api/v1/attendance/checkin` - Check in
- `POST /api/v1/attendance/checkout` - Check out
- `GET /api/v1/attendance/status` - Get attendance status

#### Leave Management
- `GET /api/v1/leaves` - List leave requests
- `POST /api/v1/leaves` - Create leave request
- `PUT /api/v1/leaves/{id}/approve` - Approve leave
- `PUT /api/v1/leaves/{id}/reject` - Reject leave

#### Payroll
- `GET /api/v1/payroll` - List payroll records
- `POST /api/v1/payroll/generate` - Generate payroll
- `GET /api/v1/payroll/{id}/payslip` - Download payslip

#### Assets
- `GET /api/v1/assets` - List assets
- `POST /api/v1/assets` - Create asset
- `POST /api/v1/assets/{id}/assign` - Assign asset
- `POST /api/v1/assets/{id}/return` - Return asset

## 🏢 Multi-Tenant Architecture

The HRMS system supports multi-tenancy using Stancl Tenancy package:

### Tenant Creation
```bash
# Create a new tenant
php artisan tenants:create example.com
```

### Tenant Database
Each tenant has isolated data with automatic database switching based on domain/subdomain.

### Tenant Configuration
- **Domain-based**: `tenant1.hrms.com`, `tenant2.hrms.com`
- **Path-based**: `hrms.com/tenant1`, `hrms.com/tenant2`

## 💳 Subscription Plans

The system includes predefined subscription plans:

### Free Plan
- **Price**: $0/month
- **Employees**: Up to 3
- **Storage**: 1GB
- **Features**: Basic employee management, attendance, leave management

### Starter Plan
- **Price**: $29/month
- **Employees**: Up to 10
- **Storage**: 5GB
- **Features**: Employee management, attendance tracking, leave management, basic reporting

### Professional Plan
- **Price**: $59/month
- **Employees**: Up to 50
- **Storage**: 25GB
- **Features**: All Starter features + payroll processing, asset management, advanced reporting, API access

### Enterprise Plan
- **Price**: $99/month
- **Employees**: Up to 500
- **Storage**: 100GB
- **Features**: All Professional features + custom integrations, multi-location support, advanced security, dedicated support

## 🔧 Configuration

### Email Configuration
Configure email settings in `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
```

### Queue Configuration
For background job processing:
```bash
# Start queue worker
php artisan queue:work

# Or use supervisor for production
sudo supervisorctl start laravel-worker:*
```

### Storage Configuration
Configure file storage in `config/filesystems.php`:
```php
'default' => env('FILESYSTEM_DISK', 'local'),
```

## 🚀 Deployment

### Production Deployment

1. **Server Requirements**
   - PHP 8.1+
   - Composer
   - Web server (Apache/Nginx)
   - Database (MySQL/PostgreSQL)
   - Redis (for caching and queues)

2. **Environment Setup**
   ```bash
   # Set production environment
   APP_ENV=production
   APP_DEBUG=false
   
   # Configure database
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=hrms_production
   DB_USERNAME=hrms_user
   DB_PASSWORD=secure_password
   
   # Configure cache and sessions
   CACHE_DRIVER=redis
   SESSION_DRIVER=redis
   QUEUE_CONNECTION=redis
   ```

3. **Optimization**
   ```bash
   # Optimize for production
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan optimize
   ```

4. **Web Server Configuration**
   
   **Nginx Example:**
   ```nginx
   server {
       listen 80;
       server_name hrms.yourdomain.com;
       root /var/www/hrms-saas/public;
       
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

### Docker Deployment

A `Dockerfile` and `docker-compose.yml` are included for containerized deployment:

```bash
# Build and start containers
docker-compose up -d

# Run migrations
docker-compose exec app php artisan migrate

# Seed database
docker-compose exec app php artisan db:seed
```

## 🧪 Testing

### Running Tests
```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Feature

# Run with coverage
php artisan test --coverage
```

### API Testing
Use tools like Postman or Insomnia to test API endpoints. Import the provided API collection for quick testing.

## 📊 Monitoring & Logging

### Application Logs
Logs are stored in `storage/logs/laravel.log`. Configure log channels in `config/logging.php`.

### Performance Monitoring
- Use Laravel Telescope for debugging (development)
- Implement application performance monitoring (APM) tools for production

### Health Checks
The application includes health check endpoints:
- `GET /api/v1/health` - Application health status
- `GET /api/v1/docs/status` - API status

## 🔒 Security

### Security Features
- **Authentication**: Laravel Sanctum with token-based authentication
- **Authorization**: Role-based access control (RBAC)
- **Data Validation**: Comprehensive input validation
- **CSRF Protection**: Built-in CSRF protection
- **SQL Injection Prevention**: Eloquent ORM with prepared statements
- **XSS Protection**: Output escaping and Content Security Policy

### Security Best Practices
1. Keep Laravel and dependencies updated
2. Use HTTPS in production
3. Configure proper file permissions
4. Regular security audits
5. Implement rate limiting
6. Use environment variables for sensitive data

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

### Development Guidelines
- Follow PSR-12 coding standards
- Write comprehensive tests
- Update documentation
- Use meaningful commit messages

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

### Documentation
- [Laravel Documentation](https://laravel.com/docs)
- [Vue.js Documentation](https://vuejs.org/guide/)
- [Bootstrap Documentation](https://getbootstrap.com/docs/)

### Community
- [Laravel Community](https://laravel.com/community)
- [Vue.js Community](https://vuejs.org/community/)

### Issues
For bug reports and feature requests, please use the [GitHub Issues](https://github.com/your-repo/hrms-saas/issues) page.

## 🙏 Acknowledgments

- Laravel Framework
- Vue.js Framework
- Stancl Tenancy Package
- Bootstrap Framework
- All open-source contributors

---

**Built with ❤️ by Manus AI**

