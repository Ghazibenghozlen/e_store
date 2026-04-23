<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isAdmin()) { setFlash('error', 'Admins cannot perform checkout.'); redirect('index.php'); }
requireLogin();
$db = getDB();

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    setFlash('error', 'Your cart is empty.');
    redirect('products.php');
}

$total = 0;
foreach ($cart as $item) $total += $item['price'] * $item['quantity'];

// Pre-fill from user profile
$user = null;
$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName     = sanitize($_POST['first_name']     ?? '');
    $lastName      = sanitize($_POST['last_name']      ?? '');
    $email         = sanitize($_POST['email']          ?? '');
    $phone         = sanitize($_POST['phone']          ?? '');
    $address       = sanitize($_POST['address']        ?? '');
    $city          = sanitize($_POST['city']           ?? '');
    $zipCode       = sanitize($_POST['zip_code']       ?? '');
    $paymentMethod = sanitize($_POST['payment_method'] ?? 'cash_on_delivery');
    $notes         = sanitize($_POST['notes']          ?? '');

    if (!$firstName) $errors[] = 'First name is required.';
    if (!$lastName)  $errors[] = 'Last name is required.';
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!$address)   $errors[] = 'Address is required.';
    if (!$city)      $errors[] = 'City is required.';

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Insert order
            $stmt = $db->prepare("INSERT INTO orders 
                (user_id, total_amount, first_name, last_name, email, phone, address, city, zip_code, payment_method, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'], $total, $firstName, $lastName,
                $email, $phone, $address, $city, $zipCode, $paymentMethod, $notes
            ]);
            $orderId = $db->lastInsertId();

            // Insert order items
            $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
            foreach ($cart as $pid => $item) {
                $itemStmt->execute([$orderId, $pid, $item['quantity'], $item['price']]);
                // Reduce stock
                $db->prepare("UPDATE products SET stock = stock - ? WHERE id=? AND stock >= ?")->execute([$item['quantity'], $pid, $item['quantity']]);
            }

            $db->commit();
            $_SESSION['cart'] = [];
            setFlash('success', "🎉 Order #$orderId placed successfully! Thank you for your purchase.");
            redirect('orders.php');
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Order failed. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="cart.php">Cart</a></li>
                    <li class="breadcrumb-item active">Checkout</li>
                </ul>
            </div>
        </div>

        <div class="checkout">
            <div class="container-fluid">
                <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
                </div>
                <?php endif; ?>

                <form method="POST" action="checkout.php">
                    <div class="row">
                        <!-- Billing Info -->
                        <div class="col-lg-8">
                            <div class="checkout-inner">
                                <div class="billing-address">
                                    <h5 class="mb-4"><i class="fa fa-map-marker-alt text-warning"></i> Shipping Information</h5>
                                    <div class="row">
                                        <div class="col-md-6 form-group">
                                            <input class="form-control" type="text" name="first_name" placeholder="First Name *"
                                                   value="<?= sanitize($_POST['first_name'] ?? $user['first_name'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <input class="form-control" type="text" name="last_name" placeholder="Last Name *"
                                                   value="<?= sanitize($_POST['last_name'] ?? $user['last_name'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <input class="form-control" type="email" name="email" placeholder="Email *"
                                                   value="<?= sanitize($_POST['email'] ?? $user['email'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <input class="form-control" type="text" name="phone" placeholder="Phone"
                                                   value="<?= sanitize($_POST['phone'] ?? $user['phone'] ?? '') ?>">
                                        </div>
                                        <div class="col-12 form-group">
                                            <input class="form-control" type="text" name="address" placeholder="Address *"
                                                   value="<?= sanitize($_POST['address'] ?? $user['address'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <input class="form-control" type="text" name="city" placeholder="City *"
                                                   value="<?= sanitize($_POST['city'] ?? $user['city'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <input class="form-control" type="text" name="zip_code" placeholder="Zip Code"
                                                   value="<?= sanitize($_POST['zip_code'] ?? '') ?>">
                                        </div>
                                        <div class="col-12 form-group">
                                            <textarea class="form-control" name="notes" rows="3" placeholder="Order notes (optional)"><?= sanitize($_POST['notes'] ?? '') ?></textarea>
                                        </div>
                                    </div>

                                    <h5 class="mt-4 mb-3"><i class="fa fa-credit-card text-warning"></i> Payment Method</h5>
                                    <div class="custom-control custom-radio mb-2">
                                        <input type="radio" id="cod" name="payment_method" value="cash_on_delivery" class="custom-control-input"
                                               <?= ($_POST['payment_method'] ?? 'cash_on_delivery') === 'cash_on_delivery' ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="cod"><i class="fa fa-money-bill-wave"></i> Cash on Delivery</label>
                                    </div>
                                    <div class="custom-control custom-radio mb-2">
                                        <input type="radio" id="bank" name="payment_method" value="bank_transfer" class="custom-control-input"
                                               <?= ($_POST['payment_method'] ?? '') === 'bank_transfer' ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="bank"><i class="fa fa-university"></i> Bank Transfer</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Order Summary -->
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header bg-dark text-white">
                                    <h5 class="mb-0">Your Order</h5>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm mb-0">
                                        <thead class="thead-light">
                                            <tr><th>Product</th><th class="text-right">Total</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($cart as $item): ?>
                                            <tr>
                                                <td><?= sanitize($item['name']) ?> × <?= $item['quantity'] ?></td>
                                                <td class="text-right">$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr><td>Subtotal</td><td class="text-right">$<?= number_format($total, 2) ?></td></tr>
                                            <tr><td>Shipping</td><td class="text-right text-success">Free</td></tr>
                                            <tr class="font-weight-bold bg-light">
                                                <td>Total</td>
                                                <td class="text-right text-warning">$<?= number_format($total, 2) ?></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                <div class="card-footer">
                                    <button type="submit" class="btn btn-warning btn-block btn-lg">
                                        <i class="fa fa-check-circle"></i> Place Order
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

<?php require_once 'includes/footer.php'; ?>
