<?php
/**
 * Menu Page - Display all available pizzas
 * Crust Pizza Online Ordering System
 */
require_once 'header.php';

// Get search and filter parameters
$search   = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : '';

// Get pizzas
$page  = 1;
$limit = 50;

$result = $pizza->getAllPizzas($page, $limit, $search, $category);
$pizzas = $result['pizzas'];

// Get categories for filter
$categories_query = "SELECT * FROM categories WHERE is_active = 1 ORDER BY name";
$categories_stmt  = $db->prepare($categories_query);
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<main style="margin-top: 70px; padding: 40px 20px;">
  <div class="container">
    <h1>Our Menu</h1>

    <!-- Search and Filter -->
    <div class="menu-filters" style="margin-bottom: 30px;">
      <form method="GET" class="filter-form" style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
        <div class="search-box">
          <input type="text" name="search" placeholder="Search pizzas..."
                 value="<?php echo htmlspecialchars($search); ?>"
                 class="form-control" style="width: 300px;">
        </div>

        <div class="category-filter">
          <select name="category" class="form-control" style="width: 200px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo $cat['category_id']; ?>" <?php echo $category == $cat['category_id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($cat['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="menu.php" class="btn btn-outline">Clear</a>
      </form>
    </div>

    <!-- Flash Messages -->
    <?php displayFlashMessages(); ?>

    <!-- Results Info -->
    <?php if (!empty($search) || !empty($category)): ?>
      <div class="results-info" style="margin-bottom: 20px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
        <?php
          $resultCount = count($pizzas);
          if (!empty($search) && !empty($category)) {
              echo "Found {$resultCount} pizza(s) matching '" . htmlspecialchars($search) . "' in selected category";
          } elseif (!empty($search)) {
              echo "Found {$resultCount} pizza(s) matching '" . htmlspecialchars($search) . "'";
          } elseif (!empty($category)) {
              $categoryName = '';
              foreach ($categories as $cat) {
                  if ($cat['category_id'] == $category) { $categoryName = $cat['name']; break; }
              }
              echo "Showing {$resultCount} pizza(s) in category: " . htmlspecialchars($categoryName);
          }
        ?>
      </div>
    <?php endif; ?>

    <!-- Pizza Grid -->
    <?php if (empty($pizzas)): ?>
      <div class="text-center" style="padding: 40px;">
        <h3>No pizzas found</h3>
        <?php if (!empty($search) || !empty($category)): ?>
          <p>Try adjusting your search or filter criteria.</p>
          <a href="menu.php" class="btn btn-primary">View All Pizzas</a>
        <?php else: ?>
          <p>No pizzas are currently available.</p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="pizza-grid">
        <?php foreach ($pizzas as $pizza_item): ?>
          <?php
            $pizza_id    = isset($pizza_item['pizza_id']) ? (int)$pizza_item['pizza_id'] : 0;
            $name        = isset($pizza_item['name']) ? htmlspecialchars($pizza_item['name']) : 'Pizza';
            $description = isset($pizza_item['description']) ? htmlspecialchars($pizza_item['description']) : 'Delicious pizza with our signature sauce and cheese.';

            // Use the same image for all pizzas
            $resolvedImage = 'assets/public/pizza3.jpg';

            $price_small  = isset($pizza_item['base_price_small'])  ? (float)$pizza_item['base_price_small']  : 15.90;
            $price_medium = isset($pizza_item['base_price_medium']) ? (float)$pizza_item['base_price_medium'] : 21.90;
            $price_large  = isset($pizza_item['base_price_large'])  ? (float)$pizza_item['base_price_large']  : 27.90;

            $category_name   = isset($pizza_item['category_name']) ? htmlspecialchars($pizza_item['category_name']) : '';
            $ingredient_list = isset($pizza_item['ingredient_list']) ? htmlspecialchars($pizza_item['ingredient_list']) : '';
            $is_featured     = !empty($pizza_item['is_featured']);
            $is_vegan        = !empty($pizza_item['is_vegan']);
          ?>
          <div class="pizza-card"
               data-price-small="<?php echo $price_small; ?>"
               data-price-medium="<?php echo $price_medium; ?>"
               data-price-large="<?php echo $price_large; ?>">

            <?php if ($is_featured): ?>
              <div class="featured-badge">Featured</div>
            <?php endif; ?>

            <div class="pizza-image">
              <img
                src="<?php echo htmlspecialchars($resolvedImage); ?>"
                alt="<?php echo $name; ?>"
                loading="lazy"
                onerror="this.onerror=null; this.src='assets/images/placeholder-pizza.jpg';">
              <?php if ($is_vegan): ?>
                <div class="vegan-badge">🌱 Vegan</div>
              <?php endif; ?>
            </div>

            <div class="pizza-info">
              <div class="pizza-header">
                <h3><?php echo $name; ?></h3>
                <?php if (!empty($category_name)): ?>
                  <span class="category-tag"><?php echo $category_name; ?></span>
                <?php endif; ?>
              </div>

              <p class="pizza-description"><?php echo $description; ?></p>

              <?php if (!empty($ingredient_list)): ?>
                <p class="ingredients"><strong>Ingredients:</strong> <?php echo $ingredient_list; ?></p>
              <?php endif; ?>

              <div class="pizza-options" style="margin-bottom: 15px;">
                <label for="size-<?php echo $pizza_id; ?>">Size:</label>
                <select id="size-<?php echo $pizza_id; ?>" class="size-selector form-control" style="width: 100%;">
                  <option value="small">Small - <?php echo formatCurrency($price_small); ?></option>
                  <option value="medium" selected>Medium - <?php echo formatCurrency($price_medium); ?></option>
                  <option value="large">Large - <?php echo formatCurrency($price_large); ?></option>
                </select>
              </div>

              <div class="current-price" style="font-size: 1.2rem; font-weight: bold; color: #ff6b35; margin-bottom: 15px;">
                <?php echo formatCurrency($price_medium); ?>
              </div>

              <div class="pizza-actions">
                <a href="pizza-details.php?id=<?php echo $pizza_id; ?>" class="btn btn-outline">View Details</a>
                <button class="btn btn-primary" onclick="addToCartFromMenu(<?php echo $pizza_id; ?>)">Add to Cart</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require_once 'footer.php'; ?>

<!-- JS lives under assets/js -->
<script src="assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  updateCartCount();
  checkBrokenImages();

  document.querySelectorAll('.size-selector').forEach(selector => {
    selector.addEventListener('change', function() {
      const card = this.closest('.pizza-card');
      const size = this.value;
      const priceElement = card.querySelector('.current-price');
      let price;
      switch (size) {
        case 'small': price = parseFloat(card.dataset.priceSmall); break;
        case 'large': price = parseFloat(card.dataset.priceLarge); break;
        default: price = parseFloat(card.dataset.priceMedium);
      }
      priceElement.textContent = formatCurrency(price);
    });
  });

  document.querySelectorAll('.btn-primary').forEach(button => {
    button.addEventListener('click', function() {
      if (this.textContent.includes('Add to Cart')) {
        const originalText = this.innerHTML;
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
        this.disabled = true;
        setTimeout(() => { this.innerHTML = originalText; this.disabled = false; }, 1000);
      }
    });
  });
});

function checkBrokenImages() {
  const images = document.querySelectorAll('.pizza-image img');
  images.forEach(img => {
    img.addEventListener('error', function() {
      if (this.src.indexOf('assets/images/placeholder-pizza.jpg') === -1) {
        this.src = 'assets/images/placeholder-pizza.jpg';
      }
    });
    if (img.naturalWidth === 0 && img.complete) {
      img.src = 'assets/images/placeholder-pizza.jpg';
    }
  });
}

function formatCurrency(amount) {
  return '$' + parseFloat(amount).toFixed(2);
}

function addToCartFromMenu(pizzaId) {
  if (!isUserLoggedIn()) {
    showNotification("Please log in to add items to your cart", "warning");
    return false;
  }

  const sizeSelector = document.getElementById(`size-${pizzaId}`);
  const size = sizeSelector.value;

  const card = sizeSelector.closest('.pizza-card');
  if (!card) {
    showNotification('Pizza details not found', 'error');
    return false;
  }

  const pizzaName = card.querySelector('h3').textContent;
  const priceData = {
    small: parseFloat(card.dataset.priceSmall),
    medium: parseFloat(card.dataset.priceMedium),
    large: parseFloat(card.dataset.priceLarge)
  };

  const cartItem = {
    pizza_id: pizzaId,
    name: pizzaName,
    size: size,
    price: priceData[size],
    quantity: 1,
    item_type: 'pizza',
    custom_ingredients: null,
    special_instructions: null
  };

  const userId = getUserId();
  if (!userId) {
    showNotification('User session not found. Please log in again.', 'error');
    return false;
  }

  const data = { ...cartItem, user_id: userId, csrf_token: getCSRFToken() };

  fetch('api/cart_api.php?action=add', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  })
  .then(response => response.json())
  .then(result => {
    if (result.success) {
      updateCartCount();
      showNotification(`${pizzaName} (${size}) added to cart!`, 'success');
    } else {
      showNotification(result.message || 'Failed to add item to cart', 'error');
    }
  })
  .catch(error => {
    showNotification('An error occurred while adding to cart', 'error');
    console.error('Error adding to cart:', error);
  });

  return true;
}

function showNotification(message, type = "info") {
  document.querySelectorAll(".cart-notification").forEach(n => n.remove());
  const n = document.createElement("div");
  n.className = `cart-notification ${type}`;
  let icon = 'info-circle';
  if (type === 'success') icon = 'check-circle';
  if (type === 'error') icon = 'exclamation-circle';
  if (type === 'warning') icon = 'exclamation-triangle';
  n.innerHTML = `<i class="fas fa-${icon}"></i> ${message}`;
  document.body.appendChild(n);
  setTimeout(() => { n.classList.add("slide-out"); setTimeout(() => { n.remove(); }, 300); }, 3000);
}

function updateCartCount() {
  const cart = JSON.parse(localStorage.getItem('crustPizzaCart')) || [];
  const cartCount = cart.reduce((t, i) => t + (i.quantity || 1), 0);
  const el = document.getElementById('cartCount');
  if (el) el.textContent = cartCount;
}

function toggleDropdown() {
  const dropdownMenu = document.getElementById('dropdownMenu');
  const isOpen = dropdownMenu.classList.toggle('show');
  document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', isOpen);
}

function toggleNavMenu() {
  const navMenu = document.getElementById('navMenu');
  navMenu.classList.toggle('active');
}

document.addEventListener('click', function(e) {
  const dropdown = document.querySelector('.dropdown');
  const dropdownMenu = document.getElementById('dropdownMenu');
  const navMenu = document.getElementById('navMenu');
  const navToggle = document.querySelector('.nav-toggle');

  if (dropdown && dropdownMenu && !dropdown.contains(e.target)) {
    dropdownMenu.classList.remove('show');
    document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
  }
  if (navMenu && navToggle && !navToggle.contains(e.target)) {
    navMenu.classList.remove('active');
  }
});

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    const dropdownMenu = document.getElementById('dropdownMenu');
    const navMenu = document.getElementById('navMenu');
    if (dropdownMenu) {
      dropdownMenu.classList.remove('show');
      document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
    }
    if (navMenu) navMenu.classList.remove('active');
  }
});

function isUserLoggedIn() {
  const userId = getUserId();
  return !!userId;
}

function getUserId() {
  const userIdMeta = document.querySelector('meta[name="user-id"]');
  return userIdMeta ? userIdMeta.getAttribute('content') : null;
}

function getCSRFToken() {
  const tokenInput = document.querySelector('input[name="csrf_token"]');
  return tokenInput ? tokenInput.value : '';
}
</script>

<style>
:root{
  --brand:#b71c1c;
  --brand-600:#a31919;
  --accent:#1b5e20;
  --ink:#1f2937;
  --muted:#6b7280;
  --line:#e5e7eb;
}
.pizza-grid{ display:grid; grid-template-columns:repeat(auto-fill, minmax(350px,1fr)); gap:30px; margin-top:30px; }
.pizza-card{ background:#fff; border-radius:15px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,.1); transition:transform .3s ease, box-shadow .3s ease; position:relative; }
.pizza-card:hover{ transform:translateY(-5px); box-shadow:0 8px 25px rgba(0,0,0,.15) }
.featured-badge{ position:absolute; top:15px; left:15px; z-index:2; background:linear-gradient(45deg, var(--brand), var(--accent)); color:#fff; padding:5px 12px; border-radius:20px; font-size:.8rem; font-weight:700; }
.pizza-image{ position:relative; height:250px; overflow:hidden; background-color:#f8f9fa; display:flex; align-items:center; justify-content:center; }
.pizza-image img{ width:100%; height:100%; object-fit:cover; transition:transform .3s ease; background: linear-gradient(90deg, #f0f0f0 25%, transparent 37%, #f0f0f0 63%); background-size: 400% 100%; }
.pizza-image img[src=""], .pizza-image img:not([src]) { animation: loading 1.5s ease-in-out infinite; }
@keyframes loading { 0% { background-position: 100% 50%; } 100% { background-position: -100% 50%; } }
.pizza-card:hover .pizza-image img{ transform:scale(1.05) }
.vegan-badge{ position:absolute; bottom:10px; right:10px; background:rgba(27,94,32,.95); color:#fff; padding:5px 10px; border-radius:15px; font-size:.8rem; font-weight:700; }

.pizza-info{ padding:25px }
.pizza-header{ display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px }
.pizza-header h3{ margin:0; color:var(--ink); font-size:1.4rem; font-weight:800 }
.category-tag{ background:#f6f7f9; color:#475569; padding:4px 8px; border-radius:10px; font-size:.8rem; white-space:nowrap; }
.pizza-description{ color:#666; margin-bottom:15px; line-height:1.5 }
.ingredients{ font-size:.9rem; color:#6b7280; margin-bottom:15px; line-height:1.5 }
.pizza-options{ margin-bottom:15px }
.current-price{ font-size:1.2rem; font-weight:800; color:var(--brand); margin-bottom:15px; }
.pizza-actions{ display:flex; gap:10px }
.pizza-actions .btn{ flex:1; text-align:center; padding:12px; border-radius:8px; font-weight:700; text-decoration:none; border:none; cursor:pointer; transition:all .25s ease; }
.btn-primary{ background:linear-gradient(45deg, var(--brand), var(--brand-600)); color:#fff; box-shadow:0 6px 18px rgba(183,28,28,.22); }
.btn-primary:hover{ transform:translateY(-2px); box-shadow:0 10px 24px rgba(183,28,28,.28) }
.btn-outline{ background:transparent; color:var(--brand); border:2px solid var(--brand); }
.btn-outline:hover{ background:var(--brand); color:#fff }
.results-info{ font-style:italic; color:#666 }
.form-control { padding:10px 15px; border:2px solid #e5e7eb; border-radius:8px; font-size:14px; transition:border-color .3s ease; }
.form-control:focus { outline:none; border-color:var(--brand); box-shadow:0 0 0 3px rgba(183, 28, 28, 0.1); }
.cart-notification{ position:fixed; top:100px; right:20px; max-width:350px; z-index:9999; background:linear-gradient(135deg, var(--accent), #174d1a); color:#fff; padding:15px 25px; border-radius:10px; box-shadow:0 8px 25px rgba(27,94,32,.35); font-weight:600; display:flex; align-items:center; gap:10px; animation:slide-in .3s ease-out; }
.cart-notification.warning{ background:linear-gradient(135deg, #c68a00, #a86f00); box-shadow:0 8px 25px rgba(200,140,0,.35); }
.cart-notification.error{ background:linear-gradient(135deg, var(--brand), #7a1515); box-shadow:0 8px 25px rgba(183,28,28,.35); }
.cart-notification i{ font-size:1.2rem }
.cart-notification.slide-out{ animation:slide-out .3s ease-in }
@keyframes slide-in{ from{transform:translateX(100%);opacity:0} to{transform:translateX(0);opacity:1} }
@keyframes slide-out{ from{transform:translateX(0);opacity:1} to{transform:translateX(100%);opacity:0} }
@media (max-width:768px){
  .pizza-grid{ grid-template-columns:1fr; gap:20px }
  .filter-form{ flex-direction:column; align-items:stretch !important }
  .search-box input, .category-filter select{ width:100% !important }
}
</style>
