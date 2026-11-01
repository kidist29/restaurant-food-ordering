<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Manage Reviews';

function recalc_food_rating(PDO $pdo, $food_id) {
    $agg = $pdo->prepare("SELECT AVG(rating) avg_r, COUNT(*) cnt FROM reviews WHERE food_id = ? AND status='visible'");
    $agg->execute([$food_id]);
    $stats = $agg->fetch();
    $upd = $pdo->prepare("UPDATE foods SET avg_rating = ?, rating_count = ? WHERE id = ?");
    $upd->execute([round($stats['avg_r'] ?? 0, 2), $stats['cnt'] ?? 0, $food_id]);
}

// Toggle visibility
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_visibility'])) {
    verify_csrf();
    $id = (int)$_POST['review_id'];
    $stmt = $pdo->prepare("SELECT food_id FROM reviews WHERE id = ?");
    $stmt->execute([$id]);
    $rev = $stmt->fetch();
    if ($rev) {
        $pdo->prepare("UPDATE reviews SET status = IF(status='visible','hidden','visible') WHERE id = ?")->execute([$id]);
        recalc_food_rating($pdo, $rev['food_id']);
        set_flash('success', 'Review visibility updated.');
    }
    redirect('/admin/reviews.php');
}

// Delete review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    verify_csrf();
    $id = (int)$_POST['review_id'];
    $stmt = $pdo->prepare("SELECT food_id FROM reviews WHERE id = ?");
    $stmt->execute([$id]);
    $rev = $stmt->fetch();
    if ($rev) {
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);
        recalc_food_rating($pdo, $rev['food_id']);
        set_flash('success', 'Review deleted.');
    }
    redirect('/admin/reviews.php');
}

$reviews = $pdo->query("SELECT r.*, u.full_name, f.name AS food_name
                         FROM reviews r JOIN users u ON r.user_id = u.id JOIN foods f ON r.food_id = f.id
                         ORDER BY r.created_at DESC")->fetchAll();

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="table-wrap">
  <table>
    <thead><tr><th>Customer</th><th>Food</th><th>Rating</th><th>Comment</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($reviews as $r): ?>
        <tr>
          <td><?= e($r['full_name']) ?></td>
          <td><?= e($r['food_name']) ?></td>
          <td><?= render_stars($r['rating']) ?></td>
          <td style="max-width:280px;"><?= e($r['comment']) ?></td>
          <td><span class="badge <?= $r['status'] === 'visible' ? 'badge-ready' : 'badge-cancelled' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
          <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
          <td class="action-icons">
            <form method="POST" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" name="toggle_visibility" class="edit-icon" title="Toggle visibility" aria-label="Toggle review visibility"><i class="fa-solid fa-eye<?= $r['status'] === 'hidden' ? '-slash' : '' ?>"></i></button>
            </form>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this review?');">
              <?= csrf_field() ?>
              <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" name="delete_review" class="delete-icon" title="Delete review" aria-label="Delete review"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($reviews)): ?>
        <tr><td colspan="7" class="text-center" style="color:var(--text-muted);padding:30px;">No reviews yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
