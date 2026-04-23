<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$currentPage = basename($_SERVER['PHP_SELF']);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>TechShop – Admin Panel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background:#f4f6f9; }
        .sidebar { min-height:100vh; background:#1a1a2e; padding-top:20px; }
        .sidebar .brand { color:#FF6F61; font-size:22px; font-weight:700; padding:0 20px 20px; border-bottom:1px solid rgba(255,255,255,.1); margin-bottom:15px; }
        .sidebar .nav-link { color:rgba(255,255,255,.75); padding:10px 20px; border-radius:6px; margin:2px 8px; transition:.2s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background:rgba(255,111,97,.15); color:#FF6F61; }
        .sidebar .nav-link i { width:20px; }
        .main-content { padding:20px; }
        .topbar { background:#fff; padding:12px 20px; border-bottom:1px solid #dee2e6; margin-bottom:20px; border-radius:8px; box-shadow:0 1px 4px rgba(0,0,0,.05); }
        .stat-card { border-radius:10px; border:none; box-shadow:0 2px 10px rgba(0,0,0,.08); transition:.2s; }
        .stat-card:hover { transform:translateY(-3px); box-shadow:0 6px 20px rgba(0,0,0,.12); }
        .table-card { background:#fff; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,.08); }
        .badge-pending    { background:#ffc107; color:#000; }
        .badge-processing { background:#17a2b8; }
        .badge-shipped    { background:#007bff; }
        .badge-delivered  { background:#28a745; }
        .badge-cancelled  { background:#dc3545; }

        /* Theme Overrides */
        .text-warning { color: #FF6F61 !important; }
        .btn-warning { background-color: #FF6F61 !important; border-color: #FF6F61 !important; color: #fff !important; }
        .btn-warning:hover { background-color: #e56358 !important; border-color: #e56358 !important; }
        .btn-outline-warning { color: #FF6F61 !important; border-color: #FF6F61 !important; }
        .btn-outline-warning:hover { background-color: #FF6F61 !important; color: #fff !important; }
        .badge-warning { background-color: #FF6F61 !important; color: #fff !important; }
        .bg-warning { background-color: #FF6F61 !important; color: #fff !important; }

        .btn-primary { background-color: #FF6F61 !important; border-color: #FF6F61 !important; }
        .btn-primary:hover { background-color: #e56358 !important; border-color: #e56358 !important; }
        .btn-outline-primary { color: #FF6F61 !important; border-color: #FF6F61 !important; }
        .btn-outline-primary:hover { background-color: #FF6F61 !important; color: #fff !important; }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <div class="row no-gutters">

        <!-- Sidebar -->
        <div class="col-md-2 sidebar d-none d-md-block">
            <div class="brand"><i class="fa fa-store" style="color: #FF6F61;"></i> TechShop</div>
            <nav class="nav flex-column">
                <a href="index.php"    class="nav-link <?= $currentPage=='index.php'?'active':'' ?>"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
                <a href="ads.php"      class="nav-link <?= $currentPage=='ads.php'?'active':'' ?>"><i class="fa fa-image"></i> Ads & Sliders</a>
                <a href="products.php" class="nav-link <?= $currentPage=='products.php'?'active':'' ?>"><i class="fa fa-box"></i> Products</a>
                <a href="categories.php" class="nav-link <?= $currentPage=='categories.php'?'active':'' ?>"><i class="fa fa-tags"></i> Categories</a>
                <a href="orders.php"   class="nav-link <?= $currentPage=='orders.php'?'active':'' ?>"><i class="fa fa-shopping-bag"></i> Orders</a>
                <a href="users.php"    class="nav-link <?= $currentPage=='users.php'?'active':'' ?>"><i class="fa fa-users"></i> Users</a>
                <hr style="border-color:rgba(255,255,255,.1);margin:10px 20px;">
                <a href="../index.php" class="nav-link"><i class="fa fa-globe"></i> View Site</a>
                <a href="../logout.php" class="nav-link text-danger"><i class="fa fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>

        <!-- Main -->
        <div class="col-md-10 main-content">
            <div class="topbar d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-muted">Admin Panel</h6>
                <div>
                    <i class="fa fa-user-shield" style="color: #FF6F61;"></i>
                    <strong><?= sanitize($_SESSION['username']) ?></strong>
                </div>
            </div>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type']==='success'?'success':($flash['type']==='error'?'danger':'info') ?> alert-dismissible fade show">
                <?= sanitize($flash['message']) ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
            <?php endif; ?>
