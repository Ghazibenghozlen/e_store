<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

$errors = [];

// Groups of settings to manage
$adGroups = [
    'slider1' => [
        'label' => 'Main Slider 1',
        'image' => 'slider1_img',
        'h2'    => 'slider1_h2',
        'h1'    => 'slider1_h1',
        'p'     => 'slider1_p'
    ],
    'slider2' => [
        'label' => 'Main Slider 2',
        'image' => 'slider2_img',
        'h2'    => 'slider2_h2',
        'h1'    => 'slider2_h1',
        'p'     => 'slider2_p'
    ],
    'slider3' => [
        'label' => 'Main Slider 3',
        'image' => 'slider3_img',
        'h2'    => 'slider3_h2',
        'h1'    => 'slider3_h1',
        'p'     => 'slider3_p'
    ],
    'offer' => [
        'label' => 'Bottom Offer Banner',
        'image' => 'offer_img',
        'h2'    => 'offer_h2',
        'h1'    => 'offer_h1',
        'p'     => 'offer_p'
    ]
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($adGroups as $groupId => $keys) {
        // Save Text Fields
        foreach (['h1', 'h2', 'p'] as $type) {
            $key = $keys[$type];
            if (isset($_POST[$key])) {
                $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stmt->execute([$key, $_POST[$key]]);
            }
        }

        // Handle Image
        $imgKey = $keys['image'];
        $imagePath = $_POST['existing_' . $imgKey] ?? '';
        
        if (!empty($_FILES[$imgKey]['name'])) {
            $ext = strtolower(pathinfo($_FILES[$imgKey]['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp','gif'];
            if (!in_array($ext, $allowed)) {
                $errors[] = "{$adGroups[$groupId]['label']}: Invalid image format.";
            } else {
                $filename = 'img/ad-' . $imgKey . '-' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES[$imgKey]['tmp_name'], '../' . $filename)) {
                    $imagePath = $filename;
                } else {
                    $errors[] = "{$adGroups[$groupId]['label']}: Upload failed.";
                }
            }
        } else if (!empty($_POST['url_' . $imgKey])) {
            $imagePath = sanitize($_POST['url_' . $imgKey]);
        }

        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$imgKey, $imagePath]);
        }
    }
    
    if (empty($errors)) {
        setFlash('success', 'Homepage content updated successfully.');
        redirect('ads.php');
    }
}

$settings = getSettings();
require_once 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="fa fa-image text-warning"></i> Homepage Ads & Sliders</h4>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="POST" action="ads.php" enctype="multipart/form-data">
    <div class="row">
        <?php foreach ($adGroups as $groupId => $keys): ?>
            <div class="col-lg-6 mb-4">
                <div class="table-card p-4 h-100">
                    <h5 class="border-bottom pb-2 mb-3 text-warning"><?= $keys['label'] ?></h5>
                    
                    <div class="mb-3">
                        <label class="small font-weight-bold">Current Image Preview</label>
                        <?php if (!empty($settings[$keys['image']])): ?>
                            <img src="../<?= sanitize($settings[$keys['image']]) ?>" class="img-fluid rounded border shadow-sm mb-2" style="max-height: 180px; width: 100%; object-fit: cover;">
                            <input type="hidden" name="existing_<?= $keys['image'] ?>" value="<?= sanitize($settings[$keys['image']]) ?>">
                        <?php else: ?>
                            <div class="bg-light text-muted text-center py-4 rounded border mb-2">No Image Selected</div>
                        <?php endif; ?>
                        
                        <input type="file" name="<?= $keys['image'] ?>" class="form-control-file mt-2">
                        <input type="text" name="url_<?= $keys['image'] ?>" class="form-control form-control-sm mt-2" 
                               placeholder="Or enter image URL" value="<?= sanitize($settings[$keys['image']] ?? '') ?>">
                    </div>

                    <div class="form-group mt-4">
                        <label class="small font-weight-bold">Subtitle (H2)</label>
                        <input type="text" name="<?= $keys['h2'] ?>" class="form-control" 
                               value="<?= sanitize($settings[$keys['h2']] ?? '') ?>" placeholder="e.g. Welcome to TechShop">
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold">Main Title (H1)</label>
                        <textarea name="<?= $keys['h1'] ?>" class="form-control" rows="2" 
                                  placeholder="Use <br> for new lines"><?= sanitize($settings[$keys['h1']] ?? '') ?></textarea>
                    </div>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Description Paragraph</label>
                        <textarea name="<?= $keys['p'] ?>" class="form-control" rows="3"><?= sanitize($settings[$keys['p']] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="table-card p-3 sticky-bottom shadow-lg mt-4" style="position: sticky; bottom: 20px; z-index: 100;">
        <div class="d-flex justify-content-between align-items-center">
            <span class="text-muted small"><i class="fa fa-info-circle"></i> Tip: Use high-quality landscape images for the best look.</span>
            <button type="submit" class="btn btn-warning btn-lg px-5">
                <i class="fa fa-save"></i> Save All Homepage Content
            </button>
        </div>
    </div>
</form>

<?php require_once 'footer.php'; ?>
