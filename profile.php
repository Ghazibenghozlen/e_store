<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();
$db = getDB();

$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$errors = $success = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName  = sanitize($_POST['last_name']  ?? '');
    $phone     = sanitize($_POST['phone']      ?? '');
    $address   = sanitize($_POST['address']    ?? '');
    $city      = sanitize($_POST['city']       ?? '');

    $newPass = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $current = $_POST['current_password'] ?? '';

    if (!$firstName) $errors[] = 'First name is required.';
    if (!$lastName)  $errors[] = 'Last name is required.';

    // Password change
    if ($newPass || $current) {
        if (!password_verify($current, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($newPass !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }
    }

    if (empty($errors)) {
        if ($newPass) {
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET first_name=?,last_name=?,phone=?,address=?,city=?,password=? WHERE id=?")
               ->execute([$firstName, $lastName, $phone, $address, $city, $hash, $_SESSION['user_id']]);
        } else {
            $db->prepare("UPDATE users SET first_name=?,last_name=?,phone=?,address=?,city=? WHERE id=?")
               ->execute([$firstName, $lastName, $phone, $address, $city, $_SESSION['user_id']]);
        }
        $_SESSION['username'] = $user['username'];
        setFlash('success', 'Profile updated successfully!');
        redirect('profile.php');
    }
}

require_once 'includes/header.php';
?>

        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">My Profile</li>
                </ul>
            </div>
        </div>

        <div class="container py-5">
            <div class="row">
                <!-- Sidebar nav -->
                <div class="col-md-3">
                    <div class="list-group shadow-sm">
                        <a href="profile.php" class="list-group-item list-group-item-action active">
                            <i class="fa fa-user"></i> My Profile
                        </a>
                        <a href="orders.php" class="list-group-item list-group-item-action">
                            <i class="fa fa-shopping-bag"></i> My Orders
                        </a>
                        <a href="logout.php" class="list-group-item list-group-item-action text-danger">
                            <i class="fa fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>

                <!-- Form -->
                <div class="col-md-9">
                    <div class="card shadow">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="fa fa-user-edit"></i> Edit Profile</h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
                            </div>
                            <?php endif; ?>

                            <form method="POST" action="profile.php">
                                <h6 class="text-muted mb-3">Personal Information</h6>
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>First Name *</label>
                                        <input type="text" name="first_name" class="form-control"
                                               value="<?= sanitize($_POST['first_name'] ?? $user['first_name']) ?>" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Last Name *</label>
                                        <input type="text" name="last_name" class="form-control"
                                               value="<?= sanitize($_POST['last_name'] ?? $user['last_name']) ?>" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Username</label>
                                        <input type="text" class="form-control" value="<?= sanitize($user['username']) ?>" disabled>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Email</label>
                                        <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Phone</label>
                                        <input type="text" name="phone" class="form-control"
                                               value="<?= sanitize($_POST['phone'] ?? $user['phone'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>City</label>
                                        <input type="text" name="city" class="form-control"
                                               value="<?= sanitize($_POST['city'] ?? $user['city'] ?? '') ?>">
                                    </div>
                                    <div class="col-12 form-group">
                                        <label>Address</label>
                                        <input type="text" name="address" class="form-control"
                                               value="<?= sanitize($_POST['address'] ?? $user['address'] ?? '') ?>">
                                    </div>
                                </div>

                                <hr>
                                <h6 class="text-muted mb-3">Change Password <small>(leave blank to keep current)</small></h6>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Current Password</label>
                                        <input type="password" name="current_password" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>New Password</label>
                                        <input type="password" name="new_password" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control">
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-warning btn-lg">
                                    <i class="fa fa-save"></i> Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<?php require_once 'includes/footer.php'; ?>
