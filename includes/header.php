<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF']);
$cartCount = getCartCount();
$wishlistCount = 0;
if (isLoggedIn()) {
    $db = getDB();
    $ws = $db->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $ws->execute([$_SESSION['user_id']]);
    $wishlistCount = $ws->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>TechShop - Online Electronics Store</title>
        <meta content="width=device-width, initial-scale=1.0" name="viewport">
        <link href="img/favicon.ico" rel="icon">
        <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400|Source+Code+Pro:700,900&display=swap" rel="stylesheet">
        <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
        <link href="lib/slick/slick.css" rel="stylesheet">
        <link href="lib/slick/slick-theme.css" rel="stylesheet">
        <link href="css/style.css" rel="stylesheet">
    </head>
    <body>
        <!-- Top bar -->
        <div class="top-bar">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6"></div>
                    <div class="col-sm-6 text-sm-right">Welcome to TechShop!</div>
                </div>
            </div>
        </div>

        <!-- Nav Bar -->
        <div class="nav">
            <div class="container-fluid">
                <nav class="navbar navbar-expand-md bg-dark navbar-dark">
                    <a href="index.php" class="navbar-brand">MENU</a>
                    <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse justify-content-between" id="navbarCollapse">
                        <div class="navbar-nav mr-auto">
                            <a href="index.php" class="nav-item nav-link <?= $currentPage=='index.php'?'active':'' ?>">Home</a>
                            <a href="products.php" class="nav-item nav-link <?= $currentPage=='products.php'?'active':'' ?>">Products</a>
                            <?php if (!isAdmin()): ?>

                            <a href="contact.php" class="nav-item nav-link <?= $currentPage=='contact.php'?'active':'' ?>">Contact Us</a>
                            <?php endif; ?>
                        </div>
                        <div class="navbar-nav ml-auto">
                            <?php if (isLoggedIn()): ?>
                                <div class="nav-item dropdown">
                                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-user"></i> <?= sanitize($_SESSION['username']) ?>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a href="profile.php" class="dropdown-item">My Profile</a>
                                        <?php if (!isAdmin()): ?>
                                        <a href="orders.php" class="dropdown-item">My Orders</a>
                                        <?php endif; ?>
                                        <?php if (isAdmin()): ?>
                                            <a href="admin/index.php" class="dropdown-item text-warning"><i class="fa fa-cog"></i> Admin Panel</a>
                                        <?php endif; ?>
                                        <div class="dropdown-divider"></div>
                                        <a href="logout.php" class="dropdown-item text-danger">Logout</a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="nav-item dropdown">
                                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">User Account</a>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a href="login.php" class="dropdown-item">Login</a>
                                        <a href="register.php" class="dropdown-item">Register</a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </nav>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="bottom-bar">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <div class="logo">
                            <a href="index.php"><img src="img/logo.png" alt="TechShop"></a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <form action="products.php" method="GET">
                            <div class="search">
                                <input type="text" name="search" placeholder="Search products..." value="<?= isset($_GET['search']) ? sanitize($_GET['search']) : '' ?>">
                                <button type="submit"><i class="fa fa-search"></i></button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-3">
                        <div class="user">
                            <?php if (!isAdmin()): ?>
                            <a href="wishlist.php" class="btn wishlist mr-2">
                                <i class="fa fa-heart"></i>
                                <span>(<?= $wishlistCount ?>)</span>
                            </a>
                            <a href="cart.php" class="btn cart">
                                <i class="fa fa-shopping-cart"></i>
                                <span>(<?= $cartCount ?>)</span>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($flash): ?>
        <div class="container-fluid mt-2">
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : 'info') ?> alert-dismissible fade show">
                <?= sanitize($flash['message']) ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        </div>
        <?php endif; ?>
