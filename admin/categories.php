<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];

if ($action === 'delete' && $id) {
    $db->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
    setFlash('success', 'Category deleted.');
    redirect('categories.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = sanitize($_POST['name']  ?? '');
    $slug   = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
    $imagePath  = sanitize($_POST['existing_image'] ?? '');
    $editId = (int)($_POST['edit_id'] ?? 0);

    if (!$name) $errors[] = 'Name is required.';

    // Handle Image Upload
    if (!empty($_FILES['category_image']['name'])) {
        $ext   = strtolower(pathinfo($_FILES['category_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Invalid image format.';
        } else {
            $filename  = 'img/category-' . uniqid() . '.' . $ext;
            if (!move_uploaded_file($_FILES['category_image']['tmp_name'], '../' . $filename)) {
                $errors[] = 'Image upload failed. Check folder permissions.';
            } else {
                // Delete old image if it was a custom upload
                if ($editId && $imagePath && file_exists('../' . $imagePath) && strpos($imagePath, 'category-') !== false) {
                    // unlink('../' . $imagePath); // Optional: keep for safety or delete
                }
                $imagePath = $filename;
            }
        }
    } else if (isset($_POST['image_url']) && !empty($_POST['image_url'])) {
        $imagePath = sanitize($_POST['image_url']);
    }

    if (empty($errors)) {
        if ($editId) {
            $db->prepare("UPDATE categories SET name=?,slug=?,image=? WHERE id=?")->execute([$name,$slug,$imagePath,$editId]);
            setFlash('success', 'Category updated.');
        } else {
            $db->prepare("INSERT INTO categories (name,slug,image) VALUES (?,?,?)")->execute([$name,$slug,$imagePath]);
            setFlash('success', 'Category added.');
        }
        redirect('categories.php');
    }
}

require_once 'header.php';

$category  = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM categories WHERE id=?");
    $s->execute([$id]);
    $category = $s->fetch();
}

$search = sanitize($_GET['search'] ?? '');
$params = [];
$where  = "";

if ($search) {
    $where = "WHERE c.name LIKE ?";
    $params[] = "%$search%";
}

$stmt = $db->prepare("SELECT c.*, COUNT(p.id) AS product_count 
                      FROM categories c 
                      LEFT JOIN products p ON c.id=p.category_id 
                      $where 
                      GROUP BY c.id 
                      ORDER BY c.name");
$stmt->execute($params);
$categories = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="fa fa-tags text-warning"></i> Categories (<?= count($categories) ?>)</h4>
    <div class="d-flex">
        <?php if ($action === 'list'): ?>
        <form method="GET" action="categories.php" class="form-inline mr-3">
            <div class="input-group input-group-sm">
                <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= sanitize($search) ?>">
                <div class="input-group-append">
                    <button class="btn btn-warning" type="submit"><i class="fa fa-search"></i></button>
                    <?php if ($search): ?>
                        <a href="categories.php" class="btn btn-outline-danger"><i class="fa fa-times"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
        <?php endif; ?>
        <a href="categories.php?action=add" class="btn btn-warning"><i class="fa fa-plus"></i> Add Category</a>
    </div>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="table-card p-4 mb-4">
    <h5><?= $action==='edit' ? 'Edit Category' : 'Add New Category' ?></h5>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e):?><li><?=$e?></li><?php endforeach;?></ul></div><?php endif; ?>
    <form method="POST" action="categories.php" enctype="multipart/form-data">
        <?php if ($category): ?><input type="hidden" name="edit_id" value="<?=$category['id']?>"><?php endif; ?>
        <input type="hidden" name="existing_image" value="<?= sanitize($category['image'] ?? '') ?>">
        <div class="row">
            <div class="col-md-5 form-group">
                <label>Category Name *</label>
                <input type="text" name="name" class="form-control"
                       value="<?= sanitize($_POST['name'] ?? $category['name'] ?? '') ?>" required>
            </div>
            <div class="col-md-4 form-group">
                <label>Upload Image</label>
                <input type="file" name="category_image" class="form-control-file">
                <small class="text-muted">Or enter URL below</small>
            </div>
            <div class="col-md-3 form-group">
                <?php if ($category && $category['image']): ?>
                    <img src="../<?= sanitize($category['image']) ?>" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
                <?php endif; ?>
            </div>
            <div class="col-md-12 form-group">
                <label>Image URL (Optional)</label>
                <input type="text" name="image_url" class="form-control" placeholder="e.g. img/category-1.jpg"
                       value="<?= sanitize($_POST['image_url'] ?? $category['image'] ?? '') ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-warning mr-2"><i class="fa fa-save"></i> Save Category</button>
        <a href="categories.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="table-card p-3">
    <table class="table table-hover table-sm">
        <thead class="thead-dark">
            <tr><th>Name</th><th>Slug</th><th>Products</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $c): ?>
            <tr>
                <td><?=sanitize($c['name'])?></td>
                <td><code><?=sanitize($c['slug'])?></code></td>
                <td><span class="badge badge-primary"><?=$c['product_count']?></span></td>
                <td>
                    <a href="categories.php?action=edit&id=<?=$c['id']?>" class="btn btn-sm btn-primary"><i class="fa fa-edit"></i></a>
                    <a href="categories.php?action=delete&id=<?=$c['id']?>" class="btn btn-sm btn-danger"
                       onclick="return confirm('Delete category and all its products?')"><i class="fa fa-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php'; ?>
