<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isLoggedIn()) {
        $name  = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
        $email = $_SESSION['email'];
    } else {
        $name    = sanitize($_POST['name']    ?? '');
        $email   = trim($_POST['email']       ?? '');
    }
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if (!$name)    $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!$message) $errors[] = 'Message is required.';

    if (empty($errors)) {
        $db = getDB();
        $userId = isLoggedIn() ? $_SESSION['user_id'] : null;
        $db->prepare("INSERT INTO messages (user_id, name, email, subject, message) VALUES (?,?,?,?,?)")
           ->execute([$userId, $name, $email, $subject, $message]);
        setFlash('success', 'Thank you! Your message has been sent. We will reply soon.');
        redirect('contact.php');
    }
}

require_once 'includes/header.php';
?>

        <div class="breadcrumb-wrap">
            <div class="container-fluid">
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Contact Us</li>
                </ul>
            </div>
        </div>

        <div class="contact">
            <div class="container-fluid">
                <div class="section-header">
                    <h4 class="title">Contact Us</h4>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="contact-info">
                            <div class="contact-item">
                                <i class="fa fa-map-marker-alt fa-2x text-warning mb-2"></i>
                                <h5>Our Office</h5>
                                <p>123 Tech Street, Tunis, Tunisia</p>
                            </div>
                            <div class="contact-item mt-4">
                                <i class="fa fa-phone-alt fa-2x text-warning mb-2"></i>
                                <h5>Call Us</h5>
                                <p>+012-345-6789</p>
                            </div>
                            <div class="contact-item mt-4">
                                <i class="fa fa-envelope fa-2x text-warning mb-2"></i>
                                <h5>Email Us</h5>
                                <p>support@techshop.com</p>
                            </div>
                            <div class="contact-item mt-4">
                                <i class="fa fa-clock fa-2x text-warning mb-2"></i>
                                <h5>Working Hours</h5>
                                <p>Mon – Fri: 9am – 6pm</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card shadow">
                            <div class="card-body p-4">
                                <h5 class="mb-4"><i class="fa fa-paper-plane text-warning"></i> Send Us a Message</h5>

                                <?php if ($errors): ?>
                                <div class="alert alert-danger">
                                    <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
                                </div>
                                <?php endif; ?>

                                    <form method="POST" action="contact.php" class="contact-form">
                                        <div class="row">
                                            <?php if (isLoggedIn()): ?>
                                                <div class="col-12 mb-4">
                                                    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center">
                                                        <i class="fa fa-user-circle fa-2x mr-3"></i>
                                                        <div>
                                                            <strong>Sending as:</strong> <?= sanitize($_SESSION['username']) ?> 
                                                            <span class="text-muted small ml-2">(<?= sanitize($_SESSION['email']) ?>)</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="col-md-6 form-group">
                                                    <input type="text" name="name" class="form-control" placeholder="Your Name *"
                                                           value="<?= sanitize($_POST['name'] ?? '') ?>" required>
                                                </div>
                                                <div class="col-md-6 form-group">
                                                    <input type="email" name="email" class="form-control" placeholder="Your Email *"
                                                           value="<?= sanitize($_POST['email'] ?? '') ?>" required>
                                                </div>
                                            <?php endif; ?>
                                        <div class="col-12 form-group">
                                            <input type="text" name="subject" class="form-control" placeholder="Subject"
                                                   value="<?= sanitize($_POST['subject'] ?? '') ?>">
                                        </div>
                                        <div class="col-12 form-group">
                                            <textarea name="message" class="form-control" rows="6" placeholder="Your message *" required><?= sanitize($_POST['message'] ?? '') ?></textarea>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-warning btn-lg">
                                                <i class="fa fa-paper-plane"></i> Send Message
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<?php require_once 'includes/footer.php'; ?>
