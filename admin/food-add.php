<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Add New Food';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$errors = [];
$old = ['name' => '', 'category_id' => '', 'description' => '', 'price' => '', 'stock' => 50, 'image_url' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['name']        = trim($_POST['name'] ?? '');
    $old['category_id'] = (int)($_POST['category_id'] ?? 0);
    $old['description'] = trim($_POST['description'] ?? '');
    $old['price']        = trim($_POST['price'] ?? '');
    $old['stock']        = (int)($_POST['stock'] ?? 0);
    $old['image_url']    = trim($_POST['image_url'] ?? '');
    $is_featured  = isset($_POST['is_featured']) ? 1 : 0;
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    if ($old['name'] === '') $errors[] = 'Food name is required.';
    if ($old['category_id'] <= 0) $errors[] = 'Please select a category.';
    if (!is_numeric($old['price']) || $old['price'] <= 0) $errors[] = 'Please enter a valid price.';

    // ---- Image handling: file upload OR image URL ----
    $image_path = $old['image_url'];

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

    if (empty($image_path)) $errors[] = 'Please provide an image (upload a file or paste an image URL).';

    if (empty($errors)) {
        $slug = slugify($old['name']) . '-' . substr(uniqid(), -4);
        $ins = $pdo->prepare("INSERT INTO foods (category_id, name, slug, description, price, image, stock, is_available, is_featured)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([
            $old['category_id'], $old['name'], $slug, $old['description'], $old['price'],
            $image_path, $old['stock'], $is_available, $is_featured,
        ]);
        set_flash('success', 'Food item added successfully.');
        redirect('/admin/foods.php');
    }
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="dash-card" style="max-width:760px;">
  <?php if (!empty($errors)): ?>
    <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div></div>
  <?php endif; ?>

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
          <option value="">Select category</option>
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
      <label>Upload Image (JPG/PNG/WEBP, max 3MB)</label>
      <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="form-group">
      <label>...or paste an Image URL</label>
      <input type="text" name="image_url" class="form-control" placeholder="https://images.unsplash.com/..." value="<?= e($old['image_url']) ?>">
    </div>

    <div class="form-group d-flex gap-2" style="align-items:center;">
      <input type="checkbox" name="is_available" id="is_available" checked style="width:18px;height:18px;">
      <label for="is_available" style="margin:0;">Available for order</label>
    </div>
    <div class="form-group d-flex gap-2" style="align-items:center;">
      <input type="checkbox" name="is_featured" id="is_featured" style="width:18px;height:18px;">
      <label for="is_featured" style="margin:0;">Feature on homepage</label>
    </div>

    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-gold">Save Food Item</button>
      <a href="<?= BASE_URL ?>/admin/foods.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
