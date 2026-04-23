<?php require_once 'header.php';
$db = getDB();

$stats = [
    'products'  => $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn(),
    'orders'    => $db->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'users'     => $db->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn(),
    'revenue'   => $db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'cancelled'")->fetchColumn(),
    'pending'   => $db->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
];

$recentOrders = $db->query("SELECT o.*, CONCAT(u.first_name,' ',u.last_name) AS customer 
                             FROM orders o JOIN users u ON o.user_id=u.id 
                             ORDER BY o.created_at DESC LIMIT 8")->fetchAll();

$topProducts = $db->query("SELECT p.name, p.image, p.price, COALESCE(SUM(oi.quantity),0) AS sold 
                            FROM products p 
                            LEFT JOIN order_items oi ON p.id=oi.product_id 
                            GROUP BY p.id ORDER BY sold DESC LIMIT 5")->fetchAll();
?>

<h4 class="mb-4"><i class="fa fa-tachometer-alt text-warning"></i> Dashboard</h4>

<!-- Stat Cards -->
<div class="row mb-4">
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card stat-card bg-warning text-dark text-center p-3">
            <i class="fa fa-box fa-2x mb-2"></i>
            <h4><?= $stats['products'] ?></h4><p class="mb-0">Products</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card stat-card bg-primary text-white text-center p-3">
            <i class="fa fa-shopping-bag fa-2x mb-2"></i>
            <h4><?= $stats['orders'] ?></h4><p class="mb-0">Orders</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card stat-card bg-success text-white text-center p-3">
            <i class="fa fa-users fa-2x mb-2"></i>
            <h4><?= $stats['users'] ?></h4><p class="mb-0">Clients</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card stat-card bg-info text-white text-center p-3">
            <i class="fa fa-dollar-sign fa-2x mb-2"></i>
            <h4>$<?= number_format($stats['revenue'], 0) ?></h4><p class="mb-0">Revenue</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card stat-card bg-danger text-white text-center p-3">
            <i class="fa fa-clock fa-2x mb-2"></i>
            <h4><?= $stats['pending'] ?></h4><p class="mb-0">Pending</p>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Orders -->
    <div class="col-md-8 mb-4">
        <div class="table-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0"><i class="fa fa-shopping-bag text-warning"></i> Recent Orders</h6>
                <a href="orders.php" class="btn btn-sm btn-outline-warning">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead class="thead-light">
                        <tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><?= $o['id'] ?></td>
                            <td><?= sanitize($o['customer']) ?></td>
                            <td>$<?= number_format($o['total_amount'],2) ?></td>
                            <td><span class="badge badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
                            <td><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
                            <td><a href="orders.php?id=<?= $o['id'] ?>" class="btn btn-xs btn-outline-secondary btn-sm">View</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Products -->
    <div class="col-md-4 mb-4">
        <div class="table-card p-3">
            <h6 class="mb-3"><i class="fa fa-star text-warning"></i> Top Selling Products</h6>
            <?php foreach ($topProducts as $p): ?>
            <div class="d-flex align-items-center mb-3">
                <img src="../<?= sanitize($p['image']) ?>" style="width:45px;height:45px;object-fit:cover;border-radius:6px;" class="mr-3">
                <div>
                    <div class="font-weight-bold" style="font-size:13px;"><?= sanitize($p['name']) ?></div>
                    <small class="text-muted">Sold: <?= $p['sold'] ?> | $<?= number_format($p['price'],2) ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
