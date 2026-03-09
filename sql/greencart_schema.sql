-- ----------------------------------------------------------------
-- GreenCart complete database schema + seed data
-- Ready to import into MySQL / MariaDB
-- ----------------------------------------------------------------

-- Drop existing tables if present (order matters due to FKs)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS admin_commissions;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS user_addresses;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS sellers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------
-- users
-- ----------------------------------------------------------------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(200) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('customer','seller','admin','blocked') NOT NULL DEFAULT 'customer',
  avatar VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- categories
-- ----------------------------------------------------------------
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- sellers
-- ----------------------------------------------------------------
CREATE TABLE sellers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  business_name VARCHAR(255),
  bank_account VARCHAR(255),
  status ENUM('pending','active','blocked') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- products
-- ----------------------------------------------------------------
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  seller_id INT NOT NULL,
  category_id INT,
  name VARCHAR(255),
  slug VARCHAR(255),
  description TEXT,
  price DECIMAL(10,2),
  stock INT DEFAULT 0,
  image VARCHAR(255),
  status ENUM('active','inactive','deleted') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- user_addresses
-- ----------------------------------------------------------------
CREATE TABLE user_addresses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  label VARCHAR(80) DEFAULT 'Home',
  address TEXT,
  city VARCHAR(100),
  state VARCHAR(100),
  postal_code VARCHAR(30),
  country VARCHAR(100) DEFAULT 'India',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- orders
-- ----------------------------------------------------------------
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total_amount DECIMAL(10,2),
  payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  order_status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  shipping_address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- order_items
-- ----------------------------------------------------------------
CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT,
  price DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- reviews
-- ----------------------------------------------------------------
CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT NOT NULL,
  comment TEXT,
  status ENUM('active','blocked') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- admin_commissions
-- ----------------------------------------------------------------
CREATE TABLE admin_commissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT,
  commission_amount DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- SEED DATA
-- ----------------------------------------------------------------
-- Note: password hashes were created for:
-- admin123, seller123, user123
-- If you want different passwords, create hashes using password_hash() in PHP and update values.

-- USERS
INSERT INTO users (id, name, email, password, role, created_at) VALUES
(1, 'GreenCart Admin', 'admin@greencart.com', '$2y$10$9CTbNL1NE8u0ExpTWk0E3OMVaC7cpdFpiNxGWsHfI.M5jn70G7RmC', 'admin', NOW()),
(2, 'Eco Seller One', 'seller1@greencart.com', '$2y$10$YpI7YVNtRswgRIR1VnzhceGPb8xbVG/tT7uou3c5pDuvMLYj1Qn/O', 'seller', NOW()),
(3, 'Customer One', 'user1@gmail.com', '$2y$10$HllZcblVbN5AOEJ3Pgbx3.2mZQrK7JvEtgc1Due0b3QMf7nyq5wik', 'customer', NOW()),
(4, 'Customer Two', 'user2@gmail.com', '$2y$10$HllZcblVbN5AOEJ3Pgbx3.2mZQrK7JvEtgc1Due0b3QMf7nyq5wik', 'customer', NOW());

-- CATEGORIES
INSERT INTO categories (id, name, slug) VALUES
(1, 'Eco Bags', 'eco-bags'),
(2, 'Organic Food', 'organic-food'),
(3, 'Recycled Products', 'recycled-products'),
(4, 'Zero Waste', 'zero-waste'),
(5, 'Natural Skincare', 'natural-skincare');

-- SELLERS (must reference user_id = 2)
INSERT INTO sellers (id, user_id, business_name, bank_account, status, created_at) VALUES
(1, 2, 'EcoCraft Store', 'ACC123456789', 'active', NOW());

-- PRODUCTS (10 sample products) - seller_id = 1
INSERT INTO products (id, seller_id, category_id, name, slug, description, price, stock, image, status, created_at) VALUES
(1, 1, 1, 'Handmade Eco Bag', 'handmade-eco-bag', 'Handmade bag from recycled cloth.', 499.00, 20, 'eco_bag_1.jpg', 'active', NOW()),
(2, 1, 1, 'Reusable Jute Tote', 'reusable-jute-tote', 'Strong jute tote for groceries.', 299.00, 50, 'jute_tote.jpg', 'active', NOW()),
(3, 1, 2, 'Organic Honey 500g', 'organic-honey-500g', 'Raw organic honey from local farms.', 350.00, 30, 'honey_500g.jpg', 'active', NOW()),
(4, 1, 2, 'Millet Granola', 'millet-granola', 'Crunchy millet granola with nuts.', 250.00, 40, 'granola.jpg', 'active', NOW()),
(5, 1, 3, 'Recycled Paper Notebook', 'recycled-paper-notebook', 'Notebook made from recycled paper.', 120.00, 100, 'notebook.jpg', 'active', NOW()),
(6, 1, 4, 'Bamboo Toothbrush (2pcs)', 'bamboo-toothbrush-2pcs', 'Biodegradable bamboo toothbrush set.', 159.00, 200, 'toothbrush.jpg', 'active', NOW()),
(7, 1, 4, 'Beeswax Food Wraps', 'beeswax-food-wraps', 'Reusable beeswax wraps (set of 3).', 399.00, 80, 'beeswax_wraps.jpg', 'active', NOW()),
(8, 1, 5, 'Natural Face Oil', 'natural-face-oil', 'Cold-pressed natural face oil.', 699.00, 25, 'face_oil.jpg', 'active', NOW()),
(9, 1, 3, 'Recycled Glass Bottle', 'recycled-glass-bottle', 'Durable bottle made from recycled glass.', 449.00, 60, 'glass_bottle.jpg', 'active', NOW()),
(10,1, 5, 'Herbal Soap Bar', 'herbal-soap-bar', 'Handmade herbal soap (pack of 2).', 199.00, 120, 'herbal_soap.jpg', 'active', NOW());

-- USER ADDRESSES (for customer id = 3)
INSERT INTO user_addresses (id, user_id, label, address, city, state, postal_code, country, created_at) VALUES
(1, 3, 'Home', '123 Green Street, Near Central Park', 'Bengaluru', 'Karnataka', '560001', 'India', NOW()),
(2, 3, 'Office', '45 Civic Center, 3rd Floor', 'Bengaluru', 'Karnataka', '560002', 'India', NOW());

-- ORDERS (2 sample orders by user 3)
INSERT INTO orders (id, user_id, total_amount, payment_status, order_status, shipping_address, created_at) VALUES
(1, 3, 848.00, 'paid', 'delivered', '123 Green Street, Near Central Park, Bengaluru, Karnataka, 560001', NOW() - INTERVAL 10 DAY),
(2, 3, 949.00, 'paid', 'shipped', '123 Green Street, Near Central Park, Bengaluru, Karnataka, 560001', NOW() - INTERVAL 2 DAY);

-- ORDER ITEMS
INSERT INTO order_items (id, order_id, product_id, quantity, price, created_at) VALUES
(1, 1, 1, 1, 499.00, NOW() - INTERVAL 10 DAY),  -- Handmade Eco Bag
(2, 1, 5, 3, 116.00, NOW() - INTERVAL 10 DAY),  -- Recycled Paper Notebook (note price change demonstration)
(3, 2, 8, 1, 699.00, NOW() - INTERVAL 2 DAY),   -- Natural Face Oil
(4, 2, 6, 1, 250.00, NOW() - INTERVAL 2 DAY);   -- Bamboo Toothbrush (we'll assume price 250 for this order instance)

-- REVIEWS (some by user 3)
INSERT INTO reviews (id, product_id, user_id, rating, comment, status, created_at) VALUES
(1, 1, 3, 5, 'Lovely bag — sturdy and eco-friendly.', 'active', NOW() - INTERVAL 9 DAY),
(2, 5, 3, 4, 'Good quality notebook, pages feel recycled.', 'active', NOW() - INTERVAL 9 DAY),
(3, 8, 3, 5, 'Face oil improved my skin texture.', 'active', NOW() - INTERVAL 1 DAY);

-- ADMIN COMMISSIONS (example: 10% commission on orders)
-- For order 1: total 848 => commission 84.80
-- For order 2: total 949 => commission 94.90
INSERT INTO admin_commissions (id, order_id, commission_amount, created_at) VALUES
(1, 1, 84.80, NOW() - INTERVAL 9 DAY),
(2, 2, 94.90, NOW() - INTERVAL 1 DAY);

-- ----------------------------------------------------------------
-- Optional additional demo users / sellers (commented)
-- ----------------------------------------------------------------
-- Example of creating another seller and products (uncomment to use)
-- INSERT INTO users (name,email,password,role,created_at) VALUES ('Seller Two','seller2@greencart.com','<hash>','seller',NOW());
-- INSERT INTO sellers (user_id,business_name,bank_account,status) VALUES (5,'Green Supplies','ACC987654321','active');

-- ----------------------------------------------------------------
-- Simple view(s) for convenience (optional)
-- ----------------------------------------------------------------
/* Example view to see product + seller info
CREATE OR REPLACE VIEW v_products_with_sellers AS
SELECT p.*, s.business_name, u.email AS seller_email
FROM products p
LEFT JOIN sellers s ON p.seller_id = s.id
LEFT JOIN users u ON s.user_id = u.id;
*/

-- ----------------------------------------------------------------
-- Done
-- ----------------------------------------------------------------
