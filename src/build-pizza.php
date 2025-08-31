<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'classes/User.php';

startSession();

$database = new Database();
$db = $database->getConnection();

// fetch available ingredients
$ingredients_query = "SELECT * FROM ingredients WHERE is_available = 1 ORDER BY category, name";
$ingredients_stmt  = $db->prepare($ingredients_query);
$ingredients_stmt->execute();
$all_ingredients   = $ingredients_stmt->fetchAll(PDO::FETCH_ASSOC);

// group by category
$ingredients = [];
foreach ($all_ingredients as $ingredient) {
    $ingredients[$ingredient['category']][] = $ingredient;
}
?>

<?php include 'header.php'; ?>

<main style="margin-top: 70px; padding: 40px 20px;">
  <div class="container">
    <h1><i class="fas fa-magic"></i> Build Your Pizza</h1>
    <p>Pick your size, choose your favorites, and we’ll craft it fresh.</p>

    <div class="pizza-builder" style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem; margin-top: 2rem;">
      <div class="builder-steps">
        <!-- Step 1: Size -->
        <div class="card" style="margin-bottom: 2rem;">
          <div class="card-header">
            <h3 style="margin:0;"><span class="step-number">1</span> Choose Your Size</h3>
          </div>
          <div class="card-body">
            <div class="size-options" style="display:grid; grid-template-columns: repeat(3, 1fr); gap:1rem;">
              <label class="size-option" style="display:block; padding:1rem; border:2px solid #ddd; border-radius:8px; text-align:center; cursor:pointer;">
                <input type="radio" name="pizza_size" value="small" data-price="12.90" style="margin-bottom:0.5rem;">
                <div style="font-weight:600;">Small (10")</div>
                <div class="price-accent">Rs 12.90</div>
              </label>
              <label class="size-option" style="display:block; padding:1rem; border:2px solid #ddd; border-radius:8px; text-align:center; cursor:pointer;">
                <input type="radio" name="pizza_size" value="medium" data-price="16.90" checked style="margin-bottom:0.5rem;">
                <div style="font-weight:600;">Medium (12")</div>
                <div class="price-accent">Rs 16.90</div>
              </label>
              <label class="size-option" style="display:block; padding:1rem; border:2px solid #ddd; border-radius:8px; text-align:center; cursor:pointer;">
                <input type="radio" name="pizza_size" value="large" data-price="20.90" style="margin-bottom:0.5rem;">
                <div style="font-weight:600;">Large (14")</div>
                <div class="price-accent">Rs 20.90</div>
              </label>
            </div>
          </div>
        </div>

        <!-- Step 2: Crust -->
        <div class="card" style="margin-bottom: 2rem;">
          <div class="card-header">
            <h3 style="margin:0;"><span class="step-number">2</span> Choose Your Crust</h3>
          </div>
          <div class="card-body">
            <div class="ingredient-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem;">
              <?php if (!empty($ingredients['crust'])): ?>
                <?php foreach ($ingredients['crust'] as $crust): ?>
                  <label class="ingredient-option" style="display:flex; align-items:center; padding:1rem; border:2px solid #ddd; border-radius:8px; cursor:pointer;">
                    <input
                      type="radio"
                      name="crust"
                      value="<?php echo (int)$crust['ingredient_id']; ?>"
                      data-price="<?php echo (float)$crust['price']; ?>"
                      data-name="<?php echo htmlspecialchars($crust['name']); ?>"
                      <?php echo ($crust['name'] === 'Classic Crust') ? 'checked' : ''; ?>
                      style="margin-right:0.5rem;"
                    >
                    <div style="flex:1;">
                      <div style="font-weight:600;"><?php echo htmlspecialchars($crust['name']); ?></div>
                      <div class="price-accent">
                        <?php echo ($crust['price'] > 0) ? '+' . formatCurrency($crust['price']) : 'Free'; ?>
                      </div>
                    </div>
                  </label>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Step 3: Sauce -->
        <div class="card" style="margin-bottom: 2rem;">
          <div class="card-header">
            <h3 style="margin:0;"><span class="step-number">3</span> Choose Your Sauce</h3>
          </div>
          <div class="card-body">
            <div class="ingredient-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem;">
              <?php if (!empty($ingredients['sauce'])): ?>
                <?php foreach ($ingredients['sauce'] as $sauce): ?>
                  <label class="ingredient-option" style="display:flex; align-items:center; padding:1rem; border:2px solid #ddd; border-radius:8px; cursor:pointer;">
                    <input
                      type="radio"
                      name="sauce"
                      value="<?php echo (int)$sauce['ingredient_id']; ?>"
                      data-price="<?php echo (float)$sauce['price']; ?>"
                      data-name="<?php echo htmlspecialchars($sauce['name']); ?>"
                      <?php echo ($sauce['name'] === 'Tomato Base') ? 'checked' : ''; ?>
                      style="margin-right:0.5rem;"
                    >
                    <div style="flex:1;">
                      <div style="font-weight:600;"><?php echo htmlspecialchars($sauce['name']); ?></div>
                      <div class="price-accent">
                        <?php echo ($sauce['price'] > 0) ? '+' . formatCurrency($sauce['price']) : 'Free'; ?>
                      </div>
                    </div>
                  </label>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Step 4: Cheese -->
        <div class="card" style="margin-bottom: 2rem;">
          <div class="card-header">
            <h3 style="margin:0;"><span class="step-number">4</span> Choose Your Cheese</h3>
          </div>
          <div class="card-body">
            <div class="ingredient-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem;">
              <?php if (!empty($ingredients['cheese'])): ?>
                <?php foreach ($ingredients['cheese'] as $cheese): ?>
                  <label class="ingredient-option" style="display:flex; align-items:center; padding:1rem; border:2px solid #ddd; border-radius:8px; cursor:pointer;">
                    <input
                      type="radio"
                      name="cheese"
                      value="<?php echo (int)$cheese['ingredient_id']; ?>"
                      data-price="<?php echo (float)$cheese['price']; ?>"
                      data-name="<?php echo htmlspecialchars($cheese['name']); ?>"
                      <?php echo ($cheese['name'] === 'Mozzarella') ? 'checked' : ''; ?>
                      style="margin-right:0.5rem;"
                    >
                    <div style="flex:1;">
                      <div style="font-weight:600;"><?php echo htmlspecialchars($cheese['name']); ?></div>
                      <div class="price-accent">
                        <?php
                          echo ($cheese['price'] > 0)
                            ? '+' . formatCurrency($cheese['price'])
                            : (($cheese['price'] < 0) ? formatCurrency($cheese['price']) : 'Free');
                        ?>
                      </div>
                    </div>
                  </label>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Step 5: Toppings -->
        <div class="card" style="margin-bottom: 2rem;">
          <div class="card-header">
            <h3 style="margin:0;"><span class="step-number">5</span> Choose Your Toppings</h3>
            <p style="margin:0; color:#666; font-size:0.9rem;">Pick as many as you like</p>
          </div>
          <div class="card-body">
            <h4 style="margin-bottom:1rem; color:#1e88e5;">Meat Toppings</h4>
            <div class="ingredient-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:2rem;">
              <?php if (!empty($ingredients['meat'])): ?>
                <?php foreach ($ingredients['meat'] as $meat): ?>
                  <label class="ingredient-option" style="display:flex; align-items:center; padding:1rem; border:2px solid #ddd; border-radius:8px; cursor:pointer;">
                    <input
                      type="checkbox"
                      name="toppings[]"
                      value="<?php echo (int)$meat['ingredient_id']; ?>"
                      data-price="<?php echo (float)$meat['price']; ?>"
                      data-name="<?php echo htmlspecialchars($meat['name']); ?>"
                      style="margin-right:0.5rem;"
                    >
                    <div style="flex:1;">
                      <div style="font-weight:600;"><?php echo htmlspecialchars($meat['name']); ?></div>
                      <div class="price-accent">+<?php echo formatCurrency($meat['price']); ?></div>
                    </div>
                  </label>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <h4 style="margin-bottom:1rem; color:#1e88e5;">Vegetable Toppings</h4>
            <div class="ingredient-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem;">
              <?php if (!empty($ingredients['vegetable'])): ?>
                <?php foreach ($ingredients['vegetable'] as $vegetable): ?>
                  <label class="ingredient-option" style="display:flex; align-items:center; padding:1rem; border:2px solid #ddd; border-radius:8px; cursor:pointer;">
                    <input
                      type="checkbox"
                      name="toppings[]"
                      value="<?php echo (int)$vegetable['ingredient_id']; ?>"
                      data-price="<?php echo (float)$vegetable['price']; ?>"
                      data-name="<?php echo htmlspecialchars($vegetable['name']); ?>"
                      style="margin-right:0.5rem;"
                    >
                    <div style="flex:1;">
                      <div style="font-weight:600;"><?php echo htmlspecialchars($vegetable['name']); ?></div>
                      <div class="price-accent">+<?php echo formatCurrency($vegetable['price']); ?></div>
                      <?php if (!empty($vegetable['is_vegan'])): ?>
                        <span class="badge badge-success" style="font-size:0.7rem;">Vegan</span>
                      <?php endif; ?>
                    </div>
                  </label>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Instructions -->
        <div class="card">
          <div class="card-header">
            <h3 style="margin:0;"><span class="step-number">6</span> Special Instructions</h3>
          </div>
          <div class="card-body">
            <textarea id="specialInstructions" placeholder="Any notes for the kitchen?" style="width:100%; padding:1rem; border:2px solid #ddd; border-radius:8px; resize:vertical;" rows="3"></textarea>
          </div>
        </div>
      </div>

      <!-- Summary -->
      <div class="pizza-summary">
        <div class="card" style="position:sticky; top:2rem;">
          <div class="card-header">
            <h3 style="margin:0;">Your Custom Pizza</h3>
          </div>
          <div class="card-body">
            <div class="pizza-visual" style="width:200px; height:200px; border-radius:50%; background: linear-gradient(45deg, #1e88e5, #00b894); margin:0 auto 2rem; display:flex; align-items:center; justify-content:center;">
              <i class="fas fa-pizza-slice" style="font-size:4rem; color:#fff; opacity:0.9;"></i>
            </div>

            <div class="pizza-details">
              <div class="detail-item" style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                <span>Size:</span><span id="selectedSize">Medium</span>
              </div>
              <div class="detail-item" style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                <span>Crust:</span><span id="selectedCrust">Classic Crust</span>
              </div>
              <div class="detail-item" style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                <span>Sauce:</span><span id="selectedSauce">Tomato Base</span>
              </div>
              <div class="detail-item" style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                <span>Cheese:</span><span id="selectedCheese">Mozzarella</span>
              </div>
              <div class="detail-item" style="margin-bottom:1rem;">
                <span>Toppings:</span>
                <div id="selectedToppings" style="margin-top:0.5rem; font-size:0.9rem; color:#666;">None selected</div>
              </div>
            </div>

            <hr>

            <div class="price-breakdown">
              <div style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                <span>Base Price:</span><span id="basePrice">Rs 16.90</span>
              </div>
              <div style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                <span>Extras:</span><span id="extrasPrice">Rs 0.00</span>
              </div>
              <hr>
              <div style="display:flex; justify-content:space-between; font-weight:600; font-size:1.1rem;">
                <span>Total:</span><span id="totalPrice">Rs 16.90</span>
              </div>
            </div>
          </div>
          <div class="card-footer">
            <button id="addToCartBtn" class="btn btn-primary" style="width:100%;" onclick="addCustomPizzaToCart()">
              <i class="fas fa-cart-plus"></i> Add to Cart
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'footer.php'; ?>

<script src="assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  setupPizzaBuilder();
  updateCartCount();

  window.addEventListener('scroll', function () {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 50) {
      navbar.style.background = 'rgba(255,255,255,0.98)';
      navbar.style.boxShadow = '0 4px 25px rgba(0,0,0,0.15)';
    } else {
      navbar.style.background = 'rgba(255,255,255,0.95)';
      navbar.style.boxShadow = '0 4px 20px rgba(0,0,0,0.1)';
    }
  });
});

function setupPizzaBuilder() {
  document.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(input => {
    input.addEventListener('change', updatePizzaSummary);
  });
  updatePizzaSummary();
}

function updatePizzaSummary() {
  const selectedSizeInput  = document.querySelector('input[name="pizza_size"]:checked');
  const size               = selectedSizeInput ? selectedSizeInput.value : 'medium';
  const basePrice          = selectedSizeInput ? parseFloat(selectedSizeInput.dataset.price) : 16.90;

  const selectedCrustInput = document.querySelector('input[name="crust"]:checked');
  const crust              = selectedCrustInput ? selectedCrustInput.dataset.name : 'Classic Crust';
  const crustPrice         = selectedCrustInput ? parseFloat(selectedCrustInput.dataset.price) : 0;

  const selectedSauceInput = document.querySelector('input[name="sauce"]:checked');
  const sauce              = selectedSauceInput ? selectedSauceInput.dataset.name : 'Tomato Base';
  const saucePrice         = selectedSauceInput ? parseFloat(selectedSauceInput.dataset.price) : 0;

  const selectedCheeseInput = document.querySelector('input[name="cheese"]:checked');
  const cheese              = selectedCheeseInput ? selectedCheeseInput.dataset.name : 'Mozzarella';
  const cheesePrice         = selectedCheeseInput ? parseFloat(selectedCheeseInput.dataset.price) : 0;

  const selectedToppings = document.querySelectorAll('input[name="toppings[]"]:checked');
  let toppingsText = 'None selected';
  let toppingsPrice = 0;
  if (selectedToppings.length > 0) {
    const names = [];
    selectedToppings.forEach(t => { names.push(t.dataset.name); toppingsPrice += parseFloat(t.dataset.price); });
    toppingsText = names.join(', ');
  }

  document.getElementById('selectedSize').textContent   = size.charAt(0).toUpperCase() + size.slice(1);
  document.getElementById('selectedCrust').textContent  = crust;
  document.getElementById('selectedSauce').textContent  = sauce;
  document.getElementById('selectedCheese').textContent = cheese;
  document.getElementById('selectedToppings').textContent = toppingsText;

  const extrasPrice = crustPrice + saucePrice + cheesePrice + toppingsPrice;
  const totalPrice  = basePrice + extrasPrice;

  document.getElementById('basePrice').textContent   = formatCurrency(basePrice);
  document.getElementById('extrasPrice').textContent = formatCurrency(extrasPrice);
  document.getElementById('totalPrice').textContent  = formatCurrency(totalPrice);

  updateSelectionStyles();
}

function updateSelectionStyles() {
  document.querySelectorAll('.size-option').forEach(option => {
    const input = option.querySelector('input');
    if (input.checked) {
      option.style.borderColor = '#1e88e5';
      option.style.backgroundColor = '#eef6ff';
    } else {
      option.style.borderColor = '#ddd';
      option.style.backgroundColor = '#fff';
    }
  });

  document.querySelectorAll('.ingredient-option').forEach(option => {
    const input = option.querySelector('input');
    if (input.checked) {
      option.style.borderColor = '#00b894';
      option.style.backgroundColor = '#eefaf6';
    } else {
      option.style.borderColor = '#ddd';
      option.style.backgroundColor = '#fff';
    }
  });
}

function addCustomPizzaToCart() {
  if (!isUserLoggedIn()) {
    showNotification('Please log in to add items to your cart', 'warning');
    setTimeout(() => { window.location.href = 'login.php?redirect=build-pizza.php'; }, 1500);
    return;
  }

  const selectedSize   = document.querySelector('input[name="pizza_size"]:checked');
  const selectedCrust  = document.querySelector('input[name="crust"]:checked');
  const selectedSauce  = document.querySelector('input[name="sauce"]:checked');
  const selectedCheese = document.querySelector('input[name="cheese"]:checked');
  const selectedTops   = document.querySelectorAll('input[name="toppings[]"]:checked');
  const notes          = document.getElementById('specialInstructions').value;

  if (!selectedSize || !selectedCrust || !selectedSauce || !selectedCheese) {
    showNotification('Please complete your selections', 'warning');
    return;
  }

  const basePrice  = parseFloat(selectedSize.dataset.price);
  const crustPrice = parseFloat(selectedCrust.dataset.price);
  const saucePrice = parseFloat(selectedSauce.dataset.price);
  const cheesePrice= parseFloat(selectedCheese.dataset.price);

  let toppingsPrice = 0;
  const toppingNames = [];
  selectedTops.forEach(t => { toppingsPrice += parseFloat(t.dataset.price); toppingNames.push(t.dataset.name); });

  const totalPrice = basePrice + crustPrice + saucePrice + cheesePrice + toppingsPrice;

  const pizzaName = `Custom ${selectedSize.value.charAt(0).toUpperCase() + selectedSize.value.slice(1)} Pizza`;
  const customIngredients = [selectedCrust.dataset.name, selectedSauce.dataset.name, selectedCheese.dataset.name, ...toppingNames];

  const cartItem = {
    id: 'custom_' + Date.now(),
    name: pizzaName,
    price: totalPrice,
    size: selectedSize.value,
    item_type: 'pizza',
    quantity: 1,
    customIngredients: customIngredients,
    specialInstructions: notes,
    added_at: new Date().toISOString()
  };

  const cart = JSON.parse(localStorage.getItem('crustPizzaCart')) || [];
  cart.push(cartItem);
  localStorage.setItem('crustPizzaCart', JSON.stringify(cart));
  updateCartCount();

  showNotification('Your custom pizza was added to the cart', 'success');
  resetPizzaBuilder();
}

function resetPizzaBuilder() {
  document.querySelector('input[name="pizza_size"][value="medium"]').checked = true;
  const crustDef  = document.querySelector('input[name="crust"][data-name="Classic Crust"]');
  const sauceDef  = document.querySelector('input[name="sauce"][data-name="Tomato Base"]');
  const cheeseDef = document.querySelector('input[name="cheese"][data-name="Mozzarella"]');
  if (crustDef)  crustDef.checked  = true;
  if (sauceDef)  sauceDef.checked  = true;
  if (cheeseDef) cheeseDef.checked = true;

  document.querySelectorAll('input[name="toppings[]"]').forEach(t => t.checked = false);
  document.getElementById('specialInstructions').value = '';
  updatePizzaSummary();
}

function updateCartCount() {
  if (!isUserLoggedIn()) return;
  const cart = JSON.parse(localStorage.getItem('crustPizzaCart')) || [];
  const cartCount = cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
  const el = document.getElementById('cartCount');
  if (el) el.textContent = cartCount;
}

function isUserLoggedIn() {
  const logoutLink = document.querySelector('a[href="logout.php"]');
  const loginLink  = document.querySelector('a.dropdown-item[href="login.php"]');
  return logoutLink !== null && loginLink === null;
}

function showNotification(message, type = 'info') {
  document.querySelectorAll('.cart-notification').forEach(n => n.remove());
  const note = document.createElement('div');
  note.className = `cart-notification ${type}`;
  let icon = 'info-circle';
  if (type === 'success') icon = 'check-circle';
  if (type === 'error')   icon = 'exclamation-circle';
  if (type === 'warning') icon = 'exclamation-triangle';
  note.innerHTML = `<i class="fas fa-${icon}"></i> ${message}`;
  document.body.appendChild(note);
  setTimeout(() => {
    note.classList.add('slide-out');
    setTimeout(() => { if (note.parentElement) note.remove(); }, 300);
  }, 3000);
}

function toggleDropdown() {
  const menu = document.getElementById('dropdownMenu');
  const isOpen = menu.classList.toggle('show');
  document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', isOpen);
}

function toggleNavMenu() {
  const navMenu = document.getElementById('navMenu');
  navMenu.classList.toggle('active');
}

document.addEventListener('click', function (e) {
  const dropdown  = document.querySelector('.dropdown');
  const menu      = document.getElementById('dropdownMenu');
  const navMenu   = document.getElementById('navMenu');
  const navToggle = document.querySelector('.nav-toggle');
  if (!dropdown.contains(e.target) && !navToggle.contains(e.target)) {
    menu.classList.remove('show');
    navMenu.classList.remove('active');
    document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
  }
});

document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') {
    document.getElementById('dropdownMenu').classList.remove('show');
    document.getElementById('navMenu').classList.remove('active');
    document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
  }
});
</script>

<style>
/* theme accents for this page */
.price-accent { color:#1e88e5; font-weight:600; }

/* notifications: blue/teal instead of orange */
.cart-notification{
  position:fixed; top:100px; right:20px; color:#fff;
  padding:15px 25px; border-radius:10px; z-index:9999; font-weight:600;
  display:flex; align-items:center; gap:10px;
  background: linear-gradient(135deg, #1e88e5, #00b894);
  box-shadow: 0 8px 25px rgba(0,0,0,0.2);
  animation: slideIn .3s ease-out;
}
.cart-notification.error   { background: linear-gradient(135deg, #e53935, #c62828); }
.cart-notification.warning { background: linear-gradient(135deg, #fbc02d, #f57f17); }
.cart-notification.info    { background: linear-gradient(135deg, #42a5f5, #26c6da); }
.cart-notification.slide-out { animation: slideOut .3s ease-in; }
@keyframes slideIn { from { transform: translateX(100%); opacity:0;} to { transform:none; opacity:1;} }
@keyframes slideOut{ from { transform:none; opacity:1;} to { transform: translateX(100%); opacity:0;} }

/* step badge: blue */
.step-number{
  display:inline-block; width:30px; height:30px; border-radius:50%;
  text-align:center; line-height:30px; margin-right:.5rem; font-weight:600;
  background:#1e88e5; color:#fff;
}

/* responsive summary position */
@media (max-width: 768px){
  .pizza-builder{ grid-template-columns:1fr !important; }
  .pizza-summary{ order:-1; }
  .pizza-summary .card{ position:static !important; }
}
</style>
