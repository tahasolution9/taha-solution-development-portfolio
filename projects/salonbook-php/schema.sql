-- SalonBook — salon/spa booking schema (MySQL 8 / MariaDB)
CREATE DATABASE IF NOT EXISTS salonbook CHARACTER SET utf8mb4;
USE salonbook;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL, category ENUM('Hair','Skin','Nails','Spa') NOT NULL,
  price DECIMAL(10,2) NOT NULL, duration_min SMALLINT NOT NULL DEFAULT 60,
  description TEXT, is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE stylists (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL, role VARCHAR(100), speciality VARCHAR(160),
  rating DECIMAL(2,1) DEFAULT 5.0, is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE clients (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL, phone VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(160), loyalty_points INT NOT NULL DEFAULT 0,
  reminder_whatsapp TINYINT(1) DEFAULT 1, reminder_sms TINYINT(1) DEFAULT 1,
  reminder_email TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE appointments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id INT UNSIGNED NOT NULL, service_id INT UNSIGNED NOT NULL,
  stylist_id INT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL,
  price DECIMAL(10,2) NOT NULL, discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  payment_status ENUM('paid','pay_at_salon','refunded') NOT NULL DEFAULT 'pay_at_salon',
  status ENUM('confirmed','completed','cancelled','no_show') NOT NULL DEFAULT 'confirmed',
  notes TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_stylist_time (stylist_id, starts_at, ends_at),
  FOREIGN KEY (client_id) REFERENCES clients(id),
  FOREIGN KEY (service_id) REFERENCES services(id),
  FOREIGN KEY (stylist_id) REFERENCES stylists(id)
) ENGINE=InnoDB;

CREATE TABLE packages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL, items VARCHAR(255), price DECIMAL(10,2) NOT NULL,
  compare_price DECIMAL(10,2), is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE memberships (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id INT UNSIGNED NOT NULL, plan VARCHAR(80) NOT NULL,
  monthly_price DECIMAL(10,2) NOT NULL, status ENUM('active','cancelled') DEFAULT 'active',
  started_at DATE NOT NULL, FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB;

CREATE TABLE gift_cards (
  code VARCHAR(24) PRIMARY KEY, balance DECIMAL(10,2) NOT NULL,
  recipient VARCHAR(100), issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE coupons (
  code VARCHAR(24) PRIMARY KEY, percent_off TINYINT NOT NULL,
  is_active TINYINT(1) DEFAULT 1, expires_at DATE
) ENGINE=InnoDB;

CREATE TABLE loyalty_ledger (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id INT UNSIGNED NOT NULL, points INT NOT NULL, reason VARCHAR(160),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_name VARCHAR(100) NOT NULL, stars TINYINT NOT NULL CHECK (stars BETWEEN 1 AND 5),
  body TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO services (name,category,price,duration_min,description) VALUES
('Signature Haircut & Blowout','Hair',2500,60,'Consultation, precision cut, wash, blowout'),
('Balayage Colour','Hair',12000,150,'Hand-painted colour with toner and gloss'),
('HydraGlow Facial','Skin',6000,75,'Deep cleanse, hydration infusion, LED finish'),
('Gel Manicure','Nails',3000,60,'Shape, cuticle care, gel polish'),
('Swedish Massage','Spa',7000,90,'Full-body relaxation massage');
INSERT INTO stylists (name,role,speciality,rating) VALUES
('Mahnoor Aslam','Senior Hair Stylist','Balayage, precision cuts',4.9),
('Zainab Tariq','Skin & Makeup Artist','Bridal, facials',4.8),
('Hira Shahid','Nails & Spa Therapist','Gel nails, massage',5.0);
INSERT INTO coupons (code,percent_off) VALUES ('GLOW20',20),('FIRST10',10),('SPA15',15);
INSERT INTO gift_cards (code,balance,recipient) VALUES ('GIFT-1000',1000,'Demo wallet');
