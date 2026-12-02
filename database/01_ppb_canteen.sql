CREATE DATABASE IF NOT EXISTS ppb_canteen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ppb_canteen;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student','employee','faculty','staff','admin') NOT NULL DEFAULT 'student',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS food_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) NOT NULL,
    available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    staff_id INT UNSIGNED NULL,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('pending','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_orders_staff FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    food_item_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_food FOREIGN KEY (food_item_id) REFERENCES food_items(id)
);

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','gcash','other') NOT NULL DEFAULT 'cash',
    payment_status ENUM('unpaid','paid','cancelled') NOT NULL DEFAULT 'unpaid',
    processed_by INT UNSIGNED NULL,
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_staff FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO users (full_name, username, password_hash, role, status)
SELECT 'PPB Canteen Administrator', 'admin@ppbcanteen.com', '$2y$12$fM86JWlx.dv.jFCiryqtf.XcEUS8DNucHa1SgPch8FCk8efStYhLK', 'admin', 'active'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin@ppbcanteen.com');

INSERT INTO users (full_name, username, password_hash, role, status)
SELECT 'PPB Canteen Staff', 'staff@ppbcanteen.com', '$2y$12$VEW8NvSE5Cui9JD4tL/fQuwnisf1ynEBY0VVxzm8chLtYj1KwrIfi', 'staff', 'active'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'staff@ppbcanteen.com');

INSERT INTO food_items (name, description, price, image) VALUES
('Afritada','Tender chicken or pork braised in a rich, savory tomato sauce with potatoes, carrots, green peas, and bell peppers.',55.00,'afritada.jpg'),
('Beef Steak (Bistek Tagalog)','Thinly sliced beef sirloin marinated and pan-seared in soy sauce and calamansi juice, topped with sweet caramelized onion rings.',75.00,'beef_steak.jpg'),
('Chicken Adobo','Classic Filipino dish of chicken pieces simmered in vinegar, soy sauce, crushed garlic, bay leaves, and whole black peppercorns until glazed.',50.00,'chicekn_adobo.jpg'),
('Lumpia','Crispy, golden-fried spring rolls stuffed with seasoned ground pork, minced carrots, onions, and garlic (Lumpiang Shanghai).',30.00,'lumpia.jpg'),
('Mechado','Slow-braised beef chunks stewed in a tangy tomato and soy sauce infused with calamansi, potatoes, carrots, and bell peppers.',75.00,'mechado.jpg'),
('Menudo','Hearty stew of diced pork and pork liver simmered in tomato sauce with cubed potatoes, carrots, raisins, and hotdog slices.',55.00,'menudo.jpg'),
('Sinigang','Savory and sour tamarind-based soup loaded with pork ribs, beef, or shrimp alongside kangkong (water spinach), radish, eggplant, okra, and green chili.',60.00,'sinigang.jpg');
