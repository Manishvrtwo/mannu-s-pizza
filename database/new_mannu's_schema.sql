DROP DATABASE IF EXISTS mannus_pizza;
CREATE DATABASE mannus_pizza;
USE mannus_pizza;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20),
  address TEXT,
  date_of_birth DATE,
  role ENUM('customer','kitchen','delivery','counter','admin') NOT NULL DEFAULT 'customer',
  store_id INT,
  hire_date DATE,
  salary DECIMAL(10,2),
  is_active BOOLEAN DEFAULT TRUE,
  email_verified BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE stores (
  store_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  address TEXT NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(100),
  opening_hours JSON,
  is_active BOOLEAN DEFAULT TRUE,
  manager_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (manager_id) REFERENCES users(user_id)
);

CREATE TABLE categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  description TEXT,
  image_url VARCHAR(255),
  sort_order INT DEFAULT 0,
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE ingredients (
  ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category ENUM('crust','sauce','cheese','meat','vegetable','other') NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  stock_quantity INT DEFAULT 0,
  min_stock_level INT DEFAULT 10,
  is_available BOOLEAN DEFAULT TRUE,
  is_vegan BOOLEAN DEFAULT FALSE,
  is_gluten_free BOOLEAN DEFAULT FALSE,
  allergens TEXT,
  nutritional_info JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE pizzas (
  pizza_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  category_id INT,
  image_url VARCHAR(255),
  base_price_small DECIMAL(10,2) NOT NULL,
  base_price_medium DECIMAL(10,2) NOT NULL,
  base_price_large DECIMAL(10,2) NOT NULL,
  cost_small DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  cost_medium DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  cost_large DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  prep_time_minutes INT DEFAULT 15,
  calories_small INT,
  calories_medium INT,
  calories_large INT,
  is_available BOOLEAN DEFAULT TRUE,
  is_featured BOOLEAN DEFAULT FALSE,
  is_vegan BOOLEAN DEFAULT FALSE,
  is_gluten_free_available BOOLEAN DEFAULT FALSE,
  allergens TEXT,
  popularity_score INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

CREATE TABLE pizza_ingredients (
  pizza_ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
  pizza_id INT,
  ingredient_id INT,
  is_default BOOLEAN DEFAULT TRUE,
  quantity DECIMAL(5,2) DEFAULT 1.00,
  FOREIGN KEY (pizza_id) REFERENCES pizzas(pizza_id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(ingredient_id)
);

CREATE TABLE menu_items (
  menu_item_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  category_id INT,
  price DECIMAL(10,2) NOT NULL,
  cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  image_url VARCHAR(255),
  prep_time_minutes INT DEFAULT 5,
  calories INT,
  is_available BOOLEAN DEFAULT TRUE,
  is_featured BOOLEAN DEFAULT FALSE,
  is_vegan BOOLEAN DEFAULT FALSE,
  is_gluten_free BOOLEAN DEFAULT FALSE,
  allergens TEXT,
  stock_quantity INT DEFAULT 0,
  popularity_score INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

CREATE TABLE orders (
  order_id INT AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(20) UNIQUE NOT NULL,
  user_id INT,
  store_id INT,
  order_type ENUM('delivery','pickup') NOT NULL,
  status ENUM('pending','confirmed','preparing','prepared','out_for_delivery','ready_for_pickup','delivered','completed','cancelled') DEFAULT 'pending',
  priority ENUM('low','normal','high','urgent') DEFAULT 'normal',
  subtotal DECIMAL(10,2) NOT NULL,
  tax DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  delivery_fee DECIMAL(10,2) DEFAULT 0.00,
  discount_amount DECIMAL(10,2) DEFAULT 0.00,
  total DECIMAL(10,2) NOT NULL,
  payment_method ENUM('cash','card','online','paypal','apple_pay') NOT NULL,
  payment_status ENUM('pending','paid','failed','refunded','partial') DEFAULT 'pending',
  payment_reference VARCHAR(100),
  customer_name VARCHAR(100) NOT NULL,
  customer_phone VARCHAR(20) NOT NULL,
  customer_email VARCHAR(100),
  delivery_address TEXT,
  delivery_instructions TEXT,
  estimated_prep_time INT DEFAULT 20,
  estimated_delivery_time TIMESTAMP NULL,
  actual_delivery_time TIMESTAMP NULL,
  assigned_staff_id INT,
  special_requests TEXT,
  rating INT CHECK (rating>=1 AND rating<=5),
  review TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (store_id) REFERENCES stores(store_id),
  FOREIGN KEY (assigned_staff_id) REFERENCES users(user_id)
);

CREATE TABLE order_items (
  order_item_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT,
  item_type ENUM('pizza','menu_item') NOT NULL,
  pizza_id INT NULL,
  menu_item_id INT NULL,
  size ENUM('small','medium','large') NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  total_price DECIMAL(10,2) NOT NULL,
  special_instructions TEXT,
  FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
  FOREIGN KEY (pizza_id) REFERENCES pizzas(pizza_id),
  FOREIGN KEY (menu_item_id) REFERENCES menu_items(menu_item_id)
);

CREATE TABLE order_item_ingredients (
  order_item_ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
  order_item_id INT,
  ingredient_id INT,
  quantity DECIMAL(5,2) DEFAULT 1.00,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_item_id) REFERENCES order_items(order_item_id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(ingredient_id)
);

CREATE TABLE order_status_history (
  history_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT,
  status ENUM('pending','confirmed','preparing','prepared','out_for_delivery','ready_for_pickup','delivered','completed','cancelled') NOT NULL,
  changed_by INT NULL,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
  FOREIGN KEY (changed_by) REFERENCES users(user_id)
);

CREATE TABLE cart_items (
  cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  session_id VARCHAR(255),
  item_type ENUM('pizza','menu_item') NOT NULL,
  pizza_id INT NULL,
  menu_item_id INT NULL,
  size ENUM('small','medium','large') NULL,
  quantity INT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (pizza_id) REFERENCES pizzas(pizza_id),
  FOREIGN KEY (menu_item_id) REFERENCES menu_items(menu_item_id)
);

CREATE TABLE cart_item_ingredients (
  cart_item_ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
  cart_item_id INT,
  ingredient_id INT,
  quantity DECIMAL(5,2) DEFAULT 1.00,
  FOREIGN KEY (cart_item_id) REFERENCES cart_items(cart_item_id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(ingredient_id)
);

CREATE TABLE coupons (
  coupon_id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) UNIQUE NOT NULL,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  discount_type ENUM('percentage','fixed_amount') NOT NULL,
  discount_value DECIMAL(10,2) NOT NULL,
  minimum_order_amount DECIMAL(10,2) DEFAULT 0.00,
  max_discount_amount DECIMAL(10,2),
  usage_limit INT DEFAULT 1,
  used_count INT DEFAULT 0,
  valid_from TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  valid_until TIMESTAMP,
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_addresses (
  address_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  address_type ENUM('home','work','other') DEFAULT 'home',
  address_line_1 VARCHAR(255) NOT NULL,
  address_line_2 VARCHAR(255),
  suburb VARCHAR(100) NOT NULL,
  state VARCHAR(50) NOT NULL,
  postcode VARCHAR(10) NOT NULL,
  country VARCHAR(50) DEFAULT 'Nepal',
  is_default BOOLEAN DEFAULT FALSE,
  delivery_instructions TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE user_favorites (
  favorite_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  item_type ENUM('pizza','menu_item') NOT NULL,
  pizza_id INT NULL,
  menu_item_id INT NULL,
  size ENUM('small','medium','large') NULL,
  custom_ingredients JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (pizza_id) REFERENCES pizzas(pizza_id),
  FOREIGN KEY (menu_item_id) REFERENCES menu_items(menu_item_id)
);

CREATE TABLE loyalty_points (
  point_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  order_id INT,
  points_earned INT DEFAULT 0,
  points_redeemed INT DEFAULT 0,
  transaction_type ENUM('earned','redeemed','expired','bonus') NOT NULL,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (order_id) REFERENCES orders(order_id)
);

CREATE TABLE notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  staff_id INT,
  type ENUM('order_update','promotion','system','reminder') NOT NULL,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  is_read BOOLEAN DEFAULT FALSE,
  action_url VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE system_settings (
  setting_id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) UNIQUE NOT NULL,
  setting_value TEXT,
  setting_type ENUM('string','number','boolean','json') DEFAULT 'string',
  description TEXT,
  is_public BOOLEAN DEFAULT FALSE,
  updated_by INT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (updated_by) REFERENCES users(user_id)
);

CREATE INDEX idx_orders_user_id ON orders(user_id);
CREATE INDEX idx_orders_store_id ON orders(store_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_created_at ON orders(created_at);
CREATE INDEX idx_orders_order_number ON orders(order_number);
CREATE INDEX idx_order_items_order_id ON order_items(order_id);
CREATE INDEX idx_cart_items_user_id ON cart_items(user_id);
CREATE INDEX idx_cart_items_session_id ON cart_items(session_id);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_store_id ON users(store_id);
CREATE INDEX idx_pizzas_category_id ON pizzas(category_id);
CREATE INDEX idx_pizzas_is_available ON pizzas(is_available);
CREATE INDEX idx_menu_items_category_id ON menu_items(category_id);
CREATE INDEX idx_ingredients_category ON ingredients(category);
CREATE INDEX idx_user_addresses_user_id ON user_addresses(user_id);
CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_loyalty_points_user_id ON loyalty_points(user_id);

INSERT INTO categories (name, description, sort_order) VALUES
('Signature','Our award-winning signature pizzas',1),
('Classic','Traditional pizza favorites',2),
('Vegan','Plant-based pizza options',3),
('Meat Lovers','For the carnivores',4),
('Gourmet','Premium ingredient combinations',5),
('Sides','Appetizers and side dishes',6),
('Drinks','Beverages and refreshments',7),
('Desserts','Sweet treats to finish your meal',8);

INSERT INTO stores (name,address,phone,email,opening_hours) VALUES
('Mannu''s Pizza Thamel','Thamel, Kathmandu, Bagmati','9862479806','thamel@mannuspizza.com.np','{"monday":"11:00-22:00","tuesday":"11:00-22:00","wednesday":"11:00-22:00","thursday":"11:00-22:00","friday":"11:00-23:00","saturday":"11:00-23:00","sunday":"11:00-22:00"}'),
('Mannu''s Pizza New Baneshwor','New Baneshwor, Kathmandu, Bagmati','9862479806','baneshwor@mannuspizza.com.np','{"monday":"11:00-22:00","tuesday":"11:00-22:00","wednesday":"11:00-22:00","thursday":"11:00-22:00","friday":"11:00-23:00","saturday":"11:00-23:00","sunday":"11:00-22:00"}'),
('Mannu''s Pizza Patan','Mangal Bazar, Lalitpur, Bagmati','9862479806','patan@mannuspizza.com.np','{"monday":"11:00-22:00","tuesday":"11:00-22:00","wednesday":"11:00-22:00","thursday":"11:00-22:00","friday":"11:00-23:00","saturday":"11:00-23:00","sunday":"11:00-22:00"}'),
('Mannu''s Pizza Boudha','Boudha, Kathmandu, Bagmati','9862479806','boudha@mannuspizza.com.np','{"monday":"11:00-22:00","tuesday":"11:00-22:00","wednesday":"11:00-22:00","thursday":"11:00-22:00","friday":"11:00-23:00","saturday":"11:00-23:00","sunday":"11:00-22:00"}'),
('Mannu''s Pizza Bhaktapur','Durbar Square, Bhaktapur, Bagmati','9862479806','bhaktapur@mannuspizza.com.np','{"monday":"11:00-22:00","tuesday":"11:00-22:00","wednesday":"11:00-22:00","thursday":"11:00-22:00","friday":"11:00-23:00","saturday":"11:00-23:00","sunday":"11:00-22:00"}');

INSERT INTO ingredients (name,category,price,cost,stock_quantity,is_vegan,is_gluten_free,allergens) VALUES
('Thin Crust','crust',0.00,1.50,100,1,0,'Gluten'),
('Classic Crust','crust',0.00,1.80,100,1,0,'Gluten'),
('Thick Crust','crust',2.00,2.20,100,1,0,'Gluten'),
('Gluten Free Crust','crust',3.00,3.50,50,1,1,''),
('Cauliflower Crust','crust',4.00,4.50,30,1,1,''),
('Tomato Base','sauce',0.00,0.50,200,1,1,''),
('BBQ Sauce','sauce',1.00,0.60,150,1,1,''),
('Pesto','sauce',1.50,1.00,100,0,1,'Nuts'),
('Garlic Base','sauce',1.00,0.70,120,1,1,''),
('Buffalo Sauce','sauce',1.50,0.80,80,1,1,''),
('White Sauce','sauce',1.50,0.90,90,0,1,'Dairy'),
('Mozzarella','cheese',0.00,2.00,200,0,1,'Dairy'),
('Extra Mozzarella','cheese',2.50,3.00,150,0,1,'Dairy'),
('Vegan Cheese','cheese',3.00,3.50,80,1,1,''),
('Parmesan','cheese',2.00,2.50,100,0,1,'Dairy'),
('Feta','cheese',2.50,3.00,70,0,1,'Dairy'),
('Ricotta','cheese',2.00,2.30,60,0,1,'Dairy'),
('Pepperoni','meat',2.50,3.00,150,0,1,''),
('Chicken','meat',3.50,4.00,120,0,1,''),
('Ham','meat',2.50,3.00,100,0,1,''),
('Bacon','meat',3.00,3.50,80,0,1,''),
('Italian Sausage','meat',3.00,3.50,90,0,1,''),
('Prosciutto','meat',4.00,5.00,50,0,1,''),
('Salami','meat',2.50,3.00,70,0,1,''),
('Anchovies','meat',2.00,2.50,40,0,1,'Fish'),
('Mushrooms','vegetable',1.50,1.00,100,1,1,''),
('Capsicum','vegetable',1.50,1.00,120,1,1,''),
('Red Onion','vegetable',1.00,0.70,150,1,1,''),
('Olives','vegetable',2.00,1.50,80,1,1,''),
('Cherry Tomatoes','vegetable',2.00,1.30,90,1,1,''),
('Pineapple','vegetable',2.00,1.20,70,1,1,''),
('Baby Spinach','vegetable',1.50,1.00,60,1,1,''),
('Roasted Eggplant','vegetable',2.50,1.80,50,1,1,''),
('Sun-dried Tomatoes','vegetable',2.50,2.00,40,1,1,''),
('Caramelized Onions','vegetable',2.00,1.50,60,1,1,''),
('Jalapeños','vegetable',1.50,1.00,80,1,1,''),
('Artichokes','vegetable',3.00,2.50,30,1,1,'');

INSERT INTO menu_items (name,description,category_id,price,cost,prep_time_minutes,calories,is_featured,is_vegan,is_gluten_free,allergens,stock_quantity,popularity_score) VALUES
('Garlic Bread','Fresh baked bread with garlic butter',6,8.90,3.50,8,320,1,0,0,'Gluten, Dairy',50,85),
('Vegan Garlic Bread','Fresh baked bread with vegan garlic spread',6,9.90,4.00,8,300,0,1,0,'Gluten',30,60),
('Chicken Wings (6pc)','Crispy wings with your choice of sauce',6,12.90,6.50,12,480,1,0,1,'',40,90),
('Chicken Wings (12pc)','Crispy wings with your choice of sauce',6,22.90,11.50,15,960,0,0,1,'',30,75),
('Potato Wedges','Crispy seasoned potato wedges with sour cream',6,9.90,4.20,10,380,0,0,1,'Dairy',40,70),
('Caesar Salad','Fresh romaine lettuce with caesar dressing and croutons',6,11.90,5.50,5,280,0,0,0,'Gluten, Dairy, Eggs',25,65),
('Mozzarella Sticks (6pc)','Crispy mozzarella sticks with marinara sauce',6,10.90,5.20,8,420,0,0,0,'Gluten, Dairy',35,80),
('Coca Cola 375ml','Classic soft drink',7,3.50,1.20,1,140,0,1,1,'',100,95),
('Coca Cola 1.25L','Classic soft drink family size',7,5.50,2.00,1,560,0,1,1,'',50,70),
('Sprite 375ml','Lemon-lime soft drink',7,3.50,1.20,1,135,0,1,1,'',80,75),
('Orange Juice 375ml','Fresh orange juice',7,4.50,2.00,1,160,0,1,1,'',60,60),
('Water 600ml','Still water',7,2.50,0.80,1,0,0,1,1,'',100,50),
('Sparkling Water 375ml','Sparkling mineral water',7,3.00,1.00,1,0,0,1,1,'',70,40),
('Chocolate Brownie','Rich chocolate brownie with vanilla ice cream',8,8.90,3.50,5,420,1,0,0,'Gluten, Dairy, Eggs, Nuts',20,85),
('Tiramisu','Classic Italian dessert',8,9.90,4.20,3,380,0,0,0,'Gluten, Dairy, Eggs',15,70),
('Gelato (2 scoops)','Choice of vanilla, chocolate, or strawberry',8,6.90,2.80,2,250,0,0,1,'Dairy',30,75);

INSERT INTO users (username,email,password_hash,full_name,phone,address,date_of_birth,role,store_id,hire_date,salary,email_verified) VALUES
('customer1','customer@mannuspizza.com.np','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','John Customer','9862479806','Thamel, Kathmandu','1990-05-15','customer',NULL,NULL,NULL,1),
('admin','admin@mannuspizza.com.np','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','System Administrator','9862479806','New Baneshwor, Kathmandu',NULL,'admin',1,'2023-01-01',750000.00,1),
('kitchen1','kitchen1@mannuspizza.com.np','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Mario Rossi','9862479806','Patan, Lalitpur',NULL,'kitchen',1,'2023-02-15',550000.00,1),
('delivery1','delivery1@mannuspizza.com.np','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','James Wilson','9862479806','Boudha, Kathmandu',NULL,'delivery',1,'2023-03-01',450000.00,1),
('counter1','counter1@mannuspizza.com.np','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Sarah Johnson','9862479806','Bhaktapur',NULL,'counter',1,'2023-02-20',480000.00,1);

INSERT INTO system_settings (setting_key,setting_value,setting_type,description,is_public) VALUES
('site_name','Mannu''s Pizza','string','Website name',1),
('delivery_fee','150.00','number','Standard delivery fee',1),
('free_delivery_threshold','2000.00','number','Minimum order for free delivery',1),
('tax_rate','0.13','number','VAT tax rate',0),
('max_delivery_distance','15','number','Maximum delivery distance in km',0),
('order_prep_time','20','number','Average order preparation time in minutes',1),
('loyalty_points_rate','1','number','Points earned per dollar spent',1),
('points_redemption_value','0.01','number','Dollar value per loyalty point',1);

INSERT INTO pizzas (name,description,category_id,base_price_small,base_price_medium,base_price_large,cost_small,cost_medium,cost_large,prep_time_minutes,calories_small,calories_medium,calories_large,is_featured,is_gluten_free_available,allergens,popularity_score) VALUES
('Peri Peri Chicken','Award-winning pizza with peri peri chicken, capsicum, red onion, and mozzarella',1,18.90,24.90,29.90,8.50,11.20,14.50,18,580,780,980,1,1,'Gluten, Dairy',95),
('Margherita','Classic pizza with fresh basil, mozzarella, and tomato sauce',2,15.90,21.90,26.90,6.50,8.90,11.20,15,520,720,920,1,1,'Gluten, Dairy',88),
('Vegan Supreme','Plant-based pepperoni, mushrooms, capsicum, olives, and vegan cheese',3,19.90,25.90,30.90,9.20,12.50,15.80,20,480,680,880,1,1,'Gluten',75),
('Meat Lovers','Pepperoni, ham, bacon, Italian sausage, and mozzarella',4,21.90,27.90,32.90,10.50,14.20,18.50,22,680,920,1180,1,1,'Gluten, Dairy',92),
('Hawaiian','Ham, pineapple, and mozzarella on tomato base',2,17.90,23.90,28.90,7.80,10.50,13.20,16,550,750,950,0,1,'Gluten, Dairy',70),
('Supreme','Pepperoni, mushrooms, capsicum, olives, and mozzarella',2,19.90,25.90,30.90,9.20,12.50,15.80,20,600,800,1000,1,1,'Gluten, Dairy',85),
('BBQ Chicken','BBQ sauce, chicken, red onion, capsicum, and mozzarella',2,18.90,24.90,29.90,8.50,11.20,14.50,18,590,790,990,0,1,'Gluten, Dairy',80),
('Prosciutto & Rocket','Prosciutto, rocket, cherry tomatoes, parmesan, and mozzarella',5,22.90,28.90,33.90,11.50,15.20,19.50,20,620,820,1020,1,1,'Gluten, Dairy',78);

INSERT INTO pizza_ingredients (pizza_id,ingredient_id,is_default,quantity) VALUES
(1,1,1,1.00),(1,6,1,1.00),(1,12,1,1.00),(1,19,1,1.50),(1,27,1,1.00),(1,28,1,1.00),
(2,1,1,1.00),(2,6,1,1.00),(2,12,1,1.00),
(3,4,1,1.00),(3,6,1,1.00),(3,14,1,1.00),(3,26,1,1.00),(3,27,1,1.00),(3,29,1,1.00),
(4,1,1,1.00),(4,6,1,1.00),(4,12,1,1.00),(4,18,1,1.00),(4,20,1,1.00),(4,21,1,1.00),(4,22,1,1.00),
(5,1,1,1.00),(5,6,1,1.00),(5,12,1,1.00),(5,20,1,1.00),(5,31,1,1.00),
(6,1,1,1.00),(6,6,1,1.00),(6,12,1,1.00),(6,18,1,1.00),(6,26,1,1.00),(6,27,1,1.00),(6,29,1,1.00),
(7,1,1,1.00),(7,7,1,1.00),(7,12,1,1.00),(7,19,1,1.50),(7,27,1,1.00),(7,28,1,1.00),
(8,1,1,1.00),(8,6,1,1.00),(8,12,1,1.00),(8,15,1,0.50),(8,23,1,1.00),(8,30,1,1.00),(8,32,1,1.00);

INSERT INTO coupons (code,name,description,discount_type,discount_value,minimum_order_amount,usage_limit,valid_until) VALUES
('WELCOME10','Welcome Discount','10% off your first order','percentage',10.00,25.00,1,'2025-12-31 23:59:59'),
('PIZZA20','Pizza Special','20 off orders over 50','fixed_amount',20.00,50.00,100,'2025-12-31 23:59:59'),
('STUDENT15','Student Discount','15% off with valid student ID','percentage',15.00,20.00,1000,'2025-12-31 23:59:59');

INSERT INTO orders (order_number,user_id,store_id,order_type,status,priority,subtotal,tax,delivery_fee,discount_amount,total,payment_method,payment_status,customer_name,customer_phone,customer_email,delivery_address,delivery_instructions,estimated_prep_time,estimated_delivery_time,assigned_staff_id,special_requests,rating,review,created_at) VALUES
('ORD001',1,1,'delivery','completed','normal',38.80,3.88,5.50,3.88,44.30,'card','paid','John Customer','9862479806','customer@mannuspizza.com.np','Thamel, Kathmandu','Leave at front door',20,'2025-06-06 14:00:00',4,'No onions please',5,'Great service!','2025-06-06 12:00:00'),
('ORD002',1,1,'pickup','completed','normal',24.90,2.49,0.00,0.00,27.39,'cash','paid','John Customer','9862479806','customer@mannuspizza.com.np',NULL,NULL,15,NULL,NULL,NULL,4,'Pizza was delicious','2025-06-05 18:00:00');

INSERT INTO order_items (order_id,item_type,pizza_id,menu_item_id,size,quantity,unit_price,total_price,special_instructions) VALUES
(1,'pizza',1,NULL,'medium',1,24.90,24.90,'Extra spicy'),
(1,'menu_item',NULL,1,NULL,1,8.90,8.90,NULL),
(2,'pizza',2,NULL,'medium',1,21.90,21.90,'Extra basil');

INSERT INTO order_item_ingredients (order_item_id,ingredient_id,quantity,price) VALUES
(1,13,1.00,2.50),
(2,13,1.00,2.50);

INSERT INTO order_status_history (order_id,status,changed_by,notes,created_at) VALUES
(1,'pending',NULL,'Order received','2025-06-06 12:00:00'),
(1,'confirmed',2,'Order confirmed by kitchen','2025-06-06 12:05:00'),
(1,'preparing',2,'Pizza in preparation','2025-06-06 12:10:00'),
(1,'out_for_delivery',4,'Assigned to delivery','2025-06-06 12:30:00'),
(1,'delivered',4,'Delivered to customer','2025-06-06 13:00:00'),
(1,'completed',NULL,'Customer confirmed receipt','2025-06-06 13:05:00'),
(2,'pending',NULL,'Order received','2025-06-05 18:00:00'),
(2,'confirmed',2,'Order confirmed by kitchen','2025-06-05 18:05:00'),
(2,'preparing',2,'Pizza in preparation','2025-06-05 18:10:00'),
(2,'ready_for_pickup',5,'Ready for customer pickup','2025-06-05 18:25:00'),
(2,'completed',NULL,'Customer picked up','2025-06-05 18:40:00');

INSERT INTO cart_items (user_id,session_id,item_type,pizza_id,menu_item_id,size,quantity) VALUES
(1,'session123','pizza',1,NULL,'large',1),
(1,'session123','menu_item',NULL,3,NULL,2);

INSERT INTO cart_item_ingredients (cart_item_id,ingredient_id,quantity) VALUES
(1,13,1.00),
(1,35,1.00);

INSERT INTO user_addresses (user_id,address_type,address_line_1,address_line_2,suburb,state,postcode,country,is_default,delivery_instructions) VALUES
(1,'home','Thamel','Apartment 4B','Kathmandu','Bagmati','44600','Nepal',1,'Leave at front door'),
(1,'work','Durbar Marg','Suite 101','Kathmandu','Bagmati','44600','Nepal',0,'Deliver to reception');

INSERT INTO user_favorites (user_id,item_type,pizza_id,menu_item_id,size,custom_ingredients) VALUES
(1,'pizza',1,NULL,'medium','{"ingredients":[{"id":13,"quantity":1.00}]}'),
(1,'menu_item',NULL,1,NULL,NULL);

INSERT INTO loyalty_points (user_id,order_id,points_earned,points_redeemed,transaction_type,description) VALUES
(1,1,44,0,'earned','Points earned from order ORD001'),
(1,2,27,0,'earned','Points earned from order ORD002'),
(1,NULL,0,20,'redeemed','Redeemed for discount on next order');

INSERT INTO notifications (user_id,staff_id,type,title,message,is_read,action_url) VALUES
(1,NULL,'order_update','Order Confirmation','Your order ORD001 has been confirmed!',1,'/orders/1'),
(1,NULL,'promotion','Special Offer','Get 10% off your next order with code WELCOME10',0,'/promotions'),
(NULL,2,'system','Inventory Alert','Low stock on Gluten Free Crust',0,'/inventory');

SET @price_multiplier = 100.00;
UPDATE ingredients SET price = ROUND(price*@price_multiplier,2), cost = ROUND(cost*@price_multiplier,2);
UPDATE pizzas
  SET base_price_small = ROUND(base_price_small*@price_multiplier,2),
      base_price_medium = ROUND(base_price_medium*@price_multiplier,2),
      base_price_large = ROUND(base_price_large*@price_multiplier,2),
      cost_small = ROUND(cost_small*@price_multiplier,2),
      cost_medium = ROUND(cost_medium*@price_multiplier,2),
      cost_large = ROUND(cost_large*@price_multiplier,2);
UPDATE menu_items SET price = ROUND(price*@price_multiplier,2), cost = ROUND(cost*@price_multiplier,2);
UPDATE coupons
  SET discount_value = CASE
      WHEN discount_type='fixed_amount' THEN ROUND(discount_value*@price_multiplier,2)
      ELSE discount_value
    END,
    minimum_order_amount = ROUND(minimum_order_amount*@price_multiplier,2);
UPDATE system_settings
  SET setting_value = CASE setting_key
      WHEN 'delivery_fee' THEN '150.00'
      WHEN 'free_delivery_threshold' THEN '2000.00'
      WHEN 'tax_rate' THEN '0.13'
      ELSE setting_value
    END;

UPDATE orders
  SET subtotal = ROUND(subtotal*@price_multiplier,2),
      delivery_fee = ROUND(delivery_fee*@price_multiplier,2),
      discount_amount = ROUND(discount_amount*@price_multiplier,2),
      tax = ROUND((ROUND(subtotal*@price_multiplier,2))*0.13,2),
      total = ROUND(ROUND(subtotal*@price_multiplier,2) + ROUND(delivery_fee*@price_multiplier,2) - ROUND(discount_amount*@price_multiplier,2) + ROUND((ROUND(subtotal*@price_multiplier,2))*0.13,2),2);

UPDATE order_items
  SET unit_price = ROUND(unit_price*@price_multiplier,2),
      total_price = ROUND(total_price*@price_multiplier,2);

UPDATE order_item_ingredients
  SET price = ROUND(price*@price_multiplier,2);
