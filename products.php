<?php
require_once 'includes/header.php';
$db = getDB();

// Filters
$search     = isset($_GET['search'])   ? trim($_GET['search'])       : '';
$categoryId = isset($_GET['category']) ? (int)$_GET['category']      : 0;
$sort       = isset($_GET['sort'])     ? $_GET['sort']               : 'newest';
$minPrice   = isset($_GET['min_price'])? (float)$_GET['min_price']   : 0;
$maxPrice   = isset($_GET['max_price'])? (float)$_GET['max_price']   : 99999;

// Build query
$params = [];
$where  = ['p.is_active = 1'];

if ($search !== '') {
    $where[]  = '(p.name LIKE :search OR p.description LIKE :search2)';
    $params[':search']  = "%$search%";
    $params[':search2'] = "%$search%";
}
if ($categoryId > 0) {
    $where[]  = 'p.category_id = :cat';
    $params[':cat'] = $categoryId;
}
if ($minPrice > 0) {
    $where[]  = 'p.price >= :min';
    $params[':min'] = $minPrice;
}
if ($maxPrice < 99999) {
    $where[]  = 'p.price <= :max';
    $params[':max'] = $maxPrice;
}

$orderBy = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'discount'   => 'p.old_price DESC',
    default      => 'p.created_at DESC',
};

$sql = "SELECT p.*, c.name AS category_name,
               (SELECT IFNULL(AVG(rating), 0) FROM reviews WHERE product_id = p.id) as avg_rating,
               (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as review_count
        FROM products p 
        JOIN categories c ON p.category_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Categories for sidebar
$cats = $db->query("SELECT *, (SELECT COUNT(*) FROM products WHERE category_id=categories.id AND is_active=1) as product_count FROM categories")->fetchAll();

// User Wishlist
$userWishlist = [];
if (isLoggedIn()) {
    $wishlistStmt = $db->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $wishlistStmt->execute([$_SESSION['user_id']]);
    $userWishlist = $wishlistStmt->fetchAll(PDO::FETCH_COLUMN);
}
?>

        <!-- Breadcrumb -->
        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Products</li>
                </ul>
            </div>
        </div>

        <!-- Product List Start -->
        <div class="product-view">
            <div class="container-fluid">
                <div class="row">
                    <!-- Sidebar -->
                    <div class="col-lg-3">
                        <div class="sidebar">
                            <h5 class="mb-3">Filter Products</h5>
                            <form method="GET" action="products.php">
                                <!-- Category Filter -->
                                <div class="sidebar-widget mb-3">
                                    <h6>Categories</h6>
                                    <div class="list-group">
                                        <a href="products.php" class="list-group-item list-group-item-action <?= $categoryId===0?'active':'' ?>">All Categories</a>
                                        <?php foreach ($cats as $cat): ?>
                                        <a href="products.php?category=<?= $cat['id'] ?>" class="list-group-item list-group-item-action <?= $categoryId==$cat['id']?'active':'' ?>">
                                            <?= sanitize($cat['name']) ?> <span class="badge badge-secondary float-right"><?= $cat['product_count'] ?></span>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Price Range -->
                                <div class="sidebar-widget mb-3">
                                    <h6>Price Range</h6>
                                    <div class="form-group">
                                        <label>Min ($)</label>
                                        <input type="number" name="min_price" class="form-control form-control-sm" value="<?= $minPrice ?: '' ?>" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label>Max ($)</label>
                                        <input type="number" name="max_price" class="form-control form-control-sm" value="<?= $maxPrice < 99999 ? $maxPrice : '' ?>" min="0">
                                    </div>
                                    <?php if ($search): ?><input type="hidden" name="search" value="<?= sanitize($search) ?>"><?php endif; ?>
                                    <?php if ($categoryId): ?><input type="hidden" name="category" value="<?= $categoryId ?>"><?php endif; ?>
                                    <button type="submit" class="btn btn-warning btn-sm btn-block">Apply Filter</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Products Grid -->
                    <div class="col-lg-9">
                        <div class="product-view-top mb-3">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <p class="mb-0"><?= count($products) ?> product(s) found
                                        <?= $search ? "for \"" . sanitize($search) . "\"" : '' ?>
                                    </p>
                                </div>
                                <div class="col-md-3">
                                    <form method="GET" action="products.php" class="d-flex">
                                        <?php if ($categoryId): ?><input type="hidden" name="category" value="<?= $categoryId ?>"><?php endif; ?>
                                        <?php if ($search): ?><input type="hidden" name="search" value="<?= sanitize($search) ?>"><?php endif; ?>
                                        <select name="sort" class="form-control form-control-sm" onchange="this.form.submit()">
                                            <option value="newest"     <?= $sort=='newest'?'selected':'' ?>>Newest</option>
                                            <option value="price_asc"  <?= $sort=='price_asc'?'selected':'' ?>>Price: Low to High</option>
                                            <option value="price_desc" <?= $sort=='price_desc'?'selected':'' ?>>Price: High to Low</option>
                                            <option value="discount"   <?= $sort=='discount'?'selected':'' ?>>On Sale</option>
                                        </select>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                        <?php if (empty($products)): ?>
                            <div class="col-12 text-center py-5">
                                <i class="fa fa-search fa-3x text-muted mb-3"></i>
                                <h5>No products found.</h5>
                                <a href="products.php" class="btn btn-warning mt-2">Browse All Products</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                            <div class="col-md-4 col-sm-6 mb-4 d-flex align-items-stretch">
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
                                    <div class="product-image" style="position:relative;">
                                        <a href="product.php?id=<?= $p['id'] ?>">
                                            <img src="<?= sanitize($p['image']) ?>" alt="<?= sanitize($p['name']) ?>">
                                        </a>
                                        <?php if ($p['old_price']): ?>
                                            <span class="badge badge-danger" style="position:absolute;top:8px;left:8px;font-size:11px;">SALE</span>
                                        <?php endif; ?>
                                        <?php if ($p['stock'] == 0): ?>
                                            <span class="badge badge-secondary" style="position:absolute;top:8px;right:8px;font-size:11px;">OUT OF STOCK</span>
                                        <?php endif; ?>
                                        <div class="product-action">
                                             <?php if (!isAdmin()): ?>
                                                 <?php if ($p['stock'] > 0): ?>
                                                      <a href="cart.php?action=add&id=<?= $p['id'] ?>" title="Add to Cart"><i class="fa fa-cart-plus"></i></a>
                                                  <?php endif; ?>
                                                  <?php $inWishlist = in_array($p['id'], $userWishlist); ?>
                                                  <a href="wishlist.php?action=add&id=<?= $p['id'] ?>" title="<?= $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>">
                                                      <i class="<?= $inWishlist ? 'fas text-danger' : 'fa' ?> fa-heart"></i>
                                                  </a>
                                              <?php endif; ?>
                                             <a href="product.php?id=<?= $p['id'] ?>" title="View Details"><i class="fa fa-search"></i></a>
                                        </div>
                                    </div>
                                    <div class="product-price">
                                        <h3>
                                            <span>$</span><?= number_format($p['price'], 2) ?>
                                            <?php if ($p['old_price']): ?>
                                                <small class="text-muted ml-2" style="text-decoration:line-through;font-size:13px;">$<?= number_format($p['old_price'], 2) ?></small>
                                            <?php endif; ?>
                                        </h3>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<?php require_once 'includes/footer.php'; ?>
