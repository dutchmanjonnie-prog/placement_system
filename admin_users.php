<?php require 'config.php'; require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo->prepare('CALL verify_account(?)')->execute([(int)($_POST['user_id'] ?? 0)]);
    flash('Account verified.', 'ok'); header('Location: admin_users.php'); exit;
}
$rows = $pdo->query("SELECT u.id, u.email, u.role, u.verified,
  COALESCE(s.full_name, c.name, 'Administrator') AS name
  FROM users u LEFT JOIN students s ON s.user_id = u.id LEFT JOIN companies c ON c.user_id = u.id
  ORDER BY u.verified, u.created_at")->fetchAll();
$title = 'Verify accounts'; include 'header.php'; ?>
<h1>Users</h1>
<table>
  <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr></thead>
  <tbody>
<?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e(ucfirst($r['role'])) ?></td>
      <td><?php if ($r['verified']): ?>Verified<?php else: ?>
        <form method="post" action="admin_users.php"><?= csrf_field() ?>
          <input type="hidden" name="user_id" value="<?= (int)$r['id'] ?>"><button type="submit">Verify</button></form>
      <?php endif; ?></td></tr>
<?php endforeach; ?>
  </tbody>
</table>
<?php include 'footer.php'; ?>
