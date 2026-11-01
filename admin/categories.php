<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Manage Categories';

$errors = [];

/** Shared image-upload handler for both add and edit (file upload OR pasted URL) */
function handle_category_image(string $existing = ''): array {
    $image_url = trim($_POST['image_url'] ?? '');
    $image_path = $image_url ?: $existing;
    $err = null;

    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $err = 'Image upload failed. Please try again.';
        } elseif (!in_array($ext, $allowed_ext, true)) {
            $err = 'Invalid image type. Only JPG, PNG and WEBP are allowed.';
        } elseif ($file['size'] > 3 * 1024 * 1024) {
            $err = 'Image must be smaller than 3MB.';
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            if (!in_array($mime, $allowed_mime, true)) {
                $err = 'Invalid image file.';
            } else {
                $upload_dir = ROOT_PATH . '/assets/images/categories/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $filename = 'cat_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $image_path = BASE_URL . '/assets/images/categories/' . $filename;
                } else {
                    $err = 'Could not save the uploaded image.';
                }
            }
        }
    }

    return [$image_path, $err];
}

// Add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'utensils');
    if ($name === '') {
        $errors[] = 'Category name is required.';
    } else {
        $slug = slugify($name);
        $check = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
        $check->execute([$slug]);
        if ($check->fetch()) {
            $errors[] = 'A category with a similar name already exists.';
        } else {
            [$image_path, $img_err] = handle_category_image();
            if ($img_err) {
                $errors[] = $img_err;
            } else {
                try {
                    $ins = $pdo->prepare("INSERT INTO categories (name, slug, icon, image) VALUES (?, ?, ?, ?)");
                    $ins->execute([$name, $slug, $icon ?: 'utensils', $image_path ?: null]);
                    set_flash('success', 'Category added.');
                    redirect('/admin/categories.php');
                } catch (PDOException $e) {
                    error_log('Category insert failed: ' . $e->getMessage());
                    $errors[] = 'A category with a similar name already exists.';
                }
            }
        }
    }
}

// Edit category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'])) {
    verify_csrf();
    $id = (int)$_POST['category_id'];
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'utensils');
    $status = $_POST['status'] === 'inactive' ? 'inactive' : 'active';
    if ($name !== '') {
        $existing_stmt = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
        $existing_stmt->execute([$id]);
        $existing_image = $existing_stmt->fetchColumn() ?: '';

        [$image_path, $img_err] = handle_category_image($existing_image);
        if ($img_err) {
            $errors[] = $img_err;
        } else {
            $upd = $pdo->prepare("UPDATE categories SET name=?, icon=?, image=?, status=? WHERE id=?");
            $upd->execute([$name, $icon ?: 'utensils', $image_path ?: null, $status, $id]);
            set_flash('success', 'Category updated.');
            redirect('/admin/categories.php');
        }
    }
}

// Delete category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    verify_csrf();
    $id = (int)$_POST['category_id'];
    $count = $pdo->prepare("SELECT COUNT(*) c FROM foods WHERE category_id = ?");
    $count->execute([$id]);
    if ((int)$count->fetch()['c'] > 0) {
        set_flash('error', 'Cannot delete a category that still has food items. Reassign or delete those items first.');
    } else {
        $del = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $del->execute([$id]);
        set_flash('success', 'Category deleted.');
    }
    redirect('/admin/categories.php');
}

$categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM foods WHERE category_id = c.id) AS food_count
                            FROM categories c ORDER BY c.name")->fetchAll();

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 340px;gap:22px;align-items:flex-start;" class="cat-layout">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Image</th><th>Name</th><th>Foods</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $cat): ?>
          <tr>
            <td>
              <?php if ($cat['image']): ?>
                <img src="<?= e($cat['image']) ?>" class="img-thumb" style="border-radius:50%;" alt="">
              <?php else: ?>
                <i class="fa-solid fa-<?= e($cat['icon']) ?>" style="color:var(--gold-dark);font-size:18px;"></i>
              <?php endif; ?>
            </td>
            <td><strong><?= e($cat['name']) ?></strong></td>
            <td><?= (int)$cat['food_count'] ?> items</td>
            <td><span class="badge <?= $cat['status'] === 'active' ? 'badge-ready' : 'badge-cancelled' ?>"><?= e(ucfirst($cat['status'])) ?></span></td>
            <td class="action-icons">
              <button type="button" class="edit-icon" title="Edit category" aria-label="Edit <?= e($cat['name']) ?>" onclick='openEdit(<?= (int)$cat['id'] ?>, <?= json_encode($cat['name']) ?>, <?= json_encode($cat['icon']) ?>, <?= json_encode($cat['status']) ?>, <?= json_encode($cat['image']) ?>)'><i class="fa-solid fa-pen"></i></button>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this category?');">
                <?= csrf_field() ?>
                <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                <button type="submit" name="delete_category" class="delete-icon" title="Delete category" aria-label="Delete <?= e($cat['name']) ?>"><i class="fa-solid fa-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="dash-card" id="categoryFormCard">
    <h3 id="formTitle" style="margin-bottom:16px;font-size:16px;">Add New Category</h3>
    <form method="POST" id="categoryForm" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="category_id" id="categoryId" value="">
      <div class="form-group">
        <label>Category Name</label>
        <input type="text" name="name" id="categoryName" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Icon (Font Awesome name, e.g. "pizza-slice")</label>
        <input type="text" name="icon" id="categoryIcon" class="form-control" placeholder="utensils">
      </div>
      <div class="form-group">
        <label>Upload Image (optional)</label>
        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
      </div>
      <div class="form-group">
        <label>...or paste an Image URL</label>
        <input type="text" name="image_url" id="categoryImageUrl" class="form-control" placeholder="https://images.unsplash.com/...">
      </div>
      <div class="form-group" id="statusGroup" style="display:none;">
        <label>Status</label>
        <select name="status" id="categoryStatus" class="form-control">
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
      <button type="submit" name="add_category" id="submitBtn" class="btn btn-gold btn-block">Add Category</button>
      <button type="button" class="btn btn-outline btn-block mt-4" style="display:none;" id="cancelEditBtn" onclick="resetForm()">Cancel Edit</button>
    </form>
  </div>
</div>

<script>
function openEdit(id, name, icon, status, image) {
  document.getElementById('formTitle').textContent = 'Edit Category';
  document.getElementById('categoryId').value = id;
  document.getElementById('categoryName').value = name;
  document.getElementById('categoryIcon').value = icon;
  document.getElementById('categoryImageUrl').value = image || '';
  document.getElementById('categoryStatus').value = status;
  document.getElementById('statusGroup').style.display = 'block';
  document.getElementById('submitBtn').name = 'edit_category';
  document.getElementById('submitBtn').textContent = 'Update Category';
  document.getElementById('cancelEditBtn').style.display = 'block';
  document.getElementById('categoryFormCard').scrollIntoView({ behavior: 'smooth' });
}
function resetForm() {
  document.getElementById('categoryForm').reset();
  document.getElementById('formTitle').textContent = 'Add New Category';
  document.getElementById('statusGroup').style.display = 'none';
  document.getElementById('submitBtn').name = 'add_category';
  document.getElementById('submitBtn').textContent = 'Add Category';
  document.getElementById('cancelEditBtn').style.display = 'none';
}
</script>

<style>@media (max-width: 900px){ .cat-layout { grid-template-columns: 1fr !important; } }</style>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
