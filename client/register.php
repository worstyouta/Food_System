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
$site_address = $site_settings['site_address'] ?? '';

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

// Registration page translations
$reg_translations = [
    'km' => [
        'page_title' => 'ចុះឈ្មោះអតិថិជន',
        'back_home' => 'ត្រឡប់ទៅទំព័រដើម',
        'create_account' => 'បង្កើតគណនី',
        'register_subtitle' => 'ចាប់ផ្តើមបញ្ជាទិញអាហារឆ្ងាញ់ៗ',
        'customer' => 'អតិថិជន',
        'full_name' => 'ឈ្មោះពេញ',
        'email' => 'អាសយដ្ឋានអ៊ីមែល',
        'phone' => 'លេខទូរស័ព្ទ (ស្រេចចិត្ត)',
        'address' => 'អាសយដ្ឋាន (ស្រេចចិត្ត)',
        'password' => 'ពាក្យសម្ងាត់',
        'confirm_password' => 'បញ្ជាក់ពាក្យសម្ងាត់',
        'register' => 'បង្កើតគណនី',
        'have_account' => 'មានគណនីរួចហើយ?',
        'login_here' => 'ចូលប្រព័ន្ធនៅទីនេះ',
        'password_length' => '≥6 តួអក្សរ',
        'password_letter' => 'អក្សរ A-Z',
        'password_number' => 'លេខ 0-9',
        'fill_all_fields' => 'សូមបំពេញឈ្មោះ អ៊ីមែល និងពាក្យសម្ងាត់',
        'password_mismatch' => 'ពាក្យសម្ងាត់មិនត្រូវគ្នា',
        'password_min' => 'ពាក្យសម្ងាត់ត្រូវតែមានយ៉ាងហោចណាស់ 6 តួអក្សរ',
        'email_exists' => 'អ៊ីមែលមានរួចហើយ។ សូមប្រើអ៊ីមែលផ្សេង',
        'register_success' => 'គណនីអតិថិជនត្រូវបានបង្កើតដោយជោគជ័យ!',
        'register_failed' => 'ការចុះឈ្មោះបរាជ័យ។ សូមព្យាយាមម្តងទៀត',
        'contact' => 'សម្រាប់ទនាក់ទំនង',
        'khmer' => 'ខ្មែរ',
        'english' => 'English',
    ],
    'en' => [
        'page_title' => 'Customer Registration',
        'back_home' => 'Back to Home',
        'create_account' => 'Create Account',
        'register_subtitle' => 'Start ordering delicious food',
        'customer' => 'Customer',
        'full_name' => 'Full Name',
        'email' => 'Email Address',
        'phone' => 'Phone Number (Optional)',
        'address' => 'Address (Optional)',
        'password' => 'Password',
        'confirm_password' => 'Confirm Password',
        'register' => 'Create Account',
        'have_account' => 'Already have an account?',
        'login_here' => 'Login here',
        'password_length' => '≥6 characters',
        'password_letter' => 'Letters A-Z',
        'password_number' => 'Numbers 0-9',
        'fill_all_fields' => 'Please fill in name, email and password',
        'password_mismatch' => 'Passwords do not match',
        'password_min' => 'Password must be at least 6 characters',
        'email_exists' => 'Email already exists. Please use another email',
        'register_success' => 'Customer account created successfully!',
        'register_failed' => 'Registration failed. Please try again',
        'contact' => 'Contact',
        'khmer' => 'Khmer',
        'english' => 'English',
    ]
];

// Helper function for registration translation
function rt($key, $lang) {
    global $reg_translations;
    return isset($reg_translations[$lang][$key]) ? $reg_translations[$lang][$key] : $reg_translations['km'][$key];
}

$error = "";
$success = "";

// Handle client registration
if (isset($_POST['register'])) {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = rt('fill_all_fields', $current_lang);
    } 
    elseif ($password !== $confirm) {
        $error = rt('password_mismatch', $current_lang);
    } 
    elseif (strlen($password) < 6) {
        $error = rt('password_min', $current_lang);
    }
    else {
        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = rt('email_exists', $current_lang);
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert into users table
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, address, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssss", $name, $email, $hashed_password, $phone, $address);

            if ($stmt->execute()) {
                $_SESSION['registration_success'] = rt('register_success', $current_lang) . " " . rt('login_prompt', $current_lang);
                header("Location: login.php");
                exit;
            } else {
                $error = rt('register_failed', $current_lang);
            }
        }
    }
}

// Get current theme preference
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>" data-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= rt('page_title', $current_lang) ?> | <?= htmlspecialchars($site_name) ?></title>
    <meta name="description" content="<?= rt('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>../uploads/<?= htmlspecialchars($site_logo) ?><?php else: ?>../assets/images/imageTitle.png<?php endif; ?>">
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

        .orb-3 {
            width: 40vw;
            height: 40vw;
            background: radial-gradient(circle, rgba(168,85,247,0.15) 0%, rgba(126,34,206,0.08) 100%);
            top: 40%;
            left: 30%;
            animation: floatOrb 28s infinite alternate ease-in-out;
        }

        [data-theme="light"] .orb-1,
        [data-theme="light"] .orb-2,
        [data-theme="light"] .orb-3 {
            opacity: 0.5;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); opacity: 0.4; }
            100% { transform: translate(5%, 8%) scale(1.12); opacity: 0.7; }
        }

        /* Floating client particles */
        .client-particle {
            position: fixed;
            font-size: 1rem;
            opacity: 0.05;
            pointer-events: none;
            z-index: 0;
            animation: floatParticle 20s infinite linear;
        }

        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% { opacity: 0.07; }
            90% { opacity: 0.07; }
            100% {
                transform: translateY(-20vh) rotate(360deg);
                opacity: 0;
            }
        }

        .register-container {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        /* Centered form card */
        .register-card {
            max-width: 550px;
            width: 100%;
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            border-radius: 2.5rem;
            overflow: hidden;
            box-shadow: 0 35px 60px -20px rgba(0, 0, 0, 0.4), 0 0 0 1px var(--card-border);
            transition: transform 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            padding: 2.5rem;
        }

        .register-card:hover {
            transform: translateY(-5px);
        }

        /* Language Switcher at top */
        .lang-switcher-top {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 1rem;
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
            margin-bottom: 1.2rem;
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
            padding: 0.85rem 1rem 0.85rem 2.8rem;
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

        .password-requirements {
            margin-top: 0.5rem;
            margin-bottom: 0.8rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.7rem;
            color: var(--text-secondary);
            transition: all 0.2s;
        }

        .requirement i {
            font-size: 0.65rem;
        }

        .requirement.valid {
            color: #10b981;
        }

        .register-btn {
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
            margin-top: 0.5rem;
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px -8px rgba(20,184,166,0.6);
        }

        .register-btn:active {
            transform: translateY(1px);
        }

        .register-btn.loading {
            opacity: 0.8;
            pointer-events: none;
            transform: scale(0.98);
        }

        .login-section {
            text-align: center;
            margin-top: 1.8rem;
            padding-top: 1.2rem;
            border-top: 1px solid var(--card-border);
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .login-section a {
            color: #5eead4;
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
        }

        .login-section a:hover {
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

        .register-btn {
            position: relative;
            overflow: hidden;
        }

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
            .register-card {
                padding: 1.5rem;
                margin: 1rem;
            }
            .logo-icon, .site-logo {
                width: 55px;
                height: 55px;
            }
            .logo-icon i {
                font-size: 1.6rem;
            }
            .logo-section h1 {
                font-size: 1.3rem;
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
    <div class="gradient-orb orb-3"></div>

    <div class="register-container">
        <div class="register-card">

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
                <h1><?= rt('create_account', $current_lang) ?></h1>
                <p><?= rt('register_subtitle', $current_lang) ?></p>
                <div class="role-hint">
                    <i class="fas fa-user-check"></i> <?= rt('customer', $current_lang) ?>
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

            <form method="POST" id="registerForm">
                <div class="input-group">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" name="full_name" id="full_name" placeholder="<?= rt('full_name', $current_lang) ?>" required autofocus autocomplete="name" value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>">
                </div>

                <div class="input-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="email" id="email" placeholder="<?= rt('email', $current_lang) ?>" required autocomplete="email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>

                <div class="input-group">
                    <i class="fas fa-phone input-icon"></i>
                    <input type="tel" name="phone" id="phone" placeholder="<?= rt('phone', $current_lang) ?>" autocomplete="tel" value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
                </div>

                <div class="input-group">
                    <i class="fas fa-home input-icon"></i>
                    <input type="text" name="address" id="address" placeholder="<?= rt('address', $current_lang) ?>" autocomplete="address-level1" value="<?= isset($_POST['address']) ? htmlspecialchars($_POST['address']) : '' ?>">
                </div>

                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" id="password" placeholder="<?= rt('password', $current_lang) ?>" required autocomplete="new-password">
                    <i class="fas fa-eye-slash password-toggle" id="togglePassword"></i>
                </div>

                <div class="password-requirements" id="passwordReqs">
                    <span class="requirement" id="lengthReq"><i class="fas fa-circle"></i> <?= rt('password_length', $current_lang) ?></span>
                    <span class="requirement" id="letterReq"><i class="fas fa-circle"></i> <?= rt('password_letter', $current_lang) ?></span>
                    <span class="requirement" id="numberReq"><i class="fas fa-circle"></i> <?= rt('password_number', $current_lang) ?></span>
                </div>

                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="confirm" id="confirmPassword" placeholder="<?= rt('confirm_password', $current_lang) ?>" required autocomplete="new-password">
                    <i class="fas fa-eye-slash password-toggle" id="toggleConfirmPassword"></i>
                </div>

                <button type="submit" name="register" class="register-btn" id="registerBtn">
                    <i class="fas fa-user-plus"></i>
                    <span><?= rt('register', $current_lang) ?></span>
                </button>

                <div class="login-section">
                    <p><?= rt('have_account', $current_lang) ?> <a href="login.php"><i class="fas fa-sign-in-alt"></i> <?= rt('login_here', $current_lang) ?></a></p>
                    <p style="font-size: 0.65rem; margin-top: 0.5rem;">
                        <i class="fas fa-phone-alt"></i> <?= rt('contact', $current_lang) ?>: <?= htmlspecialchars($site_phone) ?>
                    </p>
                </div>
            </form>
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
            const toggleConfirm = document.getElementById('toggleConfirmPassword');
            const confirmInput = document.getElementById('confirmPassword');

            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = passwordInput.type === 'password' ? 'text' : 'password';
                    passwordInput.type = type;
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }

            if (toggleConfirm && confirmInput) {
                toggleConfirm.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = confirmInput.type === 'password' ? 'text' : 'password';
                    confirmInput.type = type;
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }

            const lengthReq = document.getElementById('lengthReq');
            const letterReq = document.getElementById('letterReq');
            const numberReq = document.getElementById('numberReq');

            function checkPasswordStrength() {
                if (!passwordInput) return;
                const pwd = passwordInput.value;
                
                if (pwd.length >= 6) {
                    lengthReq.classList.add('valid');
                    lengthReq.innerHTML = '<i class="fas fa-check-circle"></i> <?= rt('password_length', $current_lang) ?>';
                } else {
                    lengthReq.classList.remove('valid');
                    lengthReq.innerHTML = '<i class="fas fa-circle"></i> <?= rt('password_length', $current_lang) ?>';
                }
                
                if (/[a-zA-Z]/.test(pwd)) {
                    letterReq.classList.add('valid');
                    letterReq.innerHTML = '<i class="fas fa-check-circle"></i> <?= rt('password_letter', $current_lang) ?>';
                } else {
                    letterReq.classList.remove('valid');
                    letterReq.innerHTML = '<i class="fas fa-circle"></i> <?= rt('password_letter', $current_lang) ?>';
                }
                
                if (/[0-9]/.test(pwd)) {
                    numberReq.classList.add('valid');
                    numberReq.innerHTML = '<i class="fas fa-check-circle"></i> <?= rt('password_number', $current_lang) ?>';
                } else {
                    numberReq.classList.remove('valid');
                    numberReq.innerHTML = '<i class="fas fa-circle"></i> <?= rt('password_number', $current_lang) ?>';
                }
            }

            if (passwordInput) {
                passwordInput.addEventListener('input', checkPasswordStrength);
            }

            const registerForm = document.getElementById('registerForm');
            const registerBtn = document.getElementById('registerBtn');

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

            if (registerForm && registerBtn) {
                registerForm.addEventListener('submit', function(e) {
                    const fullName = document.getElementById('full_name').value.trim();
                    const email = document.getElementById('email').value.trim();
                    const password = passwordInput ? passwordInput.value : '';
                    const confirm = confirmInput ? confirmInput.value : '';
                    
                    if (!fullName || !email || !password) {
                        e.preventDefault();
                        showModernToast('<?= rt('fill_all_fields', $current_lang) ?>', 'error');
                        return;
                    }
                    
                    if (password !== confirm) {
                        e.preventDefault();
                        showModernToast('<?= rt('password_mismatch', $current_lang) ?>', 'error');
                        return;
                    }
                    
                    if (password.length < 6) {
                        e.preventDefault();
                        showModernToast('<?= rt('password_min', $current_lang) ?>', 'error');
                        return;
                    }
                    
                    registerBtn.classList.add('loading');
                    registerBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> <span><?= rt('register', $current_lang) ?>...</span>';
                });
            }

            const card = document.querySelector('.register-card');
            if (card) {
                card.style.opacity = '0';
                card.style.transform = 'scale(0.98)';
                setTimeout(() => {
                    card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'scale(1)';
                }, 50);
            }

            if (registerBtn) {
                registerBtn.addEventListener('mousedown', function(e) {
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

            const alertMessages = document.querySelectorAll('.alert-message');
            alertMessages.forEach(msg => {
                setTimeout(() => {
                    msg.style.opacity = '0';
                    msg.style.transform = 'translateY(-10px)';
                    msg.style.transition = 'all 0.3s ease';
                    setTimeout(() => msg.remove(), 300);
                }, 5000);
            });
            // Theme sync with header
            window.addEventListener('themeChanged', function(e) {
                document.documentElement.setAttribute('data-theme', e.detail.theme);
                document.body.setAttribute('data-theme', e.detail.theme);
            });
        })();
    </script>
</body>
</html>