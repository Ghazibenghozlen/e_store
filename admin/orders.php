<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $newStatus = $_POST['status'];
    $orderId   = (int)$_POST['order_id'];
    $allowed   = ['pending','processing','shipped','delivered','cancelled'];
    if (in_array($newStatus, $allowed)) {
        $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$newStatus, $orderId]);
        setFlash('success', 'Order status updated.');
    }
    redirect('orders.php');
}

require_once 'header.php';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];

$statusColors = ['pending'=>'warning','processing'=>'info','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'];

// Single order view
if ($id) {
    $od = $db->prepare("SELECT o.*, CONCAT(u.first_name,' ',u.last_name) AS customer, u.email AS user_email 
                        FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=?");
    $od->execute([$id]);
    $order = $od->fetch();

    $oi = $db->prepare("SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
    $oi->execute([$id]);
    $items = $oi->fetchAll();
    ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fa fa-shopping-bag text-warning"></i> Order #<?= $order['id'] ?></h4>
        <a href="orders.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back</a>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="table-card p-4 mb-3">
                <h6>Order Items</h6>
                <table class="table table-bordered table-sm">
                    <thead class="thead-light"><tr><th>Image</th><th>Product</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><img src="../<?= sanitize($item['image']) ?>" style="width:45px;height:45px;object-fit:cover;border-radius:4px;"></td>
                            <td><?= sanitize($item['name']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>$<?= number_format($item['unit_price'],2) ?></td>
                            <td>$<?= number_format($item['unit_price']*$item['quantity'],2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4" class="text-right font-weight-bold">Total</td>
                        <td class="font-weight-bold text-warning">$<?= number_format($order['total_amount'],2) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="col-md-4">
            <div class="table-card p-4 mb-3">
                <h6>Customer Details</h6>
                <p><strong><?= sanitize($order['customer']) ?></strong><br>
                <?= sanitize($order['email']) ?><br>
                <?= sanitize($order['phone'] ?? '') ?></p>
                <hr>
                <h6>Shipping Address</h6>
                <p><?= sanitize($order['address']) ?><br>
                <?= sanitize($order['city']) ?> <?= sanitize($order['zip_code'] ?? '') ?></p>
                <hr>
                <h6>Payment</h6>
                <p><?= str_replace('_',' ',ucfirst($order['payment_method'])) ?></p>
                <?php if ($order['notes']): ?>
                <hr>
                <h6>Notes</h6>
                <p><?= sanitize($order['notes']) ?></p>
                <?php endif; ?>
            </div>

            <div class="table-card p-4">
                <h6>Update Status</h6>
                <span class="badge badge-<?= $order['status'] ?> mb-3 d-inline-block p-2"><?= ucfirst($order['status']) ?></span>
                <form method="POST" action="orders.php">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <div class="form-group">
                        <select name="status" class="form-control">
                            <?php foreach ($statusColors as $s => $c): ?>
                            <option value="<?=$s?>" <?= $order['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-warning btn-block"><i class="fa fa-sync"></i> Update Status</button>
                </form>
            </div>
        </div>
    </div>

    <?php
} else {
    // Orders list
    $filter = sanitize($_GET['status'] ?? '');
    $search = sanitize($_GET['search'] ?? '');
    $params = [];
    $where  = [];
    
    if ($filter) { 
        $where[] = "o.status = ?"; 
        $params[] = $filter; 
    }
    
    if ($search) {
        $where[] = "(o.id = ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
        $params[] = is_numeric($search) ? (int)$search : 0;
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $whereSql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

    $orders = $db->prepare("SELECT o.*, CONCAT(u.first_name,' ',u.last_name) AS customer 
                             FROM orders o JOIN users u ON o.user_id=u.id $whereSql ORDER BY o.created_at DESC");
    $orders->execute($params);
    $orders = $orders->fetchAll();
    ?>

    <div class="table-card p-3 mb-4">
        <form method="GET" action="orders.php" class="row align-items-end">
            <div class="col-md-4">
                <label class="small font-weight-bold">Search Order</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white border-right-0"><i class="fa fa-search text-muted"></i></span>
                    </div>
                    <input type="text" name="search" class="form-control border-left-0" placeholder="ID or Customer Name" value="<?= sanitize($search) ?>">
                </div>
            </div>
            <div class="col-md-5">
                <label class="small font-weight-bold">Filter Status</label>
                <div class="d-flex flex-wrap">
                    <a href="orders.php<?= $search ? '?search='.urlencode($search) : '' ?>" class="btn btn-sm btn-outline-secondary mr-2 mb-2 <?= !$filter?'active font-weight-bold':'' ?>">All</a>
                    <?php foreach ($statusColors as $s => $c): ?>
                    <a href="orders.php?status=<?=$s?><?= $search ? '&search='.urlencode($search) : '' ?>" 
                       class="btn btn-sm btn-outline-<?=$c?> mr-2 mb-2 <?= $filter===$s?'active font-weight-bold':'' ?>">
                        <?= ucfirst($s) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-md-3 text-right">
                <button type="submit" class="btn btn-warning btn-block mb-2">Apply Filters</button>
                <?php if ($filter || $search): ?>
                    <a href="orders.php" class="small text-danger"><i class="fa fa-times"></i> Clear all filters</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">Showing <?= count($orders) ?> Orders</h5>
    </div>

    <div class="table-card p-3">
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead class="thead-dark">
                    <tr><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?=sanitize($o['customer'])?></td>
                        <td>$<?=number_format($o['total_amount'],2)?></td>
                        <td><?=str_replace('_',' ',ucfirst($o['payment_method']))?></td>
                        <td><span class="badge badge-<?=$o['status']?>"><?=ucfirst($o['status'])?></span></td>
                        <td><?=date('d/m/Y H:i',strtotime($o['created_at']))?></td>
                        <td><a href="orders.php?id=<?=$o['id']?>" class="btn btn-sm btn-outline-dark"><i class="fa fa-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php } require_once 'footer.php'; ?>
