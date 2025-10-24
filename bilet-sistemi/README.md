# 🚌 BiletinOlsun - Modern Bus Ticket System

[![Docker](https://img.shields.io/badge/Docker-Ready-blue?style=for-the-badge&logo=docker)](https://github.com/yourusername/biletinolsun)
[![PHP](https://img.shields.io/badge/PHP-8.1-green?style=for-the-badge&logo=php)](https://php.net)
[![SQLite](https://img.shields.io/badge/SQLite-Database-lightblue?style=for-the-badge&logo=sqlite)](https://sqlite.org)
[![License](https://img.shields.io/badge/License-MIT-yellow?style=for-the-badge)](LICENSE)

Modern, güvenli ve kullanıcı dostu otobüs bilet rezervasyon sistemi. Docker ile kolayca çalıştırın!

## ✨ Özellikler

### 🎯 Ana Özellikler
- **Gerçek Zamanlı Koltuk Seçimi**: Canlı koltuk durumu güncellemeleri
- **3 Rol Sistemi**: Admin, Firma Admin, Kullanıcı
- **Güvenli Ödeme**: Sanal bakiye sistemi
- **Kupon Sistemi**: İndirim kuponları
- **PDF Bilet**: Yazdırılabilir bilet çıktısı
- **Responsive Tasarım**: Mobil uyumlu Apple tarzı arayüz

### 🔐 Güvenlik Özellikleri
- **CSRF Koruması**: Tüm formlarda token kontrolü
- **XSS Koruması**: HTML encoding
- **SQL Injection Koruması**: Prepared statements
- **Session Güvenliği**: Secure session management
- **Rate Limiting**: Brute force koruması
- **Security Headers**: Comprehensive header protection

## 🚀 Hızlı Başlangıç

### Docker ile Çalıştırma
```bash
# Repository'yi klonlayın
git clone https://github.com/yourusername/biletinolsun.git
cd biletinolsun

# Docker ile çalıştırın
docker-compose up -d

# Uygulamaya erişin
# http://localhost:8080
```

### Admin Giriş
- **Email**: admin@biletapp.com
- **Şifre**: admin123

## 🐳 Docker Özellikleri

- **PHP 8.1-FPM**: Modern PHP desteği
- **Nginx**: Yüksek performanslı web sunucu
- **SQLite**: Hafif veritabanı
- **Supervisor**: Process management
- **Health Checks**: Otomatik sağlık kontrolü

## 📱 Ekran Görüntüleri

### Ana Sayfa
![Ana Sayfa](screenshots/homepage.png)

### Bilet Satın Alma
![Bilet Satın Alma](screenshots/buy-ticket.png)

### Admin Paneli
![Admin Paneli](screenshots/admin-panel.png)

## 🛠️ Teknoloji Stack

- **Backend**: PHP 8.1
- **Database**: SQLite 3
- **Frontend**: HTML5, CSS3, JavaScript
- **Web Server**: Nginx
- **Container**: Docker
- **Security**: CSRF, XSS, SQL Injection koruması

## 📊 Kullanıcı Rolleri

| Rol | Açıklama | Yetkiler |
|-----|----------|----------|
| **User** | Normal Kullanıcı | Bilet satın alma, iptal etme, PDF indirme |
| **Company Admin** | Firma Yöneticisi | Sefer yönetimi, kupon oluşturma |
| **Admin** | Sistem Yöneticisi | Firma yönetimi, kullanıcı yönetimi |

## 🔧 Geliştirme

### Gereksinimler
- Docker
- Docker Compose

### Yerel Geliştirme
```bash
# Geliştirme ortamı
docker-compose up -d

# Logları takip et
docker-compose logs -f

# Container'a bağlan
docker-compose exec biletinolsun-app bash
```

### Production Deployment
```bash
# Production ortamı
docker-compose -f docker-compose.prod.yml up -d
```

## 📚 Dokümantasyon

- [Docker Kullanım Kılavuzu](DOCKER_README.md)
- [API Dokümantasyonu](docs/api.md)
- [Güvenlik Rehberi](docs/security.md)
- [Deployment Rehberi](docs/deployment.md)

## 🤝 Katkıda Bulunma

1. Fork yapın
2. Feature branch oluşturun (`git checkout -b feature/amazing-feature`)
3. Değişikliklerinizi commit edin (`git commit -m 'Add amazing feature'`)
4. Branch'inizi push edin (`git push origin feature/amazing-feature`)
5. Pull Request oluşturun

## 📄 Lisans

Bu proje MIT lisansı altında lisanslanmıştır. Detaylar için [LICENSE](LICENSE) dosyasına bakın.

## 📞 İletişim

- **GitHub**: [@yourusername](https://github.com/yourusername)
- **Email**: support@biletapp.com
- **Website**: https://biletinolsun.com

## 🙏 Teşekkürler

- [PHP](https://php.net) - Backend dili
- [SQLite](https://sqlite.org) - Veritabanı
- [Docker](https://docker.com) - Containerization
- [Nginx](https://nginx.org) - Web sunucu

---

**BiletinOlsun** - Modern otobüs bilet sistemi 🚌✨

⭐ Bu projeyi beğendiyseniz yıldız vermeyi unutmayın!
