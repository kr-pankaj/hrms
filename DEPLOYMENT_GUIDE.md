# HRMS Deployment Guide

This guide provides comprehensive instructions for deploying the HRMS (Human Resource Management System) in production environments.

## Table of Contents

1. [Prerequisites](#prerequisites)
2. [Server Setup](#server-setup)
3. [Application Deployment](#application-deployment)
4. [Database Configuration](#database-configuration)
5. [Web Server Configuration](#web-server-configuration)
6. [SSL/TLS Setup](#ssltls-setup)
7. [Performance Optimization](#performance-optimization)
8. [Monitoring & Logging](#monitoring--logging)
9. [Backup Strategy](#backup-strategy)
10. [Troubleshooting](#troubleshooting)

## Prerequisites

### System Requirements

- **Operating System:** Ubuntu 20.04 LTS or CentOS 8+
- **PHP:** 8.1 or higher
- **Web Server:** Nginx 1.18+ or Apache 2.4+
- **Database:** MySQL 8.0+ or PostgreSQL 13+
- **Memory:** Minimum 2GB RAM (4GB+ recommended)
- **Storage:** Minimum 20GB SSD
- **CPU:** 2+ cores recommended

### Required Software

- PHP 8.1+ with extensions:
  - BCMath
  - Ctype
  - Fileinfo
  - JSON
  - Mbstring
  - OpenSSL
  - PDO
  - Tokenizer
  - XML
  - GD or Imagick
  - Redis (for caching)
- Composer 2.0+
- Node.js 16+ (for asset compilation)
- Redis 6.0+
- Supervisor (for queue management)

## Server Setup

### 1. Update System Packages

```bash
# Ubuntu/Debian
sudo apt update && sudo apt upgrade -y

# CentOS/RHEL
sudo yum update -y
```

### 2. Install PHP 8.1

**Ubuntu/Debian:**
```bash
sudo apt install software-properties-common
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install php8.1 php8.1-fpm php8.1-mysql php8.1-pgsql php8.1-sqlite3 \
    php8.1-redis php8.1-xml php8.1-gd php8.1-mbstring php8.1-curl \
    php8.1-zip php8.1-bcmath php8.1-intl php8.1-readline php8.1-msgpack \
    php8.1-igbinary php8.1-ldap php8.1-opcache
```

**CentOS/RHEL:**
```bash
sudo dnf install epel-release
sudo dnf install https://rpms.remirepo.net/enterprise/remi-release-8.rpm
sudo dnf module enable php:remi-8.1
sudo dnf install php php-fpm php-mysql php-pgsql php-sqlite3 php-redis \
    php-xml php-gd php-mbstring php-curl php-zip php-bcmath php-intl \
    php-opcache php-json
```

### 3. Install Composer

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer
```

### 4. Install Node.js

```bash
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs
```

### 5. Install Redis

```bash
# Ubuntu/Debian
sudo apt install redis-server

# CentOS/RHEL
sudo dnf install redis
sudo systemctl enable redis
sudo systemctl start redis
```

### 6. Install Database Server

**MySQL:**
```bash
sudo apt install mysql-server
sudo mysql_secure_installation
```

**PostgreSQL:**
```bash
sudo apt install postgresql postgresql-contrib
sudo -u postgres createuser --interactive
```

## Application Deployment

### 1. Create Application User

```bash
sudo adduser hrms
sudo usermod -aG www-data hrms
```

### 2. Clone Repository

```bash
sudo -u hrms git clone https://github.com/your-repo/hrms-saas.git /var/www/hrms
cd /var/www/hrms
```

### 3. Set Permissions

```bash
sudo chown -R hrms:www-data /var/www/hrms
sudo chmod -R 755 /var/www/hrms
sudo chmod -R 775 /var/www/hrms/storage
sudo chmod -R 775 /var/www/hrms/bootstrap/cache
```

### 4. Install Dependencies

```bash
sudo -u hrms composer install --no-dev --optimize-autoloader
sudo -u hrms npm install
sudo -u hrms npm run production
```

### 5. Environment Configuration

```bash
sudo -u hrms cp .env.example .env
sudo -u hrms php artisan key:generate
```

Edit the `.env` file:

```env
APP_NAME="HRMS"
APP_ENV=production
APP_KEY=base64:generated_key_here
APP_DEBUG=false
APP_URL=https://your-domain.com

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hrms_production
DB_USERNAME=hrms_user
DB_PASSWORD=secure_password

BROADCAST_DRIVER=log
CACHE_DRIVER=redis
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@your-domain.com"
MAIL_FROM_NAME="${APP_NAME}"

# Stripe Configuration (if using)
STRIPE_KEY=pk_live_your_stripe_key
STRIPE_SECRET=sk_live_your_stripe_secret

# Tenant Configuration
TENANCY_DOMAIN=your-domain.com
```

## Database Configuration

### 1. Create Database and User

**MySQL:**
```sql
CREATE DATABASE hrms_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hrms_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON hrms_production.* TO 'hrms_user'@'localhost';
FLUSH PRIVILEGES;
```

**PostgreSQL:**
```sql
CREATE DATABASE hrms_production;
CREATE USER hrms_user WITH PASSWORD 'secure_password';
GRANT ALL PRIVILEGES ON DATABASE hrms_production TO hrms_user;
```

### 2. Run Migrations and Seeders

```bash
sudo -u hrms php artisan migrate --force
sudo -u hrms php artisan db:seed --force
```

### 3. Create Storage Link

```bash
sudo -u hrms php artisan storage:link
```

## Web Server Configuration

### Nginx Configuration

Create `/etc/nginx/sites-available/hrms`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name your-domain.com www.your-domain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name your-domain.com www.your-domain.com;
    root /var/www/hrms/public;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/your-domain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/your-domain.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512:ECDHE-RSA-AES256-GCM-SHA384:DHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;
    add_header Content-Security-Policy "default-src 'self' http: https: data: blob: 'unsafe-inline'" always;

    # Gzip Compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_proxied expired no-cache no-store private must-revalidate auth;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss;

    index index.php;

    charset utf-8;

    # Handle Laravel routes
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Handle PHP files
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }

    # Cache static assets
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|woff|woff2)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Security
    location ~ /\.(?!well-known).* {
        deny all;
    }

    # File upload limit
    client_max_body_size 100M;
}
```

Enable the site:
```bash
sudo ln -s /etc/nginx/sites-available/hrms /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

### Apache Configuration

Create `/etc/apache2/sites-available/hrms.conf`:

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    ServerAlias www.your-domain.com
    Redirect permanent / https://your-domain.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName your-domain.com
    ServerAlias www.your-domain.com
    DocumentRoot /var/www/hrms/public

    # SSL Configuration
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/your-domain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/your-domain.com/privkey.pem

    # Security Headers
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-XSS-Protection "1; mode=block"
    Header always set X-Content-Type-Options "nosniff"

    # PHP Configuration
    <FilesMatch \.php$>
        SetHandler "proxy:unix:/var/run/php/php8.1-fpm.sock|fcgi://localhost"
    </FilesMatch>

    # Directory Configuration
    <Directory /var/www/hrms/public>
        AllowOverride All
        Require all granted
    </Directory>

    # Logging
    ErrorLog ${APACHE_LOG_DIR}/hrms_error.log
    CustomLog ${APACHE_LOG_DIR}/hrms_access.log combined
</VirtualHost>
```

Enable the site:
```bash
sudo a2ensite hrms
sudo a2enmod ssl rewrite headers
sudo systemctl reload apache2
```

## SSL/TLS Setup

### Using Let's Encrypt (Recommended)

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.com -d www.your-domain.com
```

### Auto-renewal

```bash
sudo crontab -e
# Add this line:
0 12 * * * /usr/bin/certbot renew --quiet
```

## Performance Optimization

### 1. PHP-FPM Optimization

Edit `/etc/php/8.1/fpm/pool.d/www.conf`:

```ini
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 500
```

### 2. PHP Configuration

Edit `/etc/php/8.1/fpm/php.ini`:

```ini
memory_limit = 512M
max_execution_time = 300
max_input_vars = 3000
upload_max_filesize = 100M
post_max_size = 100M
opcache.enable = 1
opcache.memory_consumption = 256
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 20000
opcache.revalidate_freq = 2
opcache.fast_shutdown = 1
```

### 3. Laravel Optimization

```bash
sudo -u hrms php artisan config:cache
sudo -u hrms php artisan route:cache
sudo -u hrms php artisan view:cache
sudo -u hrms php artisan optimize
```

### 4. Queue Worker Setup

Create `/etc/supervisor/conf.d/hrms-worker.conf`:

```ini
[program:hrms-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/hrms/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=hrms
numprocs=4
redirect_stderr=true
stdout_logfile=/var/www/hrms/storage/logs/worker.log
stopwaitsecs=3600
```

Start supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start hrms-worker:*
```

### 5. Cron Jobs

Add to crontab for user `hrms`:
```bash
sudo -u hrms crontab -e
# Add this line:
* * * * * cd /var/www/hrms && php artisan schedule:run >> /dev/null 2>&1
```

## Monitoring & Logging

### 1. Log Rotation

Create `/etc/logrotate.d/hrms`:

```
/var/www/hrms/storage/logs/*.log {
    daily
    missingok
    rotate 52
    compress
    delaycompress
    notifempty
    create 644 hrms hrms
}
```

### 2. System Monitoring

Install monitoring tools:
```bash
sudo apt install htop iotop nethogs
```

### 3. Application Monitoring

Consider using:
- **New Relic** for application performance monitoring
- **Sentry** for error tracking
- **Datadog** for infrastructure monitoring

### 4. Health Checks

Create a health check endpoint and monitor it:
```bash
# Add to crontab
*/5 * * * * curl -f https://your-domain.com/api/v1/health || echo "HRMS is down" | mail -s "HRMS Alert" admin@your-domain.com
```

## Backup Strategy

### 1. Database Backup

Create `/usr/local/bin/backup-hrms-db.sh`:

```bash
#!/bin/bash
BACKUP_DIR="/var/backups/hrms"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="hrms_production"
DB_USER="hrms_user"
DB_PASS="secure_password"

mkdir -p $BACKUP_DIR

# MySQL backup
mysqldump -u$DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/hrms_db_$DATE.sql.gz

# Keep only last 30 days
find $BACKUP_DIR -name "hrms_db_*.sql.gz" -mtime +30 -delete
```

### 2. File Backup

Create `/usr/local/bin/backup-hrms-files.sh`:

```bash
#!/bin/bash
BACKUP_DIR="/var/backups/hrms"
DATE=$(date +%Y%m%d_%H%M%S)
APP_DIR="/var/www/hrms"

mkdir -p $BACKUP_DIR

# Backup storage directory
tar -czf $BACKUP_DIR/hrms_storage_$DATE.tar.gz -C $APP_DIR storage

# Keep only last 7 days
find $BACKUP_DIR -name "hrms_storage_*.tar.gz" -mtime +7 -delete
```

### 3. Automated Backups

Add to crontab:
```bash
# Database backup daily at 2 AM
0 2 * * * /usr/local/bin/backup-hrms-db.sh

# File backup daily at 3 AM
0 3 * * * /usr/local/bin/backup-hrms-files.sh
```

## Security Hardening

### 1. Firewall Configuration

```bash
sudo ufw enable
sudo ufw allow ssh
sudo ufw allow 'Nginx Full'
sudo ufw allow 3306  # MySQL (if remote access needed)
```

### 2. Fail2Ban Setup

```bash
sudo apt install fail2ban
```

Create `/etc/fail2ban/jail.local`:

```ini
[DEFAULT]
bantime = 3600
findtime = 600
maxretry = 5

[sshd]
enabled = true

[nginx-http-auth]
enabled = true

[nginx-limit-req]
enabled = true
```

### 3. Regular Updates

Create update script `/usr/local/bin/update-hrms.sh`:

```bash
#!/bin/bash
cd /var/www/hrms

# Backup before update
/usr/local/bin/backup-hrms-db.sh
/usr/local/bin/backup-hrms-files.sh

# Update application
sudo -u hrms git pull origin main
sudo -u hrms composer install --no-dev --optimize-autoloader
sudo -u hrms npm install
sudo -u hrms npm run production

# Run migrations
sudo -u hrms php artisan migrate --force

# Clear caches
sudo -u hrms php artisan config:cache
sudo -u hrms php artisan route:cache
sudo -u hrms php artisan view:cache

# Restart services
sudo systemctl reload php8.1-fpm
sudo systemctl reload nginx
sudo supervisorctl restart hrms-worker:*
```

## Troubleshooting

### Common Issues

1. **Permission Errors**
   ```bash
   sudo chown -R hrms:www-data /var/www/hrms
   sudo chmod -R 755 /var/www/hrms
   sudo chmod -R 775 /var/www/hrms/storage
   sudo chmod -R 775 /var/www/hrms/bootstrap/cache
   ```

2. **Queue Not Processing**
   ```bash
   sudo supervisorctl status hrms-worker:*
   sudo supervisorctl restart hrms-worker:*
   ```

3. **High Memory Usage**
   - Check PHP memory limit
   - Monitor queue workers
   - Review application logs

4. **Slow Performance**
   - Enable OPcache
   - Use Redis for caching
   - Optimize database queries
   - Enable Gzip compression

### Log Locations

- **Application Logs:** `/var/www/hrms/storage/logs/laravel.log`
- **Nginx Logs:** `/var/log/nginx/access.log`, `/var/log/nginx/error.log`
- **PHP-FPM Logs:** `/var/log/php8.1-fpm.log`
- **MySQL Logs:** `/var/log/mysql/error.log`

### Performance Monitoring

```bash
# Check system resources
htop

# Check disk usage
df -h

# Check database performance
mysql -u root -p -e "SHOW PROCESSLIST;"

# Check queue status
sudo -u hrms php artisan queue:monitor
```

## Maintenance

### Regular Tasks

1. **Weekly:**
   - Review application logs
   - Check disk space
   - Monitor performance metrics

2. **Monthly:**
   - Update system packages
   - Review security logs
   - Test backup restoration

3. **Quarterly:**
   - Update application dependencies
   - Security audit
   - Performance optimization review

### Scaling Considerations

1. **Horizontal Scaling:**
   - Load balancer setup
   - Multiple application servers
   - Shared storage (NFS/S3)

2. **Database Scaling:**
   - Read replicas
   - Database clustering
   - Connection pooling

3. **Caching:**
   - Redis cluster
   - CDN for static assets
   - Application-level caching

---

This deployment guide provides a comprehensive foundation for deploying HRMS in production. Adjust configurations based on your specific requirements and infrastructure.

**Last Updated:** August 2025  
**Version:** 1.0  
**Maintained by:** Manus AI

