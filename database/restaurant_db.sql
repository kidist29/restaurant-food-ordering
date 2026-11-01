-- =========================================================
-- Restaurant & Food Ordering System - Database Schema
-- Database: restaurant_db
-- COMPLETE database (includes roles, addresses, status history).
-- Safe to import more than once: existing tables/data are kept (nothing is
-- dropped), and the admin/chef passwords are reset to Admin@123 / Chef@123.
-- Import this single file in phpMyAdmin or via:
--   mysql -u root -p < restaurant_db.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS restaurant_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_db;

-- ---------------------------------------------------------
-- USERS (customers)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    password VARCHAR(255) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    status ENUM('active','blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- ADMINS
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin','admin','chef') NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- CATEGORIES
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    icon VARCHAR(100) DEFAULT 'utensils',
    image VARCHAR(500) DEFAULT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- FOODS
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(500) NOT NULL,
    stock INT DEFAULT 100,
    is_available TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    avg_rating DECIMAL(3,2) DEFAULT 0,
    rating_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- ADDRESSES (saved customer delivery addresses)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    label VARCHAR(50) NOT NULL DEFAULT 'Home',
    recipient_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    delivery_note VARCHAR(255) DEFAULT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_addr_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- ORDERS
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    address_id INT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(150) NOT NULL,
    address VARCHAR(255) NOT NULL,
    delivery_note VARCHAR(255) DEFAULT NULL,
    payment_method ENUM('cod','card_gateway') DEFAULT 'cod',
    coupon_code VARCHAR(40) DEFAULT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) NOT NULL DEFAULT 0,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('Pending','Confirmed','Preparing','Ready','Out for Delivery','Delivered','Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- ORDER STATUS HISTORY
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    old_status VARCHAR(30) DEFAULT NULL,
    new_status VARCHAR(30) NOT NULL,
    changed_by_type ENUM('customer','admin','chef','system') NOT NULL DEFAULT 'system',
    changed_by_id INT DEFAULT NULL,
    note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_hist_order (order_id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- ORDER ITEMS
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT DEFAULT NULL,
    food_name VARCHAR(150) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- PAYMENTS
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    method ENUM('cod','card_gateway') DEFAULT 'cod',
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','paid','failed') DEFAULT 'pending',
    transaction_ref VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- COUPONS
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) NOT NULL DEFAULT 0,
    max_uses INT DEFAULT NULL,
    used_count INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    expires_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- REVIEWS
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    food_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT,
    status ENUM('visible','hidden') DEFAULT 'visible',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (user_id, food_id),
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- FAVORITES
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    food_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_fav (user_id, food_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- CONTACTS (contact form submissions)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200) DEFAULT NULL,
    message TEXT NOT NULL,
    status ENUM('new','read') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- SEED DATA
-- =========================================================

-- Default Admin account
-- Username: admin   Password: Admin@123
INSERT INTO admins (full_name, username, email, password, role) VALUES
('System Administrator', 'admin', 'admin@goldenfork.com', '$2b$10$jZjRngLrjTyAldlSQMqFYOKZehnmybd6veF0BhHdUQ21IPmSpVnYu', 'super_admin'),
('Head Chef', 'chef', 'chef@goldenfork.com', '$2y$10$rkmb7mtXTYaA8.1./QsBo.aiw/QaWkypPOj5pyuwJ.JkbE/JqQm0C', 'chef')
ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role);

-- Demo coupons
INSERT IGNORE INTO coupons (code, type, value, min_order, max_uses, status, expires_at) VALUES
('WELCOME10', 'percent', 10.00, 15.00, NULL, 'active', NULL),
('SAVE5', 'fixed', 5.00, 25.00, NULL, 'active', NULL),
('FEAST20', 'percent', 20.00, 50.00, 200, 'active', NULL);

-- Categories
INSERT IGNORE INTO categories (name, slug, icon, image) VALUES
('Pizza', 'pizza', 'pizza-slice', 'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=300&h=300&q=80&auto=format&fit=crop'),
('Burgers', 'burgers', 'hamburger', 'https://images.unsplash.com/photo-1550547660-d9450f859349?w=300&h=300&q=80&auto=format&fit=crop'),
('Pasta', 'pasta', 'utensils', 'https://images.unsplash.com/photo-1621996346565-e3dbc646d9a9?w=300&h=300&q=80&auto=format&fit=crop'),
('Chicken', 'chicken', 'drumstick-bite', 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=300&h=300&q=80&auto=format&fit=crop'),
('Steak', 'steak', 'utensils', 'https://images.unsplash.com/photo-1546964124-0cce460f38ef?w=300&h=300&q=80&auto=format&fit=crop'),
('Seafood', 'seafood', 'fish', 'https://images.unsplash.com/photo-1615141982883-c7ad0e69fd62?w=300&h=300&q=80&auto=format&fit=crop'),
('Ethiopian', 'ethiopian', 'bowl-food', 'https://images.unsplash.com/photo-1604329760661-e71dc83f8f26?w=300&h=300&q=80&auto=format&fit=crop'),
('Salads', 'salads', 'leaf', 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=300&h=300&q=80&auto=format&fit=crop'),
('Drinks', 'drinks', 'glass-water', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=300&h=300&q=80&auto=format&fit=crop'),
('Desserts', 'desserts', 'ice-cream', 'https://images.unsplash.com/photo-1551024506-0bccd828d307?w=300&h=300&q=80&auto=format&fit=crop'),
('Breakfast', 'breakfast', 'egg', 'https://images.unsplash.com/photo-1533089860892-a7c6f10a081a?w=300&h=300&q=80&auto=format&fit=crop'),
('Special Meals', 'special-meals', 'crown', 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=300&h=300&q=80&auto=format&fit=crop');

-- Foods (52 realistic items with real Unsplash image URLs)
INSERT IGNORE INTO foods (category_id, name, slug, description, price, image, stock, is_available, is_featured, avg_rating, rating_count) VALUES
(1, 'Margherita Pizza', 'margherita-pizza', 'Classic Neapolitan pizza with San Marzano tomato sauce, fresh mozzarella, and basil.', 12.99, 'https://images.unsplash.com/photo-1595854341625-f33ee10dbf94?w=800&q=80&auto=format&fit=crop', 50, 1, 1, 4.8, 146),
(1, 'Pepperoni Pizza', 'pepperoni-pizza', 'Loaded with spicy pepperoni and a blend of mozzarella and provolone cheese.', 14.99, 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=800&q=80&auto=format&fit=crop', 50, 1, 1, 4.7, 203),
(1, 'BBQ Chicken Pizza', 'bbq-chicken-pizza', 'Smoky BBQ sauce, grilled chicken, red onions and cilantro on a crispy crust.', 15.99, 'https://images.unsplash.com/photo-1600628421066-f6bda6a7b976?w=800&q=80&auto=format&fit=crop', 40, 1, 0, 4.6, 88),
(2, 'Classic Cheeseburger', 'classic-cheeseburger', 'Juicy beef patty, cheddar cheese, lettuce, tomato and our signature sauce.', 9.99, 'https://images.unsplash.com/photo-1550547660-d9450f859349?w=800&q=80&auto=format&fit=crop', 60, 1, 1, 4.7, 251),
(2, 'Double Bacon Burger', 'double-bacon-burger', 'Double beef patties, crispy bacon, caramelized onions and smoked cheddar.', 13.49, 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=800&q=80&auto=format&fit=crop', 45, 1, 1, 4.9, 177),
(2, 'Grilled Chicken Burger', 'grilled-chicken-burger', 'Tender grilled chicken breast, avocado, lettuce and garlic aioli.', 10.99, 'https://images.unsplash.com/photo-1606755962773-d324e0a13086?w=800&q=80&auto=format&fit=crop', 40, 1, 0, 4.5, 94),
(3, 'Spaghetti Carbonara', 'spaghetti-carbonara', 'Creamy egg-based sauce with pancetta, parmesan and cracked black pepper.', 13.99, 'https://images.unsplash.com/photo-1612874742237-6526221588e3?w=800&q=80&auto=format&fit=crop', 35, 1, 1, 4.8, 132),
(3, 'Fettuccine Alfredo', 'fettuccine-alfredo', 'Rich and creamy parmesan alfredo sauce tossed with fettuccine pasta.', 12.49, 'https://images.unsplash.com/photo-1645112411341-6c4fd023714a?w=800&q=80&auto=format&fit=crop', 35, 1, 0, 4.4, 76),
(3, 'Penne Arrabbiata', 'penne-arrabbiata', 'Spicy tomato sauce with garlic, chili flakes and fresh basil.', 11.49, 'https://images.unsplash.com/photo-1608219992759-8d74ed8d76eb?w=800&q=80&auto=format&fit=crop', 30, 1, 0, 4.3, 58),
(4, 'Grilled Chicken Platter', 'grilled-chicken-platter', 'Herb-marinated grilled chicken served with roasted vegetables and rice.', 14.99, 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?w=800&q=80&auto=format&fit=crop', 40, 1, 1, 4.7, 109),
(4, 'Crispy Fried Chicken', 'crispy-fried-chicken', 'Golden crispy fried chicken pieces with our secret blend of spices.', 11.99, 'https://images.unsplash.com/photo-1626082927389-6cd097cee6a6?w=800&q=80&auto=format&fit=crop', 55, 1, 0, 4.6, 164),
(5, 'Grilled Ribeye Steak', 'grilled-ribeye-steak', '10oz ribeye steak grilled to perfection, served with mashed potatoes.', 24.99, 'https://images.unsplash.com/photo-1600891964599-f61ba0e24092?w=800&q=80&auto=format&fit=crop', 25, 1, 1, 4.9, 121),
(5, 'Beef Tenderloin', 'beef-tenderloin', 'Tender beef tenderloin with red wine reduction and sauteed greens.', 27.99, 'https://images.unsplash.com/photo-1546964124-0cce460f38ef?w=800&q=80&auto=format&fit=crop', 20, 1, 0, 4.8, 67),
(6, 'Grilled Salmon', 'grilled-salmon', 'Atlantic salmon fillet grilled with lemon butter and seasonal vegetables.', 18.99, 'https://images.unsplash.com/photo-1467003909585-2f8a72700288?w=800&q=80&auto=format&fit=crop', 30, 1, 1, 4.7, 98),
(6, 'Garlic Butter Shrimp', 'garlic-butter-shrimp', 'Jumbo shrimp sauteed in garlic butter sauce, served with rice.', 16.99, 'https://images.unsplash.com/photo-1625943913772-adf9dfa7ba32?w=800&q=80&auto=format&fit=crop', 35, 1, 0, 4.6, 84),
(7, 'Doro Wat', 'doro-wat', 'Traditional Ethiopian spicy chicken stew served with injera bread.', 15.99, 'https://images.unsplash.com/photo-1626200926749-283e935a0cea?w=800&q=80&auto=format&fit=crop', 25, 1, 1, 4.9, 142),
(7, 'Tibs', 'tibs', 'Sauteed beef cubes with onions, peppers and Ethiopian spices, served with injera.', 14.99, 'https://images.unsplash.com/photo-1547573854-74d2a71d0826?w=800&q=80&auto=format&fit=crop', 25, 1, 1, 4.8, 113),
(7, 'Vegetarian Combo (Beyaynetu)', 'vegetarian-combo-beyaynetu', 'A colorful platter of lentils, split peas, cabbage and greens with injera.', 13.99, 'https://images.unsplash.com/photo-1596797038530-2c107229654b?w=800&q=80&auto=format&fit=crop', 30, 1, 0, 4.6, 71),
(8, 'Caesar Salad', 'caesar-salad', 'Crisp romaine lettuce, parmesan, croutons and creamy caesar dressing.', 8.99, 'https://images.unsplash.com/photo-1550304943-4f24f54ddde9?w=800&q=80&auto=format&fit=crop', 40, 1, 0, 4.4, 102),
(8, 'Greek Salad', 'greek-salad', 'Tomatoes, cucumbers, olives and feta cheese with olive oil dressing.', 9.49, 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=800&q=80&auto=format&fit=crop', 40, 1, 0, 4.5, 79),
(9, 'Fresh Orange Juice', 'fresh-orange-juice', 'Freshly squeezed orange juice, no added sugar.', 3.99, 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?w=800&q=80&auto=format&fit=crop', 100, 1, 0, 4.7, 68),
(9, 'Iced Coffee', 'iced-coffee', 'Chilled espresso blended with milk and ice.', 4.49, 'https://images.unsplash.com/photo-1517701604599-bb29b565090c?w=800&q=80&auto=format&fit=crop', 100, 1, 0, 4.6, 95),
(10, 'Chocolate Lava Cake', 'chocolate-lava-cake', 'Warm chocolate cake with a molten chocolate center, served with vanilla ice cream.', 7.99, 'https://images.unsplash.com/photo-1624353365286-3f8d62daad51?w=800&q=80&auto=format&fit=crop', 30, 1, 1, 4.9, 187),
(10, 'New York Cheesecake', 'new-york-cheesecake', 'Rich and creamy classic cheesecake with a graham cracker crust.', 6.99, 'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?w=800&q=80&auto=format&fit=crop', 30, 1, 0, 4.7, 124),
(1, 'Four Cheese Pizza', 'four-cheese-pizza', 'Mozzarella, gorgonzola, parmesan and fontina melted over a crisp golden crust.', 15.49, 'https://images.unsplash.com/photo-1571407970349-bc81e7e96d47?w=800&q=80&auto=format&fit=crop', 45, 1, 0, 4.6, 52),
(1, 'Veggie Supreme Pizza', 'veggie-supreme-pizza', 'Bell peppers, mushrooms, olives, red onion and sweetcorn on a herb-tomato base.', 13.99, 'https://images.unsplash.com/photo-1601924582975-b8dc78d4cbf9?w=800&q=80&auto=format&fit=crop', 40, 1, 0, 4.4, 39),
(2, 'Mushroom Swiss Burger', 'mushroom-swiss-burger', 'Beef patty topped with sauteed mushrooms, melted swiss cheese and truffle aioli.', 12.49, 'https://images.unsplash.com/photo-1553979459502-d2229ba7433b?w=800&q=80&auto=format&fit=crop', 40, 1, 0, 4.5, 44),
(2, 'Spicy Jalapeno Burger', 'spicy-jalapeno-burger', 'Beef patty with pepper-jack cheese, pickled jalapenos and chipotle mayo.', 11.99, 'https://images.unsplash.com/photo-1586190848861-99aa4a171e90?w=800&q=80&auto=format&fit=crop', 35, 1, 0, 4.5, 37),
(3, 'Lasagna Bolognese', 'lasagna-bolognese', 'Layers of pasta, slow-cooked beef ragu, bechamel and melted mozzarella.', 14.49, 'https://images.unsplash.com/photo-1619895092538-128341789043?w=800&q=80&auto=format&fit=crop', 30, 1, 1, 4.8, 61),
(3, 'Pesto Genovese Pasta', 'pesto-genovese-pasta', 'Fusilli tossed in a fresh basil pesto with pine nuts and parmesan.', 12.99, 'https://images.unsplash.com/photo-1473093226795-af9932fe5856?w=800&q=80&auto=format&fit=crop', 30, 1, 0, 4.4, 33),
(4, 'Honey Garlic Chicken Wings', 'honey-garlic-chicken-wings', 'Crispy wings glazed in a sticky honey-garlic sauce, served with celery sticks.', 10.99, 'https://images.unsplash.com/photo-1608039755401-742074f0548d?w=800&q=80&auto=format&fit=crop', 50, 1, 1, 4.7, 96),
(4, 'Chicken Shawarma Wrap', 'chicken-shawarma-wrap', 'Marinated chicken, garlic sauce, pickles and fries rolled in warm flatbread.', 9.99, 'https://images.unsplash.com/photo-1633478062482-79c1e64abd3a?w=800&q=80&auto=format&fit=crop', 45, 1, 0, 4.5, 58),
(5, 'Peppercorn Sirloin Steak', 'peppercorn-sirloin-steak', '8oz sirloin steak in a creamy cracked peppercorn sauce with fries.', 22.99, 'https://images.unsplash.com/photo-1546833999161-b9f581a1996d?w=800&q=80&auto=format&fit=crop', 25, 1, 0, 4.6, 29),
(6, 'Fish and Chips', 'fish-and-chips', 'Beer-battered cod fillet with crispy fries and tartar sauce.', 15.49, 'https://images.unsplash.com/photo-1579208030886-b937da0925dc?w=800&q=80&auto=format&fit=crop', 35, 1, 0, 4.5, 47),
(6, 'Seafood Paella', 'seafood-paella', 'Saffron rice with shrimp, mussels, squid and clams.', 19.99, 'https://images.unsplash.com/photo-1534080564583-6be75777b70a?w=800&q=80&auto=format&fit=crop', 20, 1, 1, 4.7, 41),
(8, 'Mediterranean Quinoa Salad', 'mediterranean-quinoa-salad', 'Quinoa, cherry tomatoes, cucumber, feta and a lemon-herb dressing.', 10.49, 'https://images.unsplash.com/photo-1505576399279-565b52d4ac71?w=800&q=80&auto=format&fit=crop', 35, 1, 0, 4.4, 36),
(8, 'Grilled Chicken Cobb Salad', 'grilled-chicken-cobb-salad', 'Grilled chicken, boiled egg, bacon, avocado and blue cheese over greens.', 11.99, 'https://images.unsplash.com/photo-1512852939750-1305098529bf?w=800&q=80&auto=format&fit=crop', 30, 1, 0, 4.6, 42),
(9, 'Mango Smoothie', 'mango-smoothie', 'Creamy blended mango with yogurt and a hint of honey.', 4.99, 'https://images.unsplash.com/photo-1502741338009-cac2772e18bc?w=800&q=80&auto=format&fit=crop', 80, 1, 0, 4.6, 54),
(9, 'Sparkling Lemonade', 'sparkling-lemonade', 'Freshly squeezed lemon juice topped with sparkling water and mint.', 3.49, 'https://images.unsplash.com/photo-1621263764928-df1444c5e859?w=800&q=80&auto=format&fit=crop', 90, 1, 0, 4.5, 48),
(9, 'Cappuccino', 'cappuccino', 'Rich espresso topped with steamed milk foam.', 3.99, 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?w=800&q=80&auto=format&fit=crop', 90, 1, 0, 4.7, 73),
(10, 'Tiramisu', 'tiramisu', 'Espresso-soaked ladyfingers layered with mascarpone cream and cocoa.', 7.49, 'https://images.unsplash.com/photo-1571877227200-a0d98ea607e9?w=800&q=80&auto=format&fit=crop', 25, 1, 1, 4.9, 88),
(10, 'Baklava', 'baklava', 'Crisp filo pastry layered with walnuts and honey syrup.', 6.49, 'https://images.unsplash.com/photo-1519676867240-f03562e64548?w=800&q=80&auto=format&fit=crop', 30, 1, 0, 4.6, 45),
(11, 'Classic Pancake Stack', 'classic-pancake-stack', 'Fluffy buttermilk pancakes with maple syrup and butter.', 7.99, 'https://images.unsplash.com/photo-1567620832903-9fc6debc209f?w=800&q=80&auto=format&fit=crop', 40, 1, 1, 4.8, 102),
(11, 'Avocado Toast', 'avocado-toast', 'Smashed avocado, cherry tomatoes and chili flakes on sourdough toast.', 6.99, 'https://images.unsplash.com/photo-1541519227354-08fa5d50c44d?w=800&q=80&auto=format&fit=crop', 35, 1, 0, 4.5, 64),
(11, 'Classic English Breakfast', 'classic-english-breakfast', 'Eggs, bacon, sausage, baked beans, grilled tomato and toast.', 11.49, 'https://images.unsplash.com/photo-1533089860892-a7c6f10a081a?w=800&q=80&auto=format&fit=crop', 30, 1, 1, 4.7, 58),
(11, 'Belgian Waffles', 'belgian-waffles', 'Crispy golden waffles topped with fresh berries and whipped cream.', 8.49, 'https://images.unsplash.com/photo-1562376552096-0d160a2f238d?w=800&q=80&auto=format&fit=crop', 30, 1, 0, 4.6, 51),
(11, 'Vegetable Omelette', 'vegetable-omelette', 'Three-egg omelette with peppers, onions, spinach and cheddar.', 7.49, 'https://images.unsplash.com/photo-1510693206972-df098062cb71?w=800&q=80&auto=format&fit=crop', 35, 1, 0, 4.4, 39),
(12, 'Chef''s Tasting Platter', 'chefs-tasting-platter', 'A curated sampler of our kitchen signature bites, perfect for sharing.', 26.99, 'https://images.unsplash.com/photo-1555939594582-58d7cb561ad1?w=800&q=80&auto=format&fit=crop', 15, 1, 1, 4.9, 34),
(12, 'Surf and Turf Special', 'surf-and-turf-special', 'Grilled sirloin steak paired with garlic butter shrimp skewers.', 29.99, 'https://images.unsplash.com/photo-1559847844323-5315695dadae?w=800&q=80&auto=format&fit=crop', 15, 1, 1, 4.9, 28),
(12, 'Family Feast Box', 'family-feast-box', 'A generous mix of pizza, wings and sides, built to feed four.', 34.99, 'https://images.unsplash.com/photo-1544982503098-9f984c14501a?w=800&q=80&auto=format&fit=crop', 12, 1, 1, 4.8, 22),
(12, 'Weekend Brunch Platter', 'weekend-brunch-platter', 'Eggs, pancakes, bacon and fresh fruit for a leisurely weekend brunch.', 16.99, 'https://images.unsplash.com/photo-1533920379829-13a6ecd1e5f7?w=800&q=80&auto=format&fit=crop', 20, 1, 0, 4.5, 26),
(12, 'Vegan Harvest Bowl', 'vegan-harvest-bowl', 'Roasted seasonal vegetables, quinoa, chickpeas and a tahini dressing.', 13.49, 'https://images.unsplash.com/photo-1512838243256-9c9ad9cc7cf8?w=800&q=80&auto=format&fit=crop', 25, 1, 0, 4.5, 31);


-- =========================================================
-- Upgrade steps for a database imported before (all re-runnable)
-- =========================================================
-- 1) Chef role (existing values kept)
ALTER TABLE admins
  MODIFY role ENUM('super_admin','admin','chef') NOT NULL DEFAULT 'admin';

-- 2) Customer addresses
CREATE TABLE IF NOT EXISTS addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    label VARCHAR(50) NOT NULL DEFAULT 'Home',
    recipient_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    delivery_note VARCHAR(255) DEFAULT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_addr_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3) Order status history
CREATE TABLE IF NOT EXISTS order_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    old_status VARCHAR(30) DEFAULT NULL,
    new_status VARCHAR(30) NOT NULL,
    changed_by_type ENUM('customer','admin','chef','system') NOT NULL DEFAULT 'system',
    changed_by_id INT DEFAULT NULL,
    note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_hist_order (order_id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4) New order column (added only if missing)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'address_id');
SET @s := IF(@c = 0, 'ALTER TABLE orders ADD COLUMN address_id INT NULL, ADD CONSTRAINT fk_orders_address FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 5) Backfill: one address per customer that already has one saved
INSERT INTO addresses (user_id, label, recipient_name, phone, address_line, is_default)
SELECT u.id, 'Home', u.full_name, u.phone, u.address, 1
FROM users u
WHERE u.address IS NOT NULL AND u.address <> ''
  AND NOT EXISTS (SELECT 1 FROM addresses a WHERE a.user_id = u.id);

-- 6) Seed history for existing orders (once)
INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_type, note)
SELECT o.id, NULL, o.status, 'system', 'Existing order (migrated)'
FROM orders o
WHERE NOT EXISTS (SELECT 1 FROM order_status_history h WHERE h.order_id = o.id);

-- 7) Demo chef account  (username: chef / password: Chef@123) — change after first login
INSERT INTO admins (full_name, username, email, password, role)
SELECT 'Head Chef', 'chef', 'chef@goldenfork.com',
       '$2y$10$rkmb7mtXTYaA8.1./QsBo.aiw/QaWkypPOj5pyuwJ.JkbE/JqQm0C', 'chef'
WHERE NOT EXISTS (SELECT 1 FROM admins WHERE username = 'chef');
