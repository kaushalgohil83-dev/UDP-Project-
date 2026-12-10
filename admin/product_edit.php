<?php
require_once __DIR__ . '/../config/config.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$product = null;
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}
$page_title = $product ? 'Edit Product' : 'Add Product';
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $discount_price = $_POST['discount_price'] !== '' ? (float)$_POST['discount_price'] : null;
    $stock = (int)($_POST['stock'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0) ?: null;
    $movement = trim($_POST['movement'] ?? '');
    $case_material = trim($_POST['case_material'] ?? '');
    $strap_material = trim($_POST['strap_material'] ?? '');
    $water_resistance = trim($_POST['water_resistance'] ?? '');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $status = $_POST['status'] ?? 'active';

    if (!$name || $price <= 0) {
        $error = 'Name and a valid price are required.';
    } else {
        $slug = slugify($name) . ($product ? '' : '-' . substr(uniqid(), -4));
        $imageName = $product['image'] ?? null;

        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','webp'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imageName = $slug . '-' . time() . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . $imageName);
            } else {
                $error = 'Image must be jpg, jpeg, png, or webp.';
            }
        }

        if (!$error) {
            if ($product) {
                $stmt = $pdo->prepare("
                    UPDATE products SET name=?, brand=?, description=?, price=?, discount_price=?, stock=?,
                    category_id=?, movement=?, case_material=?, strap_material=?, water_resistance=?,
                    is_featured=?, status=?, image=? WHERE id=?
                ");
                $stmt->execute([$name,$brand,$description,$price,$discount_price,$stock,$category_id,$movement,$case_material,$strap_material,$water_resistance,$is_featured,$status,$imageName,$product['id']]);
                redirect('admin/products.php');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO products (category_id, name, slug, brand, description, price, discount_price, stock, image, movement, case_material, strap_material, water_resistance, is_featured, status)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ");
                $stmt->execute([$category_id,$name,$slug,$brand,$description,$price,$discount_price,$stock,$imageName,$movement,$case_material,$strap_material,$water_resistance,$is_featured,$status]);
                redirect('admin/products.php');
            }
        }
    }
}

include __DIR__ . '/includes/admin_header.php';
?>
<h1><?= $product ? 'Edit Product' : 'Add Product' ?></h1>

<?php if ($error): ?><div class="form-error"><?= clean($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="admin-card">
    <?= csrf_field() ?>
    <div class="grid-2">
        <div class="form-group"><label>Name</label><input type="text" name="name" required value="<?= clean($product['name'] ?? '') ?>"></div>
        <div class="form-group"><label>Brand</label><input type="text" name="brand" value="<?= clean($product['brand'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label>Description</label><textarea name="description" rows="4"><?= clean($product['description'] ?? '') ?></textarea></div>
    <div class="grid-2">
        <div class="form-group"><label>Price</label><input type="number" step="0.01" name="price" required value="<?= clean($product['price'] ?? '') ?>"></div>
        <div class="form-group"><label>Discount Price (optional)</label><input type="number" step="0.01" name="discount_price" value="<?= clean($product['discount_price'] ?? '') ?>"></div>
    </div>
    <div class="grid-2">
        <div class="form-group"><label>Stock</label><input type="number" name="stock" value="<?= clean($product['stock'] ?? 0) ?>"></div>
        <div class="form-group">
            <label>Category</label>
            <select name="category_id">
                <option value="">— None —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (($product['category_id'] ?? null)==$c['id'])?'selected':'' ?>><?= clean($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="grid-2">
        <div class="form-group"><label>Movement</label><input type="text" name="movement" value="<?= clean($product['movement'] ?? '') ?>"></div>
        <div class="form-group"><label>Case Material</label><input type="text" name="case_material" value="<?= clean($product['case_material'] ?? '') ?>"></div>
    </div>
    <div class="grid-2">
        <div class="form-group"><label>Strap Material</label><input type="text" name="strap_material" value="<?= clean($product['strap_material'] ?? '') ?>"></div>
        <div class="form-group"><label>Water Resistance</label><input type="text" name="water_resistance" value="<?= clean($product['water_resistance'] ?? '') ?>"></div>
    </div>
    <div class="form-group">
        <label>Product Image</label>
        <?php if (!empty($product['image'])): ?><img src="<?= product_image_url($product['image']) ?>" style="width:70px;height:70px;object-fit:cover;margin-bottom:10px;"><?php endif; ?>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
    </div>
    <div class="form-group">
        <label><input type="checkbox" name="is_featured" <?= !empty($product['is_featured'])?'checked':'' ?> style="width:auto;"> Feature on homepage</label>
    </div>
    <div class="form-group">
        <label>Status</label>
        <select name="status">
            <option value="active" <?= ($product['status'] ?? 'active')==='active'?'selected':'' ?>>Active</option>
            <option value="draft" <?= ($product['status'] ?? '')==='draft'?'selected':'' ?>>Draft</option>
        </select>
    </div>
    <button type="submit" class="btn btn-solid">Save Product</button>
    <a href="products.php" class="btn btn-ghost">Cancel</a>
</form>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
