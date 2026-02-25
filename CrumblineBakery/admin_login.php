<?php
require_once 'config.php';

// If already logged in as admin, redirect to admin dashboard
if (isset($_SESSION['user_id'])) {
    $is_admin = isset($_SESSION['is_admin']) ? $_SESSION['is_admin'] : ($_SESSION['user_id'] == 1);
    if ($is_admin) {
        header("Location: admin_dashboard.php");
        exit();
    } else {
        // Regular user trying to access admin login - redirect to customer dashboard
        header("Location: dashboard.php");
        exit();
    }
}

$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Crumbline Bakery</title>
    <link rel="stylesheet" href="Css/shared.css">
    <link rel="stylesheet" href="Css/admin_login.css">
</head>
<body class="admin-login-body">
    <div class="login-wrapper">
        <!-- Decorative Background Elements -->
        <div class="bg-decoration decoration-1"></div>
        <div class="bg-decoration decoration-2"></div>
        <div class="bg-decoration decoration-3"></div>
        
        <div class="admin-login-container">
            <!-- Back Link -->
            <a href="index.php" class="back-link">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M15 10H5M5 10L10 15M5 10L10 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Back to Store
            </a>
            
            <!-- Login Card -->
            <div class="admin-login-card">
                <div class="admin-header">
                    <div class="admin-icon-wrapper">
                        <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                            <circle cx="32" cy="32" r="30" stroke="url(#gradient)" stroke-width="3"/>
                            <path d="M32 20V32M32 32L38 26M32 32L26 26" stroke="url(#gradient)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="20" y="32" width="24" height="16" rx="2" stroke="url(#gradient)" stroke-width="3"/>
                            <circle cx="32" cy="40" r="2" fill="currentColor"/>
                            <defs>
                                <linearGradient id="gradient" x1="0" y1="0" x2="64" y2="64">
                                    <stop offset="0%" stop-color="#e46cda"/>
                                    <stop offset="100%" stop-color="#e45590"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>
                    <h1 class="admin-title">Admin Access</h1>
                    <p class="admin-subtitle">Crumbline Bakery Management</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="2"/>
                            <path d="M10 6V10M10 14H10.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <div>
                            <strong>Access Denied</strong>
                            <p><?php echo htmlspecialchars($error); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form action="admin_login_process.php" method="POST" class="admin-form">
                    <div class="form-group">
                        <label for="email">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                <path d="M20 21V19C20 17.9391 19.5786 16.9217 18.8284 16.1716C18.0783 15.4214 17.0609 15 16 15H8C6.93913 15 5.92172 15.4214 5.17157 16.1716C4.42143 16.9217 4 17.9391 4 19V21" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="2"/>
                            </svg>
                            Email Address
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            required 
                            placeholder="admin@crumblinebakery.com"
                            autocomplete="email"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="11" width="18" height="11" rx="2" stroke="currentColor" stroke-width="2"/>
                                <path d="M7 11V7C7 5.67392 7.52678 4.40215 8.46447 3.46447C9.40215 2.52678 10.6739 2 12 2C13.3261 2 14.5979 2.52678 15.5355 3.46447C16.4732 4.40215 17 5.67392 17 7V11" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                <circle cx="12" cy="16" r="1.5" fill="currentColor"/>
                            </svg>
                            Password
                        </label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required 
                            placeholder="Enter your password"
                            autocomplete="current-password"
                        >
                    </div>
                    
                    <button type="submit" class="admin-login-btn">
                        <span>Access Admin Panel</span>
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M4 10H16M16 10L11 5M16 10L11 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </form>
                
                <div class="admin-footer">
                    <div class="security-notice">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                            <path d="M12 22C12 22 20 18 20 12V5L12 2L4 5V12C4 18 12 22 12 22Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Authorized Personnel Only</span>
                    </div>
                    <div class="divider"></div>
                    <p class="customer-link">
                        Not an admin? <a href="login.php">Customer Login</a>
                    </p>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="login-footer">
                <p>&copy; 2024 Crumbline Bakery • Secure Admin Portal</p>
            </div>
        </div>
    </div>
</body>
</html>