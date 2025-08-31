<?php
require_once 'config/database.php';
require_once 'classes/Order.php';
require_once 'classes/User.php';
require_once 'classes/Cart.php';
require_once 'includes/functions.php';

startSession();

if (!isLoggedIn()) {
    setFlashMessage('Your session has expired. Please log in again.', 'warning');
    header('Location: login.php?redirect=checkout.php');
    exit();
}

if (!isset($_SESSION['user_id'])) {
    setFlashMessage('Session error. Please log in again.', 'error');
    header('Location: login.php?redirect=checkout.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$order = new Order($db);
$user = new User($db);
$cart = new Cart($db);

$user_id = $_SESSION['user_id'];
$user_details = $user->getUserById($user_id);

if (empty($user_details)) {
    $user_details = [
        'full_name' => '',
        'email' => $_SESSION['email'] ?? '',
        'phone' => '',
        'address_line_1' => '',
        'suburb' => '',
        'state' => '',
        'postcode' => ''
    ];
}

$addresses = $user->getUserAddresses($user_id);
$default_address = !empty($addresses) ? array_filter($addresses, function ($addr) {
    return $addr['is_default'];
}) : [];
$default_address = !empty($default_address) ? reset($default_address) : [];

$user_details = array_merge($user_details, [
    'address_line_1' => $default_address['address_line_1'] ?? '',
    'suburb' => $default_address['suburb'] ?? '',
    'state' => $default_address['state'] ?? '',
    'postcode' => $default_address['postcode'] ?? ''
]);

if (empty($user_details['full_name']) || empty($user_details['email'])) {
    setFlashMessage('Please complete your profile details before checking out.', 'warning');
    header('Location: profile.php?redirect=checkout.php');
    exit();
}

$cart_items = $cart->getUserCart($user_id);
$cart_total = $cart->getCartTotal($user_id);

if (empty($cart_items)) {
    setFlashMessage('Your cart is empty. Please add items before checkout.', 'warning');
    header('Location: cart.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!validateCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid CSRF token.');
        }
        if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] !== $user_id) {
            throw new Exception('Session mismatch. Please log in again.');
        }

        $order_type = sanitizeInput($_POST['order_type']);
        $payment_method = sanitizeInput($_POST['payment_method']);
        $customer_name = sanitizeInput($_POST['customer_name']);
        $customer_phone = sanitizeInput($_POST['customer_phone']);
        $customer_email = sanitizeInput($_POST['customer_email']);

        if (empty($customer_name) || empty($customer_phone) || empty($customer_email)) {
            throw new Exception('Please fill in all required customer details.');
        }

        $delivery_address = '';
        $street = null; $suburb = null; $postcode = null; $state = null;
        if ($order_type === 'delivery') {
            $street = sanitizeInput($_POST['street']);
            $suburb = sanitizeInput($_POST['suburb']);
            $state = sanitizeInput($_POST['state']);        // Nepal Province
            $postcode = sanitizeInput($_POST['postcode']);  // 5 digits in Nepal

            if (empty($street) || empty($suburb) || empty($state) || empty($postcode)) {
                throw new Exception('Please fill in all required delivery address fields.');
            }
            if (!preg_match('/^[0-9]{5}$/', $postcode)) {
                throw new Exception('Invalid postal code format.');
            }
            $delivery_address = "$street, $suburb, $state $postcode";
        }

        $special_instructions = sanitizeInput($_POST['special_instructions'] ?? '');

        // Nepal VAT + delivery policy
        $subtotal = floatval($cart_total['subtotal']);
        $tax = $subtotal * 0.13; // 13% VAT
        $delivery_fee = ($order_type === 'delivery' && $subtotal < 1000) ? 149 : 0;
        $total = $subtotal + $tax + $delivery_fee;

        $order->user_id = $user_id;
        $order->store_id = 1;
        $order->order_type = $order_type;
        $order->payment_method = $payment_method;
        $order->customer_name = $customer_name;
        $order->customer_phone = $customer_phone;
        $order->customer_email = $customer_email;
        $order->delivery_address = $delivery_address;
        $order->delivery_instructions = $special_instructions;
        $order->special_requests = $special_instructions;
        $order->subtotal = $subtotal;
        $order->tax = $tax;
        $order->delivery_fee = $delivery_fee;
        $order->discount_amount = 0;
        $order->total = $total;
        $order->priority = 'normal';
        $order->estimated_prep_time = 30;

        if (!$order->create()) {
            throw new Exception('Failed to create order. Please try again.');
        }

        $order_id = $order->order_id;
        if (!$order_id) {
            throw new Exception('Order ID not generated.');
        }

        foreach ($cart_items as $item) {
            $pizza_id = !empty($item['pizza_id']) ? $item['pizza_id'] : null;
            $menu_item_id = !empty($item['menu_item_id']) ? $item['menu_item_id'] : null;

            $item_data = [
                'order_id' => $order_id,
                'item_type' => $item['item_type'] ?? 'pizza',
                'pizza_id' => $pizza_id,
                'menu_item_id' => $menu_item_id,
                'size' => $item['size'] ?? null,
                'quantity' => (int)$item['quantity'],
                'unit_price' => floatval($item['unit_price']),
                'total_price' => floatval($item['total_price']),
                'special_instructions' => $item['special_instructions'] ?? ''
            ];

            $order_item_id = $order->addOrderItem($item_data);
            if (!$order_item_id) {
                throw new Exception("Failed to add item: {$item['item_name']}");
            }
        }

        $current_user = $user->getUserById($user_id);
        if ($current_user) {
            $user->user_id = $user_id;
            $user->full_name = $customer_name;
            $user->email = $customer_email;
            $user->phone = $customer_phone;
            $user->address = $street ?? $current_user['address'] ?? '';
            $user->date_of_birth = $current_user['date_of_birth'] ?? null;
            $user->role = $current_user['role'] ?? 'customer';
            $user->store_id = $current_user['store_id'] ?? null;
            $user->hire_date = $current_user['hire_date'] ?? null;
            $user->salary = $current_user['salary'] ?? null;
            $user->is_active = $current_user['is_active'] ?? 1;
            $user->email_verified = $current_user['email_verified'] ?? 0;
            $user->update();
        }

        if ($order_type === 'delivery') {
            $address_data = [
                'user_id' => $user_id,
                'address_type' => 'delivery',
                'address_line_1' => $street,
                'address_line_2' => '',
                'suburb' => $suburb,
                'state' => $state,
                'postcode' => $postcode,
                'country' => 'Nepal',
                'is_default' => empty($default_address) ? 1 : 0,
                'delivery_instructions' => $special_instructions
            ];
            try { $user->addAddress($address_data); } catch (PDOException $e) { /* silent */ }
        }

        $cart->clearUserCart($user_id);

        setFlashMessage('Order placed successfully! Order ID: #' . $order_id, 'success');
        header('Location: order-confirmation.php?order_id=' . $order_id);
        exit();
    } catch (Exception $e) {
        setFlashMessage('Error processing order: ' . $e->getMessage(), 'error');
    }
}

function getUserData($user_details, $key, $default = '')
{
    return isset($user_details[$key]) && $user_details[$key] !== null ? htmlspecialchars($user_details[$key]) : $default;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Checkout • Mannu’s Pizza Nepal</title>
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <script>const isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;</script>
    <style>
      :root{--primary:#0ea5e9;--primary-soft:#e6f6fd}
      .total-line{border-top:2px solid var(--primary)}
      .total-line span{color:var(--primary)}
      .option-card:hover{transform:translateY(-2px);box-shadow:0 8px 25px rgba(0,0,0,.15)}
      .nav-brand{color:var(--primary)}
    </style>
</head>
<body class="<?php echo isLoggedIn() ? 'logged-in' : ''; ?>">
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-pizza-slice"></i>
                <p><a href="index.php" style="text-decoration:none;color:inherit;">Mannu’s Pizza Nepal</a></p>
            </div>
            <button class="nav-toggle" onclick="toggleNavMenu()" aria-label="Toggle Navigation">
                <i class="fas fa-bars"></i>
            </button>
            <div class="nav-menu" id="navMenu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="menu.php" class="nav-link">Menu</a>
                <a href="build-pizza.php" class="nav-link">Build Your Pizza</a>
                <a href="track-order.php" class="nav-link">Track Order</a>
                <div class="dropdown">
                    <button class="dropdown-toggle" onclick="toggleDropdown()" aria-label="User Menu" aria-expanded="false">
                        <span class="user-icon"><i class="fas fa-user"></i></span>
                        <span class="dropdown-arrow"></span>
                    </button>
                    <div class="dropdown-menu" id="dropdownMenu">
                        <a class="dropdown-item" href="profile.php">Profile</a>
                        <a class="dropdown-item" href="logout.php">Logout</a>
                    </div>
                </div>
                <a href="cart.php" class="nav-link cart-link" style="background:linear-gradient(135deg,var(--primary),#67e8f9)">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count" id="cartCount"><?php echo $cart_total['total_items'] ?? 0; ?></span>
                </a>
            </div>
        </div>
    </nav>

    <main style="margin-top:80px;padding:40px 20px;">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-credit-card"></i> Checkout</h1>
                <p>Almost there—confirm your details and we’ll get cooking.</p>
            </div>

            <?php displayFlashMessages(); ?>

            <form id="checkoutForm" method="POST" style="display:grid;grid-template-columns:1fr 400px;gap:2rem;margin-top:2rem;">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="checkout-details">
                    <div class="card" style="margin-bottom:2rem;">
                        <div class="card-header">
                            <h3><i class="fas fa-truck"></i> Order Type</h3>
                        </div>
                        <div class="card-body">
                            <div class="order-type-options" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                                <label class="option-card" style="padding:1.5rem;border:2px solid #ddd;border-radius:12px;cursor:pointer;text-align:center;transition:.3s">
                                    <input type="radio" name="order_type" value="delivery" checked style="margin-bottom:1rem;">
                                    <i class="fas fa-truck" style="font-size:2rem;color:var(--primary);margin-bottom:.5rem;display:block;"></i>
                                    <strong>Delivery</strong>
                                    <p style="margin:.5rem 0 0;color:#666;font-size:.9rem;">Right to your door</p>
                                </label>
                                <label class="option-card" style="padding:1.5rem;border:2px solid #ddd;border-radius:12px;cursor:pointer;text-align:center;transition:.3s">
                                    <input type="radio" name="order_type" value="pickup" style="margin-bottom:1rem;">
                                    <i class="fas fa-store" style="font-size:2rem;color:var(--primary);margin-bottom:.5rem;display:block;"></i>
                                    <strong>Pickup</strong>
                                    <p style="margin:.5rem 0 0;color:#666;font-size:.9rem;">Collect from store</p>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="card" style="margin-bottom:2rem;">
                        <div class="card-header">
                            <h3><i class="fas fa-user"></i> Customer Details</h3>
                        </div>
                        <div class="card-body">
                            <div style="margin-bottom:1rem;">
                                <label for="customer_name">Full Name *</label>
                                <input type="text" id="customer_name" name="customer_name" class="form-control"
                                       value="<?php echo getUserData($user_details, 'full_name'); ?>" required>
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                                <div>
                                    <label for="customer_phone">Phone Number *</label>
                                    <input type="tel" id="customer_phone" name="customer_phone" class="form-control"
                                           value="<?php echo getUserData($user_details, 'phone'); ?>" required>
                                </div>
                                <div>
                                    <label for="customer_email">Email Address *</label>
                                    <input type="email" id="customer_email" name="customer_email" class="form-control"
                                           value="<?php echo getUserData($user_details, 'email'); ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card delivery-section" style="margin-bottom:2rem;">
                        <div class="card-header">
                            <h3><i class="fas fa-map-marker-alt"></i> Delivery Address</h3>
                        </div>
                        <div class="card-body">
                            <div style="margin-bottom:1rem;">
                                <label for="street">Street Address *</label>
                                <input type="text" id="street" name="street" class="form-control"
                                       value="<?php echo getUserData($user_details, 'address_line_1'); ?>"
                                       placeholder="House No., Street" required>
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr 120px;gap:1rem;">
                                <div>
                                    <label for="suburb">City/Town *</label>
                                    <input type="text" id="suburb" name="suburb" class="form-control"
                                           value="<?php echo getUserData($user_details, 'suburb'); ?>"
                                           placeholder="Kathmandu" required>
                                </div>
                                <div>
                                    <label for="state">Province *</label>
                                    <select id="state" name="state" class="form-control" required>
                                        <option value="">Select Province</option>
                                        <?php
                                        $np_provinces = ['Koshi','Madhesh','Bagmati','Gandaki','Lumbini','Karnali','Sudurpashchim'];
                                        $sel = getUserData($user_details,'state');
                                        foreach ($np_provinces as $p) {
                                            $selected = ($sel === $p) ? 'selected' : '';
                                            echo "<option value=\"$p\" $selected>$p</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="postcode">Postal Code *</label>
                                    <input type="text" id="postcode" name="postcode" class="form-control"
                                           value="<?php echo getUserData($user_details, 'postcode'); ?>"
                                           placeholder="44600" pattern="[0-9]{5}" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card" style="margin-bottom:2rem;">
                        <div class="card-header">
                            <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                        </div>
                        <div class="card-body">
                            <div class="payment-options" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                                <label class="option-card" style="padding:1.5rem;border:2px solid #ddd;border-radius:12px;cursor:pointer;text-align:center;transition:.3s">
                                    <input type="radio" name="payment_method" value="cash_on_delivery" checked style="margin-bottom:1rem;">
                                    <i class="fas fa-money-bill-wave" style="font-size:2rem;color:#16a34a;margin-bottom:.5rem;display:block;"></i>
                                    <strong>Cash on Delivery</strong>
                                    <p style="margin:.5rem 0 0;color:#666;font-size:.9rem;">Pay when it arrives</p>
                                </label>
                                <label class="option-card" style="padding:1.5rem;border:2px solid #ddd;border-radius:12px;cursor:pointer;text-align:center;transition:.3s">
                                    <input type="radio" name="payment_method" value="card_on_delivery" style="margin-bottom:1rem;">
                                    <i class="fas fa-credit-card" style="font-size:2rem;color:var(--primary);margin-bottom:.5rem;display:block;"></i>
                                    <strong>Card on Delivery</strong>
                                    <p style="margin:.5rem 0 0;color:#666;font-size:.9rem;">POS at your door</p>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-comment"></i> Special Instructions</h3>
                        </div>
                        <div class="card-body">
                            <textarea name="special_instructions" placeholder="Any special requests for your order..."
                                      style="width:100%;padding:1rem;border:2px solid #ddd;border-radius:8px;resize:vertical;" rows="3"></textarea>
                        </div>
                    </div>
                </div>

                <div class="order-summary">
                    <div class="card" style="position:sticky;top:2rem;">
                        <div class="card-header">
                            <h3><i class="fas fa-receipt"></i> Order Summary</h3>
                        </div>
                        <div class="card-body">
                            <div id="orderItems" style="margin-bottom:1.5rem;">
                                <?php foreach ($cart_items as $item): ?>
                                    <div class="order-item" style="display:flex;justify-content:space-between;align-items:center;padding:.75rem 0;border-bottom:1px solid #eee;">
                                        <div style="flex:1;">
                                            <div style="font-weight:600;"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                            <?php if (!empty($item['size'])): ?>
                                                <div style="font-size:.9rem;color:#666;">Size: <?php echo ucfirst(htmlspecialchars($item['size'])); ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($item['custom_ingredients'])): ?>
                                                <div style="font-size:.8rem;color:#666;">Ingredients: <?php echo htmlspecialchars($item['custom_ingredients']); ?></div>
                                            <?php endif; ?>
                                            <div style="font-size:.9rem;color:#666;">Qty: <?php echo $item['quantity']; ?></div>
                                        </div>
                                        <div style="font-weight:600;color:var(--primary);">
                                            <?php echo formatCurrency($item['total_price']); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <hr>

                            <div class="summary-details">
                                <div class="summary-line">
                                    <span>Subtotal:</span>
                                    <span id="summarySubtotal"><?php echo formatCurrency($cart_total['subtotal'] ?? 0); ?></span>
                                </div>
                                <div class="summary-line">
                                    <span>VAT (13%):</span>
                                    <span id="summaryTax"><?php echo formatCurrency(($cart_total['subtotal'] ?? 0) * 0.13); ?></span>
                                </div>
                                <div class="summary-line delivery-fee-line">
                                    <span>Delivery Fee:</span>
                                    <span id="summaryDeliveryFee"><?php echo formatCurrency(($cart_total['subtotal'] ?? 0) < 1000 ? 149 : 0); ?></span>
                                </div>
                                <div class="delivery-note">
                                    <small><i class="fas fa-info-circle"></i> Free delivery on orders over Rs 1,000</small>
                                </div>
                                <hr>
                                <div class="summary-line total-line">
                                    <span><strong>Total:</strong></span>
                                    <span id="summaryTotal"><strong>
                                        <?php
                                          $subtotal = $cart_total['subtotal'] ?? 0;
                                          $tax = $subtotal * 0.13;
                                          $delivery = $subtotal < 1000 ? 149 : 0;
                                          echo formatCurrency($subtotal + $tax + $delivery);
                                        ?>
                                    </strong></span>
                                </div>
                            </div>

                            <input type="hidden" name="subtotal" id="hiddenSubtotal" value="<?php echo $cart_total['subtotal'] ?? 0; ?>">
                            <input type="hidden" name="tax" id="hiddenTax" value="<?php echo ($cart_total['subtotal'] ?? 0) * 0.13; ?>">
                            <input type="hidden" name="delivery_fee" id="hiddenDeliveryFee" value="<?php echo ($cart_total['subtotal'] ?? 0) < 1000 ? 149 : 0; ?>">
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary" style="width:100%;padding:1rem;font-size:1.1rem;font-weight:600;background:linear-gradient(135deg,var(--primary),#67e8f9);border:none;">
                                <i class="fas fa-check"></i> Place Order
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script src="assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setupFormHandlers();
        });

        function setupFormHandlers() {
            document.querySelectorAll('input[name="order_type"]').forEach(function(radio){
                radio.addEventListener('change', function(){
                    updateOrderTotals();
                    toggleDeliverySection();
                    updateOptionCardStyles();
                });
            });
            document.querySelectorAll('input[name="payment_method"]').forEach(function(radio){
                radio.addEventListener('change', updateOptionCardStyles);
            });
            toggleDeliverySection();
            updateOptionCardStyles();

            document.getElementById('checkoutForm').addEventListener('submit', function(){
                var submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                submitBtn.disabled = true;
            });
        }

        function updateOrderTotals() {
            var orderType = document.querySelector('input[name="order_type"]:checked').value;
            var subtotal = <?php echo $cart_total['subtotal'] ?? 0; ?>;
            var tax = subtotal * 0.13;
            var deliveryFee = (orderType === 'delivery' && subtotal < 1000) ? 149 : 0;
            var total = subtotal + tax + deliveryFee;

            document.getElementById('summaryDeliveryFee').textContent = formatCurrency(deliveryFee);
            document.getElementById('summaryTotal').textContent = formatCurrency(total);
            document.getElementById('hiddenDeliveryFee').value = deliveryFee.toFixed(2);

            var deliveryFeeLine = document.querySelector('.delivery-fee-line');
            var deliveryNote = document.querySelector('.delivery-note');
            if (orderType === 'pickup') {
                deliveryFeeLine.style.display = 'none';
                deliveryNote.style.display = 'none';
            } else {
                deliveryFeeLine.style.display = 'flex';
                deliveryNote.style.display = 'block';
            }
        }

        function toggleDeliverySection() {
            var orderType = document.querySelector('input[name="order_type"]:checked').value;
            var deliverySection = document.querySelector('.delivery-section');
            var deliveryInputs = deliverySection.querySelectorAll('input, select');
            if (orderType === 'delivery') {
                deliverySection.style.display = 'block';
                deliveryInputs.forEach(function(i){ i.required = true; });
            } else {
                deliverySection.style.display = 'none';
                deliveryInputs.forEach(function(i){ i.required = false; });
            }
        }

        function updateOptionCardStyles() {
            document.querySelectorAll('input[name="order_type"]').forEach(function(radio){
                var card = radio.closest('.option-card');
                if (radio.checked) {
                    card.style.borderColor = 'var(--primary)';
                    card.style.backgroundColor = 'var(--primary-soft)';
                    card.style.transform = 'translateY(-2px)';
                    card.style.boxShadow = '0 8px 25px rgba(14,165,233,0.2)';
                } else {
                    card.style.borderColor = '#ddd';
                    card.style.backgroundColor = 'white';
                    card.style.transform = 'translateY(0)';
                    card.style.boxShadow = '0 2px 10px rgba(0,0,0,0.1)';
                }
            });
            document.querySelectorAll('input[name="payment_method"]').forEach(function(radio){
                var card = radio.closest('.option-card');
                if (radio.checked) {
                    card.style.borderColor = 'var(--primary)';
                    card.style.backgroundColor = 'var(--primary-soft)';
                    card.style.transform = 'translateY(-2px)';
                    card.style.boxShadow = '0 8px 25px rgba(14,165,233,0.2)';
                } else {
                    card.style.borderColor = '#ddd';
                    card.style.backgroundColor = 'white';
                    card.style.transform = 'translateY(0)';
                    card.style.boxShadow = '0 2px 10px rgba(0,0,0,0.1)';
                }
            });
        }

        function formatCurrency(amount) {
            try {
                return new Intl.NumberFormat('en-NP', { style: 'currency', currency: 'NPR', maximumFractionDigits: 2 }).format(amount);
            } catch(e) {
                return 'Rs ' + Number(amount).toFixed(2);
            }
        }

        function toggleDropdown() {
            var dropdownMenu = document.getElementById('dropdownMenu');
            var isOpen = dropdownMenu.classList.toggle('show');
            document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', isOpen);
        }
        function toggleNavMenu() {
            var navMenu = document.getElementById('navMenu');
            navMenu.classList.toggle('active');
        }
        document.addEventListener('click', function(event) {
            var dropdown = document.querySelector('.dropdown');
            var dropdownMenu = document.getElementById('dropdownMenu');
            var navMenu = document.getElementById('navMenu');
            var navToggle = document.querySelector('.nav-toggle');
            if (!dropdown.contains(event.target) && !navToggle.contains(event.target)) {
                dropdownMenu.classList.remove('show');
                navMenu.classList.remove('active');
                document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.getElementById('dropdownMenu').classList.remove('show');
                document.getElementById('navMenu').classList.remove('active');
                document.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
            }
        });
    </script>
</body>
</html>
