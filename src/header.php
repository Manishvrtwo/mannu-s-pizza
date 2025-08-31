<?php
require_once 'config/database.php';
require_once 'classes/Pizza.php';
require_once 'includes/functions.php';

startSession();

$database = new Database();
$db = $database->getConnection();
$pizza = new Pizza($db);

// Get featured pizzas for homepage (used elsewhere)
$featured_pizzas = $pizza->getFeaturedPizzas(6);

// Helper: dashboard link by role
function getDashboardUrl($role)
{
    $role = strtolower($role);
    $validRoles = ['admin', 'kitchen', 'delivery', 'counter'];

    if ($role === 'admin') {
        return 'admin/dashboard.php';
    } elseif (in_array($role, $validRoles)) {
        $path = "staff/$role/dashboard.php";
        return file_exists($path) ? $path : 'index.php';
    }
    return 'dashboard.php'; // regular users
}

// Helper: profile link by role
function getProfileUrl($role)
{
    $role = strtolower($role);
    if ($role === 'admin') {
        return 'admin/edit-profile.php';
    }
    return 'profile.php';
}

// Current page for active nav state
$current_page = basename($_SERVER['PHP_SELF']);

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Mannu's Pizza – Pizza Delivered</title>

  <!-- IMPORTANT: assets are under /pizza/src/assets/... -->
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

  <!-- Optional small theme polish -->
  <style>
    :root{
      --brand:#b71c1c;
      --accent:#1b5e20;
      --ink:#1f2937;
    }
    .navbar{
      background:rgba(255,255,255,.92);
      box-shadow:0 2px 8px rgba(0,0,0,.1);
      border-bottom:1px solid rgba(0,0,0,.06);
    }
    .nav-brand i{color:var(--brand);}
    .nav-brand a{color:var(--brand) !important; font-weight:800;}
    .nav-link{color:var(--ink) !important;}
    .nav-link:hover{color:var(--brand) !important;}
    .cart-link{
      background:linear-gradient(135deg,var(--brand),var(--accent)) !important;
      color:#fff !important;
      border-radius:999px;
      padding:10px 14px;
      font-weight:700;
    }
    .cart-count{
      background:#fff;
      color:var(--brand);
      border:2px solid var(--brand);
    }
    .dropdown-menu a:hover{ background:rgba(183,28,28,.06); }
  </style>
</head>

<body>
  <nav class="navbar">
    <?php if (isLoggedIn()): ?>
      <meta name="user-id" content="<?php echo htmlspecialchars($_SESSION['user_id']); ?>">
    <?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    <div class="nav-container">
      <div class="nav-brand">
        <i class="fas fa-pizza-slice"></i>
        <p><a href="index.php" style="text-decoration:none;">Mannu's Pizza</a></p>
      </div>

      <button class="nav-toggle" onclick="toggleNavMenu()" aria-label="Toggle Navigation">
        <i class="fas fa-bars"></i>
      </button>

      <div class="nav-menu" id="navMenu">
        <a href="index.php" class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>">Home</a>
        <a href="menu.php" class="nav-link <?php echo $current_page === 'menu.php' ? 'active' : ''; ?>">Menu</a>
        <a href="build-pizza.php" class="nav-link <?php echo $current_page === 'build-pizza.php' ? 'active' : ''; ?>">Build Your Pizza</a>
        <a href="track-order.php" class="nav-link <?php echo $current_page === 'track-order.php' ? 'active' : ''; ?>">Track Order</a>

        <div class="dropdown">
          <button class="dropdown-toggle" onclick="toggleDropdown()" aria-label="User Menu" aria-expanded="false" title="User Menu">
            <span class="user-icon"><i class="fas fa-user"></i></span>
            <span class="dropdown-arrow"></span>
          </button>
          <div class="dropdown-menu" id="dropdownMenu">
            <?php if (isLoggedIn()): ?>
              <a class="dropdown-item" href="<?php echo htmlspecialchars(getProfileUrl($_SESSION['role'])); ?>">Profile</a>
              <a class="dropdown-item" href="<?php echo htmlspecialchars(getDashboardUrl($_SESSION['role'])); ?>">Dashboard</a>
              <a class="dropdown-item" href="logout.php">Logout</a>
            <?php else: ?>
              <a class="dropdown-item" href="login.php">Login</a>
              <a class="dropdown-item" href="register.php">Sign Up</a>
            <?php endif; ?>
          </div>
        </div>

        <?php if (!isStaff()): ?>
          <a href="cart.php" class="nav-link cart-link">
            <i class="fas fa-shopping-cart"></i>
            <?php if (isLoggedIn() && !isStaff()): ?>
              <span class="cart-count" id="cartCount">0</span>
            <?php endif; ?>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </nav>
