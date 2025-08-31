<?php
// ===== Login Page (reworked) =====

// Show errors in dev
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Optional: start a small output buffer to avoid accidental early output
ob_start();

// ---- Logging helper ----
define('LOG_FILE', __DIR__ . '/src/debug.log');
function debug_log($message) {
    @file_put_contents(LOG_FILE, date('Y-m-d H:i:s') . " - $message\n", FILE_APPEND);
}
debug_log("--- New request to login.php ---");

// ---- Includes (use absolute paths) ----
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';

// ---- Session ----
startSession();
debug_log("Session ID: " . session_id());
debug_log("Session before: " . print_r($_SESSION, true));

// ---- Redirect if already logged in ----
if (isLoggedIn()) {
    debug_log("Already logged in; role=" . ($_SESSION['role'] ?? '(none)'));
    redirectByRole($_SESSION['role'] ?? 'customer'); // Will exit
}

// ---- Simple redirect by role (no flushing before header) ----
function redirectByRole($role) {
    $role = strtolower((string)$role);
    debug_log("RedirectByRole called for: $role");

    $validRoles = ['admin', 'kitchen', 'delivery', 'counter'];
    $url = 'index.php';

    if ($role === 'admin') {
        $url = 'admin/dashboard.php';
    } elseif (in_array($role, $validRoles, true)) {
        $candidate = "staff/$role/dashboard.php";
        $url = file_exists(__DIR__ . "/$candidate") ? $candidate : 'index.php';
    }

    debug_log("Redirecting to: $url");
    header("Location: $url");
    exit;
}

// ---- DB + model ----
$db = (new Database())->getConnection();
$user = new User($db);

// ---- POST handling ----
$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    debug_log("POST received: " . print_r($_POST, true));

    // Optional CSRF validate if your helper exists
    if (function_exists('validateCSRFToken')) {
        $csrf = $_POST['csrf_token'] ?? '';
        if (!validateCSRFToken($csrf)) {
            $login_error = 'Invalid session token. Please refresh and try again.';
            debug_log("CSRF validation failed");
        }
    }

    $userOrEmail = isset($_POST['username']) ? sanitizeInput($_POST['username']) : '';
    $password    = $_POST['password'] ?? '';

    debug_log("Attempt username/email: {$userOrEmail}");

    if (!$login_error) {
        if ($userOrEmail === '' || $password === '') {
            $login_error = 'Please fill in all fields';
            debug_log("Empty username/email or password");
        } else {
            try {
                // User::login must be the fixed version (fetch + password_verify)
                if ($user->login($userOrEmail, $password)) {
                    debug_log("Login OK -> user_id={$user->user_id}, role={$user->role}");

                    // Set session
                    $_SESSION['user_id']   = $user->user_id;
                    $_SESSION['username']  = $user->username;
                    $_SESSION['full_name'] = $user->full_name;
                    $_SESSION['role']      = $user->role;

                    debug_log("Session after login: " . print_r($_SESSION, true));

                    // Friendly flash message (if your helper exists)
                    if (function_exists('setFlashMessage')) {
                        setFlashMessage('Welcome back, ' . ($user->full_name ?: $user->username) . '!', 'success');
                    }

                    // Ensure the session is persisted
                    session_write_close();

                    // IMPORTANT: Do not flush buffer before headers
                    redirectByRole($user->role); // exits
                } else {
                    $login_error = 'Invalid username or password';
                    debug_log("Login failed: invalid credentials or inactive");
                }
            } catch (Throwable $e) {
                $login_error = 'Login error occurred';
                debug_log("Login exception: " . $e->getMessage());
            }
        }
    }
}

// Allow normal output now
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login - Crust Pizza</title>
    <link rel="stylesheet" href="assets/css/style.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"/>

    <style>
        .login-container {
            min-height: calc(100vh - 140px);
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4rem 2rem;
            margin-top: 50px;
        }
        .login-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
            width: 100%;
            max-width: 450px;
            padding: 3rem;
        }
        .login-header { text-align: center; margin-bottom: 2rem; }
        .login-header h1 { color:#333; margin-bottom: .5rem; font-size: 2rem; }
        .login-header p { color:#666; margin:0; }

        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display:block; margin-bottom:.5rem; font-weight:600; color:#333; }
        .form-control {
            width:100%; padding:.75rem; border:2px solid #e9ecef; border-radius:5px; font-size:1rem; transition:border-color .3s ease;
        }
        .form-control:focus { outline:none; border-color:#ff6b35; }

        .btn-login {
            width:100%; padding:.75rem; background:#ff6b35; color:white; border:none; border-radius:5px;
            font-size:1rem; font-weight:600; cursor:pointer; transition:background-color .3s ease;
        }
        .btn-login:hover { background:#e55a2b; }

        .auth-links { text-align:center; margin-top:1.5rem; padding-top:1.5rem; border-top:1px solid #e9ecef; }
        .auth-links a { color:#ff6b35; text-decoration:none; font-weight:600; }
        .auth-links a:hover { text-decoration: underline; }

        .alert { padding:.75rem 1rem; margin-bottom:1rem; border-radius:5px; font-size:.9rem; }
        .alert-error { background:#f8d7da; border:1px solid #f5c6cb; color:#721c24; }
        .alert-success { background:#d4edda; border:1px solid #c3e6cb; color:#155724; }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <h1>Welcome Back</h1>
            <p>Sign in to your Crust Pizza account</p>
        </div>

        <?php if (!empty($login_error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($login_error); ?></div>
        <?php endif; ?>

        <?php if (function_exists('displayFlashMessages')) { displayFlashMessages(); } ?>

        <form method="POST" id="loginForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo function_exists('generateCSRFToken') ? generateCSRFToken() : ''; ?>">
            <div class="form-group">
                <label for="username">Email or Username</label>
                <input type="text" id="username" name="username" placeholder="Email or username" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="********" class="form-control" required>
            </div>
            <button type="submit" name="login" value="1" class="btn-login">Sign In</button>
        </form>

        <div class="auth-links">
            <p>Don't have an account? <a href="register.php">Register</a></p>
            <p>Forgot password? <a href="forgot-password.php">Reset Password</a></p>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script src="assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('loginForm');
  if (form) {
    form.addEventListener('submit', function () {
      console.log('Form submitting');
    });
  }
});
</script>
</body>
</html>
