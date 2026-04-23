<?php
require_once 'includes/header.php';
$db = getDB();

// Fetch featured products
$stmt = $db->query("SELECT p.*, c.name AS category_name, 
                    (SELECT IFNULL(AVG(rating), 0) FROM reviews WHERE product_id = p.id) as avg_rating,
                    (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as review_count
                    FROM products p 
                    JOIN categories c ON p.category_id = c.id 
                    WHERE p.is_featured = 1 AND p.is_active = 1 LIMIT 8");
$featuredProducts = $stmt->fetchAll();

// Fetch categories
$catStmt = $db->query("SELECT * FROM categories LIMIT 12");
$categories = $catStmt->fetchAll();

// Fetch settings
$setStmt = $db->query("SELECT setting_key, setting_value FROM settings");
$settings = [];
while ($row = $setStmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

        <!-- Slider Start -->
        <div class="slider">
            <div class="container-fluid">
                <?php if (isAdmin()): ?>
                    <div class="text-right p-2">
                        <a href="admin/ads.php" class="btn btn-sm btn-primary"><i class="fa fa-edit"></i> Edit Ads & Sliders</a>
                    </div>
                <?php endif; ?>
                <div class="header-slider">
                    <div class="header-slider-item">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h2><?= sanitize($settings['slider1_h2'] ?? 'Welcome to TechShop') ?></h2>
                                <h1><?= $settings['slider1_h1'] ?? 'Latest Electronics<br>at Best Prices' ?></h1>
                                <p><?= sanitize($settings['slider1_p'] ?? 'Discover our wide range of smartphones, laptops, tablets, and accessories.') ?></p>
                                <a href="products.php" class="btn btn-warning btn-lg">Shop Now</a>
                            </div>
                            <div class="col-md-6">
                                <img class="img-fluid" src="<?= sanitize($settings['slider1_img'] ?? 'img/slider-1.jpg') ?>" alt="Slider">
                            </div>
                        </div>
                    </div>
                    <div class="header-slider-item">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h2><?= sanitize($settings['slider2_h2'] ?? 'New Arrivals') ?></h2>
                                <h1><?= $settings['slider2_h1'] ?? 'Top Brands<br>Unbeatable Deals' ?></h1>
                                <p><?= sanitize($settings['slider2_p'] ?? 'Shop the latest smartphones and laptops from Apple, Samsung, Dell and more.') ?></p>
                                <a href="products.php" class="btn btn-warning btn-lg">View Products</a>
                            </div>
                            <div class="col-md-6">
                                <img class="img-fluid" src="<?= sanitize($settings['slider2_img'] ?? 'img/slider-2.jpg') ?>" alt="Slider">
                            </div>
                        </div>
                    </div>
                    <div class="header-slider-item">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h2><?= sanitize($settings['slider3_h2'] ?? 'Special Offers') ?></h2>
                                <h1><?= $settings['slider3_h1'] ?? 'Save Big<br>On Tech Today' ?></h1>
                                <p><?= sanitize($settings['slider3_p'] ?? "Huge discounts on selected items. Limited time offers – don't miss out!") ?></p>
                                <a href="products.php?sort=discount" class="btn btn-warning btn-lg">See Deals</a>
                            </div>
                            <div class="col-md-6">
                                <img class="img-fluid" src="<?= sanitize($settings['slider3_img'] ?? 'img/slider-3.jpg') ?>" alt="Slider">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Slider End -->

        <!-- Feature Start -->
        <div class="feature">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-3">
                        <div class="feature-item">
                            <i class="fa fa-shipping-fast"></i>
                            <h3>Free Shipping</h3>
                            <p>On orders over $50</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="feature-item">
                            <i class="fa fa-undo-alt"></i>
                            <h3>Easy Returns</h3>
                            <p>30-day return policy</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="feature-item">
                            <i class="fa fa-lock"></i>
                            <h3>Secure Payment</h3>
                            <p>100% secure checkout</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="feature-item">
                            <i class="fa fa-headphones"></i>
                            <h3>24/7 Support</h3>
                            <p>Dedicated support team</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Feature End -->

        <!-- Categories Start -->
        <div class="category">
            <div class="container-fluid">
                <div class="section-header">
                    <h4 class="title">Shop by Category</h4>
                </div>
                <div class="row">
                    <?php foreach ($categories as $cat): ?>
                    <div class="col-md-3 col-sm-6 mb-4">
                        <div class="category-item rounded shadow-sm overflow-hidden border-0">
                            <img src="<?= sanitize($cat['image']) ?>" alt="<?= sanitize($cat['name']) ?>" class="img-fluid">
                            <a class="category-name" href="products.php?category=<?= $cat['id'] ?>">
                                <p><?= sanitize($cat['name']) ?></p>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <!-- Categories End -->

        <!-- Featured Products Start -->
        <div class="product">
            <div class="container-fluid">
                <div class="section-header">
                    <h4 class="title">Featured Products</h4>
                    <a href="products.php" class="btn btn-sm btn-warning">View All</a>
                </div>
                <div class="row">
                    <?php foreach ($featuredProducts as $p): ?>
                    <div class="col-md-3 col-sm-6 mb-4 d-flex align-items-stretch">
                        <div class="product-item">
                            <div class="product-title">
                                <a href="product.php?id=<?= $p['id'] ?>"><?= sanitize($p['name']) ?></a>
                                <div class="ratting mt-1">
                                    <?php 
                                    $p_avg = (float)$p['avg_rating'];
                                    for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa fa-star <?= $i <= floor($p_avg) ? 'text-warning' : 'text-muted' ?>" style="font-size: 11px;"></i>
                                    <?php endfor; ?>
                                    <span class="text-muted small ml-1" style="font-size: 10px;">(<?= $p['review_count'] ?>)</span>
                                </div>
                            </div>
                            <div class="product-image">
                                <a href="product.php?id=<?= $p['id'] ?>">
                                    <img src="<?= sanitize($p['image']) ?>" alt="<?= sanitize($p['name']) ?>">
                                </a>
                                 <?php if ($p['old_price']): ?>
                                     <span class="badge badge-danger" style="position:absolute;top:10px;left:10px;">SALE</span>
                                 <?php endif; ?>
                                 <div class="product-action">
                                      <?php if (!isAdmin()): ?>
                                      <a href="cart.php?action=add&id=<?= $p['id'] ?>" title="Add to Cart"><i class="fa fa-cart-plus"></i></a>
                                      <a href="wishlist.php?action=add&id=<?= $p['id'] ?>" title="Add to Wishlist"><i class="fa fa-heart"></i></a>
                                      <?php endif; ?>
                                     <a href="product.php?id=<?= $p['id'] ?>"><i class="fa fa-search"></i></a>
                                 </div>
                             </div>
                            <div class="product-price">
                                <h3>
                                    <span>$</span><?= number_format($p['price'], 2) ?>
                                    <?php if ($p['old_price']): ?>
                                        <small class="text-muted" style="text-decoration:line-through;font-size:14px;">$<?= number_format($p['old_price'], 2) ?></small>
                                    <?php endif; ?>
                                 </h3>

                             </div>
                         </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <!-- Featured Products End -->

        <!-- Offer Start -->
        <div class="offer-section my-5">
            <div class="container-fluid">
                <div class="offer-banner shadow-lg">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h2><?= sanitize($settings['offer_h2'] ?? 'Special Offer') ?></h2>
                        <h1><?= $settings['offer_h1'] ?? 'Up to 30% OFF on All Electronics' ?></h1>
                        <p><?= sanitize($settings['offer_p'] ?? 'Limited time deal. Shop now and save big on the latest tech products from top brands.') ?></p>
                        <a href="products.php?sort=discount" class="btn btn-warning btn-lg">Shop Now</a>
                    </div>
                    <div class="col-md-6">
                        <img class="img-fluid" src="<?= sanitize($settings['offer_img'] ?? 'img/EStore.jpg') ?>" alt="Offer">
                    </div>
                </div>
            </div>
        </div>
        <!-- Offer End -->

<?php require_once 'includes/footer.php'; ?>
