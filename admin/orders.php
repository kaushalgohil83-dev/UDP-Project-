<?php
require_once __DIR__ . '/../config/config.php';
require_admin();
$page_title = 'Orders';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verify_csrf();
    $orderId = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $tracking = trim($_POST['tracking_number'] ?? '');

    $stmt = $pdo->prepare("UPDATE orders SET status = ?, tracking_number = ? WHERE id = ?");
    $stmt->execute([$status, $tracking ?: null, $orderId]);

    $stmt = $pdo->prepare("INSERT INTO order_status_log (order_id, status) VALUES (?, ?)");
    $stmt->execute([$orderId, $status]);

    $ustmt = $pdo->prepare("SELECT user_id, order_number FROM orders WHERE id = ?");
    $ustmt->execute([$orderId]);
    $ord = $ustmt->fetch();
    if ($ord) {
        push_notification($pdo, $ord['user_id'], "Order {$ord['order_number']} is now {$status}.", "order_detail.php?id=$orderId");
    }
    redirect('admin/orders.php');
}

$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON u.id = o.user_id";
$params = [];
if ($statusFilter) { $sql .= " WHERE o.status = ?"; $params[] = $statusFilter; }
$sql .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$viewId = (int)($_GET['view'] ?? 0);
$viewOrder = null; $viewItems = [];
if ($viewId) {
    $stmt = $pdo->prepare("SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id = ?");
    $stmt->execute([$viewId]);
    $viewOrder = $stmt->fetch();
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$viewId]);
    $viewItems = $stmt->fetchAll();
}

include __DIR__ . '/includes/admin_header.php';
?>
<h1>Orders</h1>

<div style="margin-bottom:20px;">
    <?php foreach (['','pending','processing','shipped','delivered','cancelled'] as $s): ?>
        <a href="orders.php<?= $s?'?status='.$s:'' ?>" class="btn btn-sm <?= $statusFilter===$s?'btn-solid':'btn-ghost' ?>" style="margin-right:8px;"><?= $s?ucfirst($s):'All' ?></a>
    <?php endforeach; ?>
</div>

<?php if ($viewOrder): ?>
<div class="admin-card">
    <h3>Order <?= clean($viewOrder['order_number']) ?></h3>
    <p><?= clean($viewOrder['full_name']) ?> — <?= clean($viewOrder['email']) ?></p>
    <table class="data-table">
        <thead><tr><th>Item</th><th>Qty</th><th>Price</th></tr></thead>
        <tbody>
        <?php foreach ($viewItems as $it): ?>
            <tr><td><?= clean($it['product_name']) ?></td><td><?= $it['quantity'] ?></td><td><?= format_price($it['price']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <form method="post" style="margin-top:16px; display:flex; gap:10px; align-items:end;">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
        <div class="form-group" style="margin:0;">
            <label>Status</label>
            <select name="status">
                <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $viewOrder['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0;">
            <label>Tracking #</label>
            <input type="text" name="tracking_number" value="<?= clean($viewOrder['tracking_number'] ?? '') ?>">
        </div>
        <button type="submit" name="update_status" class="btn btn-solid">Update</button>
    </form>
</div>
<?php endif; ?>

<table class="data-table">
    <thead><tr><th>Order #</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td><?= clean($o['order_number']) ?></td>
            <td><?= clean($o['full_name']) ?></td>
            <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
            <td><?= format_price($o['total']) ?></td>
            <td><span class="status-pill status-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
            <td><a href="orders.php?view=<?= $o['id'] ?>" style="color:var(--gold-bright);">Manage</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="6">No orders found.</td></tr><?php endif; ?>
    </tbody>
</table>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
