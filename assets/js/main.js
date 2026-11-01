/* =========================================================
   GOLDEN FORK — main.js
   Handles nav toggle, user dropdown, AJAX cart, ratings, filters
   ========================================================= */

/* ---------- Global image fallback (fixes blank/broken images) ----------
   If ANY <img> on the site fails to load (broken link, offline source,
   etc.) it is automatically replaced with a themed placeholder instead
   of showing an empty/blank box. Add data-fallback="avatar" on <img>
   tags for people photos; everything else defaults to a food/dish icon. */
(function () {
  const FOOD_PLACEHOLDER = 'data:image/svg+xml;utf8,' + encodeURIComponent(`
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300">
      <rect width="400" height="300" fill="#f1ead9"/>
      <circle cx="200" cy="128" r="58" fill="#e9cd6a" opacity="0.5"/>
      <g fill="none" stroke="#a8842a" stroke-width="8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M150 95 v55 M150 95 a8 8 0 0 1 16 0 v30 M166 95 v55"/>
        <path d="M182 95 v40 a12 12 0 0 0 12 12 v13"/>
        <circle cx="238" cy="120" r="22"/>
        <path d="M238 142 v25"/>
      </g>
      <text x="200" y="205" font-family="Poppins, sans-serif" font-size="15" fill="#a8842a" text-anchor="middle">Image unavailable</text>
    </svg>`);

  const AVATAR_PLACEHOLDER = 'data:image/svg+xml;utf8,' + encodeURIComponent(`
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
      <rect width="100" height="100" fill="#14120f"/>
      <circle cx="50" cy="38" r="18" fill="#d4af37"/>
      <path d="M18 92 a32 32 0 0 1 64 0 z" fill="#d4af37"/>
    </svg>`);

  document.addEventListener('error', function (e) {
    const img = e.target;
    if (!img || img.tagName !== 'IMG' || img.dataset.fallbackApplied) return;
    img.dataset.fallbackApplied = '1';
    img.src = img.dataset.fallback === 'avatar' ? AVATAR_PLACEHOLDER : FOOD_PLACEHOLDER;
    img.style.objectFit = img.dataset.fallback === 'avatar' ? 'cover' : 'contain';
    img.style.background = '#f1ead9';
  }, true);
})();

document.addEventListener('DOMContentLoaded', function () {

  /* ---------- Mobile nav toggle ---------- */
  const navToggle = document.getElementById('navToggle');
  const mainNav = document.getElementById('mainNav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', () => {
      const isOpen = mainNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  /* ---------- User dropdown ---------- */
  const userBtn = document.getElementById('userMenuBtn');
  const userDropdown = document.getElementById('userDropdown');
  if (userBtn && userDropdown) {
    userBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      userDropdown.classList.toggle('show');
    });
    document.addEventListener('click', () => userDropdown.classList.remove('show'));
  }

  /* ---------- Auto-hide flash toast ---------- */
  const flash = document.getElementById('flashToast');
  if (flash) {
    setTimeout(() => { flash.style.transition = 'opacity .4s'; flash.style.opacity = '0'; setTimeout(() => flash.remove(), 400); }, 4000);
  }

  /* ---------- Menu filter chips (client-side show/hide) ---------- */
  const filterChips = document.querySelectorAll('.filter-chip[data-filter]');
  const foodCards = document.querySelectorAll('[data-category]');
  filterChips.forEach(chip => {
    chip.addEventListener('click', () => {
      filterChips.forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      const filter = chip.dataset.filter;
      foodCards.forEach(card => {
        card.style.display = (filter === 'all' || card.dataset.category === filter) ? '' : 'none';
      });
    });
  });

  /* ---------- Live menu search (client side) ---------- */
  const liveSearch = document.getElementById('liveSearch');
  if (liveSearch) {
    liveSearch.addEventListener('input', () => {
      const term = liveSearch.value.trim().toLowerCase();
      document.querySelectorAll('.food-card').forEach(card => {
        const name = (card.dataset.name || '').toLowerCase();
        card.closest('[data-category]').style.display = name.includes(term) ? '' : 'none';
      });
    });
  }

  /* ---------- Star input (review form) ---------- */
  const starInput = document.getElementById('starInput');
  const ratingValue = document.getElementById('ratingValue');
  if (starInput) {
    const stars = starInput.querySelectorAll('i');
    stars.forEach(star => {
      star.addEventListener('click', () => {
        const val = parseInt(star.dataset.val, 10);
        ratingValue.value = val;
        stars.forEach(s => s.classList.toggle('active', parseInt(s.dataset.val, 10) <= val));
      });
    });
  }

  /* ---------- Payment method selection styling ---------- */
  document.querySelectorAll('.payment-option').forEach(opt => {
    const input = opt.querySelector('input[type="radio"]');
    if (!input) return;
    opt.addEventListener('click', () => {
      document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
      input.checked = true;
      opt.classList.add('selected');
    });
    if (input.checked) opt.classList.add('selected');
  });

});

/* =========================================================
   AJAX CART FUNCTIONS
   Used on menu.php, food-details.php, index.php, cart.php
   ========================================================= */

const BASE = document.body.dataset.base || '';
const CSRF_TOKEN = document.body.dataset.csrf || '';

function goldFetch(url, data) {
  return fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ ...data, csrf_token: CSRF_TOKEN }),
  }).then(r => {
    if (r.status === 403) {
      showToast('error', 'Your session security check failed. Please refresh the page.');
    }
    return r.json();
  });
}

function updateCartBadge(count) {
  const badge = document.querySelector('.cart-badge');
  if (badge) {
    badge.textContent = count;
    badge.style.display = count > 0 ? 'flex' : 'none';
  } else if (count > 0) {
    const cartLink = document.querySelector('.nav-icon-link[title="Cart"]');
    if (cartLink) {
      const span = document.createElement('span');
      span.className = 'cart-badge';
      span.textContent = count;
      cartLink.appendChild(span);
    }
  }
}

function addToCart(foodId, qty = 1, btn = null) {
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>'; }
  goldFetch(`${BASE}/ajax/cart-action.php`, { action: 'add', food_id: foodId, qty: qty })
    .then(res => {
      if (res.success) {
        updateCartBadge(res.cart_count);
        showToast('success', res.message || 'Added to cart!');
      } else if (res.require_login) {
        window.location.href = `${BASE}/login.php`;
      } else {
        showToast('error', res.message || 'Could not add item.');
      }
    })
    .catch(() => showToast('error', 'Network error. Please try again.'))
    .finally(() => { if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-plus"></i>'; } });
}

function updateCartQty(foodId, qty) {
  goldFetch(`${BASE}/ajax/cart-action.php`, { action: 'update', food_id: foodId, qty: qty })
    .then(res => {
      if (!res.success) { showToast('error', res.message || 'Could not update quantity.'); return; }
      if (res.message) {
        showToast('error', res.message);
        setTimeout(() => window.location.reload(), 900);
      } else {
        window.location.reload();
      }
    });
}

function removeFromCart(foodId) {
  goldFetch(`${BASE}/ajax/cart-action.php`, { action: 'remove', food_id: foodId })
    .then(res => { if (res.success) window.location.reload(); });
}

function toggleFavorite(foodId, btn) {
  goldFetch(`${BASE}/ajax/favorite-action.php`, { food_id: foodId })
    .then(res => {
      if (res.require_login) { window.location.href = `${BASE}/login.php`; return; }
      if (res.success) {
        btn.classList.toggle('active', res.is_favorite);
        btn.querySelector('i').className = res.is_favorite ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
      }
    });
}

function showToast(type, message) {
  const existing = document.getElementById('flashToast');
  if (existing) existing.remove();
  const div = document.createElement('div');
  div.className = `flash-toast flash-${type}`;
  div.id = 'flashToast';
  div.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'}"></i><span>${message}</span><button onclick="this.parentElement.remove()">&times;</button>`;
  document.body.appendChild(div);
  setTimeout(() => div.remove(), 3500);
}
