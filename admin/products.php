<?php
require_once __DIR__ . '/../config/config.php';
require_admin();
$page_title = 'Products';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([(int)$_POST['delete_id']]);
    } elseif (isset($_POST['toggle_featured'])) {
        $stmt = $pdo->prepare("UPDATE products SET is_featured = 1 - is_featured WHERE id = ?");
        $stmt->execute([(int)$_POST['toggle_featured']]);
    }
    redirect('admin/products.php');
}

$products = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.created_at DESC")->fetchAll();

include __DIR__ . '/includes/admin_header.php';
?>
<div style="display:flex; justify-content:space-between; align-items:center;">
    <h1>Products</h1>
    <a href="product_edit.php" class="btn btn-solid">+ Add Product</a>
</div>

<table class="data-table" style="margin-top:20px;">
    <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Featured</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr>
            <td><img src="<?= product_image_url($p['image']) ?>" style="width:44px;height:44px;object-fit:cover;"></td>
            <td><?= clean($p['name']) ?><br><span style="color:var(--muted); font-size:0.78rem;"><?= clean($p['brand']) ?></span></td>
            <td><?= clean($p['category_name'] ?? '—') ?></td>
            <td><?= format_price($p['price']) ?></td>
            <td><?= $p['stock'] ?></td>
            <td>
                <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <button type="submit" name="toggle_featured" value="<?= $p['id'] ?>" class="btn btn-sm btn-ghost"><?= $p['is_featured'] ? 'Yes' : 'No' ?></button>
                </form>
            </td>
            <td>
                <a href="product_edit.php?id=<?= $p['id'] ?>" style="color:var(--gold-bright); margin-right:10px;">Edit</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Delete this product?');">
                    <?= csrf_field() ?>
                    <button type="submit" name="delete_id" value="<?= $p['id'] ?>" style="background:none; border:none; color:var(--error); cursor:pointer;">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$products): ?><tr><td colspan="7">No products yet.</td></tr><?php endif; ?>
    </tbody>
</table>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
