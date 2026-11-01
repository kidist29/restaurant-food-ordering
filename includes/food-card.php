<?php
/**
 * Reusable food card.
 * Expects: $food (array), optional $favorite_ids (array)
 */
$is_fav = isset($favorite_ids) && in_array($food['id'], $favorite_ids);
$cat_name = $food['category_name'] ?? null;
$stock = isset($food['stock']) ? (int)$food['stock'] : null;
$in_stock = (bool)$food['is_available'] && ($stock === null || $stock > 0);
$low_stock = $in_stock && $stock !== null && $stock <= 5;
?>
<div class="food-card" data-category="<?= e($food['category_slug'] ?? '') ?>" data-name="<?= e($food['name']) ?>">
  <div class="food-card-img">
    <img src="<?= e($food['image']) ?>" alt="<?= e($food['name']) ?>" loading="lazy">
    <?php if (!$in_stock): ?>
      <span class="food-badge unavailable">Sold Out</span>
    <?php elseif ($food['is_featured']): ?>
      <span class="food-badge">Popular</span>
    <?php endif; ?>
    <button class="fav-btn <?= $is_fav ? 'active' : '' ?>" onclick="toggleFavorite(<?= (int)$food['id'] ?>, this)" title="<?= $is_fav ? 'Remove from favorites' : 'Add to favorites' ?>" aria-label="<?= $is_fav ? 'Remove from favorites' : 'Add to favorites' ?>" aria-pressed="<?= $is_fav ? 'true' : 'false' ?>">
      <i class="fa-<?= $is_fav ? 'solid' : 'regular' ?> fa-heart"></i>
    </button>
  </div>
  <div class="food-card-body">
    <?php if ($cat_name): ?><span class="food-card-cat"><?= e($cat_name) ?></span><?php endif; ?>
    <h3><a href="<?= BASE_URL ?>/food-details.php?slug=<?= e($food['slug']) ?>"><?= e($food['name']) ?></a></h3>
    <p class="food-card-desc"><?= e($food['description']) ?></p>
    <div class="food-card-rating">
      <?= render_stars($food['avg_rating']) ?>
      <span>(<?= (int)$food['rating_count'] ?>)</span>
    </div>
    <?php if ($low_stock): ?>
      <span class="food-stock-note"><i class="fa-solid fa-triangle-exclamation"></i> Only <?= $stock ?> left</span>
    <?php elseif ($in_stock): ?>
      <span class="food-stock-note in-stock"><i class="fa-solid fa-circle-check"></i> In Stock</span>
    <?php endif; ?>
    <div class="food-card-footer">
      <span class="food-price"><?= money($food['price']) ?></span>
      <button class="add-cart-btn" onclick="addToCart(<?= (int)$food['id'] ?>, 1, this)" <?= !$in_stock ? 'disabled' : '' ?> title="Add to cart" aria-label="Add <?= e($food['name']) ?> to cart">
        <i class="fa-solid fa-plus"></i>
      </button>
    </div>
  </div>
</div>
