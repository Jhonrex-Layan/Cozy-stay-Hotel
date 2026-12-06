-- Cozy Stay Hotel schema (also created automatically by setup.php)
CREATE DATABASE IF NOT EXISTS cozystay_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cozystay_db;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin','front_desk','housekeeping') NOT NULL DEFAULT 'front_desk',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS settings (k VARCHAR(50) PRIMARY KEY, v VARCHAR(255) NOT NULL);
CREATE TABLE IF NOT EXISTS room_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  base_rate DECIMAL(10,2) NOT NULL,
  capacity TINYINT NOT NULL DEFAULT 2,
  description VARCHAR(255) DEFAULT ''
);
CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) NOT NULL UNIQUE,
  floor TINYINT NOT NULL DEFAULT 1,
  type_id INT NOT NULL,
  status ENUM('available','occupied','cleaning','maintenance','reserved') NOT NULL DEFAULT 'available',
  notes VARCHAR(255) DEFAULT '',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (type_id) REFERENCES room_types(id)
);
CREATE TABLE IF NOT EXISTS guests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) DEFAULT '',
  email VARCHAR(120) DEFAULT '',
  id_type VARCHAR(40) DEFAULT '',
  id_number VARCHAR(60) DEFAULT '',
  address VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (full_name)
);
CREATE TABLE IF NOT EXISTS stays (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guest_id INT NOT NULL,
  room_id INT NOT NULL,
  check_in DATETIME NOT NULL,
  expected_checkout DATETIME NOT NULL,
  actual_checkout DATETIME NULL,
  adults TINYINT NOT NULL DEFAULT 1,
  children TINYINT NOT NULL DEFAULT 0,
  rate DECIMAL(10,2) NOT NULL,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  nights_billed INT NULL,
  status ENUM('active','checked_out') NOT NULL DEFAULT 'active',
  notes VARCHAR(255) DEFAULT '',
  created_by INT NULL,
  checkout_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (guest_id) REFERENCES guests(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  INDEX (status)
);
CREATE TABLE IF NOT EXISTS charges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  stay_id INT NOT NULL,
  category VARCHAR(20) NOT NULL DEFAULT 'other',
  description VARCHAR(150) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  voided TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (stay_id) REFERENCES stays(id)
);
CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  stay_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method VARCHAR(20) NOT NULL DEFAULT 'cash',
  reference VARCHAR(80) DEFAULT '',
  note VARCHAR(100) DEFAULT '',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (stay_id) REFERENCES stays(id)
);
CREATE TABLE IF NOT EXISTS activity_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(40) NOT NULL,
  details VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
