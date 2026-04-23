<?php
require_once __DIR__ . '/includes/db.php';
$db = getDB();
$db->exec("
CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT
);
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES 
('slider1_h2', 'Welcome to TechShop'),
('slider1_h1', 'Latest Electronics<br>at Best Prices'),
('slider1_p', 'Discover our wide range of smartphones, laptops, tablets, and accessories.'),
('slider1_img', 'img/slider-1.jpg'),
('slider2_h2', 'New Arrivals'),
('slider2_h1', 'Top Brands<br>Unbeatable Deals'),
('slider2_p', 'Shop the latest smartphones and laptops from Apple, Samsung, Dell and more.'),
('slider2_img', 'img/slider-2.jpg'),
('slider3_h2', 'Special Offers'),
('slider3_h1', 'Save Big<br>On Tech Today'),
('slider3_p', 'Huge discounts on selected items. Limited time offers – don''t miss out!'),
('slider3_img', 'img/slider-3.jpg'),
('offer_h2', 'Special Offer'),
('offer_h1', 'Up to 30% OFF on All Electronics'),
('offer_p', 'Limited time deal. Shop now and save big on the latest tech products from top brands.'),
('offer_img', 'img/EStore.jpg');
");
echo "Settings initialized properly.";
