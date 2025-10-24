#!/bin/bash
set -e

echo "🚌 BiletinOlsun - Starting Application..."

# Create necessary directories
mkdir -p /var/log/nginx
mkdir -p /var/log/php-fpm
mkdir -p /var/log/supervisor
mkdir -p /var/lib/php/sessions
mkdir -p /var/run/php

# Set permissions
chown -R www-data:www-data /var/www/html
chmod -R 755 /var/www/html
chown -R www-data:www-data /var/lib/php/sessions
chmod -R 755 /var/lib/php/sessions

# Create database directory if not exists
mkdir -p /var/www/html/database

# Check if database exists, if not create it
if [ ! -f "/var/www/html/database/bilet_sistemi.db" ]; then
    echo "📊 Creating database..."
    sqlite3 /var/www/html/database/bilet_sistemi.db < /var/www/html/database/schema.sql
    echo "✅ Database created successfully"
else
    echo "📊 Database already exists"
fi

# Set database permissions
chown www-data:www-data /var/www/html/database/bilet_sistemi.db
chmod 664 /var/www/html/database/bilet_sistemi.db

# Create uploads directory
mkdir -p /var/www/html/uploads
chown -R www-data:www-data /var/www/html/uploads
chmod -R 755 /var/www/html/uploads

# Set timezone
echo "Europe/Istanbul" > /etc/timezone
ln -sf /usr/share/zoneinfo/Europe/Istanbul /etc/localtime

# Configure PHP
echo "date.timezone = Europe/Istanbul" >> /usr/local/etc/php/conf.d/timezone.ini

echo "🎉 BiletinOlsun is ready!"
echo "🌐 Application will be available at: http://localhost:8080"
echo "👤 Admin Login: admin@biletapp.com / admin123"

# Start supervisor
exec "$@"
