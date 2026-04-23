<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
$db = getDB();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { redirect('products.php'); }

$stmt = $db->prepare("SELECT p.*, c.name AS category_name FROM products p 
                       JOIN categories c ON p.category_id=c.id 
                       WHERE p.id=? AND p.is_active=1");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { redirect('products.php'); }

// Related products
$rel = $db->prepare("SELECT * FROM products WHERE category_id=? AND id!=? AND is_active=1 LIMIT 4");
$rel->execute([$product['category_id'], $id]);
$related = $rel->fetchAll();

// Check if user has purchased this product
$canReview = false;
if (isLoggedIn()) {
    $checkPurchase = $db->prepare("SELECT 1 FROM orders o 
                                   JOIN order_items oi ON o.id = oi.order_id 
                                   WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered'");
    $checkPurchase->execute([$_SESSION['user_id'], $id]);
    $hasPurchased = $checkPurchase->fetch();
    
    // Check if they already reviewed
    $checkReview = $db->prepare("SELECT 1 FROM reviews WHERE user_id = ? AND product_id = ?");
    $checkReview->execute([$_SESSION['user_id'], $id]);
    $alreadyReviewed = $checkReview->fetch();
    
    if ($hasPurchased && !$alreadyReviewed) {
        $canReview = true;
    }
}

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review']) && $canReview) {
    $rating = (int)$_POST['rating'];
    $comment = sanitize($_POST['comment']);
    
    if ($rating >= 1 && $rating <= 5) {
        $stmt = $db->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id, $_SESSION['user_id'], $rating, $comment]);
        setFlash('success', 'Thank you for your review!');
        redirect('product.php?id=' . $id);
    }
}

// Fetch Reviews
$revStmt = $db->prepare("SELECT r.*, u.username FROM reviews r 
                         JOIN users u ON r.user_id = u.id 
                         WHERE r.product_id = ? ORDER BY r.created_at DESC");
$revStmt->execute([$id]);
$reviews = $revStmt->fetchAll();

// Calculate Average Rating
$avgRating = 0;
if (count($reviews) > 0) {
    $totalRating = array_sum(array_column($reviews, 'rating'));
    $avgRating = round($totalRating / count($reviews), 1);
}

// Check if in wishlist
$inWishlist = false;
if (isLoggedIn()) {
    $checkWishlist = $db->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
    $checkWishlist->execute([$_SESSION['user_id'], $id]);
    $inWishlist = (bool)$checkWishlist->fetch();
}

require_once 'includes/header.php';
?>

        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                    <li class="breadcrumb-item active"><?= sanitize($product['name']) ?></li>
                </ul>
            </div>
        </div>

        <div class="container-fluid py-5">
            <div class="row">
                <div class="col-md-5">
                    <img src="<?= sanitize($product['image']) ?>" class="img-fluid rounded shadow" alt="<?= sanitize($product['name']) ?>">
                </div>
                <div class="col-md-7">
                    <h2><?= sanitize($product['name']) ?></h2>
                    <p class="text-muted mb-1"><small>Category: <?= sanitize($product['category_name']) ?></small></p>
                    <div class="ratting mb-3">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fa fa-star <?= $i <= floor($avgRating) ? 'text-warning' : 'text-muted' ?>"></i>
                        <?php endfor; ?>
                        <span class="text-muted small ml-1">(<?= count($reviews) ?> reviews)</span>
                    </div>
                    <h3 class="text-warning">
                        $<?= number_format($product['price'], 2) ?>
                        <?php if ($product['old_price']): ?>
                            <small class="text-muted ml-2" style="text-decoration:line-through;font-size:16px;">$<?= number_format($product['old_price'], 2) ?></small>
                            <span class="badge badge-danger ml-2">
                                <?= round((($product['old_price'] - $product['price']) / $product['old_price']) * 100) ?>% OFF
                            </span>
                        <?php endif; ?>
                    </h3>
                    <p><?= nl2br(sanitize($product['description'])) ?></p>

                    <p>
                        <?php if ($product['stock'] > 0): ?>
                            <span class="badge badge-success"><i class="fa fa-check"></i> In Stock (<?= $product['stock'] ?> units)</span>
                        <?php else: ?>
                            <span class="badge badge-danger"><i class="fa fa-times"></i> Out of Stock</span>
                        <?php endif; ?>
                    </p>

                    <?php if ($product['stock'] > 0 && !isAdmin()): ?>
                        <div class="d-flex align-items-center gap-3 mt-3">
                            <form action="cart.php" method="POST" class="d-inline-flex align-items-center">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <div class="input-group mr-3" style="width:120px;">
                                    <div class="input-group-prepend">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="adjustQty(-1)">-</button>
                                    </div>
                                    <input type="number" name="quantity" id="qty" class="form-control form-control-sm text-center" value="1" min="1" max="<?= $product['stock'] ?>">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="adjustQty(1)">+</button>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-warning btn-lg shadow-sm">
                                    <i class="fa fa-shopping-cart"></i> Add to Cart
                                </button>
                            </form>
                            <a href="wishlist.php?action=add&id=<?= $product['id'] ?>" class="btn <?= $inWishlist ? 'btn-danger' : 'btn-outline-danger' ?> btn-lg ml-3 shadow-sm" title="<?= $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>">
                                <i class="<?= $inWishlist ? 'fas' : 'far' ?> fa-heart"></i>
                            </a>
                        </div>
                    <?php elseif ($product['stock'] <= 0 && !isAdmin()): ?>
                        <div class="d-flex align-items-center gap-3 mt-3">
                            <button class="btn btn-secondary btn-lg" disabled>Out of Stock</button>
                            <a href="wishlist.php?action=add&id=<?= $product['id'] ?>" class="btn <?= $inWishlist ? 'btn-danger' : 'btn-outline-danger' ?> btn-lg ml-3 shadow-sm" title="<?= $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>">
                                <i class="<?= $inWishlist ? 'fas' : 'far' ?> fa-heart"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($related): ?>
            <hr class="my-5">
            <h4>Related Products</h4>
            <div class="row mt-3">
                <?php foreach ($related as $r): ?>
                <div class="col-md-3 col-sm-6">
                    <div class="product-item">
                        <div class="product-title">
                            <a href="product.php?id=<?= $r['id'] ?>"><?= sanitize($r['name']) ?></a>
                        </div>
                        <div class="product-image">
                            <a href="product.php?id=<?= $r['id'] ?>">
                                <img src="<?= sanitize($r['image']) ?>" alt="<?= sanitize($r['name']) ?>">
                            </a>
                            <div class="product-action">
                                <?php if (!isAdmin()): ?>
                                <a href="cart.php?action=add&id=<?= $r['id'] ?>"><i class="fa fa-cart-plus"></i></a>
                                <?php endif; ?>
                                <a href="product.php?id=<?= $r['id'] ?>"><i class="fa fa-search"></i></a>
                            </div>
                        </div>
                        <div class="product-price">
                            <h3><span>$</span><?= number_format($r['price'], 2) ?></h3>
                            <?php if (!isAdmin()): ?>
                            <a class="btn" href="cart.php?action=add&id=<?= $r['id'] ?>">
                                <i class="fa fa-shopping-cart"></i> Add to Cart
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="row mt-5">
                <div class="col-12">
                    <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="pills-reviews-tab" data-toggle="pill" href="#pills-reviews" role="tab">Reviews (<?= count($reviews) ?>)</a>
                        </li>
                    </ul>
                    <div class="tab-content border p-4 bg-white rounded shadow-sm" id="pills-tabContent">
                        <div class="tab-pane fade show active" id="pills-reviews" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <h4 class="mb-4"><?= count($reviews) ?> Reviews for <?= sanitize($product['name']) ?></h4>
                                    <?php if (empty($reviews)): ?>
                                        <p class="text-muted">No reviews yet. Be the first to buy and review!</p>
                                    <?php else: ?>
                                        <?php foreach ($reviews as $rev): ?>
                                            <div class="media mb-4 border-bottom pb-3">
                                                <div class="media-body">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <h6 class="mb-0"><strong><?= sanitize($rev['username']) ?></strong></h6>
                                                        <small class="text-muted"><?= date('M d, Y', strtotime($rev['created_at'])) ?></small>
                                                    </div>
                                                    <div class="ratting mb-2 text-warning" style="font-size:12px;">
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="fa fa-star <?= $i <= $rev['rating'] ? 'text-warning' : 'text-muted opacity-50' ?>"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                    <p class="mb-0 text-secondary"><?= nl2br(sanitize($rev['comment'])) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <h4 class="mb-4">Leave a Review</h4>
                                    <?php if ($canReview): ?>
                                        <form method="POST" action="product.php?id=<?= $id ?>" class="review-form">
                                            <div class="form-group mb-3">
                                                <label class="font-weight-bold">Rating *</label>
                                                <div class="rating-input d-flex gap-2">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <div class="custom-control custom-radio custom-control-inline">
                                                            <input type="radio" id="rating-<?= $i ?>" name="rating" value="<?= $i ?>" class="custom-control-input" required>
                                                            <label class="custom-control-label" for="rating-<?= $i ?>"><?= $i ?> <i class="fa fa-star text-warning"></i></label>
                                                        </div>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="font-weight-bold" for="comment">Your Comment</label>
                                                <textarea name="comment" id="comment" cols="30" rows="5" class="form-control" placeholder="Write your experience with this product..." required></textarea>
                                            </div>
                                            <button type="submit" name="submit_review" class="btn btn-warning px-4">Submit Review</button>
                                        </form>
                                    <?php elseif (!isLoggedIn()): ?>
                                        <div class="alert alert-info">
                                            Please <a href="login.php" class="font-weight-bold">Login</a> to leave a review.
                                        </div>
                                    <?php elseif ($alreadyReviewed): ?>
                                        <div class="alert alert-success">
                                            <i class="fa fa-check-circle"></i> You have already reviewed this product.
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="fa fa-info-circle"></i> Only customers who have purchased and received this product can leave a review.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<script>
function adjustQty(delta) {
    const input = document.getElementById('qty');
    const max = parseInt(input.max);
    let val = parseInt(input.value) + delta;
    if (val < 1) val = 1;
    if (val > max) val = max;
    input.value = val;
}
</script>

<?php require_once 'includes/footer.php'; ?>
