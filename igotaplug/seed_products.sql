

USE igotaplug;


INSERT INTO users (name, email, password, role) VALUES
('Demo Seller', 'seller@igotaplug.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uFutgzm8i',
 'seller');

SET @seller_id = LAST_INSERT_ID();



-- Clothing, Accessories & Footwear (IDs 1–5) 
INSERT INTO products (seller_id, category_id, title, price, `condition`, image, stock) VALUES
(@seller_id, 1, 'Vintage Denim Jacket',  180.00, 'Good condition · Size M',   'Product Items/denim.jpg',         5),
(@seller_id, 1, 'Leather Belt — Brown',   60.00, 'Like new · 95 cm',           'Product Items/belt.jpg',          8),
(@seller_id, 1, 'Canvas Sneakers',        120.00, 'Used · Size 8',             'Product Items/canvas.jpg',        3),
(@seller_id, 1, 'Floral Summer Dress',     95.00, 'Good condition · Size S',   'Product Items/dress.jpg',         4),
(@seller_id, 1, 'Woven Sun Hat',           45.00, 'Excellent · One size',      'Product Items/sun hat.jpg',       6);

--  Antiques, Vintage & Collectibles (IDs 6–10) 
INSERT INTO products (seller_id, category_id, title, price, `condition`, image, stock) VALUES
(@seller_id, 2, 'Art Deco Brass Clock',   550.00, 'Working · 1940s',           'Product Items/brass clock.jpg',   2),
(@seller_id, 2, 'Vintage Vinyl Record Set',200.00,'Set of 5 · 1960–70s',       'Product Items/vinyl.jpg',         3),
(@seller_id, 2, 'Porcelain Tea Set',       320.00, 'Complete · Minor crazing', 'Product Items/tea set.jpg',       2),
(@seller_id, 2, 'Old SA Postage Stamps',    75.00, 'Collector\'s lot',          'Product Items/postage stamps.jpg',10),
(@seller_id, 2, 'Cast Iron Doorstop',      140.00, 'Good patina',              'Product Items/doorstop.jpg',      4);

-- Tools, Electronics & Hardware (IDs 11–15) 
INSERT INTO products (seller_id, category_id, title, price, `condition`, image, stock) VALUES
(@seller_id, 3, 'Cordless Drill — Bosch',  450.00, 'Working · With bits',      'Product Items/cordless drill.jpg',3),
(@seller_id, 3, 'Socket Wrench Set',        180.00, 'Complete set',            'Product Items/wrench set.jpg',    5),
(@seller_id, 3, 'Vintage Transistor Radio', 250.00, 'Working · 1970s',         'Product Items/radio.jpg',         2),
(@seller_id, 3, 'Soldering Iron Kit',        95.00, 'Like new',                'Product Items/soldering.jpg',     7),
(@seller_id, 3, 'Wooden Toolbox',           120.00, 'Solid · Some wear',       'Product Items/tool box.jpg',      4);

-- Home & Garden (IDs 16–20) 
INSERT INTO products (seller_id, category_id, title, price, `condition`, image, stock) VALUES
(@seller_id, 4, 'Terracotta Plant Pots (x3)', 80.00, 'Assorted sizes',         'Product Items/plant pots.jpg',    6),
(@seller_id, 4, 'Wrought Iron Garden Chair',  350.00, 'Good · Needs paint',    'Product Items/garden chairs.jpg', 2),
(@seller_id, 4, 'Retro Kitchen Canister Set', 160.00, 'Set of 4 · Ceramic',   'Product Items/canister set.jpg',  3),
(@seller_id, 4, 'Wooden Picture Frames (x5)',  70.00, 'Various sizes',         'Product Items/frames.jpg',        5),
(@seller_id, 4, 'Hand Trowel & Fork Set',      55.00, 'Good condition',        'Product Items/trowel and fork set.jpg', 8);

--  Handmade & Artisan Crafts (IDs 21–25) 
INSERT INTO products (seller_id, category_id, title, price, `condition`, image, stock) VALUES
(@seller_id, 5, 'Hand-painted Ceramic Bowl',  220.00, 'Handmade · One of a kind', 'Product Items/handpainted bowls.jpg', 3),
(@seller_id, 5, 'Macramé Wall Hanging',        195.00, 'New · 60 × 80 cm',        'Product Items/macrame.jpg',           4),
(@seller_id, 5, 'Beeswax Pillar Candles (x2)',  90.00, 'Handpoured · Unscented',  'Product Items/candles.jpg',           9),
(@seller_id, 5, 'Beaded Bracelet Set',           65.00, 'Set of 3 · Glass beads', 'Product Items/bracelet.jpg',          7),
(@seller_id, 5, 'Wood-burned Serving Board',    280.00, 'Handmade · Acacia wood',  'Product Items/serving board.jpg',     3);
