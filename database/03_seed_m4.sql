USE ppb_canteen;

INSERT INTO food_items (name, description, price, image, available)
SELECT 'Pork BBQ', 'Grilled pork skewers glazed with a sweet and savory barbecue sauce.', 45.00, 'pork_bbq.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM food_items WHERE name = 'Pork BBQ');

INSERT INTO food_items (name, description, price, image, available)
SELECT 'Pancit Bihon', 'Filipino rice noodles stir-fried with vegetables and seasoned meat.', 50.00, 'pancit_bihon.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM food_items WHERE name = 'Pancit Bihon');

INSERT INTO food_items (name, description, price, image, available)
SELECT 'Turon', 'Crispy banana spring rolls with a caramelized sugar coating.', 20.00, 'turon.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM food_items WHERE name = 'Turon');
