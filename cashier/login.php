<?php
session_start();
include("../database/db.php");

// Fetch site settings from database
$settings_query = "SELECT site_name, site_email, site_phone, site_address, logo FROM admin_settings WHERE id = 1 LIMIT 1";
$settings_result = $conn->query($settings_query);

$site_name = "FoodieExpress";
$site_logo = "";

if ($settings_result && $settings_result->num_rows > 0) {
    $settings = $settings_result->fetch_assoc();
    $site_name = !empty($settings['site_name']) ? $settings['site_name'] : "FoodieExpress";
    $site_logo = $settings['logo'] ?? "";
}

// Handle logo path - support both URL and local file paths
$logo_path = '';
if (!empty($site_logo)) {
    if (filter_var($site_logo, FILTER_VALIDATE_URL)) {
        $logo_path = $site_logo;
    } elseif (file_exists("../" . $site_logo)) {
        $logo_path = $site_logo;
    } elseif (file_exists($site_logo)) {
        $logo_path = $site_logo;
    } else {
        $possible_paths = [
            "../uploads/" . basename($site_logo),
            "uploads/" . basename($site_logo),
            "../admin/uploads/" . basename($site_logo),
            "admin/uploads/" . basename($site_logo)
        ];
        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                $logo_path = $path;
                break;
            }
        }
    }
}

$error = "";
$success = "";

// Handle login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;

    if ($email && $password) {
        $stmt = $conn->prepare("SELECT id, full_name, email, password, phone, address, role, profile_image 
                                FROM users_admin 
                                WHERE email=? 
                                LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                // CASHIER ROLE CHECK - only allow cashier role to login
                if ($user['role'] !== 'cashier') {
                    $error = "គណនីនេះមិនមែនជាគណនីអ្នកគិតលុយទេ។ សូមប្រើប្រាស់គណនីអ្នកគិតលុយប៉ុណ្ណោះ។";
                } else {
                    // Set session variables for cashier
                    $_SESSION['cashier_id'] = $user['id'];
                    $_SESSION['cashier_name'] = $user['full_name'];
                    $_SESSION['cashier_email'] = $user['email'];
                    $_SESSION['cashier_phone'] = $user['phone'];
                    $_SESSION['cashier_address'] = $user['address'];
                    $_SESSION['cashier_role'] = $user['role'];
                    $_SESSION['cashier_profile_image'] = $user['profile_image'] ?? null;
                    $_SESSION['user_type'] = 'cashier';

                    if ($remember) {
                        setcookie('cashier_email', $email, time() + (86400 * 30), "/");
                        setcookie('cashier_remember', '1', time() + (86400 * 30), "/");
                    } else {
                        setcookie('cashier_email', '', time() - 3600, "/");
                        setcookie('cashier_remember', '', time() - 3600, "/");
                    }

                    header("Location: dashboard.php");
                    exit;
                }
            } else {
                $error = "អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ";
            }
        } else {
            $error = "រកមិនឃើញគណនីអ្នកគិតលុយ";
        }
    } else {
        $error = "សូមបញ្ចូលអ៊ីមែល និងពាក្យសម្ងាត់";
    }
}

// Get remembered email from cashier cookie
$remembered_email = isset($_COOKIE['cashier_email']) ? $_COOKIE['cashier_email'] : '';
$remember_checked = isset($_COOKIE['cashier_remember']) ? true : false;

if (isset($_SESSION['registration_success'])) {
    $success = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
}

// Get current theme preference - sync with client_theme cookie
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
// Also check for cashier_theme for backward compatibility
if (isset($_COOKIE['cashier_theme'])) {
    $current_theme = $_COOKIE['cashier_theme'];
}
?>
<!DOCTYPE html>
<html lang="km" data-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>ចូលប្រព័ន្ធអ្នកគិតលុយ</title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>../uploads/<?= htmlspecialchars($site_logo) ?><?php else: ?>../assets/images/category-placeholder.png<?php endif; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Theme Variables */
        :root {
            --bg-gradient-start: #fdf2f8;
            --bg-gradient-end: #fce7f3;
            --card-bg: rgba(255, 255, 255, 0.98);
            --text-primary: #1e293b;
            --text-secondary: #9d6b7e;
            --primary-pink: #db2777;
            --primary-pink-light: #ec4899;
            --primary-pink-dark: #831843;
            --border-color: #fce7f3;
            --input-bg: #fefefe;
            --input-border: #fce7f3;
        }

        [data-theme="dark"] {
            --bg-gradient-start: #0f172a;
            --bg-gradient-end: #1e1b4b;
            --card-bg: rgba(30, 27, 75, 0.96);
            --text-primary: #f1f5f9;
            --text-secondary: #c084fc;
            --primary-pink: #ec4899;
            --primary-pink-light: #f472b6;
            --primary-pink-dark: #db2777;
            --border-color: #334155;
            --input-bg: rgba(255,255,255,0.05);
            --input-border: #334155;
        }

        body {
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            background: linear-gradient(145deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            position: relative;
            overflow-x: hidden;
            transition: background 0.3s ease;
        }

        /* Modern gradient orbs */
        .gradient-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            z-index: 0;
            pointer-events: none;
        }

        .orb-1 {
            width: 50vw;
            height: 50vw;
            background: radial-gradient(circle, rgba(236,72,153,0.25) 0%, rgba(244,114,182,0.1) 100%);
            top: -20vh;
            right: -15vw;
            animation: floatOrb 18s infinite alternate ease-in-out;
        }

        .orb-2 {
            width: 45vw;
            height: 45vw;
            background: radial-gradient(circle, rgba(219,39,119,0.2) 0%, rgba(236,72,153,0.08) 100%);
            bottom: -15vh;
            left: -20vw;
            animation: floatOrb 22s infinite alternate-reverse ease-in-out;
        }

        .orb-3 {
            width: 35vw;
            height: 35vw;
            background: radial-gradient(circle, rgba(244,114,182,0.15) 0%, rgba(219,39,119,0.05) 100%);
            top: 50%;
            left: 30%;
            animation: floatOrb 25s infinite alternate ease-in-out;
        }

        [data-theme="dark"] .orb-1,
        [data-theme="dark"] .orb-2,
        [data-theme="dark"] .orb-3 {
            opacity: 0.3;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(4%, 6%) scale(1.08); }
        }

        /* Floating food particles */
        .food-particle {
            position: fixed;
            font-size: 1.2rem;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
            animation: floatParticle 18s infinite linear;
        }

        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% { opacity: 0.1; }
            90% { opacity: 0.1; }
            100% {
                transform: translateY(-20vh) rotate(360deg);
                opacity: 0;
            }
        }

        .login-wrapper {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        /* Centered login card */
        .login-card {
            max-width: 500px;
            width: 100%;
            background: var(--card-bg);
            border-radius: 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(2px);
            transition: transform 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            border: 1px solid var(--border-color);
            padding: 2.5rem;
        }

        .login-card:hover {
            transform: translateY(-5px);
        }

        /* Back to home button */
        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(219,39,119,0.1);
            color: var(--primary-pink);
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            margin-bottom: 1.8rem;
            transition: all 0.3s ease;
            font-family: inherit;
            width: fit-content;
        }

        .back-home:hover {
            background: rgba(219,39,119,0.2);
            transform: translateX(-3px);
        }

        /* Logo Section */
        .cashier-logo {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo-wrapper {
            margin-bottom: 1rem;
        }

        .site-logo {
            max-width: 80px;
            max-height: 80px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 1.8rem;
            box-shadow: 0 15px 25px -8px rgba(219, 39, 119, 0.35);
            transition: all 0.3s;
        }

        .logo-circle {
            width: 70px;
            height: 70px;
            background: linear-gradient(145deg, var(--primary-pink), var(--primary-pink-light));
            border-radius: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 15px 25px -8px rgba(219, 39, 119, 0.35);
            transition: all 0.3s;
        }

        .logo-circle i {
            font-size: 2rem;
            color: white;
        }

        .cashier-logo h3 {
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-pink), var(--primary-pink-light));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 0.25rem;
        }

        .cashier-logo p {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .role-hint {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(219,39,119,0.1);
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--primary-pink);
            margin-top: 0.8rem;
        }

        /* Form inputs */
        .input-field {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .input-field i:first-child {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 1rem;
            transition: 0.2s;
            z-index: 2;
        }

        .input-field input {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 3rem;
            border: 1.5px solid var(--input-border);
            border-radius: 1.2rem;
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.25s;
            background: var(--input-bg);
            color: var(--text-primary);
            font-weight: 500;
        }

        .input-field input:focus {
            border-color: var(--primary-pink);
            outline: none;
            box-shadow: 0 0 0 3px rgba(219, 39, 119, 0.1);
            background: var(--card-bg);
        }

        .input-field input:focus + i:first-child {
            color: var(--primary-pink);
        }

        .toggle-pwd {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-secondary);
            z-index: 2;
            transition: color 0.2s;
        }

        .toggle-pwd:hover {
            color: var(--primary-pink);
        }

        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1.5rem 0 1.8rem;
            font-size: 0.8rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            font-weight: 500;
            color: var(--text-primary);
        }

        .checkbox-label input {
            width: 16px;
            height: 16px;
            accent-color: var(--primary-pink);
            cursor: pointer;
        }

        .forgot-link {
            color: var(--primary-pink);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.75rem;
            transition: 0.2s;
            display: flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
        }

        .forgot-link:hover {
            color: var(--primary-pink-light);
        }

        .login-button {
            width: 100%;
            background: linear-gradient(105deg, var(--primary-pink), var(--primary-pink-light));
            border: none;
            padding: 0.9rem;
            border-radius: 2rem;
            color: white;
            font-weight: 700;
            font-size: 0.95rem;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 18px -6px rgba(219, 39, 119, 0.4);
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 24px -8px rgba(219, 39, 119, 0.5);
        }

        .login-button:active {
            transform: translateY(1px);
        }

        .login-button.loading {
            opacity: 0.8;
            pointer-events: none;
            transform: scale(0.98);
        }

        .register-redirect {
            text-align: center;
            margin-top: 1.8rem;
            padding-top: 1.2rem;
            border-top: 1px solid var(--border-color);
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .register-redirect a {
            color: var(--primary-pink);
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
        }

        .register-redirect a:hover {
            gap: 10px;
        }

        /* Alert messages */
        .alert-message {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid #ef4444;
            border-radius: 1rem;
            padding: 0.8rem 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.8rem;
            color: #ef4444;
            font-weight: 500;
            animation: slideDown 0.35s ease;
        }

        .success-message {
            background: rgba(16, 185, 129, 0.1);
            border-left-color: #10b981;
            color: #10b981;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Toast notification */
        .toast-modern {
            position: fixed;
            bottom: 28px;
            right: 28px;
            background: rgba(131,24,67,0.95);
            backdrop-filter: blur(12px);
            color: white;
            padding: 12px 22px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 1000;
            box-shadow: 0 20px 35px -8px rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.12);
            font-family: inherit;
            animation: toastSlideUp 0.3s ease forwards;
        }

        [data-theme="dark"] .toast-modern {
            background: rgba(219,39,119,0.95);
        }

        @keyframes toastSlideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .toast-out {
            animation: toastFadeOut 0.25s ease forwards;
        }

        @keyframes toastFadeOut {
            to {
                opacity: 0;
                transform: translateY(20px);
            }
        }

        /* Ripple effect */
        .login-button {
            position: relative;
            overflow: hidden;
        }

        .ripple-effect {
            position: absolute;
            border-radius: 50%;
            transform: scale(0);
            animation: rippleAnim 0.5s linear forwards;
            background: rgba(255,255,240,0.5);
            pointer-events: none;
        }

        @keyframes rippleAnim {
            0% { transform: scale(0); opacity: 0.5;}
            100% { transform: scale(4); opacity: 0;}
        }

        /* Responsive */
        @media (max-width: 600px) {
            .login-card {
                padding: 1.5rem;
                margin: 1rem;
            }
            .logo-circle, .site-logo {
                width: 55px;
                height: 55px;
            }
            .logo-circle i {
                font-size: 1.6rem;
            }
            .options-row {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">
    <!-- Modern gradient orbs -->
    <div class="gradient-orb orb-1"></div>
    <div class="gradient-orb orb-2"></div>
    <div class="gradient-orb orb-3"></div>

    <div class="login-wrapper">
        <div class="login-card">
            <!-- Back to Home Button -->
            <a href="../index.php" class="back-home">
                <i class="fas fa-arrow-left"></i>
                <span>ត្រឡប់ទៅទំព័រដើម</span>
            </a>

            <div class="cashier-logo">
                <!-- Logo Display - Dynamic from admin_settings -->
                <div class="logo-wrapper">
                    <?php if (!empty($logo_path) && file_exists($logo_path)): ?>
                        <img src="<?= htmlspecialchars($logo_path) ?>" alt="<?= htmlspecialchars($site_name) ?>" class="site-logo">
                    <?php else: ?>
                        <div class="logo-circle">
                            <i class="fas fa-cash-register"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <h3><?= htmlspecialchars($site_name) ?> Cashier</h3>
                <p>ចូលប្រើផ្ទាំងគ្រប់គ្រងអ្នកគិតលុយ</p>
                <div class="role-hint">
                    <i class="fas fa-user-check"></i> សម្រាប់តួនាទី Cashier ប៉ុណ្ណោះ
                </div>
            </div>

            <!-- PHP messages -->
            <?php if(isset($error) && !empty($error)): ?>
                <div class="alert-message">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            <?php if(isset($success) && !empty($success)): ?>
                <div class="alert-message success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="cashierLoginForm">
                <div class="input-field">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" id="email" placeholder="អាសយដ្ឋានអ៊ីមែល" 
                           value="<?= htmlspecialchars($remembered_email) ?>" required autofocus autocomplete="email">
                </div>

                <div class="input-field">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="ពាក្យសម្ងាត់" required autocomplete="current-password">
                    <i class="fas fa-eye-slash toggle-pwd" id="togglePasswordIcon"></i>
                </div>

                <div class="options-row">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember" <?= $remember_checked ? 'checked' : '' ?>>
                        <span>ចងចាំខ្ញុំ</span>
                    </label>
                    <span class="forgot-link" id="forgotPasswordBtn">
                        <i class="fas fa-key"></i> ភ្លេចពាក្យសម្ងាត់?
                    </span>
                </div>

                <button type="submit" name="login" class="login-button" id="loginSubmitBtn">
                    <i class="fas fa-arrow-right-to-bracket"></i> 
                    <span>ចូលប្រព័ន្ធ</span>
                </button>

                <div class="register-redirect">
                    <p>មិនទាន់មានគណនី? <a href="register.php"><i class="fas fa-user-plus"></i> បង្កើតគណនី</a></p>
                    <p style="font-size: 0.65rem; margin-top: 0.5rem;"><i class="fas fa-store"></i> សម្រាប់បុគ្គលិកផ្នែកលក់ និងអ្នកគិតលុយ</p>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function() {
            // Toggle password visibility
            const toggleIcon = document.getElementById('togglePasswordIcon');
            const passwordField = document.getElementById('password');
            
            if (toggleIcon && passwordField) {
                toggleIcon.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordField.setAttribute('type', type);
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }

            // Forgot password handler
            const forgotBtn = document.getElementById('forgotPasswordBtn');
            if (forgotBtn) {
                forgotBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    showModernToast('សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ ដើម្បីកំណត់ពាក្យសម្ងាត់អ្នកគិតលុយឡើងវិញ', 'info');
                });
            }

            // Form submission with loading state
            const loginForm = document.getElementById('cashierLoginForm');
            const loginBtn = document.getElementById('loginSubmitBtn');

            if (loginForm && loginBtn) {
                loginForm.addEventListener('submit', function(e) {
                    const emailInput = document.querySelector('input[name="email"]');
                    const passwordInput = document.querySelector('input[name="password"]');
                    const email = emailInput ? emailInput.value.trim() : '';
                    const password = passwordInput ? passwordInput.value : '';
                    
                    if (!email || !password) {
                        e.preventDefault();
                        showModernToast('សូមបំពេញអ៊ីមែល និងពាក្យសម្ងាត់', 'error');
                        return;
                    }
                    
                    // Add loading state
                    loginBtn.classList.add('loading');
                    const originalContent = loginBtn.innerHTML;
                    loginBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> <span>កំពុងផ្ទៀងផ្ទាត់...</span>';
                    
                    setTimeout(() => {
                        if (loginBtn.classList.contains('loading')) {
                            loginBtn.classList.remove('loading');
                            loginBtn.innerHTML = originalContent;
                        }
                    }, 8000);
                });
            }

            // Modern Toast notification system
            function showModernToast(message, type = 'info') {
                const existingToast = document.querySelector('.toast-modern');
                if (existingToast) existingToast.remove();
                
                const toast = document.createElement('div');
                toast.className = 'toast-modern';
                
                let icon = '<i class="fas fa-circle-info" style="color: #f472b6;"></i>';
                if (type === 'error') {
                    icon = '<i class="fas fa-circle-exclamation" style="color: #ef4444;"></i>';
                } else if (type === 'success') {
                    icon = '<i class="fas fa-circle-check" style="color: #10b981;"></i>';
                }
                
                toast.innerHTML = `${icon} <span style="font-weight: 500;">${message}</span>`;
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    toast.classList.add('toast-out');
                    setTimeout(() => {
                        if (toast && toast.remove) toast.remove();
                    }, 280);
                }, 3800);
            }

            // Card entrance animation
            const card = document.querySelector('.login-card');
            if (card) {
                card.style.opacity = '0';
                card.style.transform = 'scale(0.98)';
                setTimeout(() => {
                    card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'scale(1)';
                }, 50);
            }

            // Ripple effect on button
            if (loginBtn) {
                loginBtn.addEventListener('mousedown', function(e) {
                    const ripple = document.createElement('span');
                    ripple.classList.add('ripple-effect');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = e.clientX - rect.left - size/2 + 'px';
                    ripple.style.top = e.clientY - rect.top - size/2 + 'px';
                    this.appendChild(ripple);
                    setTimeout(() => ripple.remove(), 600);
                });
            }

            // Input focus effects
            const inputs = document.querySelectorAll('.input-field input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    const icon = this.parentElement.querySelector('i:first-child');
                    if (icon) icon.style.color = '#db2777';
                });
                input.addEventListener('blur', function() {
                    const icon = this.parentElement.querySelector('i:first-child');
                    if (icon && !this.value) icon.style.color = 'var(--text-secondary)';
                    else if (icon) icon.style.color = '#db2777';
                });
                if (input.value) {
                    const icon = input.parentElement.querySelector('i:first-child');
                    if (icon) icon.style.color = '#db2777';
                }
            });

            // Create floating food particles
            const foodIcons = ['🍕', '🍔', '🍟', '🌮', '🥗', '🍜', '🍣', '🥘', '🍝'];
            for (let i = 0; i < 20; i++) {
                const particle = document.createElement('div');
                particle.className = 'food-particle';
                particle.innerHTML = foodIcons[Math.floor(Math.random() * foodIcons.length)];
                particle.style.left = Math.random() * 100 + '%';
                particle.style.fontSize = (Math.random() * 18 + 12) + 'px';
                particle.style.animationDuration = (Math.random() * 18 + 12) + 's';
                particle.style.animationDelay = (Math.random() * 15) + 's';
                document.body.appendChild(particle);
            }

            // Theme sync with header - listen for theme changes
            window.addEventListener('themeChanged', function(e) {
                document.documentElement.setAttribute('data-theme', e.detail.theme);
                document.body.setAttribute('data-theme', e.detail.theme);
            });
            
            // Apply initial theme from cookie
            const savedTheme = '<?= $current_theme ?>';
            if (savedTheme) {
                document.documentElement.setAttribute('data-theme', savedTheme);
                document.body.setAttribute('data-theme', savedTheme);
            }
        })();
    </script>
</body>
</html>