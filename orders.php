<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isAdmin()) { setFlash('error', 'Admins cannot view personal orders.'); redirect('index.php'); }
requireLogin();
$db = getDB();

$orders = $db->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
$orders->execute([$_SESSION['user_id']]);
$orders = $orders->fetchAll();

// View single order detail
$orderId = (int)($_GET['id'] ?? 0);
$orderDetail = null;
$orderItems  = [];
if ($orderId) {
    $od = $db->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
    $od->execute([$orderId, $_SESSION['user_id']]);
    $orderDetail = $od->fetch();
    if ($orderDetail) {
        $oi = $db->prepare("SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
        $oi->execute([$orderId]);
        $orderItems = $oi->fetchAll();
    }
}

$statusColors = ['pending'=>'warning','processing'=>'info','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'];

require_once 'includes/header.php';
?>

        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">My Orders</li>
                </ul>
            </div>
        </div>

        <div class="container py-5">
            <div class="row">
                <div class="col-md-3">
                    <div class="list-group shadow-sm">
                        <a href="profile.php" class="list-group-item list-group-item-action">
                            <i class="fa fa-user"></i> My Profile
                        </a>
                        <a href="orders.php" class="list-group-item list-group-item-action active">
                            <i class="fa fa-shopping-bag"></i> My Orders
                        </a>
                        <a href="logout.php" class="list-group-item list-group-item-action text-danger">
                            <i class="fa fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>

                <div class="col-md-9">
                    <?php if ($orderDetail && $orderItems): ?>
                    <!-- Single Order Detail -->
                    <div class="card shadow">
                        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Order #<?= $orderDetail['id'] ?></h5>
                            <a href="orders.php" class="btn btn-sm btn-outline-light"><i class="fa fa-arrow-left"></i> Back</a>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Date:</strong> <?= date('d/m/Y H:i', strtotime($orderDetail['created_at'])) ?><br>
                                    <strong>Status:</strong> <span class="badge badge-<?= $statusColors[$orderDetail['status']] ?>"><?= ucfirst($orderDetail['status']) ?></span><br>
                                    <strong>Payment:</strong> <?= str_replace('_', ' ', ucfirst($orderDetail['payment_method'])) ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Ship to:</strong><br>
                                    <?= sanitize($orderDetail['first_name'].' '.$orderDetail['last_name']) ?><br>
                                    <?= sanitize($orderDetail['address']) ?>, <?= sanitize($orderDetail['city']) ?>
                                </div>
                            </div>
                            <table class="table table-bordered">
                                <thead class="thead-dark">
                                    <tr><th>Product</th><th>Image</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orderItems as $item): ?>
                                    <tr>
                                        <td><?= sanitize($item['name']) ?></td>
                                        <td><img src="<?= sanitize($item['image']) ?>" style="width:50px;height:50px;object-fit:cover;"></td>
                                        <td><?= $item['quantity'] ?></td>
                                        <td>$<?= number_format($item['unit_price'], 2) ?></td>
                                        <td>$<?= number_format($item['unit_price'] * $item['quantity'], 2) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr><td colspan="4" class="text-right font-weight-bold">Total</td><td class="text-warning font-weight-bold">$<?= number_format($orderDetail['total_amount'], 2) ?></td></tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <?php else: ?>
                    <!-- Orders List -->
                    <div class="card shadow">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="fa fa-shopping-bag"></i> My Orders (<?= count($orders) ?>)</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($orders)): ?>
                            <div class="text-center py-5">
                                <i class="fa fa-box-open fa-3x text-muted mb-3"></i>
                                <h5>No orders yet.</h5>
                                <a href="products.php" class="btn btn-warning mt-2">Start Shopping</a>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr><th>#</th><th>Date</th><th>Total</th><th>Status</th><th>Action</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><?= $order['id'] ?></td>
                                            <td><?= date('d/m/Y', strtotime($order['created_at'])) ?></td>
                                            <td>$<?= number_format($order['total_amount'], 2) ?></td>
                                            <td><span class="badge badge-<?= $statusColors[$order['status']] ?>"><?= ucfirst($order['status']) ?></span></td>
                                            <td><a href="orders.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-dark">View Details</a></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

<?php require_once 'includes/footer.php'; ?>
