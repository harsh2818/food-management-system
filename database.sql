-- Food Management System - import this file in phpMyAdmin (Import tab)
-- WARNING: importing drops and recreates all tables (existing data is lost).
CREATE DATABASE IF NOT EXISTS food_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE food_management;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS reviews, favourites, order_items, orders, coupons, food_items, categories, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  role ENUM('admin','customer','delivery') NOT NULL DEFAULT 'customer',
  is_blocked TINYINT(1) NOT NULL DEFAULT 0,
  reset_token_hash CHAR(64) DEFAULT NULL,
  reset_expires DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE food_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT DEFAULT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  is_veg TINYINT(1) NOT NULL DEFAULT 1,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  type ENUM('percent','flat') NOT NULL,
  value DECIMAL(10,2) NOT NULL,
  min_order DECIMAL(10,2) NOT NULL DEFAULT 0,
  expires_at DATE DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  tax DECIMAL(10,2) NOT NULL DEFAULT 0,
  delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  coupon_code VARCHAR(30) DEFAULT NULL,
  address TEXT NOT NULL,
  phone VARCHAR(20) NOT NULL,
  payment_method VARCHAR(30) NOT NULL DEFAULT 'Cash on Delivery',
  payment_status ENUM('Unpaid','Paid','Refunded') NOT NULL DEFAULT 'Unpaid',
  payment_ref VARCHAR(40) DEFAULT NULL,
  status ENUM('Pending','Preparing','Out for Delivery','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  delivery_id INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  delivered_at DATETIME DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (delivery_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  food_id INT DEFAULT NULL,
  food_name VARCHAR(150) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (food_id) REFERENCES food_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE favourites (
  user_id INT NOT NULL,
  food_id INT NOT NULL,
  PRIMARY KEY (user_id, food_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (food_id) REFERENCES food_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  food_id INT NOT NULL,
  rating TINYINT NOT NULL,
  comment VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_review (user_id, food_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (food_id) REFERENCES food_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== Demo accounts =====
--   Admin:    admin@food.com    / Admin@123
--   Customer: customer@food.com / Customer@123   (also riya@food.com, amit@food.com)
--   Delivery: delivery@food.com / Delivery@123
INSERT INTO users (id,name,email,password,phone,role) VALUES
(1,'Administrator','admin@food.com','$2y$12$NSi1/mpXmNGQtsOL5NtjdeAv8uFS5FrpXnFnFwv6oWrUke2pGlLfy','9999999999','admin'),
(2,'Demo Customer','customer@food.com','$2y$12$uFaRvaX9fntEvELX.Vcdqup1zKPt2YUHlZtnwpUKWpzUkuaE9emgK','8888888888','customer'),
(3,'Rahul Delivery','delivery@food.com','$2y$12$MF2Ryj4gqt2aEj78h9IPyugvY/yyA9p7X2RMwPnOfwKOcyk4DXjl6','7777777777','delivery'),
(4,'Riya Shah','riya@food.com','$2y$12$uFaRvaX9fntEvELX.Vcdqup1zKPt2YUHlZtnwpUKWpzUkuaE9emgK','9000000004','customer'),
(5,'Amit Patel','amit@food.com','$2y$12$uFaRvaX9fntEvELX.Vcdqup1zKPt2YUHlZtnwpUKWpzUkuaE9emgK','9000000005','customer');

INSERT INTO categories (name) VALUES ('Starters'),('Main Course'),('Fast Food'),('Desserts'),('Beverages');

INSERT INTO food_items (category_id,name,description,price,is_veg,image) VALUES
(1,'Paneer Tikka','Grilled cottage cheese with spices',180.00,1,'paneer-tikka.jpg'),
(1,'Veg Spring Rolls','Crispy rolls stuffed with vegetables',120.00,1,'spring-rolls.jpg'),
(2,'Butter Paneer Masala','Creamy tomato gravy with paneer',220.00,1,'butter-paneer.jpg'),
(2,'Veg Biryani','Fragrant rice cooked with vegetables',190.00,1,'veg-biryani.jpg'),
(2,'Dal Tadka with Rice','Yellow lentils tempered with ghee',150.00,1,'dal-tadka.jpg'),
(3,'Veg Burger','Burger with veggie patty and cheese',99.00,1,'veg-burger.jpg'),
(3,'Margherita Pizza','Classic cheese pizza',249.00,1,'pizza.jpg'),
(3,'French Fries','Crispy salted fries',79.00,1,'fries.jpg'),
(4,'Gulab Jamun','Two pieces with sugar syrup',60.00,1,'gulab-jamun.jpg'),
(4,'Chocolate Brownie','Warm brownie with chocolate sauce',110.00,1,'brownie.jpg'),
(5,'Masala Chai','Indian spiced tea',30.00,1,'chai.jpg'),
(5,'Cold Coffee','Chilled coffee with ice cream',90.00,1,'cold-coffee.jpg'),
(1,'Chicken Tikka','Smoky grilled chicken pieces',220.00,0,'chicken-tikka.jpg'),
(2,'Chicken Biryani','Aromatic rice layered with spiced chicken',260.00,0,'chicken-biryani.jpg'),
(3,'Chicken Burger','Crispy chicken fillet with lettuce and mayo',149.00,0,'chicken-burger.jpg'),
(3,'Chicken Kathi Roll','Paratha roll stuffed with spicy chicken',130.00,0,'egg-roll.jpg');

INSERT INTO coupons (code,type,value,min_order,expires_at) VALUES
('WELCOME10','percent',10.00,200.00,NULL),
('FLAT50','flat',50.00,400.00,NULL),
('FEAST20','percent',20.00,800.00,NULL);

-- Demo order history so reports and bestsellers have data (delete from Admin if not wanted)
INSERT INTO orders (user_id,subtotal,discount,tax,delivery_fee,total,coupon_code,address,phone,payment_method,payment_status,payment_ref,status,delivery_id,created_at,delivered_at) VALUES
(2,407.00,0.00,20.35,40.00,467.35,NULL,'12, Demo Street, Mumbai - 400001','9000000002','Cash on Delivery','Paid',NULL,'Delivered',3,DATE_SUB(NOW(), INTERVAL 9 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 9 DAY), INTERVAL 50 MINUTE)),
(4,320.00,32.00,14.40,40.00,342.40,'WELCOME10','12, Demo Street, Mumbai - 400001','9000000004','UPI (Demo)','Paid','DEMO1002','Delivered',3,DATE_SUB(NOW(), INTERVAL 9 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 9 DAY), INTERVAL 50 MINUTE)),
(5,530.00,0.00,26.50,0.00,556.50,NULL,'12, Demo Street, Mumbai - 400001','9000000005','Cash on Delivery','Paid',NULL,'Delivered',3,DATE_SUB(NOW(), INTERVAL 8 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 8 DAY), INTERVAL 50 MINUTE)),
(2,589.00,0.00,29.45,0.00,618.45,NULL,'12, Demo Street, Mumbai - 400001','9000000002','UPI (Demo)','Paid','DEMO1004','Delivered',3,DATE_SUB(NOW(), INTERVAL 7 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 7 DAY), INTERVAL 50 MINUTE)),
(4,757.00,50.00,35.35,0.00,742.35,'FLAT50','12, Demo Street, Mumbai - 400001','9000000004','UPI (Demo)','Paid','DEMO1005','Delivered',3,DATE_SUB(NOW(), INTERVAL 6 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 6 DAY), INTERVAL 50 MINUTE)),
(5,740.00,148.00,29.60,0.00,621.60,'FEAST20','12, Demo Street, Mumbai - 400001','9000000005','UPI (Demo)','Paid','DEMO1006','Delivered',3,DATE_SUB(NOW(), INTERVAL 5 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 5 DAY), INTERVAL 50 MINUTE)),
(2,468.00,0.00,23.40,40.00,531.40,NULL,'12, Demo Street, Mumbai - 400001','9000000002','Cash on Delivery','Paid',NULL,'Delivered',3,DATE_SUB(NOW(), INTERVAL 4 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 4 DAY), INTERVAL 50 MINUTE)),
(4,480.00,0.00,24.00,40.00,544.00,NULL,'12, Demo Street, Mumbai - 400001','9000000004','Cash on Delivery','Paid',NULL,'Delivered',3,DATE_SUB(NOW(), INTERVAL 3 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 50 MINUTE)),
(5,480.00,48.00,21.60,40.00,493.60,'WELCOME10','12, Demo Street, Mumbai - 400001','9000000005','UPI (Demo)','Paid','DEMO1009','Delivered',3,DATE_SUB(NOW(), INTERVAL 3 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 50 MINUTE)),
(2,626.00,0.00,31.30,0.00,657.30,NULL,'12, Demo Street, Mumbai - 400001','9000000002','UPI (Demo)','Paid','DEMO1010','Delivered',3,DATE_SUB(NOW(), INTERVAL 2 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 50 MINUTE)),
(4,360.00,0.00,18.00,40.00,418.00,NULL,'12, Demo Street, Mumbai - 400001','9000000004','Cash on Delivery','Unpaid',NULL,'Cancelled',NULL,DATE_SUB(NOW(), INTERVAL 2 DAY),NULL),
(5,800.00,160.00,32.00,0.00,672.00,'FEAST20','12, Demo Street, Mumbai - 400001','9000000005','UPI (Demo)','Paid','DEMO1012','Delivered',3,DATE_SUB(NOW(), INTERVAL 1 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 50 MINUTE)),
(2,350.00,0.00,17.50,40.00,407.50,NULL,'12, Demo Street, Mumbai - 400001','9000000002','Cash on Delivery','Paid',NULL,'Delivered',3,DATE_SUB(NOW(), INTERVAL 1 DAY),DATE_ADD(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 50 MINUTE)),
(4,339.00,0.00,16.95,40.00,395.95,NULL,'12, Demo Street, Mumbai - 400001','9000000004','Cash on Delivery','Unpaid',NULL,'Pending',NULL,DATE_SUB(NOW(), INTERVAL 0 DAY),NULL),
(5,490.00,0.00,24.50,40.00,554.50,NULL,'12, Demo Street, Mumbai - 400001','9000000005','UPI (Demo)','Paid','DEMO1015','Preparing',NULL,DATE_SUB(NOW(), INTERVAL 0 DAY),NULL);

INSERT INTO order_items (order_id,food_id,food_name,price,quantity) VALUES
(1,7,'Margherita Pizza',249.00,1),
(1,8,'French Fries',79.00,2),
(2,14,'Chicken Biryani',260.00,1),
(2,11,'Masala Chai',30.00,2),
(3,3,'Butter Paneer Masala',220.00,1),
(3,4,'Veg Biryani',190.00,1),
(3,9,'Gulab Jamun',60.00,2),
(4,13,'Chicken Tikka',220.00,2),
(4,15,'Chicken Burger',149.00,1),
(5,7,'Margherita Pizza',249.00,2),
(5,12,'Cold Coffee',90.00,2),
(5,8,'French Fries',79.00,1),
(6,14,'Chicken Biryani',260.00,2),
(6,13,'Chicken Tikka',220.00,1),
(7,1,'Paneer Tikka',180.00,1),
(7,6,'Veg Burger',99.00,2),
(7,11,'Masala Chai',30.00,3),
(8,16,'Chicken Kathi Roll',130.00,3),
(8,12,'Cold Coffee',90.00,1),
(9,14,'Chicken Biryani',260.00,1),
(9,10,'Chocolate Brownie',110.00,2),
(10,7,'Margherita Pizza',249.00,1),
(10,15,'Chicken Burger',149.00,2),
(10,8,'French Fries',79.00,1),
(11,5,'Dal Tadka with Rice',150.00,2),
(11,9,'Gulab Jamun',60.00,1),
(12,14,'Chicken Biryani',260.00,2),
(12,3,'Butter Paneer Masala',220.00,1),
(12,11,'Masala Chai',30.00,2),
(13,13,'Chicken Tikka',220.00,1),
(13,16,'Chicken Kathi Roll',130.00,1),
(14,7,'Margherita Pizza',249.00,1),
(14,12,'Cold Coffee',90.00,1),
(15,4,'Veg Biryani',190.00,2),
(15,10,'Chocolate Brownie',110.00,1);

INSERT INTO reviews (user_id,food_id,rating,comment) VALUES
(2,7,5,'Best pizza in town, hot and cheesy!'),
(4,14,5,'Lovely biryani, perfect spice.'),
(5,14,4,'Very tasty, portion could be bigger.'),
(2,13,5,'Smoky and juicy.'),
(4,7,4,'Good crust.'),
(5,3,5,'Creamy and rich.'),
(2,15,4,'Crispy chicken, nice burger.'),
(4,16,5,'Loved the roll!'),
(5,10,4,'Rich chocolate flavour.'),
(2,8,3,'Fries were a little cold.'),
(4,12,5,'Perfect cold coffee.');
