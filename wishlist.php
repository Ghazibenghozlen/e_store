<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$db = getDB();
if (!isLoggedIn()) {
    setFlash('info', 'Please login to manage your wishlist.');
    redirect('login.php');
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$pId    = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Actions
if ($action === 'add' && $pId) {
    try {
        $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $pId]);
        if ($stmt->fetch()) {
            // If already exists, remove it (Toggle off)
            $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$userId, $pId]);
            setFlash('success', 'Product removed from wishlist.');
        } else {
            // If not exists, add it (Toggle on)
            $stmt = $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$userId, $pId]);
            setFlash('success', 'Product added to wishlist!');
        }
    } catch (Exception $e) {
        setFlash('error', 'Something went wrong. Please try again.');
    }
    redirect($_SERVER['HTTP_REFERER'] ?? 'wishlist.php');
}

if ($action === 'remove' && $pId) {
    $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$userId, $pId]);
    setFlash('success', 'Product removed from wishlist.');
    redirect('wishlist.php');
}

// Fetch Wishlist Items
$stmt = $db->prepare("SELECT p.*, c.name as category_name FROM wishlist w 
                      JOIN products p ON w.product_id = p.id 
                      JOIN categories c ON p.category_id = c.id 
                      WHERE w.user_id = ? ORDER BY w.created_at DESC");
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container-fluid">
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item active">Wishlist</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-5">
    <div class="row">
        <div class="col-lg-12">
            <div class="table-card p-4 bg-white shadow-sm rounded">
                <h4 class="mb-4"><i class="fa fa-heart text-danger"></i> My Wishlist (<?= count($wishlistItems) ?>)</h4>
                
                <?php if (empty($wishlistItems)): ?>
                    <div class="text-center py-5">
                        <i class="fa fa-heart-broken fa-4x text-muted mb-3"></i>
                        <h5>Your wishlist is empty.</h5>
                        <a href="products.php" class="btn btn-warning mt-3">Browse Products</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="thead-dark text-center">
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Category</th>
                                    <th>Stock Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody class="align-middle">
                                <?php foreach ($wishlistItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= sanitize($item['image']) ?>" alt="<?= sanitize($item['name']) ?>" style="width: 50px; height: 50px; object-fit: cover;" class="mr-3 rounded">
                                            <a href="product.php?id=<?= $item['id'] ?>" class="font-weight-bold text-dark"><?= sanitize($item['name']) ?></a>
                                        </div>
                                    </td>
                                    <td class="text-center font-weight-bold">$<?= number_format($item['price'], 2) ?></td>
                                    <td class="text-center"><?= sanitize($item['category_name']) ?></td>
                                    <td class="text-center">
                                        <?php if ($item['stock'] > 0): ?>
                                            <span class="badge badge-success">In Stock</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Out of Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="cart.php?action=add&id=<?= $item['id'] ?>" class="btn btn-sm btn-warning mb-1 mr-1" <?= $item['stock'] <= 0 ? 'disabled' : '' ?>>
                                            <i class="fa fa-shopping-cart"></i> Add to Cart
                                        </a>
                                        <a href="wishlist.php?action=remove&id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-danger mb-1" onclick="return confirm('Remove from wishlist?')">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
