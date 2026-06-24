SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS admin_actions;
DROP TABLE IF EXISTS contact_requests;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS listing_images;
DROP TABLE IF EXISTS listings;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(30) NOT NULL UNIQUE,
  description VARCHAR(160) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role_id INT NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'seller',
  status ENUM('active', 'suspended', 'deleted') NOT NULL DEFAULT 'active',
  location VARCHAR(80) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role_id
    FOREIGN KEY (role_id) REFERENCES roles(id)
    ON DELETE SET NULL,
  INDEX idx_users_role (role),
  INDEX idx_users_status (status)
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  description VARCHAR(180) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE listings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  category_id INT NULL,
  seed_key VARCHAR(60) NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(60) NOT NULL,
  description TEXT NULL,
  size VARCHAR(30) NOT NULL,
  price DECIMAL(10, 2) NOT NULL,
  item_condition ENUM('New', 'Like new', 'Good', 'Used', 'Needs repair') NOT NULL DEFAULT 'Good',
  location VARCHAR(80) NOT NULL,
  contact VARCHAR(40) NOT NULL,
  collection_method ENUM('Cash on collection', 'Local delivery', 'Meet-up point', 'Discuss with seller') NOT NULL DEFAULT 'Discuss with seller',
  status ENUM('pending', 'approved', 'removed', 'sold', 'expired') NOT NULL DEFAULT 'pending',
  approved_by_user_id INT NULL,
  approved_at TIMESTAMP NULL,
  removed_reason VARCHAR(180) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_listings_user_id
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL,
  CONSTRAINT fk_listings_category_id
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE SET NULL,
  CONSTRAINT fk_listings_approved_by
    FOREIGN KEY (approved_by_user_id) REFERENCES users(id)
    ON DELETE SET NULL,
  INDEX idx_listings_status_created (status, created_at),
  INDEX idx_listings_category (category),
  INDEX idx_listings_category_id (category_id),
  INDEX idx_listings_location (location),
  INDEX idx_listings_price (price),
  INDEX idx_listings_size (size)
) ENGINE=InnoDB;

CREATE TABLE listing_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  listing_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  alt_text VARCHAR(160) NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 1,
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_listing_images_listing_id
    FOREIGN KEY (listing_id) REFERENCES listings(id)
    ON DELETE CASCADE,
  INDEX idx_listing_images_listing (listing_id, sort_order)
) ENGINE=InnoDB;

CREATE TABLE reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  listing_id INT NOT NULL,
  reported_by_user_id INT NULL,
  reason VARCHAR(180) NOT NULL,
  details TEXT NULL,
  status ENUM('open', 'reviewed', 'dismissed', 'action_taken') NOT NULL DEFAULT 'open',
  reviewed_by_user_id INT NULL,
  reviewed_at TIMESTAMP NULL,
  admin_notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reports_listing_id
    FOREIGN KEY (listing_id) REFERENCES listings(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_reports_reported_by
    FOREIGN KEY (reported_by_user_id) REFERENCES users(id)
    ON DELETE SET NULL,
  CONSTRAINT fk_reports_reviewed_by
    FOREIGN KEY (reviewed_by_user_id) REFERENCES users(id)
    ON DELETE SET NULL,
  INDEX idx_reports_status_created (status, created_at),
  INDEX idx_reports_listing (listing_id)
) ENGINE=InnoDB;

CREATE TABLE contact_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  listing_id INT NOT NULL,
  buyer_user_id INT NULL,
  buyer_name VARCHAR(100) NOT NULL,
  buyer_phone VARCHAR(30) NOT NULL,
  buyer_email VARCHAR(120) NULL,
  message VARCHAR(255) NULL,
  status ENUM('new', 'responded', 'closed') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_contact_requests_listing_id
    FOREIGN KEY (listing_id) REFERENCES listings(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_contact_requests_buyer_user_id
    FOREIGN KEY (buyer_user_id) REFERENCES users(id)
    ON DELETE SET NULL,
  INDEX idx_contact_requests_listing (listing_id),
  INDEX idx_contact_requests_status (status)
) ENGINE=InnoDB;

CREATE TABLE admin_actions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_user_id INT NULL,
  listing_id INT NULL,
  target_user_id INT NULL,
  report_id INT NULL,
  action_type ENUM('approve_listing', 'remove_listing', 'review_report', 'suspend_user', 'delete_user', 'restore_user', 'manage_role', 'manage_category') NOT NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_admin_actions_admin_user_id
    FOREIGN KEY (admin_user_id) REFERENCES users(id)
    ON DELETE SET NULL,
  CONSTRAINT fk_admin_actions_listing_id
    FOREIGN KEY (listing_id) REFERENCES listings(id)
    ON DELETE SET NULL,
  CONSTRAINT fk_admin_actions_target_user_id
    FOREIGN KEY (target_user_id) REFERENCES users(id)
    ON DELETE SET NULL,
  CONSTRAINT fk_admin_actions_report_id
    FOREIGN KEY (report_id) REFERENCES reports(id)
    ON DELETE SET NULL,
  INDEX idx_admin_actions_type_created (action_type, created_at)
) ENGINE=InnoDB;

INSERT INTO roles (id, name, description) VALUES
(1, 'buyer', 'Can browse listings, contact sellers, and report suspicious listings.'),
(2, 'seller', 'Can create clothing listings and manage seller details.'),
(3, 'admin', 'Can approve listings, review reports, manage categories, and moderate users.');

INSERT INTO categories (name, description) VALUES
('School uniforms', 'Affordable school shirts, trousers, skirts, jerseys, and shoes.'),
('Shoes', 'Everyday shoes, sneakers, boots, and sandals.'),
('Jackets', 'Warm jackets, coats, and outerwear.'),
('Baby clothes', 'Baby and toddler clothing.'),
('Workwear', 'Durable clothing for work and practical daily use.'),
('Casual wear', 'Everyday t-shirts, jeans, hoodies, dresses, caps, and similar clothing.'),
('T-Shirts', 'Casual shirts and t-shirts.'),
('Jeans', 'Denim jeans and trousers.'),
('Sneakers', 'Casual sneakers and trainers.'),
('Dresses', 'Casual and everyday dresses.'),
('Hoodies', 'Hooded tops and warm casual wear.');

INSERT INTO users (id, role_id, full_name, phone, email, password_hash, role, status, location) VALUES
(1, 3, 'Admin User', '071 000 0000', 'admin@localmarket.test', '$2y$10$g9l29KaU9/HymcwUjdvBGe5NSBsg4FfdF4fL5GI7FFUNvGRSRXUCi', 'admin', 'active', 'Midrand'),
(2, 2, 'Seller Account', '072 000 0000', 'seller@localmarket.test', '$2y$10$g9l29KaU9/HymcwUjdvBGe5NSBsg4FfdF4fL5GI7FFUNvGRSRXUCi', 'seller', 'active', 'Tembisa'),
(3, 1, 'Buyer Account', '073 000 0000', 'buyer@localmarket.test', '$2y$10$g9l29KaU9/HymcwUjdvBGe5NSBsg4FfdF4fL5GI7FFUNvGRSRXUCi', 'buyer', 'active', 'Rabie Ridge');

INSERT INTO listings (
  user_id,
  category_id,
  seed_key,
  name,
  category,
  description,
  size,
  price,
  item_condition,
  location,
  contact,
  collection_method,
  status,
  approved_by_user_id,
  approved_at
) VALUES
(2, (SELECT id FROM categories WHERE name = 'T-Shirts'), 'seed-black-cotton-tshirt', 'Black cotton t-shirt', 'T-Shirts', 'Affordable everyday cotton t-shirt suitable for casual wear.', 'Medium', 65.00, 'Good', 'Tembisa', '071 234 1000', 'Cash on collection', 'approved', 1, CURRENT_TIMESTAMP),
(2, (SELECT id FROM categories WHERE name = 'Jeans'), 'seed-blue-straight-jeans', 'Blue straight jeans', 'Jeans', 'Straight-leg denim jeans in good condition.', '32', 120.00, 'Good', 'Rabie Ridge', '078 415 1111', 'Meet-up point', 'approved', 1, CURRENT_TIMESTAMP),
(2, (SELECT id FROM categories WHERE name = 'Sneakers'), 'seed-white-casual-sneakers', 'White casual sneakers', 'Sneakers', 'Used white sneakers for everyday wear.', 'Size 7', 180.00, 'Used', 'Midrand', '072 444 8181', 'Discuss with seller', 'approved', 1, CURRENT_TIMESTAMP),
(2, (SELECT id FROM categories WHERE name = 'Hoodies'), 'seed-forest-green-hoodie', 'Forest green hoodie', 'Hoodies', 'Warm hoodie for casual wear.', 'Large', 150.00, 'Good', 'Soweto', '063 987 6543', 'Cash on collection', 'approved', 1, CURRENT_TIMESTAMP),
(2, (SELECT id FROM categories WHERE name = 'Dresses'), 'seed-maroon-casual-dress', 'Maroon casual dress', 'Dresses', 'Like-new casual dress suitable for everyday use.', 'Medium', 190.00, 'Like new', 'Randburg', '082 321 4321', 'Local delivery', 'approved', 1, CURRENT_TIMESTAMP),
(2, (SELECT id FROM categories WHERE name = 'Jackets'), 'seed-navy-bomber-jacket', 'Navy bomber jacket', 'Jackets', 'Navy jacket in good condition for cold days.', 'Large', 250.00, 'Good', 'Centurion', '083 654 7890', 'Meet-up point', 'approved', 1, CURRENT_TIMESTAMP),
(2, (SELECT id FROM categories WHERE name = 'Jackets'), 'seed-brown-casual-jacket', 'Brown casual jacket', 'Jackets', 'Seller-submitted jacket waiting for admin approval.', 'Medium', 130.00, 'Good', 'Alexandra', '079 800 1000', 'Discuss with seller', 'pending', NULL, NULL),
(2, (SELECT id FROM categories WHERE name = 'School uniforms'), 'seed-school-shirt', 'White school shirt bundle', 'School uniforms', 'Two white school shirts suitable for primary school learners.', 'Age 10-11', 90.00, 'Good', 'Ivory Park', '076 555 1818', 'Cash on collection', 'approved', 1, CURRENT_TIMESTAMP),
(2, (SELECT id FROM categories WHERE name = 'Workwear'), 'seed-workwear-overalls', 'Blue workwear overalls', 'Workwear', 'Durable blue overalls for work or practical daily use.', 'Large', 160.00, 'Used', 'Diepsloot', '064 300 9000', 'Meet-up point', 'pending', NULL, NULL),
(2, (SELECT id FROM categories WHERE name = 'Baby clothes'), 'seed-baby-clothes-bundle', 'Baby clothes bundle', 'Baby clothes', 'Small bundle of baby clothing items in good condition.', '6-12 months', 110.00, 'Good', 'Mamelodi', '081 222 9012', 'Discuss with seller', 'approved', 1, CURRENT_TIMESTAMP);

INSERT INTO listing_images (listing_id, image_path, alt_text, is_primary, sort_order) VALUES
((SELECT id FROM listings WHERE seed_key = 'seed-black-cotton-tshirt'), 'assets/img/blacktshirt.jpg', 'Black cotton t-shirt', 1, 1),
((SELECT id FROM listings WHERE seed_key = 'seed-blue-straight-jeans'), 'assets/img/bluejeans.jpg', 'Blue straight jeans', 1, 1),
((SELECT id FROM listings WHERE seed_key = 'seed-white-casual-sneakers'), 'assets/img/whitesneakers.jpg', 'White casual sneakers', 1, 1),
((SELECT id FROM listings WHERE seed_key = 'seed-forest-green-hoodie'), 'assets/img/hoodie.png', 'Forest green hoodie', 1, 1),
((SELECT id FROM listings WHERE seed_key = 'seed-maroon-casual-dress'), 'assets/img/maroondress.png', 'Maroon casual dress', 1, 1),
((SELECT id FROM listings WHERE seed_key = 'seed-navy-bomber-jacket'), 'assets/img/navybomber.png', 'Navy bomber jacket', 1, 1);

INSERT INTO reports (listing_id, reported_by_user_id, reason, details, status) VALUES
((SELECT id FROM listings WHERE seed_key = 'seed-white-casual-sneakers'), 3, 'Buyer reported this listing for admin review.', 'The buyer wants the admin to confirm the item is still available.', 'open');

INSERT INTO contact_requests (listing_id, buyer_user_id, buyer_name, buyer_phone, buyer_email, message) VALUES
((SELECT id FROM listings WHERE seed_key = 'seed-forest-green-hoodie'), 3, 'Buyer Account', '073 000 0000', 'buyer@localmarket.test', 'Hi, is this hoodie still available?');

INSERT INTO admin_actions (admin_user_id, listing_id, action_type, notes) VALUES
(1, (SELECT id FROM listings WHERE seed_key = 'seed-black-cotton-tshirt'), 'approve_listing', 'Seed listing approved for demo marketplace.'),
(1, (SELECT id FROM listings WHERE seed_key = 'seed-blue-straight-jeans'), 'approve_listing', 'Seed listing approved for demo marketplace.'),
(1, (SELECT id FROM listings WHERE seed_key = 'seed-white-casual-sneakers'), 'approve_listing', 'Seed listing approved for demo marketplace.'),
(1, (SELECT id FROM listings WHERE seed_key = 'seed-forest-green-hoodie'), 'approve_listing', 'Seed listing approved for demo marketplace.');
