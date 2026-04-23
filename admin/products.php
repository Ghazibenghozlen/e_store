<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];

// ── DELETE ──────────────────────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    $prod = $db->prepare("SELECT image FROM products WHERE id=?");
    $prod->execute([$id]);
    $row = $prod->fetch();
    if ($row && $row['image'] && file_exists('../' . $row['image'])) {
        unlink('../' . $row['image']);
    }
    $db->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
    setFlash('success', 'Product deleted.');
    redirect('products.php');
}

// ── SAVE (add / edit) ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = sanitize($_POST['name']        ?? '');
    $categoryId  = (int)($_POST['category_id']    ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $price       = (float)($_POST['price']        ?? 0);
    $oldPrice    = $_POST['old_price'] ? (float)$_POST['old_price'] : null;
    $stock       = (int)($_POST['stock']           ?? 0);
    $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
    $isActive    = isset($_POST['is_active'])   ? 1 : 0;
    $editId      = (int)($_POST['edit_id']       ?? 0);

    // Generate slug
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));

    if (!$name)        $errors[] = 'Product name is required.';
    if (!$categoryId)  $errors[] = 'Category is required.';
    if ($price <= 0)   $errors[] = 'Price must be greater than 0.';

    // Handle image upload
    $imagePath = $_POST['existing_image'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $ext   = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Invalid image format.';
        } else {
            $filename  = 'uploads/products/' . uniqid() . '.' . $ext;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], '../' . $filename)) {
                $errors[] = 'Image upload failed.';
            } else {
                // Delete old image if editing
                if ($editId && $imagePath && file_exists('../' . $imagePath)) {
                    unlink('../' . $imagePath);
                }
                $imagePath = $filename;
            }
        }
    }

    if (empty($errors)) {
        if ($editId) {
            $db->prepare("UPDATE products SET category_id=?,name=?,slug=?,description=?,price=?,old_price=?,stock=?,image=?,is_featured=?,is_active=? WHERE id=?")
               ->execute([$categoryId,$name,$slug,$description,$price,$oldPrice,$stock,$imagePath,$isFeatured,$isActive,$editId]);
            setFlash('success', 'Product updated.');
        } else {
            $db->prepare("INSERT INTO products (category_id,name,slug,description,price,old_price,stock,image,is_featured,is_active) VALUES (?,?,?,?,?,?,?,?,?,?)")
               ->execute([$categoryId,$name,$slug,$description,$price,$oldPrice,$stock,$imagePath,$isFeatured,$isActive]);
            setFlash('success', 'Product added.');
        }
        redirect('products.php');
    }
}

require_once 'header.php';

// Load product for edit
$product = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM products WHERE id=?");
    $s->execute([$id]);
    $product = $s->fetch();
}

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Filtering logic
$search = sanitize($_GET['search'] ?? '');
$catId  = (int)($_GET['category'] ?? 0);
$params = [];
$where  = [];

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($catId) {
    $where[] = "p.category_id = ?";
    $params[] = $catId;
}

$whereSql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$products = $db->prepare("SELECT p.*, c.name AS cat_name FROM products p 
                          JOIN categories c ON p.category_id=c.id 
                          $whereSql ORDER BY p.created_at DESC");
$products->execute($params);
$products = $products->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="fa fa-box text-warning"></i> Products (<?= count($products) ?>)</h4>
    <a href="products.php?action=add" class="btn btn-warning"><i class="fa fa-plus"></i> Add Product</a>
</div>

<?php if ($action === 'list'): ?>
<div class="table-card p-3 mb-4">
    <form method="GET" action="products.php" class="row align-items-end">
        <div class="col-md-4">
            <label class="small font-weight-bold">Search Products</label>
            <div class="input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white border-right-0"><i class="fa fa-search text-muted"></i></span>
                </div>
                <input type="text" name="search" class="form-control border-left-0" placeholder="Product name..." value="<?= sanitize($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <label class="small font-weight-bold">Category</label>
            <select name="category" class="form-control">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $catId == $c['id'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-warning btn-block">Filter</button>
        </div>
        <div class="col-md-2 text-right">
            <?php if ($search || $catId): ?>
                <a href="products.php" class="small text-danger d-block mb-2"><i class="fa fa-times"></i> Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ── ADD / EDIT FORM ──────────────────────────────────────────────────── -->
<div class="table-card p-4 mb-4">
    <h5 class="mb-4"><?= $action==='edit'?'Edit Product':'Add New Product' ?></h5>
    <?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e): ?><li><?=$e?></li><?php endforeach;?></ul></div>
    <?php endif; ?>
    <form method="POST" action="products.php" enctype="multipart/form-data">
        <?php if ($product): ?><input type="hidden" name="edit_id" value="<?=$product['id']?>"><?php endif; ?>
        <input type="hidden" name="existing_image" value="<?= sanitize($product['image'] ?? '') ?>">
        <div class="row">
            <div class="col-md-8">
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="name" class="form-control"
                           value="<?= sanitize($_POST['name'] ?? $product['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="4"><?= sanitize($_POST['description'] ?? $product['description'] ?? '') ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Category *</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?=$cat['id']?>"
                                <?= (($_POST['category_id'] ?? $product['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                                <?= sanitize($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Price ($) *</label>
                        <input type="number" name="price" step="0.01" min="0" class="form-control"
                               value="<?= $_POST['price'] ?? $product['price'] ?? '' ?>" required>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Old Price ($)</label>
                        <input type="number" name="old_price" step="0.01" min="0" class="form-control"
                               value="<?= $_POST['old_price'] ?? $product['old_price'] ?? '' ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" min="0" class="form-control"
                               value="<?= $_POST['stock'] ?? $product['stock'] ?? '0' ?>">
                    </div>
                    <div class="col-md-4 form-group d-flex flex-column justify-content-end">
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="featured" name="is_featured" value="1"
                                   <?= ($_POST['is_featured'] ?? $product['is_featured'] ?? 0) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="featured">Featured</label>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="active" name="is_active" value="1"
                                   <?= ($_POST['is_active'] ?? $product['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Product Image</label>
                    <input type="file" name="image" class="form-control-file" accept="image/*">
                </div>
                <?php $img = $_POST['existing_image'] ?? $product['image'] ?? ''; ?>
                <?php if ($img): ?>
                <div class="mt-2">
                    <img src="../<?= sanitize($img) ?>" style="max-width:100%;max-height:180px;object-fit:cover;border-radius:6px;" alt="Current image">
                    <small class="text-muted d-block mt-1">Current image. Upload new to replace.</small>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <button type="submit" class="btn btn-warning btn-lg mr-2">
            <i class="fa fa-save"></i> <?= $action==='edit'?'Update Product':'Add Product' ?>
        </button>
        <a href="products.php" class="btn btn-outline-secondary btn-lg">Cancel</a>
    </form>
</div>

<?php endif; ?>

<!-- ── PRODUCT LIST TABLE ─────────────────────────────────────────────────── -->
<div class="table-card p-3">
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle">
            <thead class="thead-dark">
                <tr>
                    <th>Image</th><th>Name</th><th>Category</th>
                    <th>Price</th><th>Stock</th><th>Featured</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><img src="../<?= sanitize($p['image']) ?>" style="width:50px;height:50px;object-fit:cover;border-radius:4px;"></td>
                    <td><?= sanitize($p['name']) ?></td>
                    <td><?= sanitize($p['cat_name']) ?></td>
                    <td>
                        $<?= number_format($p['price'],2) ?>
                        <?php if ($p['old_price']): ?>
                            <br><small class="text-muted" style="text-decoration:line-through;">$<?= number_format($p['old_price'],2) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($p['stock'] > 0): ?>
                            <span class="badge badge-success"><?= $p['stock'] ?></span>
                        <?php else: ?>
                            <span class="badge badge-danger">0</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $p['is_featured'] ? '<span class="badge badge-warning">Yes</span>' : '<span class="badge badge-secondary">No</span>' ?></td>
                    <td><?= $p['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?></td>
                    <td>
                        <a href="products.php?action=edit&id=<?=$p['id']?>" class="btn btn-sm btn-primary"><i class="fa fa-edit"></i></a>
                        <a href="products.php?action=delete&id=<?=$p['id']?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete this product?')"><i class="fa fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
