<?php
// Order Lookup (no tracking)
// -------------------------

require_once 'config/database.php';
require_once 'classes/Order.php';
require_once 'includes/functions.php';

startSession();

$db = (new Database())->getConnection();
$orderRepo = new Order($db);

$orderId = 0;
$order = null;
$items = [];
$error = '';

// prefer explicit ID in querystring (e.g., from “My Orders” list)
if (isset($_GET['order_id'])) {
    $orderId = (int)$_GET['order_id'];
} elseif (isset($_POST['order_id'])) {
    $orderId = (int)$_POST['order_id'];
}

// if a direct ID is provided, try to load it (ownership enforced for logged-in users)
if ($orderId > 0) {
    $order = $orderRepo->getOrderById($orderId);
    if ($order) {
        if (isLoggedIn() && (int)$order['user_id'] !== (int)($_SESSION['user_id'] ?? 0)) {
            $error = 'Order not found or access denied';
            $order = null;
        } else {
            $items = $orderRepo->getOrderItems($orderId);
        }
    } else {
        $error = 'Order not found';
    }
}

// lookup flow by form (ID + phone)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lookup_submit'])) {
    $lookupId = (int)($_POST['lookup_order_id'] ?? 0);
    $lookupPhone = sanitizeInput($_POST['lookup_phone'] ?? '');

    if ($lookupId > 0 && $lookupPhone !== '') {
        $candidate = $orderRepo->getOrderById($lookupId);
        if ($candidate && (string)$candidate['customer_phone'] === (string)$lookupPhone) {
            $order = $candidate;
            $items = $orderRepo->getOrderItems($lookupId);
            $orderId = $lookupId;
            $error = '';
        } else {
            $error = 'Order not found or phone number does not match';
            $order = null;
            $items = [];
        }
    } else {
        $error = 'Please enter both order ID and phone number';
        $order = null;
        $items = [];
    }
}
?>
<?php include 'header.php'; ?>

<main style="margin-top: 72px; padding: 36px 16px;">
  <div class="container">
    <div class="page-header" style="margin-bottom: 1rem;">
      <h1 style="margin:0; display:flex; align-items:center; gap:.5rem;">
        <i class="fas fa-receipt"></i> Find Your Order
      </h1>
      <p style="color:#666; margin:.35rem 0 0 0;">Look up your order to view its summary and items.</p>
    </div>

    <?php displayFlashMessages(); ?>

    <?php if ($error): ?>
      <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!$order): ?>
      <!-- Lookup Form -->
      <div class="card" style="max-width:540px; margin: 1.25rem auto;">
        <div class="card-header">
          <h3 style="margin:0;">Order Lookup</h3>
        </div>
        <div class="card-body">
          <form method="POST" autocomplete="off" novalidate>
            <div class="form-group">
              <label for="lookup_order_id">Order ID</label>
              <input type="number" id="lookup_order_id" name="lookup_order_id" class="form-control" placeholder="e.g. 1024" required>
            </div>
            <div class="form-group">
              <label for="lookup_phone">Phone Number</label>
              <input type="tel" id="lookup_phone" name="lookup_phone" class="form-control" placeholder="Phone used when ordering" required>
            </div>
            <button type="submit" name="lookup_submit" class="btn btn-primary" style="width:100%;">
              <i class="fas fa-search"></i> Find Order
            </button>
          </form>
        </div>
      </div>

      <?php if (isLoggedIn()): ?>
        <!-- Recent Orders for current user -->
        <div class="card" style="margin-top:1.25rem;">
          <div class="card-header">
            <h3 style="margin:0;">Your Recent Orders</h3>
          </div>
          <div class="card-body">
            <?php
              $myOrders = $orderRepo->getOrdersByUserId($_SESSION['user_id']);
              if (!$myOrders) {
                  echo '<p style="text-align:center;color:#666;">No orders found</p>';
              } else {
                  echo '<div class="orders-list">';
                  foreach (array_slice($myOrders, 0, 5) as $row) {
                    $oid = (int)$row['order_id'];
                    $status = htmlspecialchars($row['status']);
                    $statusClass = ($status === 'completed') ? 'success' : 'primary';
                    $created = date('M j, Y g:i A', strtotime($row['created_at']));
                    echo '
                    <div class="order-item fade-in-up">
                      <div class="order-info">
                        <div class="order-details">
                          <h4>Order #'. $oid .'</h4>
                          <p>'. $created .'</p>
                        </div>
                        <div class="order-status">
                          <div class="badge badge-'. $statusClass .'">'. ucfirst(str_replace('_', ' ', $status)) .'</div>
                          <div class="order-total">'. formatCurrency($row['total']) .'</div>
                        </div>
                      </div>
                      <a class="btn-track" href="order-lookup.php?order_id='. $oid .'">
                        <i class="fas fa-eye"></i> View
                      </a>
                    </div>';
                  }
                  echo '</div>';
              }
            ?>
          </div>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <!-- Order Summary (no tracking UI, no auto-refresh) -->
      <div style="display:grid; grid-template-columns: 1fr 340px; gap: 1.5rem; margin-top: 1rem;">
        <!-- Left: Overview + Items -->
        <section>
          <div class="card" style="margin-bottom:1rem;">
            <div class="card-header" style="align-items:center; display:flex; justify-content:space-between;">
              <h3 style="margin:0;">Order #<?php echo (int)$order['order_id']; ?></h3>
              <div class="badge badge-<?php echo ($order['status']==='completed'?'success':'primary'); ?>">
                <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($order['status']))); ?>
              </div>
            </div>
            <div class="card-body">
              <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <div>
                  <h4 style="margin:0 0 .35rem;">Order Type</h4>
                  <p style="margin:0;">
                    <i class="fas fa-<?php echo ($order['order_type']==='delivery'?'truck':'store'); ?>"></i>
                    <?php echo ucfirst(htmlspecialchars($order['order_type'])); ?>
                  </p>
                </div>
                <div>
                  <h4 style="margin:0 0 .35rem;">Placed On</h4>
                  <p style="margin:0;"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></p>
                </div>
                <div>
                  <h4 style="margin:0 0 .35rem;">Payment</h4>
                  <p style="margin:0;">
                    <i class="fas fa-<?php echo ($order['payment_method']==='cash'?'money-bill':'credit-card'); ?>"></i>
                    <?php echo ucfirst(htmlspecialchars($order['payment_method'])); ?>
                  </p>
                </div>
                <div>
                  <h4 style="margin:0 0 .35rem;">Amount</h4>
                  <p style="margin:0; font-weight:600; color:#ff6b35;"><?php echo formatCurrency($order['total']); ?></p>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header">
              <h3 style="margin:0;">Items</h3>
            </div>
            <div class="card-body">
              <?php if (!$items): ?>
                <p style="color:#666;">No items found for this order.</p>
              <?php else: ?>
                <?php foreach ($items as $row): ?>
                  <div class="order-item" style="display:flex; justify-content:space-between; align-items:center; padding: .9rem 0; border-bottom:1px solid #eee;">
                    <div>
                      <h4 style="margin:0;">
                        <?php echo htmlspecialchars($row['pizza_name'] ?: $row['menu_item_name']); ?>
                        <?php if (!empty($row['size'])): ?>
                          <span style="color:#666;">(<?php echo ucfirst(htmlspecialchars($row['size'])); ?>)</span>
                        <?php endif; ?>
                      </h4>
                      <?php if (!empty($row['special_instructions'])): ?>
                        <p style="margin:.2rem 0 0; color:#666; font-size:.9rem;">
                          Note: <?php echo htmlspecialchars($row['special_instructions']); ?>
                        </p>
                      <?php endif; ?>
                    </div>
                    <div style="text-align:right;">
                      <div>Qty: <?php echo (int)$row['quantity']; ?></div>
                      <div style="font-weight:600;"><?php echo formatCurrency($row['total_price']); ?></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </section>

        <!-- Right: Customer + Totals + Store -->
        <aside>
          <div class="card" style="margin-bottom:1rem;">
            <div class="card-header">
              <h3 style="margin:0;">Customer</h3>
            </div>
            <div class="card-body">
              <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
              <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
              <?php if (!empty($order['customer_email'])): ?>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?></p>
              <?php endif; ?>

              <?php if ($order['order_type']==='delivery' && !empty($order['delivery_address'])): ?>
                <p><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                <?php if (!empty($order['delivery_instructions'])): ?>
                  <p><strong>Instructions:</strong><br><?php echo nl2br(htmlspecialchars($order['delivery_instructions'])); ?></p>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>

          <div class="card" style="margin-bottom:1rem;">
            <div class="card-header">
              <h3 style="margin:0;">Summary</h3>
            </div>
            <div class="card-body">
              <div style="display:flex; justify-content:space-between; margin-bottom:.4rem;">
                <span>Subtotal</span>
                <span><?php echo formatCurrency($order['subtotal']); ?></span>
              </div>
              <div style="display:flex; justify-content:space-between; margin-bottom:.4rem;">
                <span>Tax</span>
                <span><?php echo formatCurrency($order['tax']); ?></span>
              </div>
              <?php if ((float)$order['delivery_fee'] > 0): ?>
                <div style="display:flex; justify-content:space-between; margin-bottom:.4rem;">
                  <span>Delivery Fee</span>
                  <span><?php echo formatCurrency($order['delivery_fee']); ?></span>
                </div>
              <?php endif; ?>
              <hr>
              <div style="display:flex; justify-content:space-between; font-weight:600; font-size:1.05rem;">
                <span>Total</span>
                <span><?php echo formatCurrency($order['total']); ?></span>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header">
              <h3 style="margin:0;">Store</h3>
            </div>
            <div class="card-body">
              <?php if (!empty($order['store_name'])): ?>
                <p><strong><?php echo htmlspecialchars($order['store_name']); ?></strong></p>
              <?php endif; ?>
              <?php if (!empty($order['store_address'])): ?>
                <p><?php echo htmlspecialchars($order['store_address']); ?></p>
              <?php endif; ?>
              <?php if (!empty($order['store_phone'])): ?>
                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['store_phone']); ?></p>
              <?php endif; ?>
            </div>
          </div>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php include 'footer.php'; ?>

<script src="assets/js/main.js"></script>
<script>
  // no auto-refresh, no tracking-related JS

  document.addEventListener('DOMContentLoaded', function () {
    updateCartCount();

    // subtle navbar scroll effect
    window.addEventListener('scroll', function () {
      const navbar = document.querySelector('.navbar');
      if (!navbar) return;
      const scrolled = window.scrollY > 50;
      navbar.style.background = scrolled ? 'rgba(255,255,255,.98)' : 'rgba(255,255,255,.95)';
      navbar.style.boxShadow = scrolled ? '0 4px 25px rgba(0,0,0,.15)' : '0 4px 20px rgba(0,0,0,.1)';
    });
  });

  function updateCartCount() {
    if (!isUserLoggedIn?.()) return;
    const cart = JSON.parse(localStorage.getItem('crustPizzaCart') || '[]');
    const count = cart.reduce((t, it) => t + (it.quantity || 1), 0);
    const el = document.getElementById('cartCount');
    if (el) el.textContent = String(count);
  }

  function toggleDropdown() {
    const menu = document.getElementById('dropdownMenu');
    const isOpen = menu.classList.toggle('show');
    document.querySelector('.dropdown-toggle')?.setAttribute('aria-expanded', String(isOpen));
  }

  function toggleNavMenu() {
    document.getElementById('navMenu')?.classList.toggle('active');
  }

  // global close handlers
  document.addEventListener('click', function (e) {
    const dropdown = document.querySelector('.dropdown');
    const menu = document.getElementById('dropdownMenu');
    const navMenu = document.getElementById('navMenu');
    const navToggle = document.querySelector('.nav-toggle');

    if (dropdown && menu && navMenu && navToggle) {
      if (!dropdown.contains(e.target) && !navToggle.contains(e.target)) {
        menu.classList.remove('show');
        navMenu.classList.remove('active');
        document.querySelector('.dropdown-toggle')?.setAttribute('aria-expanded', 'false');
      }
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.getElementById('dropdownMenu')?.classList.remove('show');
      document.getElementById('navMenu')?.classList.remove('active');
      document.querySelector('.dropdown-toggle')?.setAttribute('aria-expanded', 'false');
    }
  });
</script>

<style>
  /* minimal refreshed styling (distinct) */
  .container{max-width:1180px;margin:0 auto;padding:0 14px}
  .card{background:#fff;border-radius:12px;box-shadow:0 6px 18px rgba(0,0,0,.08);overflow:hidden}
  .card + .card{margin-top:1rem}
  .card-header{background:linear-gradient(135deg,#ff6b35,#f7931e);color:#fff;padding:1rem 1.25rem;display:flex;justify-content:space-between;align-items:center}
  .card-body{padding:1.25rem}

  .form-group{margin-bottom:1rem}
  .form-group label{display:block;margin-bottom:.4rem;font-weight:600;color:#2d2d2d}
  .form-control{width:100%;padding:.7rem;border:1px solid #e0e0e0;border-radius:10px;font-size:.95rem;transition:border-color .25s, box-shadow .25s}
  .form-control:focus{outline:0;border-color:#ff6b35;box-shadow:0 0 8px rgba(255,107,53,.18)}

  .btn{display:inline-flex;align-items:center;gap:.45rem;text-decoration:none;cursor:pointer}
  .btn-primary{background:linear-gradient(135deg,#ff6b35,#f7931e);color:#fff;padding:.7rem 1.2rem;border:none;border-radius:10px;font-weight:600}
  .btn-primary:hover{filter:brightness(.97)}

  .orders-list{border-radius:10px;overflow:hidden}
  .order-item{display:flex;justify-content:space-between;align-items:center;padding:1rem;border-bottom:1px solid #eee;transition:.2s}
  .order-item:last-child{border-bottom:0}
  .order-item:hover{background:#fafafa;transform:translateX(3px)}
  .order-info{flex:1;display:flex;gap:1rem}
  .order-details{flex:1}
  .order-details h4{margin:0;font-size:1rem;color:#2d2d2d}
  .order-details p{margin:.25rem 0 0;color:#666;font-size:.87rem}
  .order-status{display:flex;flex-direction:column;align-items:flex-end;gap:.35rem;margin-right:1rem}
  .order-total{font-weight:700;color:#ff6b35}

  .btn-track{background:linear-gradient(135deg,#ff6b35,#f7931e);color:#fff;border:none;padding:.45rem .8rem;border-radius:18px;font-size:.75rem;font-weight:700;letter-spacing:.4px;text-transform:uppercase}
  .btn-track:hover{filter:brightness(.97)}
  .badge{padding:.28rem .6rem;border-radius:14px;font-size:.72rem;font-weight:700;letter-spacing:.4px;text-transform:uppercase}
  .badge-primary{background:linear-gradient(135deg,#007bff,#0056b3);color:#fff}
  .badge-success{background:linear-gradient(135deg,#28a745,#20c997);color:#fff}

  .alert-error{background:linear-gradient(135deg,#dc3545,#e74c3c);color:#fff;padding:1rem 1.1rem;border-radius:10px;margin:1rem 0}

  @media (max-width: 900px){
    main>div>div[style*="grid"]{grid-template-columns:1fr !important}
    .order-item{flex-direction:column;align-items:stretch;gap:.75rem}
    .order-status{flex-direction:row;justify-content:space-between;align-items:center;margin-right:0}
    .btn-track{align-self:flex-end}
  }
</style>
