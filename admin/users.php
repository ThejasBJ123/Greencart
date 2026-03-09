
<?php
require_once __DIR__ . '/../includes/init.php';
require_admin(); // only admin

$pageTitle = "Manage Users - GreenCart";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// Handle block/unblock
if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'block') {
        $pdo->prepare("UPDATE users SET role='blocked' WHERE id=? AND role='customer'")->execute([$id]);
    } elseif ($action === 'unblock') {
        // restore customer role
        $pdo->prepare("UPDATE users SET role='customer' WHERE id=? AND role='blocked'")->execute([$id]);
    }

    redirect('admin/users.php');
}

// Fetch users (customers only)
$users = $pdo->query("
    SELECT * FROM users 
    WHERE role='customer' OR role='blocked'
    ORDER BY id DESC
")->fetchAll();
?>

<h1 class="dashboard-header">Users Management</h1>

<div class="table-box">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>User Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($users): ?>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>

                    <td>
                        <?php if ($u['role'] === 'blocked'): ?>
                            <span class="badge blocked">Blocked</span>
                        <?php else: ?>
                            <span class="badge active">Active</span>
                        <?php endif; ?>
                    </td>

                    <td><?= $u['created_at'] ?></td>

                    <td>
                        <?php if ($u['role'] === 'blocked'): ?>
                            <a href="?action=unblock&id=<?= $u['id'] ?>" class="action-btn">Unblock</a>
                        <?php else: ?>
                            <a href="?action=block&id=<?= $u['id'] ?>" class="action-btn red">Block</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

        <?php else: ?>
            <tr><td colspan="6">No users found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
