

CREATE DATABASE IF NOT EXISTS igotaplug CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE igotaplug;

--  Users (buyers & sellers) 
CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)        NOT NULL,
    email       VARCHAR(150)        NOT NULL UNIQUE,
    password    VARCHAR(255)        NOT NULL,          -- bcrypt hash
    role        ENUM('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
    avatar      VARCHAR(255)        DEFAULT NULL,
    bio         TEXT                DEFAULT NULL,
    created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories 
CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)        NOT NULL,
    image       VARCHAR(255)        DEFAULT NULL,
    slug        VARCHAR(120)        NOT NULL UNIQUE
);

INSERT INTO categories (name, slug, image) VALUES
('Clothing, Accessories & Footwear', 'clothing',  'images/Clothing stall.webp'),
('Antiques, Vintage & Collectibles', 'antiques',  'images/vintage.jpg'),
('Tools, Electronics & Hardware',    'tools',     'images/hardware.jpg'),
('Home & Garden',                    'home',      'images/garden.jpg'),
('Handmade & Artisan Crafts',        'crafts',    'images/crafts.jpg');

-- Products 
CREATE TABLE products (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seller_id     INT UNSIGNED        NOT NULL,
    category_id   INT UNSIGNED        NOT NULL,
    title         VARCHAR(200)        NOT NULL,
    description   TEXT                DEFAULT NULL,
    price         DECIMAL(10,2)       NOT NULL,
    `condition`   VARCHAR(100)        DEFAULT NULL,
    image         VARCHAR(255)        DEFAULT NULL,
    stock         INT UNSIGNED        NOT NULL DEFAULT 1,
    is_active     TINYINT(1)          NOT NULL DEFAULT 1,
    created_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id)   REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)  ON DELETE RESTRICT
);

--  Cart
CREATE TABLE cart (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED        NOT NULL,
    product_id  INT UNSIGNED        NOT NULL,
    quantity    INT UNSIGNED        NOT NULL DEFAULT 1,
    added_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_product (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

--  Orders 
CREATE TABLE orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id        INT UNSIGNED        NOT NULL,
    total           DECIMAL(10,2)       NOT NULL,
    status          ENUM('pending','paid','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
    shipping_name   VARCHAR(150)        DEFAULT NULL,
    shipping_addr   TEXT                DEFAULT NULL,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE order_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id    INT UNSIGNED        NOT NULL,
    product_id  INT UNSIGNED        NOT NULL,
    seller_id   INT UNSIGNED        NOT NULL,
    quantity    INT UNSIGNED        NOT NULL,
    unit_price  DECIMAL(10,2)       NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (seller_id)  REFERENCES users(id)    ON DELETE RESTRICT
);

--  Contact messages 
CREATE TABLE contact_messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)        NOT NULL,
    email       VARCHAR(150)        NOT NULL,
    phone       VARCHAR(30)         DEFAULT NULL,
    message     TEXT                NOT NULL,
    is_read     TINYINT(1)          NOT NULL DEFAULT 0,
    sent_at     DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP
);

--  Seller reviews 
CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seller_id   INT UNSIGNED        NOT NULL,
    buyer_id    INT UNSIGNED        NOT NULL,
    rating      TINYINT UNSIGNED    NOT NULL CHECK (rating BETWEEN 1 AND 5),
    body        TEXT                DEFAULT NULL,
    created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id)  REFERENCES users(id) ON DELETE CASCADE
);
