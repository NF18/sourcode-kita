CREATE DATABASE IF NOT EXISTS gadgetshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gadgetshop;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS activity_logs, returns, reviews, shipments, payments, order_items, orders, cart_items, carts, wishlists, addresses, product_variants, products, brands, categories, vouchers, banners, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(160) NOT NULL UNIQUE,
 phone VARCHAR(30) NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('customer','admin','owner') NOT NULL DEFAULT 'customer',
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE addresses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 recipient VARCHAR(120) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 address TEXT NOT NULL,
 city VARCHAR(100) NOT NULL,
 province VARCHAR(100) NULL,
 postal_code VARCHAR(12) NOT NULL,
 is_default TINYINT(1) DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 parent_id BIGINT UNSIGNED NULL,
 name VARCHAR(100) NOT NULL UNIQUE,
 slug VARCHAR(120) NOT NULL UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE brands (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category_id BIGINT UNSIGNED NOT NULL,
 brand_id BIGINT UNSIGNED NULL,
 name VARCHAR(180) NOT NULL,
 slug VARCHAR(200) NOT NULL UNIQUE,
 description TEXT NULL,
 specifications JSON NULL,
 warranty_type ENUM('resmi','distributor','toko') DEFAULT 'resmi',
 warranty_months SMALLINT UNSIGNED DEFAULT 12,
 weight_gram INT UNSIGNED DEFAULT 500,
 image VARCHAR(255) NULL,
 is_active TINYINT(1) DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (category_id) REFERENCES categories(id),
 FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
 FULLTEXT KEY ft_products (name, description)
) ENGINE=InnoDB;

CREATE TABLE product_variants (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id BIGINT UNSIGNED NOT NULL,
 sku VARCHAR(80) NOT NULL UNIQUE,
 color VARCHAR(60) NULL,
 capacity VARCHAR(60) NULL,
 ram VARCHAR(30) NULL,
 storage VARCHAR(30) NULL,
 screen_size DECIMAL(4,1) NULL,
 price DECIMAL(15,2) NOT NULL,
 stock INT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL UNIQUE,
 session_key VARCHAR(128) NULL UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 cart_id BIGINT UNSIGNED NOT NULL,
 variant_id BIGINT UNSIGNED NOT NULL,
 quantity INT UNSIGNED NOT NULL DEFAULT 1,
 UNIQUE KEY uq_cart_variant (cart_id, variant_id),
 FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
 FOREIGN KEY (variant_id) REFERENCES product_variants(id)
) ENGINE=InnoDB;

CREATE TABLE vouchers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(40) NOT NULL UNIQUE,
 discount_type ENUM('percent','fixed') NOT NULL,
 discount_value DECIMAL(12,2) NOT NULL,
 min_purchase DECIMAL(15,2) DEFAULT 0,
 quota INT UNSIGNED DEFAULT 0,
 used_count INT UNSIGNED DEFAULT 0,
 expires_at DATETIME NULL,
 is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_code VARCHAR(40) NOT NULL UNIQUE,
 user_id BIGINT UNSIGNED NOT NULL,
 address_id BIGINT UNSIGNED NOT NULL,
 voucher_id BIGINT UNSIGNED NULL,
 status ENUM('Menunggu Pembayaran','Diproses','Dikirim','Selesai','Dibatalkan') DEFAULT 'Menunggu Pembayaran',
 subtotal DECIMAL(15,2) NOT NULL,
 shipping_cost DECIMAL(15,2) NOT NULL DEFAULT 0,
 discount DECIMAL(15,2) NOT NULL DEFAULT 0,
 total DECIMAL(15,2) NOT NULL,
 payment_deadline DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (address_id) REFERENCES addresses(id),
 FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 variant_id BIGINT UNSIGNED NOT NULL,
 product_name VARCHAR(180) NOT NULL,
 sku VARCHAR(80) NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 unit_price DECIMAL(15,2) NOT NULL,
 FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
 FOREIGN KEY (variant_id) REFERENCES product_variants(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 method ENUM('virtual_account','ewallet','card','cod') NOT NULL,
 status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
 gateway_reference VARCHAR(150) NULL,
 paid_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shipments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL UNIQUE,
 courier VARCHAR(80) NULL,
 service VARCHAR(80) NULL,
 receipt_number VARCHAR(100) NULL,
 shipping_status VARCHAR(80) NULL,
 shipped_at DATETIME NULL,
 FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlists (
 user_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id, product_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 order_id BIGINT UNSIGNED NOT NULL,
 rating TINYINT UNSIGNED NOT NULL,
 comment TEXT NULL,
 status ENUM('pending','published','hidden') DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (product_id) REFERENCES products(id),
 FOREIGN KEY (order_id) REFERENCES orders(id),
 CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE returns (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 reason TEXT NOT NULL,
 photo VARCHAR(255) NULL,
 status ENUM('Diajukan','Ditinjau','Disetujui','Ditolak','Selesai') DEFAULT 'Diajukan',
 admin_note TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (order_id) REFERENCES orders(id),
 FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE banners (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(150) NOT NULL,
 image VARCHAR(255) NULL,
 target_url VARCHAR(255) NULL,
 is_active TINYINT(1) DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 action VARCHAR(150) NOT NULL,
 description TEXT NULL,
 ip_address VARCHAR(45) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO categories(name,slug) VALUES
('Smartphone','smartphone'),('Laptop','laptop'),('Tablet','tablet'),('Smartwatch','smartwatch'),('Aksesori','aksesori');
INSERT INTO brands(name) VALUES ('Apple'),('Samsung'),('ASUS'),('Xiaomi'),('Logitech');
INSERT INTO products(category_id,brand_id,name,slug,description,specifications,warranty_type,warranty_months,weight_gram,image)
VALUES
(1,1,'iPhone 15 Pro','iphone-15-pro','Smartphone premium untuk kebutuhan sehari-hari.','{"Layar":"6,1 inci Super Retina XDR OLED, ProMotion 120 Hz (2556 x 1179)","Chipset":"Apple A17 Pro (3 nm, CPU 6-core, GPU 6-core)","RAM":"8 GB","Penyimpanan":"128 GB NVMe","Kamera Belakang":"48 MP Utama + 12 MP Ultrawide + 12 MP Telefoto 3x","Kamera Depan":"12 MP TrueDepth (f/1.9, Autofocus)","Baterai":"3.274 mAh, USB-C Fast Charging 20W & MagSafe 15W","Konektivitas":"5G, Wi-Fi 6E, Bluetooth 5.3, NFC, USB-C 3.2 Gen 2","Material & Ketahanan":"Titanium Grade 5, Ceramic Shield, IP68 (6 meter)","Sistem Operasi":"iOS 17 (dapat diperbarui)"}','resmi',12,500,'uploads/iphone-15-pro.jpg'),
(1,2,'Samsung Galaxy S24','samsung-galaxy-s24','Smartphone Android dengan kamera canggih.','{"Layar":"6,2 inci Dynamic LTPO AMOLED 2X, 120 Hz, FHD+ (2340 x 1080)","Chipset":"Exynos 2400 (4 nm, Deca-core)","RAM":"8 GB","Penyimpanan":"256 GB UFS 4.0","Kamera Belakang":"50 MP Utama (OIS) + 12 MP Ultrawide + 10 MP Telefoto 3x","Kamera Depan":"12 MP Dual Pixel PDAF","Baterai":"4.000 mAh, Fast Charging 25W & Wireless 15W","Konektivitas":"5G, Wi-Fi 6E, Bluetooth 5.3, NFC, USB-C 3.2","Material & Ketahanan":"Armor Aluminum 2, Gorilla Glass Victus 2, IP68","Sistem Operasi":"Android 14, One UI 6.1 (Galaxy AI)"}','resmi',12,480,'uploads/samsung-galaxy-s24.jpg'),
(2,3,'ASUS Vivobook 14','asus-vivobook-14','Laptop untuk belajar dan produktivitas.','{"Layar":"14 inci Full HD (1920 x 1080) IPS-level, Anti-glare, 60 Hz","Prosesor":"Intel Core i5 Generasi ke-12 / ke-13 (hingga 4,4 GHz)","Kartu Grafis":"Intel Iris Xe Graphics","RAM":"8 GB DDR4 (dapat ditingkatkan)","Penyimpanan":"512 GB M.2 NVMe PCIe SSD","Port":"1x USB-C 3.2, 2x USB-A 3.2, 1x USB 2.0, HDMI 1.4, Audio Jack 3,5 mm","Konektivitas":"Wi-Fi 6 (802.11ax), Bluetooth 5.2","Baterai":"42 Wh 3-cell Li-ion, Adaptor 45W","Ketahanan & Fitur":"Standar Militer US MIL-STD-810H, Webcam Privacy Shutter","Sistem Operasi":"Windows 11 Home"}','resmi',24,1800,'uploads/asus-vivobook-14.webp'),
(4,1,'Apple Watch Series 9','apple-watch-series-9','Jam pintar dengan fitur kesehatan.','{"Ukuran Casing":"45 mm (Aluminium, 45 x 38 x 10,7 mm)","Layar":"1,9 inci Retina LTPO OLED Always-On, hingga 2.000 nits","Chipset":"Apple S9 SiP Dual-core dengan Neural Engine 4-core","Penyimpanan":"64 GB Internal","Sensor Kesehatan":"Detak Jantung Optik & EKG, SpO2, Suhu Tubuh, Altimeter","Konektivitas":"Bluetooth 5.3, Wi-Fi Dual-Band, GPS, NFC, Ultra Wideband Gen 2","Fitur Unggulan":"Gestur Double Tap, Siri di Perangkat, Deteksi Kecelakaan","Baterai":"Hingga 18 jam (36 jam Mode Daya Rendah), Fast Charge USB-C","Ketahanan Air":"Tahan Air 50 m (WR50) & Tahan Debu IP6X","Sistem Operasi":"watchOS 10"}','resmi',12,300,'uploads/apple-watch-series-9.jpg'),
(5,5,'Logitech MX Master 3S','logitech-mx-master-3s','Mouse wireless produktivitas.','{"Jenis Produk":"Mouse Wireless Produktivitas Ergonomis","Sensor":"Darkfield High-Precision (berfungsi di permukaan kaca)","Resolusi (DPI)":"200 – 8.000 DPI (dapat diatur per 50 DPI)","Tombol & Scroll":"7 tombol, MagSpeed Electromagnetic Wheel & Thumb Wheel","Teknologi Klik":"Quiet Clicks (90% lebih senyap)","Konektivitas":"Bluetooth Low Energy & Logi Bolt USB Receiver (3 perangkat)","Baterai":"Li-Po 500 mAh, bertahan hingga 70 hari, Fast Charge USB-C","Kompatibilitas":"Windows, macOS, Linux, ChromeOS, iPadOS","Dimensi & Berat":"124,9 x 84,3 x 51 mm / 141 gram"}','resmi',12,250,'uploads/logitech-mx-master-3s.webp'),
(3,4,'Xiaomi Pad 6','xiaomi-pad-6','Tablet untuk hiburan, belajar, dan produktivitas.','{"Layar":"11 inci IPS LCD WQHD+ (2880 x 1800), 144 Hz, Dolby Vision","Chipset":"Qualcomm Snapdragon 870 (7 nm, Octa-core hingga 3,2 GHz)","RAM":"8 GB LPDDR5","Penyimpanan":"256 GB UFS 3.1","Kamera":"Belakang 13 MP (4K@30fps) / Depan 8 MP (FocusFrame)","Audio":"4 Speaker Stereo dengan Dolby Atmos & Hi-Res Audio","Baterai":"8.840 mAh, Pengisian Cepat 33W USB-C","Konektivitas":"Wi-Fi 6, Bluetooth 5.2, USB-C 3.2 Gen 1 (Display Out)","Material":"Bodi Unibody Aluminium, Berat 490 gram","Sistem Operasi":"MIUI Pad 14 berbasis Android 13"}','resmi',12,490,'uploads/xiaomi-pad-6.jpg'),
(2,3,'ASUS TUF Gaming F15','asus-tuf-gaming-f15','Laptop gaming dengan performa tinggi untuk bekerja dan bermain.','{"Layar":"15,6 inci Full HD (1920 x 1080) IPS, 144 Hz, Adaptive-Sync","Prosesor":"Intel Core i5-12500H (12-Core, hingga 4,5 GHz)","Kartu Grafis":"NVIDIA GeForce RTX 3050 4 GB GDDR6","RAM":"16 GB DDR4 Dual-Channel","Penyimpanan":"512 GB M.2 NVMe PCIe SSD (2 slot M.2)","Port":"Thunderbolt 4 / USB-C, 3x USB-A 3.2, HDMI 2.1, RJ45 LAN, Audio 3,5 mm","Konektivitas":"Wi-Fi 6 (802.11ax), Bluetooth 5.2","Audio & Keyboard":"DTS:X Ultra, AI Noise Canceling, Keyboard RGB 1-Zone","Ketahanan":"Standar Ketahanan Militer US MIL-STD-810H","Sistem Operasi":"Windows 11 Home"}','resmi',24,2300,'uploads/asus-tuf-gaming-f15.jpg'),
(4,2,'Samsung Galaxy Watch 6','samsung-galaxy-watch-6','Jam pintar untuk pemantauan kesehatan dan aktivitas harian.','{"Ukuran Casing":"44 mm (Armor Aluminum, 42,8 x 44,4 x 9,0 mm)","Layar":"1,5 inci Super AMOLED (480 x 480), Sapphire Crystal, 2.000 nits","Chipset":"Exynos W930 Dual-Core 1,4 GHz","RAM & Penyimpanan":"2 GB RAM / 16 GB Internal","Sensor Kesehatan":"BioActive Sensor (Detak Jantung, EKG, BIA), Suhu Kulit","Konektivitas":"Bluetooth 5.3, Wi-Fi Dual-Band, GPS/GLONASS/Galileo, NFC","Baterai":"425 mAh, Fast Wireless Charging (hingga 40 jam)","Ketahanan":"5 ATM + IP68 + MIL-STD-810H","Sistem Operasi":"Wear OS 4 powered by Samsung (One UI 5 Watch)"}','resmi',12,350,'uploads/samsung-galaxy-watch-6.jpg'),
(3,1,'Apple iPad 10th Gen','apple-ipad-10th-gen','Tablet layar lebar untuk belajar, bekerja, dan menikmati hiburan.','{"Layar":"10,9 inci Liquid Retina IPS (2360 x 1640), True Tone, 500 nits","Chipset":"Apple A14 Bionic (CPU 6-core, GPU 4-core, Neural Engine 16-core)","Penyimpanan":"64 GB Internal","Kamera":"Belakang 12 MP Wide (4K) / Depan 12 MP Ultra Wide Landscape","Audio & Keamanan":"Speaker Stereo Landscape, Touch ID di Tombol Atas","Konektivitas":"Wi-Fi 6, Bluetooth 5.2, Port USB-C","Dukungan Aksesori":"Apple Pencil (USB-C / Gen 1) & Magic Keyboard Folio","Baterai":"28,6 Wh Li-Po (hingga 10 jam pemakaian Wi-Fi)","Sistem Operasi":"iPadOS 17","Berat":"477 gram"}','resmi',12,477,'uploads/apple-ipad-10th-gen.jpg'),
(4,4,'Xiaomi Smart Band 8','xiaomi-smart-band-8','Smart band ringan untuk memantau aktivitas dan kesehatan harian.','{"Layar":"1,62 inci AMOLED (192 x 490 piksel), 60 Hz, 600 nits, Always-On","Sensor":"Akselerometer 6-sumbu, Detak Jantung Optik & SpO2, Cahaya Sekitar","Mode Olahraga":"150+ mode olahraga, Kursus Lari, Pebble Mode","Pemantauan Kesehatan":"Tidur, Stres, VO2 Max, Siklus Menstruasi","Konektivitas":"Bluetooth 5.1 BLE (Android 6.0+ & iOS 12.0+)","Baterai":"190 mAh, bertahan hingga 16 hari (isi daya ~1 jam)","Ketahanan Air":"5 ATM (hingga 50 meter)","Berat":"27 gram (termasuk strap)"}','resmi',12,27,'uploads/xiaomi-smart-band-8.png');
INSERT INTO product_variants(product_id,sku,color,capacity,ram,storage,price,stock) VALUES
(1,'APL15P-BLK-128','Black','128 GB',NULL,'128 GB',18999000,8),
(2,'SAM-S24-GRY-256','Gray','256 GB',NULL,'256 GB',13999000,12),
(3,'ASU-V14-SLV-8-512','Silver',NULL,'8 GB','512 GB SSD',8999000,7),
(4,'APL-W9-MID-45','Midnight','45 mm',NULL,NULL,5999000,4),
(5,'LOG-MX3S-GRY','Graphite',NULL,NULL,NULL,1599000,15),
(6,'XIA-PAD6-GRY-256','Gray','256 GB','8 GB','256 GB',5499000,3),
(7,'ASU-TUF-F15-512','Gray','512 GB','16 GB','512 GB SSD',11999000,3),
(8,'SAM-W6-BLK-44','Black','44 mm',NULL,NULL,3499000,3),
(9,'APL-IPAD10-SLV-64','Silver','64 GB',NULL,'64 GB',5999000,5),
(10,'XIA-SB8-BLK','Black','1.62 inch',NULL,NULL,699000,5);
INSERT INTO vouchers(code,discount_type,discount_value,min_purchase,quota,expires_at) VALUES
('GADGET10','percent',10,500000,100,'2027-12-31 23:59:59');
