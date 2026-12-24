-- DinePOS — Restaurant POS & Inventory (concept build, fictional data)
-- MySQL 8 / InnoDB. Money columns are integer minor units (paisa).
CREATE DATABASE IF NOT EXISTS dinepos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dinepos;

CREATE TABLE settings (
  id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  restaurant_name VARCHAR(120) NOT NULL DEFAULT 'Azure Fork',
  currency_label  VARCHAR(10)  NOT NULL DEFAULT 'Rs',
  tax_pct         DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  service_pct     DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  loyalty_per_100 INT UNSIGNED NOT NULL DEFAULT 5,     -- points per Rs 100 spent
  low_stock_pct   TINYINT UNSIGNED NOT NULL DEFAULT 35, -- alert at % of par
  receipt_footer  VARCHAR(200) NOT NULL DEFAULT 'Thank you for dining with us!',
  CONSTRAINT chk_single_row CHECK (id = 1)
) ENGINE=InnoDB;

CREATE TABLE menu_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  price_minor INT UNSIGNED NOT NULL,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_menu_category (category)
) ENGINE=InnoDB;

CREATE TABLE modifiers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  price_minor INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  contact_person VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  supplies VARCHAR(160) NOT NULL DEFAULT '',
  lead_time VARCHAR(60) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE ingredients (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  unit VARCHAR(10) NOT NULL,                       -- kg, L, pc
  qty_on_hand DECIMAL(12,3) NOT NULL DEFAULT 0,
  par_level DECIMAL(12,3) NOT NULL DEFAULT 0,
  unit_cost_minor INT UNSIGNED NOT NULL DEFAULT 0,
  supplier_id INT UNSIGNED NULL,
  CONSTRAINT fk_ing_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Recipe: how much of each ingredient one portion of a dish consumes.
CREATE TABLE recipe_lines (
  menu_item_id INT UNSIGNED NOT NULL,
  ingredient_id INT UNSIGNED NOT NULL,
  qty_per_portion DECIMAL(12,3) NOT NULL,
  PRIMARY KEY (menu_item_id, ingredient_id),
  CONSTRAINT fk_recipe_item FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE,
  CONSTRAINT fk_recipe_ing FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE dining_tables (
  id INT UNSIGNED PRIMARY KEY,
  seats TINYINT UNSIGNED NOT NULL DEFAULT 4,
  status ENUM('Available','Occupied','Reserved','Cleaning') NOT NULL DEFAULT 'Available',
  guests TINYINT UNSIGNED NOT NULL DEFAULT 0,
  seated_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  loyalty_points INT NOT NULL DEFAULT 0,
  visits INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  role ENUM('Manager','Cashier','Chef','Server','Rider') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE shifts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NOT NULL,
  role VARCHAR(40) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  clocked_in_at DATETIME NULL,
  clocked_out_at DATETIME NULL,
  CONSTRAINT fk_shift_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
  INDEX idx_shifts_day (starts_at)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('Dine-in','Takeaway','Delivery') NOT NULL DEFAULT 'Dine-in',
  table_id INT UNSIGNED NULL,
  customer_id INT UNSIGNED NULL,
  customer_label VARCHAR(120) NOT NULL DEFAULT 'Walk-in',
  status ENUM('New','Preparing','Ready','Served','Completed') NOT NULL DEFAULT 'New',
  kitchen_note VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_table FOREIGN KEY (table_id) REFERENCES dining_tables(id) ON DELETE SET NULL,
  CONSTRAINT fk_order_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  INDEX idx_orders_status (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE order_lines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  menu_item_id INT UNSIGNED NULL,
  name_snapshot VARCHAR(120) NOT NULL,       -- menu edits never rewrite old bills
  unit_price_minor INT UNSIGNED NOT NULL,    -- price snapshot at fire time
  qty SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  CONSTRAINT fk_line_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_line_item FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_line_modifiers (
  order_line_id INT UNSIGNED NOT NULL,
  name_snapshot VARCHAR(80) NOT NULL,
  price_minor INT NOT NULL DEFAULT 0,
  PRIMARY KEY (order_line_id, name_snapshot),
  CONSTRAINT fk_olm_line FOREIGN KEY (order_line_id) REFERENCES order_lines(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL UNIQUE,
  method ENUM('Cash','Card','Cash + Card') NOT NULL,
  subtotal_minor INT UNSIGNED NOT NULL,
  discount_minor INT UNSIGNED NOT NULL DEFAULT 0,
  points_redeemed INT UNSIGNED NOT NULL DEFAULT 0,
  tax_minor INT UNSIGNED NOT NULL DEFAULT 0,
  service_minor INT UNSIGNED NOT NULL DEFAULT 0,
  total_minor INT UNSIGNED NOT NULL,
  tendered_minor INT UNSIGNED NOT NULL DEFAULT 0,
  change_minor INT UNSIGNED NOT NULL DEFAULT 0,
  split_between TINYINT UNSIGNED NOT NULL DEFAULT 1,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payment_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
  INDEX idx_payments_day (paid_at)
) ENGINE=InnoDB;

CREATE TABLE purchase_orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT UNSIGNED NOT NULL,
  status ENUM('Draft','Sent','Received') NOT NULL DEFAULT 'Draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  received_at DATETIME NULL,
  CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE purchase_order_lines (
  po_id INT UNSIGNED NOT NULL,
  ingredient_id INT UNSIGNED NOT NULL,
  qty DECIMAL(12,3) NOT NULL,
  unit_cost_minor INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (po_id, ingredient_id),
  CONSTRAINT fk_pol_po FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_pol_ing FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE reservations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  guest_name VARCHAR(120) NOT NULL,
  guests TINYINT UNSIGNED NOT NULL DEFAULT 2,
  table_id INT UNSIGNED NULL,
  reserved_for DATETIME NOT NULL,
  status ENUM('Pending','Confirmed','Seated','Cancelled') NOT NULL DEFAULT 'Confirmed',
  CONSTRAINT fk_res_table FOREIGN KEY (table_id) REFERENCES dining_tables(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE deliveries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NULL,
  customer_name VARCHAR(120) NOT NULL,
  address VARCHAR(255) NOT NULL DEFAULT '',
  items_summary VARCHAR(255) NOT NULL DEFAULT '',
  value_minor INT UNSIGNED NOT NULL DEFAULT 0,
  rider_id INT UNSIGNED NULL,
  status ENUM('Preparing','On the way','Delivered') NOT NULL DEFAULT 'Preparing',
  CONSTRAINT fk_del_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  CONSTRAINT fk_del_rider FOREIGN KEY (rider_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Append-only: written in the same transaction as the action described.
CREATE TABLE audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor VARCHAR(120) NOT NULL DEFAULT 'system',
  action VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_day (created_at)
) ENGINE=InnoDB;

-- ---------- fictional seed data ("Azure Fork") ----------
INSERT INTO settings (id) VALUES (1);
INSERT INTO suppliers (name, contact_person, phone, supplies, lead_time) VALUES
 ('Fresh Farms','Bilal Ahmed','0300-1112233','Vegetables & herbs','Next morning'),
 ('DairyFresh','Sara Iqbal','0321-4445566','Dairy & cheese','Same day'),
 ('Punjab Poultry','Usman Tariq','0333-7778899','Chicken','Daily 7am'),
 ('BakeHouse','Ali Hamza','0322-8889900','Buns & bread','Daily 6am');
INSERT INTO ingredients (name, unit, qty_on_hand, par_level, unit_cost_minor, supplier_id) VALUES
 ('Chicken','kg',18.500,25,62000,3), ('Cheese','kg',3.100,10,180000,2),
 ('Cream','L',2.400,8,65000,2),      ('Potato','kg',26,30,12000,1),
 ('Tomato','kg',7.500,15,22000,1),   ('Bun','pc',48,80,4500,4),
 ('Mint','kg',0.600,2,30000,1),      ('Lemon','pc',65,60,2500,1);
INSERT INTO menu_items (name, category, description, price_minor) VALUES
 ('Smash Burger','Mains','Double smashed patty, cheddar, house sauce',85000),
 ('Alfredo Pasta','Mains','Creamy parmesan, grilled chicken',115000),
 ('Margherita Pizza','Pizza','Tomato, mozzarella, basil',125000),
 ('Loaded Fries','Starters','Cheese sauce, jalapeños, chicken chunks',55000),
 ('Mint Cooler','Drinks','Fresh mint, lemon, soda',35000);
INSERT INTO modifiers (name, price_minor) VALUES
 ('Mild',0),('Spicy',0),('Extra cheese',15000),('Extra sauce',8000),('No onion',0);
INSERT INTO dining_tables (id, seats) VALUES
 (1,2),(2,2),(3,4),(4,4),(5,4),(6,6),(7,2),(8,4),(9,6),(10,8),(11,4),(12,2);
INSERT INTO customers (name, phone, loyalty_points, visits) VALUES
 ('Ayesha Khan','0300-1234567',1240,18), ('Omar Farooq','0321-7654321',640,9);
INSERT INTO staff (name, role) VALUES
 ('Zainab Malik','Manager'),('Ahmed Raza','Cashier'),('Chef Imran','Chef'),
 ('Hira Shah','Server'),('Kamran Iqbal','Rider');
