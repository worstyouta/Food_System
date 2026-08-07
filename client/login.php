<?php
session_start();
include("../database/db.php");

// Fetch site settings from database
$settings_query = "SELECT * FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
$site_settings = $settings_result->fetch_assoc();

// Set site variables with fallbacks
$site_name = $site_settings['site_name'] ?? 'FoodieExpress';
$site_phone = $site_settings['site_phone'] ?? '096 244 0903';
$site_email = $site_settings['site_email'] ?? 'info@foodieexpress.com';
$site_logo = $site_settings['logo'] ?? null;

// Handle logo path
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

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Login page translations - COMPLETE with all missing keys
$login_translations = [
    'km' => [
        'page_title' => 'ចូលប្រព័ន្ធ',
        'back_home' => 'ត្រឡប់ទៅទំព័រដើម',
        'welcome_back' => 'សូមស្វាគមន៍ត្រឡប់មកវិញ',
        'login_subtitle' => 'ចូលប្រព័ន្ធដើម្បីបញ្ជាទិញអាហារឆ្ងាញ់ៗ',
        'role_customer' => 'អតិថិជន',
        'email' => 'អាសយដ្ឋានអ៊ីមែល',
        'password' => 'ពាក្យសម្ងាត់',
        'remember_me' => 'ចងចាំខ្ញុំ',
        'forgot_password' => 'ភ្លេចពាក្យសម្ងាត់?',
        'login' => 'ចូលប្រព័ន្ធ',
        'no_account' => 'មិនទាន់មានគណនី?',
        'register_now' => 'ចុះឈ្មោះជាអតិថិជន',
        'contact' => 'សម្រាប់ទនាក់ទំនង',
        'forgot_modal_title' => 'ភ្លេចពាក្យសម្ងាត់?',
        'forgot_modal_text' => 'បញ្ចូលអ៊ីមែលរបស់អ្នក ដើម្បីទទួលបានតំណកំណត់ពាក្យសម្ងាត់ថ្មី',
        'send_link' => 'ផ្ញើតំណកំណត់ពាក្យសម្ងាត់',
        'contact_email' => 'អ៊ីមែលសម្រាប់ទំនាក់ទំនង',
        'dark_mode' => 'ងងឹត',
        'light_mode' => 'ភ្លឺ',
        'english' => 'English',
        'khmer' => 'ខ្មែរ',
        'email_password_incorrect' => 'អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ',
        'account_not_found' => 'រកមិនឃើញគណនីអតិថិជនទេ',
        'fill_all_fields' => 'សូមបញ្ចូលអ៊ីមែល និងពាក្យសម្ងាត់',
    ],
    'en' => [
        'page_title' => 'Login',
        'back_home' => 'Back to Home',
        'welcome_back' => 'Welcome Back',
        'login_subtitle' => 'Login to order delicious food',
        'role_customer' => 'Customer',
        'email' => 'Email Address',
        'password' => 'Password',
        'remember_me' => 'Remember Me',
        'forgot_password' => 'Forgot Password?',
        'login' => 'Login',
        'no_account' => "Don't have an account?",
        'register_now' => 'Register as Customer',
        'contact' => 'Contact',
        'forgot_modal_title' => 'Forgot Password?',
        'forgot_modal_text' => 'Enter your email to receive password reset link',
        'send_link' => 'Send Reset Link',
        'contact_email' => 'Contact Email',
        'dark_mode' => 'Dark',
        'light_mode' => 'Light',
        'english' => 'English',
        'khmer' => 'Khmer',
        'email_password_incorrect' => 'Email or password is incorrect',
        'account_not_found' => 'Customer account not found',
        'fill_all_fields' => 'Please enter email and password',
    ]
];

// Helper function for login translation
function lt($key, $lang) {
    global $login_translations;
    return isset($login_translations[$lang][$key]) ? $login_translations[$lang][$key] : $login_translations['km'][$key];
}

$error = "";
$success = "";

// Handle client login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;

    if ($email && $password) {
        $stmt = $conn->prepare("SELECT id, name, email, password, phone, address, profile_image 
                                FROM users 
                                WHERE email=? 
                                LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];
                $_SESSION['user_address'] = $user['address'];
                $_SESSION['user_profile'] = $user['profile_image'];
                $_SESSION['user_role'] = 'client';

                if ($remember) {
                    setcookie('client_email', $email, time() + (86400 * 30), "/");
                    setcookie('client_remember', '1', time() + (86400 * 30), "/");
                } else {
                    setcookie('client_email', '', time() - 3600, "/");
                    setcookie('client_remember', '', time() - 3600, "/");
                }

                header("Location: ../client/index.php");
                exit;
            } else {
                $error = lt('email_password_incorrect', $current_lang);
            }
        } else {
            $error = lt('account_not_found', $current_lang);
        }
    } else {
        $error = lt('fill_all_fields', $current_lang);
    }
}

// Get remembered email from cookie
$remembered_email = isset($_COOKIE['client_email']) ? $_COOKIE['client_email'] : '';
$remember_checked = isset($_COOKIE['client_remember']) ? true : false;

// Check for success message from registration
if (isset($_SESSION['registration_success'])) {
    $success = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
}

// Get current theme preference
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>" data-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= lt('page_title', $current_lang) ?> | <?= htmlspecialchars($site_name) ?></title>
    <meta name="description" content="<?= lt('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?>">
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
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: rgba(15, 23, 42, 0.85);
            --card-border: rgba(255,255,255,0.1);
            --input-bg: rgba(255,255,255,0.05);
            --input-border: rgba(255,255,255,0.1);
            --input-focus: #14b8a6;
            --primary-gradient: linear-gradient(145deg, #0d9488, #14b8a6);
            --primary-dark: #0f766e;
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
        }

        [data-theme="light"] {
            --bg-primary: #f1f5f9;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --card-bg: rgba(255, 255, 255, 0.95);
            --card-border: rgba(0,0,0,0.08);
            --input-bg: rgba(0,0,0,0.03);
            --input-border: rgba(0,0,0,0.1);
        }

        body {
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            position: relative;
            overflow-x: hidden;
            transition: background 0.3s ease;
        }

        [data-theme="light"] body {
            background: linear-gradient(145deg, #e2e8f0 0%, #f1f5f9 50%, #e2e8f0 100%);
        }

        /* Premium gradient orbs */
        .gradient-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(100px);
            z-index: 0;
            pointer-events: none;
        }

        .orb-1 {
            width: 60vw;
            height: 60vw;
            background: radial-gradient(circle, rgba(20,184,166,0.25) 0%, rgba(13,148,136,0.1) 100%);
            top: -30vh;
            right: -20vw;
            animation: floatOrb 20s infinite alternate ease-in-out;
        }

        .orb-2 {
            width: 50vw;
            height: 50vw;
            background: radial-gradient(circle, rgba(59,130,246,0.2) 0%, rgba(37,99,235,0.1) 100%);
            bottom: -20vh;
            left: -25vw;
            animation: floatOrb 25s infinite alternate-reverse ease-in-out;
        }

        [data-theme="light"] .orb-1,
        [data-theme="light"] .orb-2 {
            opacity: 0.5;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); opacity: 0.4; }
            100% { transform: translate(5%, 8%) scale(1.12); opacity: 0.7; }
        }

        .login-container {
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
            backdrop-filter: blur(16px);
            border-radius: 2.5rem;
            overflow: hidden;
            box-shadow: 0 35px 60px -20px rgba(0, 0, 0, 0.4), 0 0 0 1px var(--card-border);
            transition: transform 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            padding: 2.5rem;
        }

        .login-card:hover {
            transform: translateY(-5px);
        }

        /* Language Switcher at top */
        .lang-switcher-top {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 1rem;
            gap: 8px;
        }

        .lang-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid var(--card-border);
            border-radius: 40px;
            padding: 6px 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .lang-btn:hover {
            background: rgba(20,184,166,0.2);
            transform: translateY(-2px);
        }

        .lang-btn.active {
            background: var(--primary-gradient);
            color: white;
            border-color: transparent;
        }

        .lang-flag-icon {
            width: 20px;
            height: 14px;
            border-radius: 2px;
            object-fit: cover;
        }

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            margin-bottom: 1.8rem;
            transition: all 0.3s ease;
            font-family: inherit;
            border: 1px solid var(--card-border);
            width: fit-content;
        }

        .back-home:hover {
            background: rgba(20,184,166,0.3);
            color: #5eead4;
            transform: translateX(-3px);
        }

        .logo-section {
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
            box-shadow: 0 15px 30px -8px rgba(20,184,166,0.4);
            transition: all 0.3s;
        }

        .logo-icon {
            width: 70px;
            height: 70px;
            background: var(--primary-gradient);
            border-radius: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 15px 30px -8px rgba(20,184,166,0.4);
            transition: all 0.3s;
        }

        .logo-icon i {
            font-size: 2rem;
            color: white;
        }

        .logo-section h1 {
            font-size: 1.6rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 0.25rem;
        }

        .logo-section p {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .role-hint {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(20,184,166,0.15);
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #5eead4;
            margin-top: 0.8rem;
        }

        .input-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 1rem;
            transition: 0.2s;
            z-index: 2;
        }

        .input-group input {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 3rem;
            border: 1.5px solid var(--input-border);
            border-radius: 1rem;
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.25s;
            background: var(--input-bg);
            color: var(--text-primary);
            font-weight: 500;
        }

        .input-group input::placeholder {
            color: var(--text-secondary);
        }

        .input-group input:focus {
            border-color: var(--input-focus);
            outline: none;
            box-shadow: 0 0 0 3px rgba(20,184,166,0.2);
            background: rgba(255,255,255,0.08);
        }

        .input-group input:focus + .input-icon {
            color: #5eead4;
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-secondary);
            z-index: 2;
            transition: color 0.2s;
        }

        .password-toggle:hover {
            color: #5eead4;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1.5rem 0 1.8rem;
            font-size: 0.8rem;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .checkbox-wrapper input {
            width: 16px;
            height: 16px;
            accent-color: #14b8a6;
            cursor: pointer;
        }

        .forgot-link {
            color: #5eead4;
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
            color: #14b8a6;
        }

        .login-btn {
            width: 100%;
            background: var(--primary-gradient);
            border: none;
            padding: 0.9rem;
            border-radius: 1rem;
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
            box-shadow: 0 8px 20px -6px rgba(20,184,166,0.4);
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px -8px rgba(20,184,166,0.6);
        }

        .login-btn:active {
            transform: translateY(1px);
        }

        .login-btn.loading {
            opacity: 0.8;
            pointer-events: none;
            transform: scale(0.98);
        }

        .register-section {
            text-align: center;
            margin-top: 1.8rem;
            padding-top: 1.2rem;
            border-top: 1px solid var(--card-border);
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .register-section a {
            color: #5eead4;
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
        }

        .register-section a:hover {
            gap: 10px;
            color: #14b8a6;
        }

        .alert-message {
            background: rgba(239, 68, 68, 0.15);
            border-left: 4px solid var(--error);
            border-radius: 1rem;
            padding: 0.8rem 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.8rem;
            color: #fca5a5;
            font-weight: 500;
            animation: slideDown 0.35s ease;
        }

        .success-message {
            background: rgba(16, 185, 129, 0.15);
            border-left-color: var(--success);
            color: #6ee7b7;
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

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            border-radius: 2rem;
            padding: 2rem;
            max-width: 450px;
            width: 90%;
            border: 1px solid var(--card-border);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }

        .modal-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .modal-header i {
            font-size: 3rem;
            color: #5eead4;
            margin-bottom: 0.5rem;
        }

        .modal-header h3 {
            font-size: 1.5rem;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .modal-header p {
            color: var(--text-secondary);
            font-size: 0.85rem;
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1.5rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-secondary);
            transition: 0.2s;
        }

        .modal-close:hover {
            color: var(--error);
        }

        .modal-footer {
            margin-top: 1.5rem;
            text-align: center;
            padding-top: 1rem;
            border-top: 1px solid var(--card-border);
        }

        /* Toast notification */
        .toast-modern {
            position: fixed;
            bottom: 28px;
            right: 28px;
            background: rgba(15, 23, 42, 0.95);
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
            box-shadow: 0 20px 35px -8px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
            font-family: inherit;
            animation: toastSlideUp 0.3s ease forwards;
        }

        [data-theme="dark"] .toast-modern {
            background: rgba(20,184,166,0.95);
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
        .ripple-effect {
            position: absolute;
            border-radius: 50%;
            transform: scale(0);
            animation: rippleAnim 0.5s linear forwards;
            background: rgba(255,255,240,0.3);
            pointer-events: none;
        }

        @keyframes rippleAnim {
            0% { transform: scale(0); opacity: 0.5;}
            100% { transform: scale(4); opacity: 0;}
        }

        @media (max-width: 600px) {
            .login-card {
                padding: 1.8rem;
                margin: 1rem;
            }
            .logo-icon, .site-logo {
                width: 55px;
                height: 55px;
            }
            .logo-icon i {
                font-size: 1.6rem;
            }
            .form-options {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }
            .lang-switcher-top {
                margin-bottom: 0.5rem;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">
    <div class="gradient-orb orb-1"></div>
    <div class="gradient-orb orb-2"></div>

    <div class="login-container">
        <div class="login-card">
            <a href="index.php" class="back-home">
                <i class="fas fa-arrow-left"></i>
                <span><?= lt('back_home', $current_lang) ?></span>
            </a>

            <div class="logo-section">
                <div class="logo-wrapper">
                    <?php if (!empty($logo_path) && file_exists($logo_path)): ?>
                        <img src="<?= htmlspecialchars($logo_path) ?>" alt="<?= htmlspecialchars($site_name) ?>" class="site-logo">
                    <?php else: ?>
                        <div class="logo-icon">
                            <i class="fas fa-hamburger"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <h1><?= htmlspecialchars($site_name) ?></h1>
                <p><?= lt('login_subtitle', $current_lang) ?></p>
                <div class="role-hint">
                    <i class="fas fa-user-check"></i><?= lt('role_customer', $current_lang) ?>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert-message">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert-message success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="input-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="email" id="email" placeholder="<?= lt('email', $current_lang) ?>" 
                           value="<?= htmlspecialchars($remembered_email) ?>" required autofocus autocomplete="email">
                </div>

                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" id="password" placeholder="<?= lt('password', $current_lang) ?>" required autocomplete="current-password">
                    <i class="fas fa-eye-slash password-toggle" id="togglePassword"></i>
                </div>

                <div class="form-options">
                    <label class="checkbox-wrapper">
                        <input type="checkbox" name="remember" <?= $remember_checked ? 'checked' : '' ?>>
                        <span><?= lt('remember_me', $current_lang) ?></span>
                    </label>
                    <span class="forgot-link" id="forgotPasswordBtn">
                        <i class="fas fa-key"></i> <?= lt('forgot_password', $current_lang) ?>
                    </span>
                </div>

                <button type="submit" name="login" class="login-btn" id="loginBtn">
                    <i class="fas fa-arrow-right-to-bracket"></i>
                    <span><?= lt('login', $current_lang) ?></span>
                </button>

                <div class="register-section">
                    <p><?= lt('no_account', $current_lang) ?> <a href="register.php"><i class="fas fa-user-plus"></i> <?= lt('register_now', $current_lang) ?></a></p>
                    <p style="font-size: 0.65rem; margin-top: 0.5rem;">
                        <i class="fas fa-phone-alt"></i> <?= lt('contact', $current_lang) ?>: <?= htmlspecialchars($site_phone) ?>
                    </p>
                </div>
            </form>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div class="modal" id="forgotModal">
        <div class="modal-content">
            <span class="modal-close" id="closeModal">&times;</span>
            <div class="modal-header">
                <i class="fas fa-key"></i>
                <h3><?= lt('forgot_modal_title', $current_lang) ?></h3>
                <p><?= lt('forgot_modal_text', $current_lang) ?></p>
            </div>
            <form method="POST" id="forgotForm">
                <div class="input-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="forgot_email" id="forgot_email" placeholder="<?= lt('email', $current_lang) ?>" required>
                </div>
                <button type="submit" name="forgot_password" class="login-btn" id="forgotBtn">
                    <i class="fas fa-paper-plane"></i>
                    <span><?= lt('send_link', $current_lang) ?></span>
                </button>
            </form>
            <div class="modal-footer">
                <p style="font-size: 0.7rem; color: var(--text-secondary);">
                    <i class="fas fa-envelope"></i> <?= lt('contact_email', $current_lang) ?>: <?= htmlspecialchars($site_email) ?>
                </p>
            </div>
        </div>
    </div>

    <script>
        (function() {
            // Language Switcher functionality
            const langBtns = document.querySelectorAll('.lang-btn');
            
            function switchLanguage(lang) {
                const currentLang = '<?= $current_lang ?>';
                if (lang === currentLang) return;
                
                // Set cookie for language preference (expires in 30 days)
                const expiryDate = new Date();
                expiryDate.setDate(expiryDate.getDate() + 30);
                document.cookie = `client_language=${lang}; expires=${expiryDate.toUTCString()}; path=/`;
                
                // Reload the page to apply language change
                window.location.reload();
            }
            
            langBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const lang = this.getAttribute('data-lang');
                    switchLanguage(lang);
                });
            });
            
            // Toggle password visibility
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');

            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = passwordInput.type === 'password' ? 'text' : 'password';
                    passwordInput.type = type;
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }

            // Forgot password modal
            const forgotBtn = document.getElementById('forgotPasswordBtn');
            const forgotModal = document.getElementById('forgotModal');
            const closeModal = document.getElementById('closeModal');

            if (forgotBtn) {
                forgotBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    forgotModal.classList.add('active');
                });
            }

            if (closeModal) {
                closeModal.addEventListener('click', function() {
                    forgotModal.classList.remove('active');
                });
            }

            window.addEventListener('click', function(e) {
                if (e.target === forgotModal) {
                    forgotModal.classList.remove('active');
                }
            });

            // Form submission with loading state
            const loginForm = document.getElementById('loginForm');
            const loginBtn = document.getElementById('loginBtn');

            // Modern Toast notification system
            function showModernToast(message, type = 'info') {
                const existingToast = document.querySelector('.toast-modern');
                if (existingToast) {
                    existingToast.style.animation = 'toastFadeOut 0.25s ease forwards';
                    setTimeout(() => existingToast.remove(), 300);
                }
                
                const toast = document.createElement('div');
                toast.className = 'toast-modern';
                
                let icon = '<i class="fas fa-circle-info"></i>';
                if (type === 'error') {
                    icon = '<i class="fas fa-circle-exclamation"></i>';
                    toast.style.background = '#ef4444';
                } else if (type === 'success') {
                    icon = '<i class="fas fa-circle-check"></i>';
                    toast.style.background = '#10b981';
                } else {
                    toast.style.background = '#0d9488';
                }
                
                toast.innerHTML = `${icon} <span style="font-weight: 500;">${message}</span>`;
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    toast.style.animation = 'toastFadeOut 0.25s ease forwards';
                    setTimeout(() => {
                        if (toast && toast.remove) toast.remove();
                    }, 300);
                }, 4000);
            }

            if (loginForm && loginBtn) {
                loginForm.addEventListener('submit', function(e) {
                    const email = document.querySelector('input[name="email"]').value.trim();
                    const password = document.querySelector('input[name="password"]').value;
                    
                    if (!email || !password) {
                        e.preventDefault();
                        showModernToast('<?= lt('fill_all_fields', $current_lang) ?>', 'error');
                        return;
                    }
                    
                    loginBtn.classList.add('loading');
                    const originalContent = loginBtn.innerHTML;
                    loginBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> <span><?= $current_lang === 'en' ? 'Verifying...' : 'កំពុងផ្ទៀងផ្ទាត់...' ?></span>';
                    
                    setTimeout(() => {
                        if (loginBtn.classList.contains('loading')) {
                            loginBtn.classList.remove('loading');
                            loginBtn.innerHTML = originalContent;
                        }
                    }, 8000);
                });
            }

            // Forgot form submission
            const forgotForm = document.getElementById('forgotForm');
            const forgotSubmitBtn = document.getElementById('forgotBtn');

            if (forgotForm && forgotSubmitBtn) {
                forgotForm.addEventListener('submit', function(e) {
                    const email = document.getElementById('forgot_email').value.trim();
                    
                    if (!email) {
                        e.preventDefault();
                        showModernToast('<?= $current_lang === 'en' ? 'Please enter your email' : 'សូមបញ្ចូលអ៊ីមែលរបស់អ្នក' ?>', 'error');
                        return;
                    }
                    
                    forgotSubmitBtn.classList.add('loading');
                    const originalText = forgotSubmitBtn.innerHTML;
                    forgotSubmitBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> <span><?= $current_lang === 'en' ? 'Processing...' : 'កំពុងដំណើរការ...' ?></span>';
                    
                    setTimeout(() => {
                        if (forgotSubmitBtn.classList.contains('loading')) {
                            forgotSubmitBtn.classList.remove('loading');
                            forgotSubmitBtn.innerHTML = originalText;
                        }
                    }, 5000);
                });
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

            // Ripple effect on buttons
            const buttons = document.querySelectorAll('.login-btn');
            buttons.forEach(btn => {
                btn.addEventListener('mousedown', function(e) {
                    const ripple = document.createElement('span');
                    ripple.classList.add('ripple-effect');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = e.clientX - rect.left - size/2 + 'px';
                    ripple.style.top = e.clientY - rect.top - size/2 + 'px';
                    this.style.position = 'relative';
                    this.style.overflow = 'hidden';
                    this.appendChild(ripple);
                    setTimeout(() => ripple.remove(), 600);
                });
            });

            // Input focus effects
            const inputs = document.querySelectorAll('.input-group input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    const icon = this.parentElement.querySelector('.input-icon');
                    if (icon) icon.style.color = '#5eead4';
                });
                input.addEventListener('blur', function() {
                    const icon = this.parentElement.querySelector('.input-icon');
                    if (icon && !this.value) icon.style.color = 'var(--text-secondary)';
                    else if (icon) icon.style.color = '#5eead4';
                });
                if (input.value) {
                    const icon = input.parentElement.querySelector('.input-icon');
                    if (icon) icon.style.color = '#5eead4';
                }
            });

            // Auto-hide messages after 5 seconds
            const alertMessages = document.querySelectorAll('.alert-message');
            alertMessages.forEach(msg => {
                setTimeout(() => {
                    msg.style.opacity = '0';
                    msg.style.transform = 'translateY(-10px)';
                    msg.style.transition = 'all 0.3s ease';
                    setTimeout(() => msg.remove(), 300);
                }, 5000);
            });
        })();
    </script>
</body>
</html>