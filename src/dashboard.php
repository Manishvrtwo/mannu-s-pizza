<?php
require_once 'config/database.php';
require_once 'classes/User.php';
require_once 'classes/Order.php';
require_once 'includes/functions.php';

startSession();

// Redirect if not logged in
if (!isLoggedIn()) {
    setFlashMessage('Please log in to view your dashboard', 'warning');
    redirect('login.php');
}

$database = new Database();
$db       = $database->getConnection();
$user     = new User($db);
$order    = new Order($db);

// Get user details (loads into $user properties)
$user->getUserById($_SESSION['user_id']);

// Get user's order history
$user_orders = $order->getOrdersByUserId($_SESSION['user_id']);
$total_spent = array_sum(array_column($user_orders, 'total'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Dashboard • Mannu’s Pizza Nepal</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
      /* Teal theme override */
      :root{
        --primary-color:#0ea5e9; /* teal-blue */
        --hover-color:#67e8f9;
        --shadow:0 2px 8px rgba(0,0,0,.15);
      }
      .nav-brand{color:var(--primary-color)}
      .cart-link{background:linear-gradient(135deg,var(--primary-color),var(--hover-color));color:#fff !important}
      .badge-primary{background:#e6f6fd;color:#0369a1}
      .badge-success{background:#e8f5e8;color:#1e7e34}
      .badge-danger{background:#fdecec;color:#b00020}
      .btn-primary{
        background:linear-gradient(135deg,var(--primary-color),var(--hover-color));
        color:#fff;border:none
      }
      .btn-primary:hover{transform:translateY(-2px);box-shadow:0 8px 25px rgba(14,165,233,.35)}
      .quick-actions .btn-primary{background:linear-gradient(135deg,var(--primary-color),var(--hover-color))}
      .page-header h1 i{color:var(--primary-color)}
      .dropdown-item:hover, .dropdown-item:focus{
        background:linear-gradient(45deg,var(--primary-color),var(--hover-color));color:#fff
      }
      .account-highlight{color:var(--primary-color)}
      .quick-link i{color:var(--primary-color)}
    </style>
</head>

<body>
    <!-- ✅ Use shared header -->
    <?php require_once 'header.php'; ?>

    <main>
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-tachometer-alt"></i> Your Dashboard</h1>
                <p>Welcome back! Here’s a quick look at your account and recent orders.</p>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-top:2rem;">
                <!-- Account Summary -->
                <div>
                    <div class="card" style="margin-bottom:2rem;">
                        <div class="card-header">
                            <h3 style="margin:0;">Account Summary</h3>
                        </div>
                        <div class="card-body">
                            <div class="account-summary-grid">
                                <div>
                                    <h3 class="account-highlight"><?php echo count($user_orders); ?></h3>
                                    <p>Orders Placed</p>
                                </div>
                                <div>
                                    <h3 class="account-highlight"><?php echo formatCurrency($total_spent); ?></h3>
                                    <p>Total Spent</p>
                                </div>
                            </div>

                            <hr>

                            <div class="account-summary-details">
                                <p><strong>Member Since:</strong> <?php echo $user->created_at ? date('M j, Y', strtotime($user->created_at)) : '—'; ?></p>
                                <p><strong>Last Updated:</strong> <?php echo $user->updated_at ? timeAgo($user->updated_at) : '—'; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card quick-actions">
                        <div class="card-header">
                            <h3 style="margin:0;">Quick Actions</h3>
                        </div>
                        <div class="card-body">
                            <div class="quick-actions" style="display:flex;flex-direction:column;gap:1rem;">
                                <a href="menu.php" class="btn btn-primary">
                                    <i class="fas fa-pizza-slice"></i> Order Now
                                </a>
                                <a href="build-pizza.php" class="btn btn-primary">
                                    <i class="fas fa-magic"></i> Build Custom Pizza
                                </a>
                                <a href="track-order.php" class="btn btn-outline">
                                    <i class="fas fa-search"></i> Track Order
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right-hand column (optional future use) -->
            </div>

            <!-- Order History -->
            <div class="card" style="margin-top:2rem;">
                <div class="card-header">
                    <h3 style="margin:0;">Order History</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($user_orders)): ?>
                        <div class="order-history-empty">
                            <i class="fas fa-shopping-bag"></i>
                            <h3>No orders yet</h3>
                            <p>Craving a slice? Start your first order now.</p>
                            <a href="menu.php" class="btn btn-primary">Browse Menu</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Total</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($user_orders as $user_order): ?>
                                        <tr>
                                            <td><strong>#<?php echo $user_order['order_id']; ?></strong></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($user_order['created_at'])); ?></td>
                                            <td>
                                                <i class="fas fa-<?php echo $user_order['order_type'] === 'delivery' ? 'truck' : 'store'; ?>"></i>
                                                <?php echo ucfirst($user_order['order_type']); ?>
                                            </td>
                                            <td>
                                                <?php
                                                  $status = $user_order['status'];
                                                  $badge  = ($status === 'completed') ? 'success' : (($status === 'cancelled') ? 'danger' : 'primary');
                                                ?>
                                                <span class="badge badge-<?php echo $badge; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                                </span>
                                            </td>
                                            <td><strong><?php echo formatCurrency($user_order['total']); ?></strong></td>
                                            <td>
                                                <div class="table-actions">
                                                    <a href="track-order.php?order_id=<?php echo $user_order['order_id']; ?>"
                                                       class="btn btn-outline table-action-btn" title="View">
                                                       <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($status === 'completed'): ?>
                                                      <button class="btn btn-outline table-action-btn"
                                                              onclick="reorderItems(<?php echo (int)$user_order['order_id']; ?>)"
                                                              title="Reorder">
                                                              <i class="fas fa-redo"></i>
                                                      </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Mannu’s Pizza Nepal</h3>
                    <p class="gourmet-text">Fresh dough, bold toppings, and friendly service—made right here in Nepal.</p>
                    <div class="social-links">
                        <a href="#" class="quick-link"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="quick-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="quick-link"><i class="fab fa-tiktok"></i></a>
                        <a href="#" class="quick-link"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>

                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="menu.php"><i class="fas fa-pizza-slice"></i> Our Menu</a></li>
                        <li><a href="build-pizza.php"><i class="fas fa-tools"></i> Build Your Pizza</a></li>
                        <li><a href="track-order.php"><i class="fas fa-truck"></i> Track Your Order</a></li>
                        <li><a href="locations.php"><i class="fas fa-map-marker-alt"></i> Find a Store</a></li>
                    </ul>
                </div>

                <div class="footer-section">
                    <h4>Customer Care</h4>
                    <ul>
                        <li><a href="#"><i class="fas fa-phone"></i> Contact Us</a></li>
                        <li><a href="#"><i class="fas fa-question-circle"></i> FAQ</a></li>
                        <li><a href="#"><i class="fas fa-comment"></i> Feedback</a></li>
                        <li><a href="#"><i class="fas fa-file-contract"></i> Terms &amp; Conditions</a></li>
                        <li><a href="#"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                    </ul>
                </div>

                <div class="footer-section contact-info">
                    <h4>Contact Info</h4>
                    <p><i class="fas fa-phone"></i> <strong>+977-1-5551234</strong></p>
                    <p><i class="fas fa-envelope"></i> hello@mannuspizza.com.np</p>
                    <p><i class="fas fa-clock"></i> Daily: 11:00 AM – 11:00 PM</p>
                    <p><i class="fas fa-map-marker-alt"></i> Kathmandu &amp; nearby locations</p>
                </div>
            </div>

            <div class="footer-bottom">
                <p>© <span id="currentYear"></span> Mannu’s Pizza Nepal. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
    <script>
        document.getElementById('currentYear').textContent = new Date().getFullYear();

        function reorderItems(orderId) {
            if (confirm('Add all items from this order to your cart?')) {
                alert('Reorder requested. We will add these items to your cart.');
            }
        }
    </script>

    <style>
        .table-responsive{overflow-x:auto}
        .page-header{ text-align:center; margin:2rem 0; padding-top:80px; }
        .page-header h1{ font-size:2.5rem;color:#333;margin-bottom:.5rem;font-weight:800;display:flex;align-items:center;justify-content:center;gap:.5rem }
        .page-header p{ color:#666;font-size:1.1rem;margin:0 }
    </style>
</body>
</html>
