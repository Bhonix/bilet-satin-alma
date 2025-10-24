-- Yeni Veritabanı Şeması - Otobüs Bilet Sistemi
-- UUID kullanımı ve gelişmiş ilişkiler

-- Kullanıcılar tablosu
CREATE TABLE IF NOT EXISTS User (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    full_name TEXT,
    email TEXT UNIQUE NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('user', 'company_admin', 'admin')),
    password TEXT NOT NULL,
    company_id TEXT,
    balance INTEGER DEFAULT 1500,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES Bus_Company(id)
);

-- Otobüs şirketleri tablosu
CREATE TABLE IF NOT EXISTS Bus_Company (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    name TEXT UNIQUE NOT NULL,
    logo_path TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seferler tablosu
CREATE TABLE IF NOT EXISTS Trips (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    company_id TEXT NOT NULL,
    destination_city TEXT NOT NULL,
    arrival_time DATETIME NOT NULL,
    departure_time DATETIME NOT NULL,
    departure_city TEXT NOT NULL,
    price INTEGER NOT NULL,
    capacity INTEGER NOT NULL,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES Bus_Company(id)
);

-- Biletler tablosu
CREATE TABLE IF NOT EXISTS Tickets (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    trip_id TEXT NOT NULL,
    user_id TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'canceled', 'expired')),
    total_price INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES Trips(id),
    FOREIGN KEY (user_id) REFERENCES User(id)
);

-- Rezerve edilen koltuklar tablosu
CREATE TABLE IF NOT EXISTS Booked_Seats (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    ticket_id TEXT NOT NULL,
    seat_number INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES Tickets(id)
);

-- Koltuk durumları tablosu (rastgele dolu koltuklar için)
CREATE TABLE IF NOT EXISTS Seat_Status (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    trip_id TEXT NOT NULL,
    seat_number INTEGER NOT NULL,
    status TEXT NOT NULL CHECK (status IN ('available', 'occupied', 'reserved')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES Trips(id),
    UNIQUE(trip_id, seat_number)
);

-- Geçici koltuk rezervasyonları tablosu (gerçek zamanlı rezervasyon için)
CREATE TABLE IF NOT EXISTS Seat_Reservations (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    trip_id TEXT NOT NULL,
    seat_number INTEGER NOT NULL,
    user_id TEXT NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES Trips(id),
    FOREIGN KEY (user_id) REFERENCES User(id),
    UNIQUE(trip_id, seat_number)
);

-- Kuponlar tablosu
CREATE TABLE IF NOT EXISTS Coupons (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    code TEXT NOT NULL,
    discount REAL NOT NULL,
    usage_limit INTEGER NOT NULL,
    expire_date DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Kullanıcı-Kupon ilişki tablosu
CREATE TABLE IF NOT EXISTS User_Coupons (
    id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4))) || '-' || lower(hex(randomblob(2))) || '-4' || substr(lower(hex(randomblob(2))),2) || '-' || substr('89ab',abs(random()) % 4 + 1, 1) || substr(lower(hex(randomblob(2))),2) || '-' || lower(hex(randomblob(6)))),
    coupon_id TEXT NOT NULL,
    user_id TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id) REFERENCES Coupons(id),
    FOREIGN KEY (user_id) REFERENCES User(id)
);

-- Örnek veriler ekleme
-- Admin kullanıcısı (şifre: admin123)
INSERT INTO User (id, full_name, email, role, password, balance) VALUES 
('admin-uuid-001', 'Sistem Admin', 'admin@biletapp.com', 'admin', '$2y$10$Eiz0c..y92rhEBPq1V3jL.ZoL0s0Z4F8j/i82y.H.W5.E0.gE8.5y', 1000);

-- Örnek otobüs şirketleri
INSERT INTO Bus_Company (id, name, logo_path) VALUES 
('company-uuid-001', 'Metro Turizm', '/images/metro-logo.png'),
('company-uuid-002', 'Ulusoy', '/images/ulusoy-logo.png'),
('company-uuid-003', 'Kamil Koç', '/images/kamilkoc-logo.png'),
('company-uuid-004', 'Pamukkale Turizm', '/images/pamukkale-logo.png'),
('company-uuid-005', 'Varan Turizm', '/images/varan-logo.png'),
('company-uuid-006', 'Efe Tur', '/images/efe-logo.png'),
('company-uuid-007', 'Özlem Turizm', '/images/ozlem-logo.png'),
('company-uuid-008', 'Lüks Artvin', '/images/luks-artvin-logo.png'),
('company-uuid-009', 'Çağrı Turizm', '/images/cagri-logo.png'),
('company-uuid-010', 'Güney Akdeniz', '/images/guney-akdeniz-logo.png');

-- Örnek kuponlar - Daha fazla seçenek
INSERT INTO Coupons (id, code, discount, usage_limit, expire_date) VALUES 
('coupon-uuid-001', 'WELCOME10', 10.0, 100, '2024-12-31 23:59:59'),
('coupon-uuid-002', 'SUMMER20', 20.0, 50, '2024-08-31 23:59:59'),
('coupon-uuid-003', 'STUDENT15', 15.0, 200, '2024-12-31 23:59:59'),
('coupon-uuid-004', 'FIRST25', 25.0, 30, '2024-06-30 23:59:59'),
('coupon-uuid-005', 'WEEKEND30', 30.0, 25, '2024-12-31 23:59:59'),
('coupon-uuid-006', 'FAMILY20', 20.0, 40, '2024-12-31 23:59:59'),
('coupon-uuid-007', 'EARLY15', 15.0, 60, '2024-12-31 23:59:59'),
('coupon-uuid-008', 'LOYALTY10', 10.0, 100, '2024-12-31 23:59:59'),
('coupon-uuid-009', 'VIP35', 35.0, 15, '2024-12-31 23:59:59'),
('coupon-uuid-010', 'NEWUSER20', 20.0, 50, '2024-12-31 23:59:59');

-- Örnek seferler - Çok daha fazla seçenek
INSERT INTO Trips (id, company_id, destination_city, arrival_time, departure_time, departure_city, price, capacity) VALUES 
-- İstanbul - Ankara güzergahı (Metro Turizm)
('trip-uuid-001', 'company-uuid-001', 'Ankara', '2024-02-15 14:30:00', '2024-02-15 08:00:00', 'İstanbul', 150, 50),
('trip-uuid-002', 'company-uuid-001', 'Ankara', '2024-02-15 18:00:00', '2024-02-15 12:00:00', 'İstanbul', 150, 50),
('trip-uuid-003', 'company-uuid-001', 'Ankara', '2024-02-15 22:00:00', '2024-02-15 16:00:00', 'İstanbul', 150, 50),

-- İstanbul - İzmir güzergahı (Ulusoy)
('trip-uuid-004', 'company-uuid-002', 'İzmir', '2024-02-15 15:30:00', '2024-02-15 09:00:00', 'İstanbul', 180, 45),
('trip-uuid-005', 'company-uuid-002', 'İzmir', '2024-02-15 19:30:00', '2024-02-15 13:00:00', 'İstanbul', 180, 45),
('trip-uuid-006', 'company-uuid-002', 'İzmir', '2024-02-15 23:30:00', '2024-02-15 17:00:00', 'İstanbul', 180, 45),

-- İstanbul - Antalya güzergahı (Kamil Koç)
('trip-uuid-007', 'company-uuid-003', 'Antalya', '2024-02-15 16:00:00', '2024-02-15 10:00:00', 'İstanbul', 220, 40),
('trip-uuid-008', 'company-uuid-003', 'Antalya', '2024-02-15 20:00:00', '2024-02-15 14:00:00', 'İstanbul', 220, 40),
('trip-uuid-009', 'company-uuid-003', 'Antalya', '2024-02-16 00:00:00', '2024-02-15 18:00:00', 'İstanbul', 220, 40),

-- İstanbul - Bursa güzergahı (Pamukkale)
('trip-uuid-010', 'company-uuid-004', 'Bursa', '2024-02-15 12:30:00', '2024-02-15 10:00:00', 'İstanbul', 80, 35),
('trip-uuid-011', 'company-uuid-004', 'Bursa', '2024-02-15 16:30:00', '2024-02-15 14:00:00', 'İstanbul', 80, 35),
('trip-uuid-012', 'company-uuid-004', 'Bursa', '2024-02-15 20:30:00', '2024-02-15 18:00:00', 'İstanbul', 80, 35),

-- Ankara - İzmir güzergahı (Varan)
('trip-uuid-013', 'company-uuid-005', 'İzmir', '2024-02-15 17:00:00', '2024-02-15 11:00:00', 'Ankara', 200, 50),
('trip-uuid-014', 'company-uuid-005', 'İzmir', '2024-02-15 21:00:00', '2024-02-15 15:00:00', 'Ankara', 200, 50),

-- Ankara - Antalya güzergahı (Efe Tur)
('trip-uuid-015', 'company-uuid-006', 'Antalya', '2024-02-15 18:30:00', '2024-02-15 12:00:00', 'Ankara', 180, 45),
('trip-uuid-016', 'company-uuid-006', 'Antalya', '2024-02-15 22:30:00', '2024-02-15 16:00:00', 'Ankara', 180, 45),

-- İzmir - Antalya güzergahı (Özlem Turizm)
('trip-uuid-017', 'company-uuid-007', 'Antalya', '2024-02-15 19:00:00', '2024-02-15 13:00:00', 'İzmir', 160, 40),
('trip-uuid-018', 'company-uuid-007', 'Antalya', '2024-02-15 23:00:00', '2024-02-15 17:00:00', 'İzmir', 160, 40),

-- İstanbul - Trabzon güzergahı (Lüks Artvin)
('trip-uuid-019', 'company-uuid-008', 'Trabzon', '2024-02-15 20:00:00', '2024-02-15 12:00:00', 'İstanbul', 250, 35),
('trip-uuid-020', 'company-uuid-008', 'Trabzon', '2024-02-16 04:00:00', '2024-02-15 20:00:00', 'İstanbul', 250, 35),

-- Ankara - Trabzon güzergahı (Çağrı Turizm)
('trip-uuid-021', 'company-uuid-009', 'Trabzon', '2024-02-15 21:00:00', '2024-02-15 13:00:00', 'Ankara', 220, 40),
('trip-uuid-022', 'company-uuid-009', 'Trabzon', '2024-02-16 05:00:00', '2024-02-15 21:00:00', 'Ankara', 220, 40),

-- İstanbul - Adana güzergahı (Güney Akdeniz)
('trip-uuid-023', 'company-uuid-010', 'Adana', '2024-02-15 22:00:00', '2024-02-15 14:00:00', 'İstanbul', 200, 45),
('trip-uuid-024', 'company-uuid-010', 'Adana', '2024-02-16 06:00:00', '2024-02-15 22:00:00', 'İstanbul', 200, 45),

-- Ankara - Adana güzergahı (Metro Turizm)
('trip-uuid-025', 'company-uuid-001', 'Adana', '2024-02-15 23:00:00', '2024-02-15 15:00:00', 'Ankara', 180, 50),
('trip-uuid-026', 'company-uuid-001', 'Adana', '2024-02-16 07:00:00', '2024-02-15 23:00:00', 'Ankara', 180, 50),

-- İzmir - Ankara güzergahı (Ulusoy)
('trip-uuid-027', 'company-uuid-002', 'Ankara', '2024-02-15 16:00:00', '2024-02-15 10:00:00', 'İzmir', 180, 45),
('trip-uuid-028', 'company-uuid-002', 'Ankara', '2024-02-15 20:00:00', '2024-02-15 14:00:00', 'İzmir', 180, 45),

-- Antalya - İstanbul güzergahı (Kamil Koç)
('trip-uuid-029', 'company-uuid-003', 'İstanbul', '2024-02-15 18:00:00', '2024-02-15 12:00:00', 'Antalya', 220, 40),
('trip-uuid-030', 'company-uuid-003', 'İstanbul', '2024-02-15 22:00:00', '2024-02-15 16:00:00', 'Antalya', 220, 40),

-- Bursa - İstanbul güzergahı (Pamukkale)
('trip-uuid-031', 'company-uuid-004', 'İstanbul', '2024-02-15 14:30:00', '2024-02-15 12:00:00', 'Bursa', 80, 35),
('trip-uuid-032', 'company-uuid-004', 'İstanbul', '2024-02-15 18:30:00', '2024-02-15 16:00:00', 'Bursa', 80, 35),

-- Trabzon - İstanbul güzergahı (Lüks Artvin)
('trip-uuid-033', 'company-uuid-008', 'İstanbul', '2024-02-16 08:00:00', '2024-02-15 20:00:00', 'Trabzon', 250, 35),
('trip-uuid-034', 'company-uuid-008', 'İstanbul', '2024-02-16 16:00:00', '2024-02-16 04:00:00', 'Trabzon', 250, 35),

-- Adana - İstanbul güzergahı (Güney Akdeniz)
('trip-uuid-035', 'company-uuid-010', 'İstanbul', '2024-02-16 10:00:00', '2024-02-15 22:00:00', 'Adana', 200, 45),
('trip-uuid-036', 'company-uuid-010', 'İstanbul', '2024-02-16 18:00:00', '2024-02-16 06:00:00', 'Adana', 200, 45),

-- İstanbul - Gaziantep güzergahı (Varan)
('trip-uuid-037', 'company-uuid-005', 'Gaziantep', '2024-02-16 12:00:00', '2024-02-15 20:00:00', 'İstanbul', 240, 40),
('trip-uuid-038', 'company-uuid-005', 'Gaziantep', '2024-02-16 20:00:00', '2024-02-16 04:00:00', 'İstanbul', 240, 40),

-- Ankara - Gaziantep güzergahı (Efe Tur)
('trip-uuid-039', 'company-uuid-006', 'Gaziantep', '2024-02-16 13:00:00', '2024-02-15 21:00:00', 'Ankara', 220, 45),
('trip-uuid-040', 'company-uuid-006', 'Gaziantep', '2024-02-16 21:00:00', '2024-02-16 05:00:00', 'Ankara', 220, 45),

-- İstanbul - Samsun güzergahı (Çağrı Turizm)
('trip-uuid-041', 'company-uuid-009', 'Samsun', '2024-02-16 14:00:00', '2024-02-15 22:00:00', 'İstanbul', 200, 40),
('trip-uuid-042', 'company-uuid-009', 'Samsun', '2024-02-16 22:00:00', '2024-02-16 06:00:00', 'İstanbul', 200, 40),

-- Ankara - Samsun güzergahı (Özlem Turizm)
('trip-uuid-043', 'company-uuid-007', 'Samsun', '2024-02-16 15:00:00', '2024-02-15 23:00:00', 'Ankara', 180, 40),
('trip-uuid-044', 'company-uuid-007', 'Samsun', '2024-02-16 23:00:00', '2024-02-16 07:00:00', 'Ankara', 180, 40),

-- İstanbul - Konya güzergahı (Metro Turizm)
('trip-uuid-045', 'company-uuid-001', 'Konya', '2024-02-16 16:00:00', '2024-02-16 00:00:00', 'İstanbul', 160, 50),
('trip-uuid-046', 'company-uuid-001', 'Konya', '2024-02-16 20:00:00', '2024-02-16 08:00:00', 'İstanbul', 160, 50),

-- Ankara - Konya güzergahı (Ulusoy)
('trip-uuid-047', 'company-uuid-002', 'Konya', '2024-02-16 17:00:00', '2024-02-16 01:00:00', 'Ankara', 140, 45),
('trip-uuid-048', 'company-uuid-002', 'Konya', '2024-02-16 21:00:00', '2024-02-16 09:00:00', 'Ankara', 140, 45),

-- İzmir - Konya güzergahı (Kamil Koç)
('trip-uuid-049', 'company-uuid-003', 'Konya', '2024-02-16 18:00:00', '2024-02-16 02:00:00', 'İzmir', 150, 40),
('trip-uuid-050', 'company-uuid-003', 'Konya', '2024-02-16 22:00:00', '2024-02-16 10:00:00', 'İzmir', 150, 40);