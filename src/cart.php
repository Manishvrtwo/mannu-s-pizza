<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

startSession();

if (!isLoggedIn()) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cart • Login Required • Mannu’s Pizza Nepal</title>
  <link rel="stylesheet" href="assets/css/cart.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
  <div style="position:fixed;inset:0;background:rgba(0,0,0,0.8);display:flex;align-items:center;justify-content:center;">
    <div style="background:#fff;padding:3rem;border-radius:15px;text-align:center;max-width:420px;box-shadow:0 20px 40px rgba(0,0,0,0.3);">
      <div style="color:#ff6b35;font-size:4rem;margin-bottom:1rem;"><i class="fas fa-lock"></i></div>
      <h2 style="color:#333;margin-bottom:0.75rem;">Login Required</h2>
      <p style="color:#666;margin-bottom:1.25rem;">Please sign in to view your cart. We’ll take you to the login page now.</p>
      <div style="display:flex;align-items:center;gap:10px;color:#ff6b35;"><i class="fas fa-spinner fa-spin"></i></div>
      <div style="margin-top:0.5rem;">Redirecting in <span id="countdown">3</span> seconds…</div>
    </div>
  </div>

  <script>
    (function () {
      var countdown = 3;
      var el = document.getElementById('countdown');
      var t = setInterval(function () {
        countdown--;
        if (el) el.textContent = String(countdown);
        if (countdown <= 0) {
          clearInterval(t);
          window.location.href = 'login.php?redirect=cart.php';
        }
      }, 1000);
    })();
  </script>
</body>
</html>
<?php
  exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <!-- fixed meta viewport -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Your Cart • Mannu’s Pizza Nepal</title>
  <link rel="stylesheet" href="assets/css/cart.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
  <?php include 'header.php'; ?>

  <main style="margin-top:80px;padding:40px 20px;">
    <div class="container">
      <div class="page-header">
        <h1><i class="fas fa-shopping-cart"></i> Your Cart</h1>
        <p>Review your items and head to checkout when you’re ready.</p>
      </div>

      <?php displayFlashMessages(); ?>

      <div class="cart-layout" id="cartContainer">
        <!-- Left: items -->
        <div class="cart-items-section">
          <div class="card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
              <h3 style="margin:0;"><i class="fas fa-shopping-bag"></i> Cart Items</h3>
              <button class="btn btn-outline" onclick="CrustPizza.clearCart()" style="padding:0.4rem 0.75rem;font-size:0.85rem;min-width:auto;">
                <i class="fas fa-trash"></i> Clear
              </button>
            </div>
            <div class="card-body" id="cartItems"></div>
          </div>
        </div>

        <!-- Right: summary -->
        <div class="cart-summary-section">
          <div class="card cart-summary-card">
            <div class="card-header">
              <h3 style="margin:0;"><i class="fas fa-receipt"></i> Order Summary</h3>
            </div>
            <div class="card-body">
              <div class="summary-details">
                <div class="summary-line">
                  <span>Subtotal:</span><span id="cartSubtotal">$0.00</span>
                </div>
                <div class="summary-line">
                  <span>GST (10%):</span><span id="cartTax">$0.00</span>
                </div>
                <div class="summary-line">
                  <span>Delivery Fee:</span><span id="deliveryFee">$0.00</span>
                </div>
                <div class="summary-line total-line">
                  <span><strong>Total:</strong></span><span id="cartTotal"><strong>$0.00</strong></span>
                </div>
              </div>
            </div>
            <div class="card-footer">
              <a href="checkout.php" class="btn btn-primary checkout-btn" id="checkoutBtn">
                <i class="fas fa-credit-card"></i> Proceed to Checkout
              </a>
            </div>
          </div>

          <div class="card quick-actions-card">
            <div class="card-header">
              <h4 style="margin:0;"><i class="fas fa-bolt"></i> Quick Actions</h4>
            </div>
            <div class="card-body">
              <div class="quick-actions-grid">
                <a href="menu.php" class="btn btn-outline quick-action-btn">
                  <i class="fas fa-pizza-slice"></i><span>Continue Shopping</span>
                </a>
                <a href="build-pizza.php" class="btn btn-outline quick-action-btn">
                  <i class="fas fa-magic"></i><span>Build Custom Pizza</span>
                </a>
                <a href="track-order.php" class="btn btn-outline quick-action-btn">
                  <i class="fas fa-search"></i><span>Track Order</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty state -->
      <div id="emptyCartMessage" class="empty-cart-container">
        <div class="empty-cart-content">
          <i class="fas fa-shopping-cart"></i>
          <h3>Your cart is empty</h3>
          <p>Let’s fix that—add your favourites to get started.</p>
          <div class="empty-cart-actions">
            <a href="menu.php" class="btn btn-primary"><i class="fas fa-pizza-slice"></i> Browse Menu</a>
            <a href="build-pizza.php" class="btn btn-outline"><i class="fas fa-magic"></i> Build Your Pizza</a>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>

  <script src="assets/js/main.js"></script>
  <script>
    // cart controller
    var CrustPizza = {
      loadCartItems: async function () {
        try {
          // avoid optional chaining
          var userMeta = document.querySelector('meta[name="user-id"]');
          var userId = userMeta ? userMeta.content : null;
          var csrfEl = document.querySelector('input[name="csrf_token"]');
          var csrfToken = csrfEl ? csrfEl.value : null;

          if (!userId || !csrfToken) {
            showNotification('Session error. Please log in again.', 'error');
            setTimeout(function(){ window.location.href = 'login.php?redirect=cart.php'; }, 2000);
            return;
          }

          var response = await fetch('api/cart_api.php?action=get', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, csrf_token: csrfToken })
          });

          if (!response.ok) throw new Error('HTTP ' + response.status);

          var result = await response.json();

          var cartItemsContainer = document.getElementById('cartItems');
          var emptyCartMessage = document.getElementById('emptyCartMessage');
          var cartContainer = document.getElementById('cartContainer');
          var checkoutBtn = document.getElementById('checkoutBtn');

          if (result.success && result.data && Array.isArray(result.data.items) && result.data.items.length > 0) {
            // sync to localStorage
            var mappedItems = [];
            for (var i = 0; i < result.data.items.length; i++) {
              var it = result.data.items[i];
              mappedItems.push({
                cart_id: it.cart_id,
                pizza_id: it.pizza_id,
                name: it.item_name,
                size: it.size,
                price: it.unit_price,
                quantity: it.quantity,
                item_type: it.item_type,
                custom_ingredients: it.custom_ingredients,
                special_instructions: it.special_instructions
              });
            }
            localStorage.setItem('crustPizzaCart', JSON.stringify(mappedItems));

            // render
            cartItemsContainer.innerHTML = '';
            var subtotal = 0;

            for (var j = 0; j < result.data.items.length; j++) {
              var item = result.data.items[j];
              var price = parseFloat(item.unit_price) || 0;
              var quantity = parseInt(item.quantity, 10) || 1;
              var itemTotal = price * quantity;
              subtotal += itemTotal;

              var html = ''
                + '<div class="cart-item">'
                +   '<div class="cart-item-info">'
                +     '<h4>' + (item.item_name ? item.item_name : 'Pizza') + '</h4>'
                +     '<p class="item-detail">Size: ' + (item.size ? item.size : 'Medium') + '</p>'
                +     (item.custom_ingredients ? '<p class="item-detail">Extras: ' + item.custom_ingredients + '</p>' : '')
                +     (item.special_instructions ? '<p class="item-detail">Instructions: ' + item.special_instructions + '</p>' : '')
                +     '<p class="item-price">$' + itemTotal.toFixed(2) + '</p>'
                +   '</div>'
                +   '<div class="cart-item-controls">'
                +     '<div class="quantity-controls">'
                +       '<button class="quantity-btn" onclick="CrustPizza.updateCartQuantity(\'' + item.cart_id + '\',' + (quantity - 1) + ')" ' + (quantity <= 1 ? 'disabled' : '') + '>'
                +         '<i class="fas fa-minus"></i>'
                +       '</button>'
                +       '<span class="quantity-display">' + quantity + '</span>'
                +       '<button class="quantity-btn" onclick="CrustPizza.updateCartQuantity(\'' + item.cart_id + '\',' + (quantity + 1) + ')">'
                +         '<i class="fas fa-plus"></i>'
                +       '</button>'
                +     '</div>'
                +     '<button class="remove-btn" onclick="CrustPizza.removeFromCart(\'' + item.cart_id + '\')">'
                +       '<i class="fas fa-trash"></i>'
                +     '</button>'
                +   '</div>'
                + '</div>';

              var wrapper = document.createElement('div');
              wrapper.innerHTML = html;
              // append child node (first element)
              cartItemsContainer.appendChild(wrapper.firstChild);
            }

            var tax = subtotal * 0.10;
            var deliveryFee = subtotal > 50 ? 0 : 5.00;
            var total = subtotal + tax + deliveryFee;

            document.getElementById('cartSubtotal').textContent = '$' + subtotal.toFixed(2);
            document.getElementById('cartTax').textContent = '$' + tax.toFixed(2);
            document.getElementById('deliveryFee').textContent = '$' + deliveryFee.toFixed(2);
            document.getElementById('cartTotal').textContent = '$' + total.toFixed(2);

            emptyCartMessage.style.display = 'none';
            cartContainer.style.display = 'grid';
            checkoutBtn.classList.remove('disabled');

            updateCartCount();
          } else {
            // empty
            cartItemsContainer.innerHTML = '';
            emptyCartMessage.style.display = 'flex';
            cartContainer.style.display = 'none';
            checkoutBtn.classList.add('disabled');
            localStorage.setItem('crustPizzaCart', JSON.stringify([]));
            updateCartCount();
          }
        } catch (err) {
          console.error('Error loading cart items:', err);
          var cartItemsEl = document.getElementById('cartItems');
          var emptyEl = document.getElementById('emptyCartMessage');
          var containerEl = document.getElementById('cartContainer');
          var checkoutBtn = document.getElementById('checkoutBtn');
          if (cartItemsEl) cartItemsEl.innerHTML = '';
          if (emptyEl) emptyEl.style.display = 'flex';
          if (containerEl) containerEl.style.display = 'none';
          if (checkoutBtn) checkoutBtn.classList.add('disabled');
        }
      },

      updateCartQuantity: async function (cartId, quantity) {
        if (quantity < 1) return this.removeFromCart(cartId);
        try {
          var userMeta = document.querySelector('meta[name="user-id"]');
          var userId = userMeta ? userMeta.content : null;
          var csrfEl = document.querySelector('input[name="csrf_token"]');
          var csrfToken = csrfEl ? csrfEl.value : null;
          if (!userId || !csrfToken) { showNotification('Session error. Please log in again.', 'error'); return; }

          var response = await fetch('api/cart_api.php?action=update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ cart_id: cartId, quantity: quantity, user_id: userId, csrf_token: csrfToken })
          });
          if (!response.ok) throw new Error('HTTP ' + response.status);
          var result = await response.json();

          if (result.success) {
            var cart = JSON.parse(localStorage.getItem('crustPizzaCart') || '[]');
            for (var i = 0; i < cart.length; i++) {
              if (cart[i].cart_id === cartId) { cart[i].quantity = quantity; break; }
            }
            localStorage.setItem('crustPizzaCart', JSON.stringify(cart));
            showNotification('Quantity updated.', 'success');
            this.loadCartItems();
          } else {
            showNotification(result.message || 'Failed to update quantity.', 'error');
          }
        } catch (err) {
          console.error(err);
          showNotification('Failed to update quantity. Please try again.', 'error');
        }
      },

      removeFromCart: async function (cartId) {
        try {
          var userMeta = document.querySelector('meta[name="user-id"]');
          var userId = userMeta ? userMeta.content : null;
          var csrfEl = document.querySelector('input[name="csrf_token"]');
          var csrfToken = csrfEl ? csrfEl.value : null;
          if (!userId || !csrfToken) { showNotification('Session error. Please log in again.', 'error'); return; }

          var response = await fetch('api/cart_api.php?action=remove', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ cart_id: cartId, user_id: userId, csrf_token: csrfToken })
          });
          if (!response.ok) throw new Error('HTTP ' + response.status);
          var result = await response.json();

          if (result.success) {
            var cart = JSON.parse(localStorage.getItem('crustPizzaCart') || '[]');
            var next = [];
            for (var i = 0; i < cart.length; i++) {
              if (cart[i].cart_id !== cartId) next.push(cart[i]);
            }
            localStorage.setItem('crustPizzaCart', JSON.stringify(next));
            showNotification('Item removed.', 'success');
            this.loadCartItems();
          } else {
            showNotification(result.message || 'Failed to remove item.', 'error');
          }
        } catch (err) {
          console.error(err);
          showNotification('Failed to remove item. Please try again.', 'error');
        }
      },

      clearCart: async function () {
        try {
          var userMeta = document.querySelector('meta[name="user-id"]');
          var userId = userMeta ? userMeta.content : null;
          var csrfEl = document.querySelector('input[name="csrf_token"]');
          var csrfToken = csrfEl ? csrfEl.value : null;
          if (!userId || !csrfToken) { showNotification('Session error. Please log in again.', 'error'); return; }

          var response = await fetch('api/cart_api.php?action=clear', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, csrf_token: csrfToken })
          });
          if (!response.ok) throw new Error('HTTP ' + response.status);
          var result = await response.json();

          if (result.success) {
            localStorage.setItem('crustPizzaCart', JSON.stringify([]));
            showNotification('Cart cleared.', 'success');
            this.loadCartItems();
          } else {
            showNotification(result.message || 'Failed to clear cart.', 'error');
          }
        } catch (err) {
          console.error(err);
          showNotification('Failed to clear cart. Please try again.', 'error');
        }
      }
    };

    document.addEventListener('DOMContentLoaded', function () {
      CrustPizza.loadCartItems();
    });

    function updateCartCount() {
      try {
        var cart = JSON.parse(localStorage.getItem('crustPizzaCart') || '[]');
        if (!Array.isArray(cart)) { localStorage.setItem('crustPizzaCart', JSON.stringify([])); cart = []; }
        var count = 0;
        for (var i = 0; i < cart.length; i++) {
          var q = Number(cart[i].quantity) || 1;
          count += q;
        }
        var el = document.getElementById('cartCount');
        if (el) el.textContent = String(count);
      } catch (e) {
        localStorage.setItem('crustPizzaCart', JSON.stringify([]));
        var el2 = document.getElementById('cartCount');
        if (el2) el2.textContent = '0';
      }
    }

    // ES5-compatible notification (no template strings/arrows)
    function showNotification(message, type) {
      if (typeof type === 'undefined') type = 'info';
      var existing = document.querySelectorAll('.cart-notification');
      for (var i = 0; i < existing.length; i++) {
        if (existing[i].parentNode) existing[i].parentNode.removeChild(existing[i]);
      }
      var note = document.createElement('div');
      note.className = 'cart-notification ' + type;

      var icon = 'info-circle';
      if (type === 'success') icon = 'check-circle';
      else if (type === 'error') icon = 'exclamation-circle';
      else if (type === 'warning') icon = 'exclamation-triangle';

      note.innerHTML = '<i class="fas fa-' + icon + '"></i> ' + message;
      document.body.appendChild(note);

      setTimeout(function () {
        note.classList.add('slide-out');
        setTimeout(function () {
          if (note.parentNode) note.parentNode.removeChild(note);
        }, 300);
      }, 3000);
    }

    function toggleDropdown() {
      var dropdownMenu = document.getElementById('dropdownMenu');
      var isOpen = dropdownMenu.classList.toggle('show');
      var toggle = document.querySelector('.dropdown-toggle');
      if (toggle) toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    function toggleNavMenu() {
      var navMenu = document.getElementById('navMenu');
      navMenu.classList.toggle('active');
    }

    document.addEventListener('click', function (event) {
      var dropdown = document.querySelector('.dropdown');
      var dropdownMenu = document.getElementById('dropdownMenu');
      var navMenu = document.getElementById('navMenu');
      var navToggle = document.querySelector('.nav-toggle');
      if (dropdown && dropdownMenu && navMenu && navToggle) {
        if (!dropdown.contains(event.target) && !navToggle.contains(event.target)) {
          dropdownMenu.classList.remove('show');
          navMenu.classList.remove('active');
          var toggle = document.querySelector('.dropdown-toggle');
          if (toggle) toggle.setAttribute('aria-expanded', 'false');
        }
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        var dm = document.getElementById('dropdownMenu');
        var nm = document.getElementById('navMenu');
        var t = document.querySelector('.dropdown-toggle');
        if (dm) dm.classList.remove('show');
        if (nm) nm.classList.remove('active');
        if (t) t.setAttribute('aria-expanded', 'false');
      }
    });
  </script>

  <style>
    /* (your existing inline styles unchanged) */
    /* Cart Layout Styles */
    .cart-layout{display:grid;grid-template-columns:1fr 350px;gap:2rem;margin-top:2rem;align-items:start}
    .cart-items-section{min-height:400px}
    .cart-summary-section{position:sticky;top:100px;z-index:10}
    .cart-item{display:flex;align-items:center;padding:1.5rem;border-bottom:1px solid #eee;transition:background-color .2s}
    .cart-item:hover{background-color:#f8f9fa}
    .cart-item:last-child{border-bottom:none}
    .cart-item-info{flex:1;margin-right:1rem}
    .cart-item-info h4{margin:0 0 .5rem 0;color:#333;font-size:1.2rem;font-weight:600}
    .item-detail{margin:.25rem 0;color:#666;font-size:.9rem}
    .item-price{margin:.5rem 0 0 0;font-weight:600;color:#ff6b35;font-size:1.1rem}
    .cart-item-controls{display:flex;align-items:center;gap:1rem}
    .quantity-controls{display:flex;align-items:center;gap:.5rem;background:#f8f9fa;border-radius:25px;padding:.25rem}
    .quantity-btn{width:32px;height:32px;border:none;background:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s;color:#ff6b35;box-shadow:0 2px 4px rgba(0,0,0,.1)}
    .quantity-btn:hover{background:#ff6b35;color:#fff;transform:scale(1.1)}
    .quantity-btn:disabled{opacity:.5;cursor:not-allowed;transform:none}
    .quantity-display{min-width:40px;text-align:center;font-weight:600;color:#333}
    .remove-btn{width:36px;height:36px;border:2px solid #dc3545;background:transparent;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s;color:#dc3545}
    .remove-btn:hover{background:#dc3545;color:#fff;transform:scale(1.1)}
    .cart-summary-card{margin-bottom:1.5rem}
    .summary-details{font-size:1rem}
    .summary-line{display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;padding:.25rem 0}
    .summary-line span{color:#333}
    .total-line{font-size:1.2rem;padding:.5rem 0;border-top:2px solid #ff6b35;margin-top:.5rem}
    .total-line span{color:#ff6b35}
    .checkout-btn{width:100%;padding:1rem;font-size:1.1rem;font-weight:600;text-transform:uppercase;letter-spacing:.5px;border-radius:8px;transition:all .3s}
    .checkout-btn:hover{transform:translateY(-2px);box-shadow:0 8px 25px rgba(255,107,53,.4)}
    .checkout-btn.disabled{opacity:.5;cursor:not-allowed;transform:none!important;box-shadow:none!important}
    .quick-actions-card .card-header h4{font-size:1.1rem;color:#333}
    .quick-actions-grid{display:flex;flex-direction:column;gap:.75rem}
    .quick-action-btn{display:flex;align-items:center;gap:.75rem;padding:.75rem 1rem;text-align:left;border-radius:8px;transition:all .2s;font-weight:500}
    .quick-action-btn i{width:20px;text-align:center;color:#ff6b35}
    .quick-action-btn:hover{background:#ff6b35;color:#fff;transform:translateX(5px)}
    .quick-action-btn:hover i{color:#fff}
    .empty-cart-container{display:none;justify-content:center;align-items:center;min-height:500px;text-align:center}
    .empty-cart-content{max-width:420px;padding:3rem}
    .empty-cart-content i{font-size:4rem;color:#ddd;margin-bottom:1.5rem}
    .empty-cart-content h3{margin:0 0 1rem 0;color:#333;font-size:1.8rem}
    .empty-cart-content p{margin:0 0 2rem 0;color:#666;font-size:1.1rem}
    .empty-cart-actions{display:flex;gap:1rem;justify-content:center;flex-wrap:wrap}
    .cart-notification{position:fixed;top:100px;right:20px;background:linear-gradient(135deg,#28a745,#20c997);color:#fff;padding:15px 25px;border-radius:10px;box-shadow:0 8px 25px rgba(40,167,69,.4);z-index:9999;font-weight:600;display:flex;align-items:center;gap:10px;animation:slideIn .3s ease-out}
    .cart-notification.error{background:linear-gradient(135deg,#dc3545,#e74c3c);box-shadow:0 8px 25px rgba(220,53,69,.4)}
    .cart-notification.warning{background:linear-gradient(135deg,#ffc107,#f39c12);box-shadow:0 8px 25px rgba(255,193,7,.4)}
    .cart-notification.info{background:linear-gradient(135deg,#17a2b8,#3498db);box-shadow:0 8px 25px rgba(23,162,184,.4)}
    .cart-notification.slide-out{animation:slideOut .3s ease-in}
    @keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
    @keyframes slideOut{from{transform:translateX(0);opacity:1}to{transform:translateX(100%);opacity:0}}
    @media (max-width:768px){
      .cart-layout{grid-template-columns:1fr;gap:1.5rem}
      .cart-summary-section{position:static;order:-1}
      .cart-item{flex-direction:column;align-items:flex-start;gap:1rem}
      .cart-item-controls{width:100%;justify-content:space-between}
      .empty-cart-actions{flex-direction:column}
      .quick-actions-grid{display:grid;grid-template-columns:1fr;gap:.5rem}
    }
    @media (max-width:480px){
      .cart-item{padding:1rem}
      .checkout-btn{padding:.875rem;font-size:1rem}
      .empty-cart-content{padding:2rem 1rem}
    }
  </style>
</body>
</html>
