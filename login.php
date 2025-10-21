<?php
require_once 'config.php';

// Redirect if already logged in
if (isAdminLoggedIn()) {
    header('Location: admin.php');
    exit;
}

$error = '';
$success = '';

// Handle logout message
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $success = 'You have been successfully logged out.';
}

// Handle login form submission
if ($_POST) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        if (authenticateAdmin($username, $password)) {
            header('Location: admin.php');
            exit;
        } else {
            $error = 'Invalid username or password. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - School Queuing System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px;
        }

        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            padding: 30px;
            width: 100%;
            max-width: 400px;
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        }

        .login-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .login-header h1 {
            color: #2c3e50;
            font-size: 1.75rem;
            margin-bottom: 8px;
            line-height: 1.2;
        }

        .login-header p {
            color: #7f8c8d;
            font-size: 0.85rem;
            line-height: 1.3;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #2c3e50;
            font-weight: bold;
            font-size: 0.85rem;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-group input::placeholder {
            color: #95a5a6;
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .alert {
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 0.85rem;
            font-weight: 500;
            line-height: 1.4;
        }

        .alert-error {
            background: #fee;
            color: #c0392b;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 18px;
            border-top: 1px solid #e1e8ed;
        }

        .back-link a {
            color: #3498db;
            text-decoration: none;
            font-size: 0.85rem;
            transition: color 0.3s ease;
        }

        .back-link a:hover {
            color: #2980b9;
        }

        .demo-info {
            background: #e8f4f8;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 18px;
            font-size: 0.8rem;
            color: #0c5460;
            line-height: 1.4;
        }

        .loading {
            display: none;
            text-align: center;
            color: #7f8c8d;
            font-size: 0.85rem;
            margin-top: 8px;
        }

        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Mobile Styles - Small phones (up to 375px) */
        @media (max-width: 375px) {
            body {
                padding: 10px;
            }

            .login-container {
                padding: 25px 20px;
                border-radius: 12px;
            }

            .login-header h1 {
                font-size: 1.5rem;
                margin-bottom: 6px;
            }

            .login-header p {
                font-size: 0.8rem;
            }

            .form-group {
                margin-bottom: 16px;
            }

            .form-group label {
                font-size: 0.8rem;
                margin-bottom: 5px;
            }

            .form-group input {
                padding: 10px 12px;
                font-size: 0.9rem;
            }

            .login-btn {
                padding: 11px;
                font-size: 0.9rem;
            }

            .alert {
                padding: 9px 10px;
                font-size: 0.8rem;
                margin-bottom: 16px;
            }

            .back-link {
                margin-top: 18px;
                padding-top: 16px;
            }

            .back-link a {
                font-size: 0.8rem;
            }
        }

        /* Mobile Styles - Larger phones (376px to 480px) */
        @media (min-width: 376px) and (max-width: 480px) {
            .login-container {
                padding: 28px 25px;
            }

            .login-header h1 {
                font-size: 1.6rem;
            }
        }

        /* Tablet Portrait (481px to 768px) */
        @media (min-width: 481px) and (max-width: 768px) {
            body {
                padding: 20px;
            }

            .login-container {
                padding: 35px 30px;
                max-width: 450px;
            }

            .login-header h1 {
                font-size: 1.85rem;
                margin-bottom: 10px;
            }

            .login-header p {
                font-size: 0.9rem;
            }

            .form-group {
                margin-bottom: 20px;
            }

            .form-group label {
                font-size: 0.9rem;
                margin-bottom: 7px;
            }

            .form-group input {
                padding: 13px 16px;
                font-size: 1rem;
            }

            .login-btn {
                padding: 13px;
                font-size: 1rem;
            }

            .alert {
                padding: 11px 13px;
                font-size: 0.9rem;
                margin-bottom: 20px;
            }

            .back-link {
                margin-top: 22px;
                padding-top: 20px;
            }

            .back-link a {
                font-size: 0.9rem;
            }
        }

        /* Tablet Landscape & Small Desktop (769px to 1024px) */
        @media (min-width: 769px) and (max-width: 1024px) {
            body {
                padding: 25px;
            }

            .login-container {
                padding: 40px 35px;
                max-width: 420px;
            }

            .login-header {
                margin-bottom: 30px;
            }

            .login-header h1 {
                font-size: 2rem;
                margin-bottom: 10px;
            }

            .login-header p {
                font-size: 0.9rem;
            }

            .form-group {
                margin-bottom: 22px;
            }

            .form-group label {
                font-size: 0.9rem;
                margin-bottom: 8px;
            }

            .form-group input {
                padding: 12px 15px;
                font-size: 1rem;
            }

            .login-btn {
                padding: 12px;
                font-size: 1rem;
            }

            .alert {
                padding: 12px 15px;
                font-size: 0.9rem;
                margin-bottom: 22px;
            }

            .back-link {
                margin-top: 25px;
                padding-top: 22px;
            }

            .back-link a {
                font-size: 0.9rem;
            }
        }

        /* Large Desktop (1025px and above) */
        @media (min-width: 1025px) {
            body {
                padding: 30px;
            }

            .login-container {
                padding: 45px 40px;
                max-width: 420px;
            }

            .login-header {
                margin-bottom: 35px;
            }

            .login-header h1 {
                font-size: 2.1rem;
                margin-bottom: 12px;
            }

            .login-header p {
                font-size: 0.95rem;
            }

            .form-group {
                margin-bottom: 24px;
            }

            .form-group label {
                font-size: 0.95rem;
                margin-bottom: 9px;
            }

            .form-group input {
                padding: 14px 16px;
                font-size: 1rem;
            }

            .login-btn {
                padding: 14px;
                font-size: 1rem;
            }

            .alert {
                padding: 14px 16px;
                font-size: 0.95rem;
                margin-bottom: 24px;
            }

            .back-link {
                margin-top: 28px;
                padding-top: 24px;
            }

            .back-link a {
                font-size: 0.95rem;
            }

            .loading {
                font-size: 0.9rem;
                margin-top: 10px;
            }
        }

        /* Hover effects only for devices that support hover */
        @media (hover: hover) {
            .login-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
            }

            .back-link a:hover {
                color: #2980b9;
            }
        }

        /* High DPI displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .login-container {
                box-shadow: 0 15px 35px rgba(0,0,0,0.25);
            }
        }

        /* Landscape orientation adjustments for mobile */
        @media (max-height: 600px) and (orientation: landscape) {
            body {
                padding: 10px;
                align-items: flex-start;
                padding-top: 20px;
            }

            .login-container {
                margin: 0 auto;
                padding: 20px;
            }

            .login-header {
                margin-bottom: 20px;
            }

            .login-header h1 {
                font-size: 1.4rem;
                margin-bottom: 5px;
            }

            .form-group {
                margin-bottom: 15px;
            }

            .back-link {
                margin-top: 15px;
                padding-top: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🔐 Admin Login</h1>
            <p>School Queuing System</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo sanitizeInput($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo sanitizeInput($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm">
            <div class="form-group">
                <label for="username">Username</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    placeholder="Enter your username" 
                    value="<?php echo sanitizeInput($_POST['username'] ?? ''); ?>"
                    required 
                    autocomplete="username"
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    placeholder="Enter your password" 
                    required 
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="login-btn" id="loginBtn">
                <span id="btnText">Login</span>
            </button>

            <div class="loading" id="loading">
                🔄 Authenticating...
            </div>
        </form>

        <div class="back-link">
            <a href="index.php">← Back to Main Page</a>
        </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            const btnText = document.getElementById('btnText');
            const loading = document.getElementById('loading');

            btn.disabled = true;
            btnText.textContent = 'Please wait...';
            loading.style.display = 'block';
        });

        // Auto-focus username field
        document.getElementById('username').focus();

        // Clear password field if there was an error
        <?php if ($error): ?>
            document.getElementById('password').value = '';
        <?php endif; ?>
    </script>
</body>
</html>