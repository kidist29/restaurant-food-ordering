<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Contact Messages';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    verify_csrf();
    $id = (int)$_POST['contact_id'];
    $pdo->prepare("UPDATE contacts SET status = 'read' WHERE id = ?")->execute([$id]);
    redirect('/admin/contacts.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_unread'])) {
    verify_csrf();
    $id = (int)$_POST['contact_id'];
    $pdo->prepare("UPDATE contacts SET status = 'new' WHERE id = ?")->execute([$id]);
    redirect('/admin/contacts.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_contact'])) {
    verify_csrf();
    $id = (int)$_POST['contact_id'];
    $pdo->prepare("DELETE FROM contacts WHERE id = ?")->execute([$id]);
    set_flash('success', 'Message deleted.');
    redirect('/admin/contacts.php');
}

$messages = $pdo->query("SELECT * FROM contacts ORDER BY created_at DESC")->fetchAll();

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($messages as $m): ?>
        <tr>
          <td><?= e($m['name']) ?></td>
          <td><?= e($m['email']) ?></td>
          <td><?= e($m['subject'] ?: '—') ?></td>
          <td style="max-width:280px;"><?= e($m['message']) ?></td>
          <td><span class="badge <?= $m['status'] === 'new' ? 'badge-pending' : 'badge-ready' ?>"><?= e(ucfirst($m['status'])) ?></span></td>
          <td><?= date('M j, Y', strtotime($m['created_at'])) ?></td>
          <td class="action-icons">
            <?php if ($m['status'] === 'new'): ?>
              <form method="POST" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="contact_id" value="<?= (int)$m['id'] ?>">
                <button type="submit" name="mark_read" class="edit-icon" title="Mark as read" aria-label="Mark as read"><i class="fa-solid fa-envelope-open"></i></button>
              </form>
            <?php else: ?>
              <form method="POST" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="contact_id" value="<?= (int)$m['id'] ?>">
                <button type="submit" name="mark_unread" class="edit-icon" title="Mark as unread" aria-label="Mark as unread"><i class="fa-solid fa-envelope"></i></button>
              </form>
            <?php endif; ?>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this message?');">
              <?= csrf_field() ?>
              <input type="hidden" name="contact_id" value="<?= (int)$m['id'] ?>">
              <button type="submit" name="delete_contact" class="delete-icon" title="Delete message" aria-label="Delete message"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($messages)): ?>
        <tr><td colspan="7" class="text-center" style="color:var(--text-muted);padding:30px;">No messages yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
