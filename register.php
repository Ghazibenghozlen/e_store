<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) redirect('index.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName  = sanitize($_POST['last_name']  ?? '');
    $username  = sanitize($_POST['username']   ?? '');
    $email     = trim($_POST['email']          ?? '');
    $phone     = sanitize($_POST['phone']      ?? '');
    $password  = $_POST['password']            ?? '';
    $confirm   = $_POST['confirm_password']    ?? '';

    if (!$firstName)  $errors[] = 'First name is required.';
    if (!$lastName)   $errors[] = 'Last name is required.';
    if (!$username)   $errors[] = 'Username is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $db = getDB();

        // Check duplicates
        $dup = $db->prepare("SELECT id FROM users WHERE email=? OR username=?");
        $dup->execute([$email, $username]);
        if ($dup->fetch()) {
            $errors[] = 'Email or username already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins  = $db->prepare("INSERT INTO users (username, email, password, first_name, last_name, phone) VALUES (?,?,?,?,?,?)");
            $ins->execute([$username, $email, $hash, $firstName, $lastName, $phone]);
            setFlash('success', 'Account created successfully! Please login.');
            redirect('login.php');
        }
    }
}

require_once 'includes/header.php';
?>

        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Register</li>
                </ul>
            </div>
        </div>

        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-7">
                    <div class="card shadow">
                        <div class="card-header text-white text-center py-4" style="background: #FF6F61;">
                            <h4 class="mb-0 text-white"><i class="fa fa-user-plus"></i> Create an Account</h4>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
                            </div>
                            <?php endif; ?>

                            <form method="POST" action="register.php">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>First Name *</label>
                                        <input type="text" name="first_name" class="form-control"
                                               value="<?= sanitize($_POST['first_name'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Last Name *</label>
                                        <input type="text" name="last_name" class="form-control"
                                               value="<?= sanitize($_POST['last_name'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Username *</label>
                                        <input type="text" name="username" class="form-control"
                                               value="<?= sanitize($_POST['username'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Phone</label>
                                        <input type="text" name="phone" class="form-control"
                                               value="<?= sanitize($_POST['phone'] ?? '') ?>">
                                    </div>
                                    <div class="col-12 form-group">
                                        <label>Email *</label>
                                        <input type="email" name="email" class="form-control"
                                               value="<?= sanitize($_POST['email'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Password * <small class="text-muted">(min 6 chars)</small></label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Confirm Password *</label>
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-block btn-lg" style="background: #FF6F61; color: #ffffff; border-color: #FF6F61;">
                                    <i class="fa fa-user-plus"></i> Create Account
                                </button>
                            </form>

                            <hr>
                            <p class="text-center mb-0">
                                Already have an account? <a href="login.php" style="color: #FF6F61; font-weight: bold;">Login here</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<?php require_once 'includes/footer.php'; ?>
