# 🐳 BiletinOlsun - Docker Deployment

Modern otobüs bilet sistemi Docker container'ı ile kolayca çalıştırın.

## 🚀 Hızlı Başlangıç

### 1. Gereksinimler
- Docker
- Docker Compose

### 2. Çalıştırma
```bash
# Geliştirme ortamı
docker-compose up -d

# Production ortamı
docker-compose -f docker-compose.prod.yml up -d
```

### 3. Erişim
- **URL**: http://localhost:8080
- **Admin**: admin@biletapp.com / admin123

## 📦 Container Özellikleri

### 🏗️ Teknoloji Stack
- **PHP**: 8.1-FPM
- **Web Server**: Nginx
- **Database**: SQLite
- **Process Manager**: Supervisor

### 🔧 Konfigürasyon
- **Port**: 8080 (dev) / 80 (prod)
- **Memory**: 256MB PHP limit
- **Upload**: 50MB max
- **Session**: 30 dakika timeout

### 🛡️ Güvenlik
- Security headers
- PHP disable functions
- File upload restrictions
- CSRF protection
- Rate limiting

## 📁 Volume Mounts

```
./database    → /var/www/html/database
./logs        → /var/log
./uploads     → /var/www/html/uploads
```

## 🔧 Komutlar

### Container Yönetimi
```bash
# Başlat
docker-compose up -d

# Durdur
docker-compose down

# Logları görüntüle
docker-compose logs -f

# Container'a bağlan
docker-compose exec biletinolsun-app bash
```

### Database Yönetimi
```bash
# Database backup
docker-compose exec biletinolsun-app sqlite3 /var/www/html/database/bilet_sistemi.db ".backup /var/www/html/database/backup.db"

# Database restore
docker-compose exec biletinolsun-app sqlite3 /var/www/html/database/bilet_sistemi.db < backup.sql
```

### Log Yönetimi
```bash
# Nginx logs
docker-compose exec biletinolsun-app tail -f /var/log/nginx/access.log

# PHP-FPM logs
docker-compose exec biletinolsun-app tail -f /var/log/php-fpm/error.log

# Application logs
docker-compose exec biletinolsun-app tail -f /var/log/app.log
```

## 🌐 Production Deployment

### 1. Domain Ayarları
```bash
# docker-compose.prod.yml düzenle
APP_URL=https://yourdomain.com
```

### 2. SSL Sertifikası
```bash
# SSL sertifikalarını ssl/ klasörüne koy
mkdir ssl
# yourdomain.com.crt
# yourdomain.com.key
```

### 3. Production Başlatma
```bash
docker-compose -f docker-compose.prod.yml up -d
```

## 📊 Monitoring

### Health Check
```bash
# Container durumu
docker-compose ps

# Health check
docker-compose exec biletinolsun-app curl -f http://localhost/
```

### Performance
```bash
# Container kaynak kullanımı
docker stats biletinolsun-app

# Disk kullanımı
docker-compose exec biletinolsun-app df -h
```

## 🔄 Backup & Restore

### Backup
```bash
# Database backup
docker-compose exec biletinolsun-app sqlite3 /var/www/html/database/bilet_sistemi.db ".backup backup_$(date +%Y%m%d_%H%M%S).db"

# Full backup
tar -czf biletinolsun_backup_$(date +%Y%m%d_%H%M%S).tar.gz database/ logs/ uploads/
```

### Restore
```bash
# Database restore
docker-compose exec biletinolsun-app sqlite3 /var/www/html/database/bilet_sistemi.db < backup.sql

# Full restore
tar -xzf biletinolsun_backup_20241224_120000.tar.gz
```

## 🐛 Troubleshooting

### Container Başlamıyor
```bash
# Logları kontrol et
docker-compose logs biletinolsun-app

# Container'ı yeniden başlat
docker-compose restart biletinolsun-app
```

### Database Sorunu
```bash
# Database permissions
docker-compose exec biletinolsun-app chown www-data:www-data /var/www/html/database/bilet_sistemi.db

# Database yeniden oluştur
docker-compose exec biletinolsun-app sqlite3 /var/www/html/database/bilet_sistemi.db < /var/www/html/database/schema.sql
```

### Performance Sorunu
```bash
# PHP memory limit artır
# docker/php-fpm.conf dosyasında memory_limit değerini artır

# Nginx worker processes
# docker/nginx.conf dosyasında worker_processes değerini artır
```

## 📞 Destek

Herhangi bir sorun için:
- GitHub Issues
- Email: support@biletapp.com

---

**BiletinOlsun** - Docker ile modern otobüs bilet sistemi 🚌✨
