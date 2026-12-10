<?php
require_once __DIR__ . '/../config/config.php';
require_admin();
$page_title = 'Users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $uid = (int)$_POST['user_id'];
    if (isset($_POST['toggle_ban'])) {
        $stmt = $pdo->prepare("UPDATE users SET status = IF(status='active','banned','active') WHERE id = ? AND role != 'admin'");
        $stmt->execute([$uid]);
    }
    redirect('admin/users.php');
}

$users = $pdo->query("
    SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
           (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.user_id = u.id AND o.status != 'cancelled') AS lifetime_value
    FROM users u WHERE u.role = 'customer' ORDER BY u.created_at DESC
")->fetchAll();

include __DIR__ . '/includes/admin_header.php';
?>
<h1>Users</h1>

<table class="data-table">
    <thead><tr><th>Name</th><th>Email</th><th>Orders</th><th>Lifetime Value</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= clean($u['full_name']) ?></td>
            <td><?= clean($u['email']) ?></td>
            <td><?= $u['order_count'] ?></td>
            <td><?= format_price($u['lifetime_value']) ?></td>
            <td><span class="status-pill <?= $u['status']==='active'?'status-delivered':'status-cancelled' ?>"><?= ucfirst($u['status']) ?></span></td>
            <td>
                <form method="post" onsubmit="return confirm('<?= $u['status']==='active'?'Ban':'Unban' ?> this user?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button type="submit" name="toggle_ban" class="btn btn-sm btn-ghost"><?= $u['status']==='active'?'Ban':'Unban' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6">No customers yet.</td></tr><?php endif; ?>
    </tbody>
</table>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
