-- setup.sql for ZIYA Designs Boutique
-- Use this file to set up your database on InfinityFree (phpMyAdmin)

-- 1. Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) DEFAULT 0.00,
    main_image TEXT,
    images TEXT, -- JSON array
    materials TEXT, -- JSON array
    categories TEXT, -- JSON array
    available_sizes TEXT, -- JSON array
    rating DECIMAL(2,1) DEFAULT 0.0,
    review_count INT DEFAULT 0,
    view_count INT DEFAULT 0,
    is_occasional TINYINT(1) DEFAULT 0,
    is_top_collection TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Hero Slides Table
CREATE TABLE IF NOT EXISTS hero_slides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_path TEXT NOT NULL,
    title VARCHAR(255),
    description TEXT,
    custom_text TEXT,
    show_text TINYINT(1) DEFAULT 1,
    show_search TINYINT(1) DEFAULT 1,
    link VARCHAR(255) DEFAULT '#',
    order_rank INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Enquiries Table
CREATE TABLE IF NOT EXISTS enquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(50),
    subject VARCHAR(255),
    message TEXT,
    status VARCHAR(50) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Site Stats Table
CREATE TABLE IF NOT EXISTS site_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_view VARCHAR(100),
    visitor_ip VARCHAR(100),
    visit_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Admin Users Table (stores securely hashed passwords)
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6. Login Rate-Limiting Table
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    username VARCHAR(100) NOT NULL,
    attempt_time INT NOT NULL,
    INDEX idx_login_attempts_ip_user_time (ip_address, username, attempt_time)
);

-- 7. Customer Reviews Table (product_id IS NULL for general site/boutique reviews)
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT DEFAULT NULL,
    customer_name VARCHAR(120) NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Approved',
    visitor_ip VARCHAR(45) DEFAULT '',
    created_ts INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reviews_product_status (product_id, status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Initial Admin Account (bcrypt-hashed password; change after first login via Admin -> Security)
INSERT IGNORE INTO admin_users (username, password_hash) VALUES
('LIGINMARIYA', '$2y$10$zEeVTS4d4/lD6zso7Hcabu9UlmfCESR3XBpf1H8Yh7ZrhmtOGDFLa');

-- Initial Seed Data (Site Reviews — insert once on empty table)
INSERT INTO reviews (product_id, customer_name, rating, comment, status, created_ts)
SELECT NULL, 'Sneha R Menon', 5, 'My favourite boutique in town. I have purchased around 10 dresses from them and each one of them is unique and beautiful. From designs to customer care, they are one of the best.', 'Approved', 1735000000
WHERE NOT EXISTS (SELECT 1 FROM reviews WHERE product_id IS NULL AND customer_name = 'Sneha R Menon');

INSERT INTO reviews (product_id, customer_name, rating, comment, status, created_ts)
SELECT NULL, 'Princy Xavier', 5, 'Perfect place for all nursing mothers and maternity wears. Customized a dress for sister''s wedding. Perfect stitching. Highly recommended.', 'Approved', 1735000100
WHERE NOT EXISTS (SELECT 1 FROM reviews WHERE product_id IS NULL AND customer_name = 'Princy Xavier');

INSERT INTO reviews (product_id, customer_name, rating, comment, status, created_ts)
SELECT NULL, 'Suresh M', 5, 'Trendy best fit collections available at affordable pricing. I recommend this to all buyers.', 'Approved', 1735000200
WHERE NOT EXISTS (SELECT 1 FROM reviews WHERE product_id IS NULL AND customer_name = 'Suresh M');

-- Initial Seed Data (Hero Slides)
INSERT INTO hero_slides (image_path, title, description, order_rank) VALUES 
('https://github.com/ashonbaiju/ziyadesigns1/blob/main/Customized%20umberlla%20palazo%20set%20%F0%9F%91%97%F0%9F%AA%A1%E2%9C%88%EF%B8%8F%E2%9C%88%EF%B8%8FINTERNATIONAL%20SHIPPING%20AVAILABLE%20%E2%9C%88%EF%B8%8F%E2%9C%88%EF%B8%8FDM%20FOR%20MORE%20ENQUIRE.webp?raw=true', "Kerala's Finest Fashion", "Handcrafted designer wear inspired by the rich cultural heritage of Kerala, tailored to modern elegance.", 0),
('https://raw.githubusercontent.com/ashonbaiju/ziyadesigns1/main/Anarkaliset2.jpg', "Custom Stitched Perfection", "Every garment is custom-made to your measurements, ensuring the perfect fit and personal touch.", 1),
('https://raw.githubusercontent.com/ashonbaiju/ziyadesigns1/main/Anarkaliset3.jpg', "International Shipping", "Bringing Kerala's fashion to your doorstep, no matter where you are in the world.", 2);

-- Initial Seed Data (Sample Product)
INSERT INTO products (title, description, price, main_image, images, materials, categories, available_sizes, rating, review_count) VALUES 
('Traditional Anarkali', 'Flowing Anarkali suits with intricate embroidery and traditional Kerala motifs.', 4500.00, 
 'https://raw.githubusercontent.com/ashonbaiju/ziyadesigns1/main/Anarkali.jpg', 
 '["https://raw.githubusercontent.com/ashonbaiju/ziyadesigns1/main/Anarkali.jpg","https://raw.githubusercontent.com/ashonbaiju/ziyadesigns1/main/Anarkali1.jpg"]',
 '["Silk Blend","Hand-embroidery"]', 
 '["Anarkali","Traditional"]', 
 '["S","M","L","XL"]', 4.5, 3);
