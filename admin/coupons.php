<?php
require_once __DIR__ . '/../config/config.php';
require_admin();
$page_title = 'Coupons';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['add_coupon'])) {
        $stmt = $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, expires_at) VALUES (?,?,?,?,?)");
        $stmt->execute([
            strtoupper(trim($_POST['code'])),
            $_POST['discount_type'],
            (float)$_POST['discount_value'],
            (float)($_POST['min_order_amount'] ?: 0),
            $_POST['expires_at'] ?: null,
        ]);
    } elseif (isset($_POST['toggle_active'])) {
        $stmt = $pdo->prepare("UPDATE coupons SET active = 1 - active WHERE id = ?");
        $stmt->execute([(int)$_POST['toggle_active']]);
    } elseif (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
        $stmt->execute([(int)$_POST['delete_id']]);
    }
    redirect('admin/coupons.php');
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();
include __DIR__ . '/includes/admin_header.php';
?>
<h1>Coupons</h1>

<div class="admin-card">
    <h3>Add Coupon</h3>
    <form method="post" class="grid-2">
        <?= csrf_field() ?>
        <div class="form-group"><label>Code</label><input type="text" name="code" required></div>
        <div class="form-group">
            <label>Type</label>
            <select name="discount_type"><option value="percent">Percent (%)</option><option value="fixed">Fixed Amount</option></select>
        </div>
        <div class="form-group"><label>Value</label><input type="number" step="0.01" name="discount_value" required></div>
        <div class="form-group"><label>Minimum Order</label><input type="number" step="0.01" name="min_order_amount" value="0"></div>
        <div class="form-group"><label>Expires</label><input type="date" name="expires_at"></div>
        <div style="align-self:end;"><button type="submit" name="add_coupon" class="btn btn-solid">Add Coupon</button></div>
    </form>
</div>

<table class="data-table">
    <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Expires</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($coupons as $c): ?>
        <tr>
            <td><?= clean($c['code']) ?></td>
            <td><?= $c['discount_type']==='percent' ? $c['discount_value'].'%' : format_price($c['discount_value']) ?></td>
            <td><?= format_price($c['min_order_amount']) ?></td>
            <td><?= $c['expires_at'] ? date('M j, Y', strtotime($c['expires_at'])) : '—' ?></td>
            <td><span class="status-pill <?= $c['active']?'status-delivered':'status-cancelled' ?>"><?= $c['active']?'Active':'Off' ?></span></td>
            <td>
                <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <button type="submit" name="toggle_active" value="<?= $c['id'] ?>" class="btn btn-sm btn-ghost"><?= $c['active']?'Disable':'Enable' ?></button>
                </form>
                <form method="post" style="display:inline;" onsubmit="return confirm('Delete this coupon?');">
                    <?= csrf_field() ?>
                    <button type="submit" name="delete_id" value="<?= $c['id'] ?>" style="background:none;border:none;color:var(--error);cursor:pointer;">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php include __DIR__ . '/includes/admin_footer.php'; ?>
