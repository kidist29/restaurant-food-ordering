<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Edit Food';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM foods WHERE id = ?");
$stmt->execute([$id]);
$food = $stmt->fetch();

if (!$food) {
    set_flash('error', 'Food item not found.');
    redirect('/admin/foods.php');
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$errors = [];
$old = [
    'name' => $food['name'],
    'category_id' => $food['category_id'],
    'description' => $food['description'],
    'price' => $food['price'],
    'stock' => $food['stock'],
    'image_url' => $food['image'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['name']        = trim($_POST['name'] ?? '');
    $old['category_id'] = (int)($_POST['category_id'] ?? 0);
    $old['description'] = trim($_POST['description'] ?? '');
    $old['price']        = trim($_POST['price'] ?? '');
    $old['stock']        = (int)($_POST['stock'] ?? 0);
    $old['image_url']    = trim($_POST['image_url'] ?? $food['image']);
    $is_featured  = isset($_POST['is_featured']) ? 1 : 0;
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    if ($old['name'] === '') $errors[] = 'Food name is required.';
    if ($old['category_id'] <= 0) $errors[] = 'Please select a category.';
    if (!is_numeric($old['price']) || $old['price'] <= 0) $errors[] = 'Please enter a valid price.';

    $image_path = $old['image_url'] ?: $food['image'];

    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed. Please try again.';
        } elseif (!in_array($ext, $allowed_ext, true)) {
            $errors[] = 'Invalid image type. Only JPG, PNG and WEBP are allowed.';
        } elseif ($file['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Image must be smaller than 3MB.';
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            if (!in_array($mime, $allowed_mime, true)) {
                $errors[] = 'Invalid image file.';
            } else {
                $upload_dir = ROOT_PATH . '/assets/images/foods/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $filename = 'food_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $image_path = BASE_URL . '/assets/images/foods/' . $filename;
                } else {
                    $errors[] = 'Could not save the uploaded image.';
                }
            }
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE foods SET category_id=?, name=?, description=?, price=?, image=?, stock=?, is_available=?, is_featured=? WHERE id=?");
        $upd->execute([
            $old['category_id'], $old['name'], $old['description'], $old['price'],
            $image_path, $old['stock'], $is_available, $is_featured, $id,
        ]);
        set_flash('success', 'Food item updated successfully.');
        redirect('/admin/foods.php');
    }
} else {
    $is_available = $food['is_available'];
    $is_featured = $food['is_featured'];
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="dash-card" style="max-width:760px;">
  <?php if (!empty($errors)): ?>
    <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div></div>
  <?php endif; ?>

  <div class="d-flex gap-2" style="align-items:center;margin-bottom:20px;">
    <img src="<?= e($food['image']) ?>" class="img-thumb" style="width:70px;height:70px;" alt="">
    <div><strong><?= e($food['name']) ?></strong><div class="form-note">Currently listed image</div></div>
  </div>

  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group">
        <label>Food Name <span class="required">*</span></label>
        <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
      </div>
      <div class="form-group">
        <label>Category <span class="required">*</span></label>
        <select name="category_id" class="form-control" required>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>" <?= $old['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" class="form-control"><?= e($old['description']) ?></textarea>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Price (<?= CURRENCY ?>) <span class="required">*</span></label>
        <input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= e($old['price']) ?>" required>
      </div>
      <div class="form-group">
        <label>Stock Quantity</label>
        <input type="number" min="0" name="stock" class="form-control" value="<?= e($old['stock']) ?>">
      </div>
    </div>

    <div class="form-group">
      <label>Replace Image (optional, JPG/PNG/WEBP, max 3MB)</label>
      <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="form-group">
      <label>...or update Image URL</label>
      <input type="text" name="image_url" class="form-control" value="<?= e($old['image_url']) ?>">
    </div>

    <div class="form-group d-flex gap-2" style="align-items:center;">
      <input type="checkbox" name="is_available" id="is_available" <?= $is_available ? 'checked' : '' ?> style="width:18px;height:18px;">
      <label for="is_available" style="margin:0;">Available for order</label>
    </div>
    <div class="form-group d-flex gap-2" style="align-items:center;">
      <input type="checkbox" name="is_featured" id="is_featured" <?= $is_featured ? 'checked' : '' ?> style="width:18px;height:18px;">
      <label for="is_featured" style="margin:0;">Feature on homepage</label>
    </div>

    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-gold">Update Food Item</button>
      <a href="<?= BASE_URL ?>/admin/foods.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
