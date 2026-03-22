# KarBazar — Production Deployment Guide
# DigitalOcean VPS (Ubuntu 22.04+) · Nginx · MySQL · SSL

# ═══════════════════════════════════════════════════════════════
# 1. SERVER SETUP (run as root)
# ═══════════════════════════════════════════════════════════════

# Update system
apt update && apt upgrade -y

# Install required packages
apt install -y nginx mysql-server php8.3-fpm php8.3-cli php8.3-mysql \
  php8.3-mbstring php8.3-xml php8.3-bcmath php8.3-curl php8.3-zip \
  php8.3-gd php8.3-tokenizer php8.3-redis unzip git curl certbot \
  python3-certbot-nginx nodejs npm

# Secure MySQL
mysql_secure_installation

# Create database and user
mysql -u root -p <<'SQL'
CREATE DATABASE karbazar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'karbazar_user'@'localhost' IDENTIFIED BY 'YOUR_STRONG_PASSWORD_HERE';
GRANT ALL PRIVILEGES ON karbazar.* TO 'karbazar_user'@'localhost';
FLUSH PRIVILEGES;
SQL

# Install Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer


# ═══════════════════════════════════════════════════════════════
# 2. DEPLOY LARAVEL BACKEND
# ═══════════════════════════════════════════════════════════════

# Clone project (replace with your repo URL)
cd /var/www
git clone https://github.com/YOUR_USER/karbazar.git
cd karbazar/karbazar-backend

# Install dependencies (no dev packages in production)
composer install --no-dev --optimize-autoloader

# Set up environment
cp .env.example .env
php artisan key:generate

# Edit .env with production values:
# APP_ENV=production
# APP_DEBUG=false
# APP_URL=https://api.yourdomain.com
# FRONTEND_URL=https://yourdomain.com
# DB_DATABASE=karbazar
# DB_USERNAME=karbazar_user
# DB_PASSWORD=YOUR_STRONG_PASSWORD_HERE

# Set permissions
chown -R www-data:www-data /var/www/karbazar/karbazar-backend
chmod -R 755 /var/www/karbazar/karbazar-backend
chmod -R 775 /var/www/karbazar/karbazar-backend/storage
chmod -R 775 /var/www/karbazar/karbazar-backend/bootstrap/cache

# Storage symlink
php artisan storage:link

# Run migrations and seed admin accounts
php artisan migrate --force
php artisan db:seed --force

# Production optimizations
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan optimize


# ═══════════════════════════════════════════════════════════════
# 3. DEPLOY REACT FRONTEND
# ═══════════════════════════════════════════════════════════════

cd /var/www/karbazar/karbazar

# Install and build
npm ci
# Update .env or vite config to point API to production URL
# VITE_API_URL=https://api.yourdomain.com/api/v1
npm run build

# The built files will be in /var/www/karbazar/karbazar/dist


# ═══════════════════════════════════════════════════════════════
# 4. NGINX CONFIGURATION
# ═══════════════════════════════════════════════════════════════

# Create backend config
cat > /etc/nginx/sites-available/karbazar-api <<'NGINX'
server {
    listen 80;
    server_name api.yourdomain.com;
    root /var/www/karbazar/karbazar-backend/public;

    index index.php;

    charset utf-8;

    # Max upload size
    client_max_body_size 50M;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
NGINX

# Create frontend config
cat > /etc/nginx/sites-available/karbazar-frontend <<'NGINX'
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/karbazar/karbazar/dist;

    index index.html;

    charset utf-8;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml text/javascript image/svg+xml;

    # Cache static assets
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # SPA fallback — all routes go to index.html
    location / {
        try_files $uri $uri/ /index.html;
    }
}
NGINX

# Enable sites
ln -sf /etc/nginx/sites-available/karbazar-api /etc/nginx/sites-enabled/
ln -sf /etc/nginx/sites-available/karbazar-frontend /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default

# Test and reload
nginx -t
systemctl reload nginx


# ═══════════════════════════════════════════════════════════════
# 5. SSL CERTIFICATES (Let's Encrypt)
# ═══════════════════════════════════════════════════════════════

certbot --nginx -d yourdomain.com -d www.yourdomain.com -d api.yourdomain.com

# Auto-renewal is set up automatically by certbot
# Test with: certbot renew --dry-run


# ═══════════════════════════════════════════════════════════════
# 6. FIREWALL
# ═══════════════════════════════════════════════════════════════

ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw enable


# ═══════════════════════════════════════════════════════════════
# 7. POST-DEPLOY VERIFICATION
# ═══════════════════════════════════════════════════════════════

# Test backend
curl -s https://api.yourdomain.com/api/v1/categories | head -c 200

# Test frontend
curl -s -o /dev/null -w "%{http_code}" https://yourdomain.com


# ═══════════════════════════════════════════════════════════════
# 8. MAINTENANCE COMMANDS
# ═══════════════════════════════════════════════════════════════

# After pulling new code:
cd /var/www/karbazar/karbazar-backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan optimize

# Clear everything:
php artisan optimize:clear

# Maintenance mode:
php artisan down --secret="your-bypass-token"
php artisan up
