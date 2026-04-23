<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isAdmin()) { setFlash('error', 'Admins cannot view the cart.'); redirect('index.php'); }
$db = getDB();

// Handle cart actions
$action = $_REQUEST['action'] ?? '';
$productId = (int)($_REQUEST['id'] ?? $_POST['product_id'] ?? 0);

if ($action === 'add' && $productId > 0) {
    $qty = (int)($_POST['quantity'] ?? 1);
    if ($qty < 1) $qty = 1;

    // Verify product exists and has stock
    $stmt = $db->prepare("SELECT id, name, price, stock, image FROM products WHERE id=? AND is_active=1");
    $stmt->execute([$productId]);
    $prod = $stmt->fetch();

    if ($prod) {
        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        if (isset($_SESSION['cart'][$productId])) {
            $newQty = $_SESSION['cart'][$productId]['quantity'] + $qty;
            $_SESSION['cart'][$productId]['quantity'] = min($newQty, $prod['stock']);
        } else {
            $_SESSION['cart'][$productId] = [
                'product_id' => $prod['id'],
                'name'       => $prod['name'],
                'price'      => $prod['price'],
                'image'      => $prod['image'],
                'quantity'   => min($qty, $prod['stock']),
            ];
        }
        setFlash('success', '✓ ' . $prod['name'] . ' added to cart!');
    }
    redirect('cart.php');
}

if ($action === 'remove' && $productId > 0) {
    unset($_SESSION['cart'][$productId]);
    setFlash('success', 'Item removed from cart.');
    redirect('cart.php');
}

if ($action === 'update' && isset($_POST['quantities'])) {
    foreach ($_POST['quantities'] as $pid => $qty) {
        $pid = (int)$pid;
        $qty = (int)$qty;
        if (isset($_SESSION['cart'][$pid])) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $_SESSION['cart'][$pid]['quantity'] = $qty;
            }
        }
    }
    setFlash('success', 'Cart updated.');
    redirect('cart.php');
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    setFlash('success', 'Cart cleared.');
    redirect('cart.php');
}

$cart  = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $item) $total += $item['price'] * $item['quantity'];

require_once 'includes/header.php';
?>

        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Shopping Cart</li>
                </ul>
            </div>
        </div>

        <div class="cart">
            <div class="container-fluid">
                <?php if (empty($cart)): ?>
                <div class="text-center py-5">
                    <i class="fa fa-shopping-cart fa-4x text-muted mb-3"></i>
                    <h4>Your cart is empty</h4>
                    <a href="products.php" class="btn btn-warning mt-3">Continue Shopping</a>
                </div>
                <?php else: ?>
                <form method="POST" action="cart.php">
                    <input type="hidden" name="action" value="update">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="table-responsive">
                                <table class="table table-bordered text-center">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th>Product</th>
                                            <th>Name</th>
                                            <th>Price</th>
                                            <th>Qty</th>
                                            <th>Subtotal</th>
                                            <th>Remove</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($cart as $pid => $item): ?>
                                    <tr>
                                        <td style="width:80px;">
                                            <img src="<?= sanitize($item['image']) ?>" alt="" style="width:60px;height:60px;object-fit:cover;">
                                        </td>
                                        <td class="text-left align-middle">
                                            <a href="product.php?id=<?= $pid ?>"><?= sanitize($item['name']) ?></a>
                                        </td>
                                        <td class="align-middle">$<?= number_format($item['price'], 2) ?></td>
                                        <td class="align-middle" style="width:100px;">
                                            <input type="number" name="quantities[<?= $pid ?>]" 
                                                   value="<?= $item['quantity'] ?>" 
                                                   min="0" max="99" 
                                                   class="form-control form-control-sm text-center">
                                        </td>
                                        <td class="align-middle">$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                        <td class="align-middle">
                                            <a href="cart.php?action=remove&id=<?= $pid ?>" class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Remove this item?')">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="products.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left"></i> Continue Shopping</a>
                                <div>
                                    <button type="submit" class="btn btn-info mr-2"><i class="fa fa-sync"></i> Update Cart</button>
                                    <a href="cart.php?action=clear" class="btn btn-outline-danger" onclick="return confirm('Clear entire cart?')">
                                        <i class="fa fa-trash"></i> Clear Cart
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header bg-dark text-white">
                                    <h5 class="mb-0">Order Summary</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr><td>Subtotal</td><td class="text-right">$<?= number_format($total, 2) ?></td></tr>
                                        <tr><td>Shipping</td><td class="text-right text-success">Free</td></tr>
                                        <tr class="font-weight-bold">
                                            <td>Total</td>
                                            <td class="text-right text-warning">$<?= number_format($total, 2) ?></td>
                                        </tr>
                                    </table>
                                    <a href="checkout.php" class="btn btn-warning btn-block btn-lg">
                                        <i class="fa fa-credit-card"></i> Proceed to Checkout
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>

<?php require_once 'includes/footer.php'; ?>
