CREATE DATABASE IF NOT EXISTS order_design CHARACTER SET utf8mb4;
USE order_design;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  no_hp VARCHAR(20) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- password semua akun di bawah: admin123
SET @h = '$6$u1xZzAMFsDrL62ja$xkBUHltCC4iPFrxCpDQzOimYt.iodQwz6Duia2zzHV1Im5H/kXRlHWLrFwCEVUbM9cq./3gsBk/oDkWjyCGwf/';

INSERT INTO users (nama, email, password, role)
VALUES ('Admin', 'admin@mail.com', @h, 'admin');

INSERT INTO users (nama, email, password, no_hp, alamat, role) VALUES
('Budi Santoso', 'budi@mail.com', @h, '081234567890', 'Jakarta', 'customer'),
('Siti Aminah', 'siti@mail.com', @h, '085678901234', 'Bandung', 'customer');