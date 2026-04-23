<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) redirect('index.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $errors[] = 'All fields are required.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email']    = $user['email'];
            $_SESSION['role']     = $user['role'];
            setFlash('success', 'Welcome back, ' . $user['first_name'] . '!');
            redirect('index.php');
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}

require_once 'includes/header.php';
?>

        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Login</li>
                </ul>
            </div>
        </div>

        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-5">
                    <div class="card shadow">
                        <div class="card-header text-white text-center py-4" style="background: #FF6F61;">
                            <h4 class="mb-0 text-white"><i class="fa fa-sign-in-alt"></i> Login to TechShop</h4>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $e): ?><p class="mb-0"><?= $e ?></p><?php endforeach; ?>
                            </div>
                            <?php endif; ?>

                            <form method="POST" action="login.php">
                                <div class="form-group">
                                    <label><i class="fa fa-envelope"></i> Email Address</label>
                                    <input type="email" name="email" class="form-control"
                                           value="<?= sanitize($_POST['email'] ?? '') ?>"
                                           placeholder="you@example.com" required autofocus>
                                </div>
                                <div class="form-group">
                                    <label><i class="fa fa-lock"></i> Password</label>
                                    <input type="password" name="password" class="form-control" placeholder="Your password" required>
                                </div>
                                <button type="submit" class="btn btn-block btn-lg" style="background: #FF6F61; color: #ffffff; border-color: #FF6F61;">
                                    <i class="fa fa-sign-in-alt"></i> Login
                                </button>
                            </form>

                            <hr>
                            <p class="text-center mb-0">
                                Don't have an account? <a href="register.php" style="color: #FF6F61; font-weight: bold;">Register here</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<?php require_once 'includes/footer.php'; ?>
