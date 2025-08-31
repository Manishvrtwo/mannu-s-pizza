<?php
require_once 'config/database.php';
require_once 'classes/Pizza.php';
require_once 'includes/functions.php';

startSession();

$database = new Database();
$db = $database->getConnection();
$pizza = new Pizza($db);

// Get featured pizzas for homepage
$featured_pizzas = $pizza->getFeaturedPizzas(6);

// Helper function to get dashboard URL based on user role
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
    return 'dashboard.php'; // Default for regular users
}

// Helper function to get profile URL
function getProfileUrl($role)
{
    $role = strtolower($role);
    if ($role === 'admin') {
        return 'admin/edit-profile.php';
    }
    return 'profile.php';
}

// Determine the current page
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mannu’s Pizza – Pizza Delivered</title>
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />

    <!-- Theme overrides (no orange) -->
    <style>
      :root{
        --brand:#b71c1c;      /* deep crimson */
        --brand-600:#991515;
        --accent:#1b5e20;     /* forest green */
        --accent-600:#144a18;
        --ink:#1f2937;        /* charcoal */
        --muted:#6b7280;      /* slate */
      }
      /* Navbar polish */
      .navbar{background:rgba(255,255,255,.95); border-bottom:1px solid rgba(0,0,0,.06); box-shadow:0 2px 8px rgba(0,0,0,.08)}
      .nav-brand i{color:var(--brand)}
      .nav-brand a{color:var(--brand)!important; font-weight:800}
      .nav-link{color:var(--ink)!important}
      .nav-link:hover{color:var(--brand)!important}
      .cart-link{background:linear-gradient(135deg,var(--brand),var(--accent))!important; color:#fff!important; border-radius:999px; padding:10px 14px; font-weight:700}
      .cart-count{background:#fff; color:var(--brand); border:2px solid var(--brand)}
      .dropdown-menu a:hover{background:rgba(183,28,28,.08)}

      /* Hero */
      .hero{
        margin-top:76px; min-height:560px; padding:84px 20px; display:flex; align-items:center; position:relative; overflow:hidden;
        background:
         radial-gradient(1100px 500px at 120% -10%, rgba(27,94,32,.10), transparent 60%),
         radial-gradient(900px 500px at -20% 110%, rgba(183,28,28,.10), transparent 60%),
         linear-gradient(180deg, #ffffff 0%, #faf6ee 100%);
      }
      .hero-content{flex:1; max-width:620px}
      .hero h1{font-size:3rem; line-height:1.15; font-weight:900; color:var(--ink); margin-bottom:12px}
      .hero p{font-size:1.12rem; color:var(--muted); margin-bottom:22px}
      .hero-buttons{display:flex; gap:14px; flex-wrap:wrap}
      .hero-image{flex:1; text-align:center}
      .hero-image img{max-width:100%; height:auto; border-radius:20px; box-shadow:0 16px 40px rgba(0,0,0,.18)}

      /* Buttons (no orange) */
      .btn{display:inline-block; border:none; border-radius:12px; padding:14px 22px; font-weight:800; letter-spacing:.4px; cursor:pointer; text-decoration:none}
      .btn-primary{color:#fff; background:linear-gradient(135deg,var(--brand),var(--brand-600)); box-shadow:0 8px 20px rgba(183,28,28,.25)}
      .btn-primary:hover{box-shadow:0 12px 28px rgba(183,28,28,.32)}
      .btn-secondary{color:var(--brand); background:transparent; border:2px solid var(--brand)}
      .btn-secondary:hover{background:rgba(183,28,28,.08)}
      .btn-outline{color:var(--accent); background:transparent; border:2px solid var(--accent)}
      .btn-outline:hover{background:rgba(27,94,32,.08)}
      .btn-add-cart{color:#fff; background:linear-gradient(135deg,var(--accent),var(--accent-600)); box-shadow:0 8px 20px rgba(27,94,32,.22)}
      .btn-add-cart:hover{box-shadow:0 12px 28px rgba(27,94,32,.28)}

      /* Featured section */
      .featured-pizzas{padding:80px 20px; background:#fff}
      .section-header{text-align:center; margin-bottom:28px}
      .section-header h2{font-size:2.2rem; font-weight:900; color:var(--ink); margin-bottom:.4rem}
      .section-subtitle{color:var(--muted); font-size:1rem; max-width:680px; margin:0 auto}
      .pizza-grid{display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:24px; margin-top:16px}
      .pizza-card{background:#fff; border-radius:16px; overflow:hidden; border:1px solid #e5e7eb; box-shadow:0 2px 8px rgba(0,0,0,.08)}
      .pizza-card::before{content:""; display:block; height:4px; background:linear-gradient(90deg,var(--brand),var(--accent))}
      .pizza-image{position:relative; overflow:hidden}
      .pizza-image img{width:100%; height:260px; object-fit:cover; transition:transform .35s ease}
      .pizza-card:hover .pizza-image img{transform:scale(1.04)}
      .pizza-badge{position:absolute; top:14px; right:14px; padding:6px 12px; border-radius:999px; background:linear-gradient(135deg,var(--brand),var(--accent)); color:#fff; font-size:.8rem; font-weight:800}
      .pizza-info{padding:20px}
      .pizza-info h3{margin-bottom:8px; font-size:1.2rem; font-weight:800; color:var(--ink)}
      .pizza-info p{color:var(--muted); font-size:.98rem}
      .pizza-prices{display:flex; justify-content:space-between; margin:14px 0; padding:12px; border-radius:10px; background:#f6f7f9; border:1px dashed #e5e7eb}
      .price-item{text-align:center; flex:1}
      .price-label{display:block; font-size:.78rem; color:var(--muted); text-transform:uppercase; font-weight:700; margin-bottom:3px}
      .price-value{font-size:1.02rem; font-weight:900; color:var(--brand)}
      .pizza-actions{display:flex; gap:10px}

      /* “Why choose us” */
      .features{padding:90px 20px; background:linear-gradient(180deg,#182026,#10161a); color:#e5e7eb}
      .features .features-grid{display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:18px; margin-top:22px}
      .feature-card{background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.08); border-radius:14px; padding:18px}
      .feature-card i{font-size:1.6rem; color:#e5e7eb; margin-bottom:8px}
      .feature-card h3{margin:0 0 6px; color:#fff}

      /* About/Story — swap orange accents for crimson/green */
      .about .timeline-item{
        margin-bottom:26px; padding:26px; background:#fff; border-radius:14px; box-shadow:0 10px 26px rgba(0,0,0,.1);
        border-left:5px solid var(--brand);
      }
      .about .timeline-item.alt{border-left-color:var(--accent)}
      .about .timeline-item h3{color:var(--brand); margin-bottom:10px; font-size:1.3rem}
      .about .timeline-item.alt h3{color:var(--accent)}

      /* Awards — neutralized colors */
      .award-item{padding:26px; border-radius:14px; color:#fff; box-shadow:0 10px 26px rgba(0,0,0,.2)}
      .award-1{background:linear-gradient(135deg,#7f1d1d,#065f46)}
      .award-2{background:linear-gradient(135deg,#065f46,#0e7490)}
      .award-3{background:linear-gradient(135deg,#4c1d95,#7e22ce)}

      /* Timeline line/dots crimson/green */
      .innovation-timeline .line{position:absolute; left:50%; top:0; bottom:0; width:4px; background:linear-gradient(180deg,var(--brand),var(--accent)); transform:translateX(-50%)}
      .timeline-dot{width:20px; height:20px; border-radius:50%; border:4px solid #fff}
      .dot-red{background:var(--brand)}
      .dot-green{background:var(--accent)}

      /* Animations */
      .fade-in-up{opacity:0; transform:translateY(30px); transition:opacity .8s ease, transform .8s ease}

      /* Notifications (kept green/red/blue/yellow but no orange) */
      .cart-notification{
        position:fixed; top:100px; right:20px; background:linear-gradient(135deg,#1b5e20,#144a18);
        color:#fff; padding:15px 25px; border-radius:10px; box-shadow:0 8px 25px rgba(27,94,32,.35); z-index:9999;
        font-weight:600; display:flex; align-items:center; gap:10px; animation:slideIn .3s ease-out;
      }
      .cart-notification.error{background:linear-gradient(135deg,#9b1c1c,#7a1515)}
      .cart-notification.warning{background:linear-gradient(135deg,#8a5a00,#6f4800)}
      .cart-notification.info{background:linear-gradient(135deg,#0a3a66,#062845)}
      .cart-notification.slide-out{animation:slideOut .3s ease-in}
      @keyframes slideIn{from{transform:translateX(100%);opacity:0} to{transform:translateX(0);opacity:1}}
      @keyframes slideOut{from{transform:translateX(0);opacity:1} to{transform:translateX(100%);opacity:0}}
    </style>
</head>

<body>
    <!-- Header / Navbar -->
    <nav class="navbar">
        <?php if (isLoggedIn()): ?>
            <meta name="user-id" content="<?php echo htmlspecialchars($_SESSION['user_id']); ?>">
        <?php endif; ?>
        <?php
          if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
          }
        ?>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-pizza-slice"></i>
                <p><a href="index.php" style="text-decoration:none;">Mannu’s Pizza</a></p>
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

<?php
// Ensure $featured_pizzas is defined
$featured_pizzas = isset($featured_pizzas) && is_array($featured_pizzas) ? $featured_pizzas : [];
// Consistent CSRF helper name
if (function_exists('generateCSRFToken')) {
    $csrf_token = generateCSRFToken();
} else {
    $csrf_token = '';
    error_log('generateCSRFToken function not found in index.php');
}
?>
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

<!-- Hero Section  -->
<section style="
  margin-top: 86px;
  padding: 60px 20px 80px;
  background: linear-gradient(180deg,#ffffff 0%, #faf6ee 100%);
">
  <div style="
    max-width: 1200px; margin: 0 auto;
    display: flex; align-items: center; justify-content: space-between;
    gap: 60px;              /* bigger gap so image stays away */
    flex-wrap: wrap;
  ">
    <!-- Text -->
    <div style="flex: 1 1 500px; min-width: 360px;">
      <h1 style="
        font-size: clamp(2rem, 4.2vw, 3rem);
        line-height: 1.2;
        font-weight: 900;
        color: #1f2937;
        margin: 0 0 16px 0;
      ">
        Mannu’s Pizza World
      </h1>
      <p style="
        font-size: clamp(1rem, 1.4vw, 1.1rem);
        line-height: 1.6;
        color: #475569;
        margin: 0 0 24px 0;
        max-width: 55ch;
      ">
        Welcome to your new favorite pizza place in Kathmandu. We bake with care, use premium ingredients,
        and serve up bold flavors that make every meal feel special.
      </p>
      <div style="display:flex; gap:16px; flex-wrap:wrap;">
        <a href="menu.php" style="
          padding: 14px 22px; border-radius: 12px;
          font-weight: 800; text-decoration:none;
          background: #b71c1c; color:#fff;
          box-shadow: 0 4px 12px rgba(183,28,28,.25);
        ">
          ORDER NOW
        </a>
        <a href="build-pizza.php" style="
          padding: 14px 22px; border-radius: 12px;
          font-weight: 800; text-decoration:none;
          border: 2px solid #b71c1c; color:#b71c1c;
          background: transparent;
        ">
          CREATE YOUR OWN
        </a>
      </div>
    </div>

    <!-- Image -->
    <div style="flex: 1 1 400px; min-width: 300px; text-align:center;">
      <img 
        src="https://images.unsplash.com/photo-1506354666786-959d6d497f1a?w=1000&auto=format&fit=crop&q=60"
        alt="Fresh hot pizza from Mannu’s Pizza"
        style="
          width: 100%;
          max-width: 500px;   /* smaller cap so it doesn’t cut into text */
          border-radius: 16px;
          box-shadow: 0 12px 28px rgba(0,0,0,.25);
          object-fit: cover;
        "
      />
    </div>
  </div>
</section>


<!-- Tiny responsive helper -->
<style>
  @media (max-width: 900px){
    .hero { padding: 40px 20px 60px !important; }
  }
</style>

<!-- Featured Pizzas Section -->
<section class="featured-pizzas">
  <div class="container">
    <div class="section-header">
      <h2>Signature Creations</h2>
      <p class="section-subtitle">Discover our most-loved pizzas — thoughtfully crafted, generously topped, and baked to perfection.</p>
    </div>

    <div class="pizza-grid">
      <?php if (!empty($featured_pizzas)): ?>
        <?php foreach ($featured_pizzas as $index => $pizza_item): ?>
          <?php
            $index = (int)$index;
            $pizza_id = isset($pizza_item['pizza_id']) && $pizza_item['pizza_id'] > 0 ? (int)$pizza_item['pizza_id'] : 0;
            if ($pizza_id <= 0) { error_log('Skipping invalid pizza_id: '.$pizza_id); continue; }
            $name = isset($pizza_item['name']) ? htmlspecialchars($pizza_item['name']) : 'Pizza';
            $description = isset($pizza_item['description']) ? htmlspecialchars($pizza_item['description']) : 'Delicious pizza with our signature sauce and cheese.';
            $image_url = !empty($pizza_item['image_url']) ? $pizza_item['image_url'] : '/placeholder.svg?height=280&width=400';
            $price_small  = isset($pizza_item['base_price_small'])  ? (float)$pizza_item['base_price_small']  : 15.90;
            $price_medium = isset($pizza_item['base_price_medium']) ? (float)$pizza_item['base_price_medium'] : 21.90;
            $price_large  = isset($pizza_item['base_price_large'])  ? (float)$pizza_item['base_price_large']  : 27.90;

            $badges = ['Popular', 'Chef’s Choice', 'Customer Favorite', 'Signature', 'New', 'Best Seller'];
            $badge = $badges[$index % count($badges)];
          ?>
          <div class="pizza-card fade-in-up"
               style="animation-delay: <?php echo $index * 0.15; ?>s;"
               data-pizza-id="<?php echo $pizza_id; ?>"
               data-price-small="<?php echo $price_small; ?>"
               data-price-medium="<?php echo $price_medium; ?>"
               data-price-large="<?php echo $price_large; ?>">
            <div class="pizza-image">
              <img src="<?php echo $image_url; ?>" alt="<?php echo $name; ?>">
              <div class="pizza-badge"><?php echo $badge; ?></div>
            </div>
            <div class="pizza-info">
              <h3><?php echo $name; ?></h3>
              <p><?php echo $description; ?></p>
              <div class="pizza-prices">
                <div class="price-item">
                  <span class="price-label">Small</span>
                  <span class="price-value"><?php echo formatCurrency($price_small); ?></span>
                </div>
                <div class="price-item">
                  <span class="price-label">Medium</span>
                  <span class="price-value"><?php echo formatCurrency($price_medium); ?></span>
                </div>
                <div class="price-item">
                  <span class="price-label">Large</span>
                  <span class="price-value"><?php echo formatCurrency($price_large); ?></span>
                </div>
              </div>
              <div class="pizza-actions">
                <a href="pizza-details.php?id=<?php echo $pizza_id; ?>" class="btn btn-outline">View Details</a>
                <button class="btn btn-add-cart" onclick="addToCart(<?php echo $pizza_id; ?>, 'medium', event)">
                  <i class="fas fa-cart-plus"></i> Add to Cart
                </button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="text-center" style="grid-column: 1 / -1; padding: 40px;">
          <h3>No featured pizzas available</h3>
          <p>Please check back soon!</p>
          <a href="menu.php" class="btn btn-primary">Browse Full Menu</a>
        </div>
      <?php endif; ?>
    </div>

    <div class="text-center" style="margin-top: 2rem;">
      <a href="menu.php" class="btn btn-primary" style="padding: 16px 44px; font-size:1.05rem;">
        <i class="fas fa-utensils"></i> Explore Full Menu
      </a>
    </div>
  </div>
</section>

<!-- Features Section (dark) -->
<section class="features">
  <div class="container">
    <div class="section-header">
      <h2 style="color:#fff;">Why Choose Mannu’s Pizza?</h2>
      <p class="section-subtitle" style="color:#e5e7eb;">Friendly service, fresh ingredients, and pizza that makes everyone at the table happy.</p>
    </div>
    <div class="features-grid">
      <div class="feature-card">
        <i class="fas fa-rocket"></i>
        <h3>Fast Delivery</h3>
        <p>Hot and fresh — right to your door as hot as possible.</p>
      </div>
      <div class="feature-card">
        <i class="fas fa-award"></i>
        <h3>Crafted with Care</h3>
        <p>Thoughtfully curated recipes balanced for flavor, texture, and joy.</p>
      </div>
      <div class="feature-card">
        <i class="fas fa-seedling"></i>
        <h3>Quality Ingredients</h3>
        <p>Fresh veggies, great cheese, and sauces made to bring everything together.</p>
      </div>
      <div class="feature-card">
        <i class="fas fa-mobile-alt"></i>
        <h3>Easy Ordering</h3>
        <p>Customize your pizza, save your favorites, and reorder in seconds.</p>
      </div>
    </div>
  </div>
</section>

<!-- About Section -->
<section class="about" style="padding: 80px 20px; background: #f8f9fa;">
  <div class="container">
    <div class="section-header">
      <h2>Our Story Since 2021</h2>
      <p class="section-subtitle">From a small Kathmandu kitchen to a local favorite — thank you for being part of our journey.</p>
    </div>

    <div class="about-content" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); gap:36px; align-items:center;">
      <div class="about-text">
        <div class="timeline-item">
          <h3>The Beginning</h3>
          <p style="line-height:1.6; color:#666;">We started with a simple promise: warm hospitality and great pizza, every single time.</p>
        </div>
        <div class="timeline-item alt">
          <h3>Growing with You</h3>
          <p style="line-height:1.6; color:#666;">Your feedback shapes our menu — from bold flavors to lighter, fresher choices.</p>
        </div>
        <div class="timeline-item">
          <h3>Today & Beyond</h3>
          <p style="line-height:1.6; color:#666;">We’ll keep raising the bar with seasonal specials and community-first service.</p>
        </div>
      </div>

      <div class="about-image" style="text-align:center;">
        <img src="https://images.unsplash.com/photo-1571407970349-bc81e7e96d47?w=900&auto=format&fit=crop&q=60" alt="Mannu’s Pizza kitchen" style="border-radius:20px; box-shadow:0 20px 40px rgba(0,0,0,.15); max-width:100%; height:auto;">
      </div>
    </div>

    <!-- Awards / recognition (neutralized palette) -->
    <div class="awards-section" style="margin-top: 60px; text-align:center;">
      <h3 style="font-size:2rem; margin-bottom:24px; color:#333;">What People Love</h3>
      <div class="awards-grid" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:20px;">
        <div class="award-item award-1">
          <i class="fas fa-heart" style="font-size:2rem; margin-bottom:12px;"></i>
          <h4 style="margin-bottom:6px;">Customer Favorites</h4>
          <p>Our most-loved pizzas — tried, tested, and requested.</p>
        </div>
        <div class="award-item award-2">
          <i class="fas fa-leaf" style="font-size:2rem; margin-bottom:12px;"></i>
          <h4 style="margin-bottom:6px;">Fresh & Balanced</h4>
          <p>Feel-good options with great taste in every slice.</p>
        </div>
        <div class="award-item award-3">
          <i class="fas fa-star" style="font-size:2rem; margin-bottom:12px;"></i>
          <h4 style="margin-bottom:6px;">Local Favorite</h4>
          <p>Made in Kathmandu, for Kathmandu.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Innovation Timeline (kept simple + re-colored) -->
<section class="innovation-timeline" style="padding: 80px 20px; background: #ffffff; color:#111;">
  <div class="container">
    <div class="section-header">
      <h2>Little Improvements, Big Smiles</h2>
      <p class="section-subtitle">We keep refining the details — crust, sauce, bake — so your pizza lands just right.</p>
    </div>

    <div class="timeline" style="position:relative; max-width:800px; margin:0 auto;">
      <div class="line"></div>

      <div class="timeline-items" style="margin-top:16px;">
        <div class="timeline-item-horizontal" style="display:flex; align-items:center; margin-bottom:42px; position:relative;">
          <div style="flex:1; text-align:right; padding-right:34px;">
            <div style="background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb;">
              <h4 style="color:var(--brand); margin-bottom:8px; font-size:1.1rem;">2021</h4>
              <h5 style="margin-bottom:10px;">Doors Open</h5>
              <p style="opacity:.9; line-height:1.5;">A cozy kitchen and a big dream.</p>
            </div>
          </div>
          <div class="timeline-dot dot-red" style="position:relative; z-index:2;"></div>
          <div style="flex:1; padding-left:34px;"></div>
        </div>

        <div class="timeline-item-horizontal" style="display:flex; align-items:center; margin-bottom:42px; position:relative;">
          <div style="flex:1; padding-right:34px;"></div>
          <div class="timeline-dot dot-green" style="position:relative; z-index:2;"></div>
          <div style="flex:1; text-align:left; padding-left:34px;">
            <div style="background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb;">
              <h4 style="color:var(--accent); margin-bottom:8px; font-size:1.1rem;">2022</h4>
              <h5 style="margin-bottom:10px;">Smarter Ordering</h5>
              <p style="opacity:.9; line-height:1.5;">Custom builds, saved favorites, and faster checkouts.</p>
            </div>
          </div>
        </div>

        <div class="timeline-item-horizontal" style="display:flex; align-items:center; margin-bottom:42px; position:relative;">
          <div style="flex:1; text-align:right; padding-right:34px;">
            <div style="background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb;">
              <h4 style="color:var(--brand); margin-bottom:8px; font-size:1.1rem;">2023</h4>
              <h5 style="margin-bottom:10px;">Lighter Options</h5>
              <p style="opacity:.9; line-height:1.5;">Balanced picks without losing out on flavor.</p>
            </div>
          </div>
          <div class="timeline-dot dot-red" style="position:relative; z-index:2;"></div>
          <div style="flex:1; padding-left:34px;"></div>
        </div>

        <div class="timeline-item-horizontal" style="display:flex; align-items:center; position:relative;">
          <div style="flex:1; padding-right:34px;"></div>
          <div class="timeline-dot dot-green" style="position:relative; z-index:2;"></div>
          <div style="flex:1; text-align:left; padding-left:34px;">
            <div style="background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb;">
              <h4 style="color:var(--accent); margin-bottom:8px; font-size:1.1rem;">2024</h4>
              <h5 style="margin-bottom:10px;">Faster Deliveries</h5>
              <p style="opacity:.9; line-height:1.5;">Quicker routes, better tracking, happier dinners.</p>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<?php require_once 'footer.php'; ?>

<script src="assets/js/main.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();

    // Navbar scroll effect
    window.addEventListener('scroll', function() {
      const navbar = document.querySelector('.navbar');
      if (window.scrollY > 50) {
        navbar.style.background = 'rgba(255,255,255,0.98)';
        navbar.style.boxShadow = '0 4px 24px rgba(0,0,0,0.14)';
      } else {
        navbar.style.background = 'rgba(255,255,255,0.95)';
        navbar.style.boxShadow = '0 2px 8px rgba(0,0,0,0.08)';
      }
    });

    // Fade-in cards
    if ('IntersectionObserver' in window) {
      const obs = new IntersectionObserver((entries)=>{
        entries.forEach(e=>{
          if(e.isIntersecting){ e.target.style.opacity='1'; e.target.style.transform='translateY(0)'; }
        })
      }, {threshold:0.1, rootMargin:'0px 0px -50px 0px'});
      document.querySelectorAll('.fade-in-up').forEach(el=>obs.observe(el));
    }
  });

  function toggleDropdown(){
    const dropdownMenu = document.getElementById('dropdownMenu');
    const isOpen = dropdownMenu.classList.toggle('show');
    const btn = document.querySelector('.dropdown-toggle');
    if(btn) btn.setAttribute('aria-expanded', isOpen);
  }
  function toggleNavMenu(){
    const navMenu = document.getElementById('navMenu');
    navMenu.classList.toggle('active');
  }

  // Close dropdown and nav menu when clicking outside
  document.addEventListener('click', function(event) {
    const dropdown = document.querySelector('.dropdown');
    const dropdownMenu = document.getElementById('dropdownMenu');
    const navMenu = document.getElementById('navMenu');
    const navToggle = document.querySelector('.nav-toggle');
    if (!dropdown.contains(event.target) && !navToggle.contains(event.target)) {
      dropdownMenu.classList.remove('show');
      navMenu.classList.remove('active');
      const btn = document.querySelector('.dropdown-toggle');
      if(btn) btn.setAttribute('aria-expanded', 'false');
    }
  });

  // Close dropdown and nav menu on Escape key
  document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
      document.getElementById('dropdownMenu').classList.remove('show');
      document.getElementById('navMenu').classList.remove('active');
      const btn = document.querySelector('.dropdown-toggle');
      if(btn) btn.setAttribute('aria-expanded', 'false');
    }
  });

  function updateCartCount() {
    try {
      const cart = JSON.parse(localStorage.getItem('crustPizzaCart')) || [];
      if (!Array.isArray(cart)) {
        localStorage.setItem('crustPizzaCart', JSON.stringify([]));
        const el = document.getElementById('cartCount'); if(el) el.textContent = '0';
        return;
      }
      const count = cart.reduce((t, item)=> t + (Number(item.quantity)||1), 0);
      const el = document.getElementById('cartCount'); if(el) el.textContent = String(count);
    } catch (e) {
      localStorage.setItem('crustPizzaCart', JSON.stringify([]));
      const el = document.getElementById('cartCount'); if(el) el.textContent = '0';
    }
  }

  function addToCart(pizzaId, size = "medium", event) {
    try {
      if (!pizzaId || pizzaId <= 0) { showNotification('Invalid pizza selection. Please try again.', 'error'); return false; }
      if (!isUserLoggedIn()) { showNotification("Please log in to add items to your cart", 'warning'); return false; }

      let pizzaCard, button;
      if (event) {
        button = event.currentTarget || (event.target && event.target.closest('button'));
        if (button) pizzaCard = button.closest('.pizza-card');
      }
      if (!pizzaCard) {
        pizzaCard = document.querySelector(`.pizza-card[data-pizza-id="${pizzaId}"]`);
        button = pizzaCard?.querySelector('.btn-add-cart');
      }
      if (!pizzaCard) { showNotification('Pizza details not found', 'error'); return false; }

      const pizzaName = pizzaCard.querySelector('h3')?.textContent?.trim() || 'Pizza';
      const priceData = {
        small:  parseFloat(pizzaCard.dataset.priceSmall)  || 15.90,
        medium: parseFloat(pizzaCard.dataset.priceMedium) || 21.90,
        large:  parseFloat(pizzaCard.dataset.priceLarge)  || 27.90
      };
      if (!priceData[size]) { showNotification('Invalid pizza size or price', 'error'); return false; }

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

      const userId = getUserId(); if (!userId) { showNotification('User session not found. Please log in again.', 'error'); return false; }
      const csrfToken = getCSRFToken(); if (!csrfToken) { showNotification('Security token missing. Please refresh the page.', 'error'); return false; }

      const payload = {...cartItem, user_id: userId, csrf_token: csrfToken};

      let originalText;
      if (button) { originalText = button.innerHTML; button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...'; button.disabled = true; }

      return fetch('api/cart_api.php?action=add', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(payload)
      })
      .then(r => { if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
      .then(result => {
        if (button) { button.innerHTML = originalText; button.disabled = false; }
        if (result.success) {
          let cart = JSON.parse(localStorage.getItem('crustPizzaCart')) || [];
          if (!Array.isArray(cart)) cart = [];
          cart.push({...cartItem, cart_id: result.cart_id || Date.now()});
          localStorage.setItem('crustPizzaCart', JSON.stringify(cart));
          updateCartCount();
          showNotification(`${pizzaName} (${size}) added to cart!`, 'success');
          return true;
        } else {
          showNotification(result.message || 'Failed to add item to cart', 'error');
          return false;
        }
      })
      .catch(err => {
        if (button) { button.innerHTML = originalText; button.disabled = false; }
        showNotification('An error occurred while adding to cart', 'error');
        return false;
      });
    } catch (error) {
      showNotification('Unexpected error occurred', 'error');
      return false;
    }
  }

  function isUserLoggedIn() {
    const logoutLink = document.querySelector('a[href="logout.php"]');
    const loginLink = document.querySelector('a.dropdown-item[href="login.php"]');
    return logoutLink !== null && loginLink === null;
  }

  function showNotification(message, type = "info") {
    document.querySelectorAll(".cart-notification").forEach(n => n.remove());
    const notification = document.createElement("div");
    notification.className = `cart-notification ${type}`;
    let icon = 'info-circle';
    if (type === 'success') icon = 'check-circle';
    if (type === 'error') icon = 'exclamation-circle';
    if (type === 'warning') icon = 'exclamation-triangle';
    notification.innerHTML = `<i class="fas fa-${icon}"></i> ${message}`;
    document.body.appendChild(notification);
    setTimeout(() => {
      notification.classList.add("slide-out");
      setTimeout(() => { if (notification.parentElement) notification.remove(); }, 300);
    }, 3000);
  }
  function getUserId(){ return document.querySelector('meta[name="user-id"]')?.content || null; }
  function getCSRFToken(){ return document.querySelector('input[name="csrf_token"]')?.value || null; }
</script>

</body>
</html>
