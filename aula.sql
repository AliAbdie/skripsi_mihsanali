CREATE DATABASE user_system;

USE user_system;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE users ADD COLUMN phone_number VARCHAR(20) NOT NULL;

ALTER TABLE users ADD COLUMN address TEXT;

CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO rooms (name, price, description) 
VALUES 
('Ruang Rapat', 500000, 'Ruangan yang lebih kecil dengan fasilitas lengkap untuk rapat atau acara kecil.');


INSERT INTO rooms (name, price, description) 
VALUES ('Aula Utama', 1000000, 'Aula besar untuk acara seminar dan pertemuan.');

INSERT INTO rooms (name, price, description) 
VALUES ('Aula Resepsi Pernikahan', 11100000, 'Aula besar untuk acara pernikahan.');

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    order_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (room_id) REFERENCES rooms(id)
);

ALTER TABLE orders ADD COLUMN status VARCHAR(20) DEFAULT 'pending';

ALTER TABLE orders ADD COLUMN rating ENUM('puas', 'tidak puas') DEFAULT NULL;

ALTER TABLE orders ADD COLUMN payment_method VARCHAR(20) DEFAULT 'pending';

ALTER TABLE orders ADD COLUMN transfer_date DATETIME DEFAULT NULL;

ALTER TABLE orders ADD COLUMN event_type VARCHAR(100) DEFAULT NULL;
ALTER TABLE orders ADD COLUMN total_price DECIMAL(10,2) DEFAULT 0;

CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    suggestion TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

ALTER TABLE feedback
ADD COLUMN image_path VARCHAR(255) DEFAULT NULL;

ALTER TABLE orders ADD COLUMN work_letter VARCHAR(255) NULL;

CREATE TABLE assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_aset VARCHAR(50) NOT NULL UNIQUE,
    nama_aset VARCHAR(100) NOT NULL,
    spesifikasi TEXT,
    lokasi VARCHAR(100),
    kondisi VARCHAR(50),
    tanggal_perolehan DATE,
    harga_aset DECIMAL(15,2),
    nota_photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE maintenance_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    jadwal DATE NOT NULL,
    kegiatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE
);

CREATE TABLE repair_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    tanggal_perbaikan DATE NOT NULL,
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE
);

ALTER TABLE repair_history ADD COLUMN biaya_perbaikan DECIMAL(15,2) DEFAULT 0;

CREATE TABLE assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_aset VARCHAR(50) NOT NULL UNIQUE,
    nama_aset VARCHAR(100) NOT NULL,
    spesifikasi TEXT,
    lokasi VARCHAR(100),
    kondisi VARCHAR(50),
    tanggal_perolehan DATE,
    harga_aset DECIMAL(15,2),
    nota_photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE assets ADD COLUMN masa_manfaat_tahun INT DEFAULT 5;

ALTER TABLE assets ADD COLUMN jenis_aset VARCHAR(100) AFTER nama_aset;


CREATE TABLE maintenance_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    jadwal DATE NOT NULL,
    kegiatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE
);

CREATE TABLE repair_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    tanggal_perbaikan DATE NOT NULL,
    catatan TEXT,
    biaya_perbaikan DECIMAL(15,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE
);



ALTER TABLE expenses ADD COLUMN bukti_bayar VARCHAR(255) DEFAULT NULL;

CREATE TABLE vendors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    vendor_name VARCHAR(100) NOT NULL,
    category ENUM('Dekorasi', 'Wedding Organizer', 'Make Up', 'Catering') NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    commission DECIMAL(12,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

ALTER TABLE vendors 
MODIFY category ENUM('Dekorasi', 'Wedding Organizer', 'Make Up', 'Catering', 'Fotografer') NOT NULL;

CREATE TABLE biaya_tambahan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(12,2) NOT NULL,
    nota VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE vendors ADD COLUMN nota VARCHAR(255) AFTER commission;

ALTER TABLE vendors ADD COLUMN phone_number VARCHAR(20) AFTER commission;
ALTER TABLE vendors ADD COLUMN address TEXT AFTER phone_number;

CREATE TABLE chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL, -- ID user yang terlibat dalam chat
    sender_id INT NOT NULL,
    sender_role ENUM('user', 'admin') NOT NULL,
    message TEXT NOT NULL,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

ALTER TABLE maintenance_schedule ADD COLUMN status ENUM('Belum Dilakukan', 'Sudah Dilakukan') DEFAULT 'Belum Dilakukan';

ALTER TABLE chat_messages ADD COLUMN is_read TINYINT(1) DEFAULT 0;




CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_event VARCHAR(100) NOT NULL,
    tanggal DATE NOT NULL,
    penyelenggara VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
