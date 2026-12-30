CREATE TABLE IF NOT EXISTS catalogue_categories (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL UNIQUE,
  active BOOLEAN NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS catalogue_items (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  unique_code VARCHAR(40) NOT NULL UNIQUE,
  category_id INT NOT NULL,
  name VARCHAR(160) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  short_description VARCHAR(255) NOT NULL,
  detailed_description TEXT NOT NULL,
  included_services TEXT NOT NULL,
  excluded_services TEXT NOT NULL DEFAULT '',
  starting_price DECIMAL(12,2) NOT NULL CHECK (starting_price >= 0),
  pricing_unit VARCHAR(40) NOT NULL,
  suitable_event VARCHAR(160) NOT NULL,
  guest_capacity INT NULL,
  availability_status ENUM('Available','Limited','Unavailable') NOT NULL DEFAULT 'Available',
  image VARCHAR(255) NOT NULL DEFAULT 'light.jpg',
  image_alt VARCHAR(255) NOT NULL,
  featured BOOLEAN NOT NULL DEFAULT 0,
  active BOOLEAN NOT NULL DEFAULT 1,
  demo_catalogue BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY category_name(category_id,name),
  INDEX catalogue_search(active,category_id,starting_price,featured),
  FOREIGN KEY (category_id) REFERENCES catalogue_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS catalogue_packages (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  tier ENUM('BASIC','STANDARD','PREMIUM','LUXURY') NOT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  inclusions TEXT NOT NULL,
  decoration_options TEXT NOT NULL,
  price DECIMAL(12,2) NOT NULL CHECK (price >= 0),
  active BOOLEAN NOT NULL DEFAULT 1,
  UNIQUE KEY item_tier(item_id,tier),
  INDEX item_price(item_id,active,price),
  FOREIGN KEY (item_id) REFERENCES catalogue_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS catalogue_favourites (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  item_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY customer_favourite(customer_id,item_id),
  INDEX favourite_items(item_id),
  FOREIGN KEY (item_id) REFERENCES catalogue_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_catalogue_addons (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  item_id INT NULL,
  item_code VARCHAR(40) NOT NULL,
  item_name VARCHAR(160) NOT NULL,
  quantity INT NOT NULL DEFAULT 1 CHECK(quantity >= 1),
  unit_price_snapshot DECIMAL(12,2) NOT NULL CHECK(unit_price_snapshot >= 0),
  line_total DECIMAL(14,2) NOT NULL CHECK(line_total >= 0),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX booking_addon(booking_id),
  FOREIGN KEY (item_id) REFERENCES catalogue_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO catalogue_categories(code,name) VALUES
 ('WEDDING','Wedding'),
 ('BIRTHDAY','Birthday'),
 ('ANNIVERSARY','Anniversary'),
 ('OTHER','Other Events'),
 ('CATERING','Catering'),
 ('PHOTOGRAPHY','Photography'),
 ('ADDITIONAL','Additional Services');
