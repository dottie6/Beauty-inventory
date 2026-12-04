-- Beauty Inventory database structure
-- Import with phpMyAdmin (Import tab) or:  mysql -u USER -p DATABASE < database.sql
-- "IF NOT EXISTS" means existing tables and data are left untouched.

CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name   VARCHAR(150) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    password    VARCHAR(255) NOT NULL,              -- password_hash() output, never plain text
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    product_name  VARCHAR(150)  NOT NULL,
    brand         VARCHAR(100)  NOT NULL,
    category      VARCHAR(100)  NOT NULL,
    price         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantity      INT UNSIGNED  NOT NULL DEFAULT 0,
    description   TEXT          NULL,
    PRIMARY KEY (id),
    KEY idx_products_brand (brand),
    KEY idx_products_category (category),
    KEY idx_products_price (price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- OPTIONAL sample data for demonstrating search (run once, only if you want it)
-- ---------------------------------------------------------------------------
INSERT INTO products (product_name, brand, category, price, quantity, description) VALUES
('Niacinamide 10% + Zinc 1% Serum', 'The Ordinary', 'Skincare', 5.90, 24, 'Oil-balancing serum that reduces the look of blemishes.'),
('Hyaluronic Acid 2% + B5', 'The Ordinary', 'Skincare', 7.50, 3, 'Hydrating serum for all skin types.'),
('Moisturising Cream', 'CeraVe', 'Skincare', 14.00, 12, 'Rich moisturiser with ceramides for dry skin.'),
('Hydrating Facial Cleanser', 'CeraVe', 'Skincare', 11.50, 0, 'Gentle non-foaming cleanser.'),
('Fit Me Matte + Poreless Foundation', 'Maybelline', 'Makeup', 9.99, 18, 'Lightweight foundation with a natural matte finish.'),
('Lash Sensational Mascara', 'Maybelline', 'Makeup', 11.99, 4, 'Volumising mascara for fuller lashes.'),
('Soft Pinch Liquid Blush', 'Rare Beauty', 'Makeup', 23.00, 9, 'Weightless, long-lasting liquid blush.'),
('No. 3 Hair Perfector', 'Olaplex', 'Haircare', 28.00, 6, 'Weekly treatment that strengthens hair.'),
('Curl Cream', 'Cantu', 'Haircare', 6.49, 30, 'Shea butter leave-in conditioning cream.'),
('Cocoa Butter Formula Body Lotion', 'Palmer''s', 'Bodycare', 5.99, 22, 'Soothes and softens dry skin.'),
('Chance Eau Tendre', 'Chanel', 'Fragrance', 112.00, 2, 'Fruity floral eau de toilette, 100ml.'),
('Gel Couture Nail Polish', 'Essie', 'Nailcare', 10.99, 15, 'Long-wear gel-look nail colour, no lamp needed.');
