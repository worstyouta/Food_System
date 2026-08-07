<?php 
// No whitespace or output before this line!
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../database/db.php");

// If user IS logged in, we can load their data. If not, we just show guest view.
if (isset($_SESSION['user_id'])) {
    // Refresh client data from DB (including profile_image)
    $stmt = $conn->prepare("SELECT name, phone, address, email, profile_image FROM users WHERE id=?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        $_SESSION['user_name'] = $row['name'];
        $_SESSION['user_phone'] = $row['phone'] ?? '';
        $_SESSION['user_address'] = $row['address'] ?? '';
        $_SESSION['user_email'] = $row['email'] ?? '';
        $_SESSION['user_profile_image'] = $row['profile_image'] ?? null;
    }
}

// Get site settings from database including logo
$site_name = 'Food Express';
$site_logo = null;
$site_settings_query = "SELECT site_name, logo FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($site_settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : 'FoodExpress';
    $site_logo = !empty($row['logo']) ? $row['logo'] : null;
}

// Set timezone to Cambodia (UTC+7)
date_default_timezone_set('Asia/Phnom_Penh');

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Translations array for button labels only
$translations = [
    'km' => [
        'home' => 'ទំព័រដើម',
        'menu' => 'ម៉ឺនុយ',
        'cart' => 'កន្ត្រក',
        'favorites' => 'ចូលចិត្ត',
        'dark_mode' => 'ងងឹត',
        'light_mode' => 'ភ្លឺ',
        'customer' => 'អតិថិជន',
        'member_badge' => 'សមាជិក',
        'my_profile' => 'ប្រវត្តិរូប',
        'my_orders' => 'ការបញ្ជាទិញ',
        'favorite_dishes' => 'មុខម្ហូបចូលចិត្ត',
        'logout' => 'ចាកចេញ',
        'login' => 'ចូលគណនី',
        'guest_greeting' => 'ភ្ញៀវ',
        'pending' => 'កំពុងរង់ចាំ',
    ],
    'en' => [
        'home' => 'Home',
        'menu' => 'Menu',
        'cart' => 'Cart',
        'favorites' => 'Favs',
        'dark_mode' => 'Dark',
        'light_mode' => 'Light',
        'customer' => 'Customer',
        'member_badge' => 'Member',
        'my_profile' => 'Profile',
        'my_orders' => 'Orders',
        'favorite_dishes' => 'Favorites',
        'logout' => 'Logout',
        'login' => 'Login',
        'guest_greeting' => 'Guest',
        'pending' => 'Pending',
    ]
];

// Get current time greeting based on language
$current_hour = date('H');
if ($current_lang === 'en') {
    if ($current_hour < 12) {
        $greeting = "Good Morning";
        $greeting_icon = "fa-cloud-sun";
    } elseif ($current_hour < 18) {
        $greeting = "Good Afternoon";
        $greeting_icon = "fa-sun";
    } else {
        $greeting = "Good Evening";
        $greeting_icon = "fa-moon";
    }
} else {
    if ($current_hour < 12) {
        $greeting = "អរុណសួស្តី";
        $greeting_icon = "fa-cloud-sun";
    } elseif ($current_hour < 18) {
        $greeting = "ទិវាសួស្តី";
        $greeting_icon = "fa-sun";
    } else {
        $greeting = "សាយ័ណ្ហសួស្តី";
        $greeting_icon = "fa-moon";
    }
}

// Helper function to translate text
function t($key, $lang) {
    global $translations;
    return isset($translations[$lang][$key]) ? $translations[$lang][$key] : $translations['km'][$key];
}

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';

// Get cart count (default 0)
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $cart_query = "SELECT SUM(quantity) as count FROM cart WHERE user_id = ?";
    $cart_stmt = $conn->prepare($cart_query);
    $cart_stmt->bind_param("i", $_SESSION['user_id']);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();
    if ($cart_result && $row = $cart_result->fetch_assoc()) {
        $cart_count = (int)($row['count'] ?? 0);
    }
}

// Get pending orders count (default 0)
$pending_orders = 0;
if (isset($_SESSION['user_id'])) {
    $pending_query = "SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND status IN ('Pending', 'Processing')";
    $pending_stmt = $conn->prepare($pending_query);
    $pending_stmt->bind_param("i", $_SESSION['user_id']);
    $pending_stmt->execute();
    $pending_result = $pending_stmt->get_result();
    if ($pending_result && $row = $pending_result->fetch_assoc()) {
        $pending_orders = (int)($row['count'] ?? 0);
    }
}

// Get favorite items count (default 0)
$favorite_count = 0;
if (isset($_SESSION['user_id'])) {
    $fav_query = "SELECT COUNT(*) as count FROM favorites WHERE user_id = ?";
    $fav_stmt = $conn->prepare($fav_query);
    $fav_stmt->bind_param("i", $_SESSION['user_id']);
    $fav_stmt->execute();
    $fav_result = $fav_stmt->get_result();
    if ($fav_result && $row = $fav_result->fetch_assoc()) {
        $favorite_count = (int)($row['count'] ?? 0);
    }
}

// Get profile image
$profile_image = $_SESSION['user_profile_image'] ?? null;
$profile_image_url = null;
if ($profile_image && file_exists('../' . $profile_image)) {
    $profile_image_url = '../' . $profile_image;
}
$avatar_text = strtoupper(substr($_SESSION['user_name'] ?? 'C', 0, 1));
?>
<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>../uploads/<?= htmlspecialchars($site_logo) ?><?php else: ?>../assets/images/imageTitle.png<?php endif; ?>">
    <style>
        /* ===== THEME VARIABLES ===== */
        :root {
            /* Light Theme (Default) - Client Teal Theme */
            --header-bg: #ffffff;
            --header-border: rgba(20, 184, 166, 0.15);
            --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            --logo-gradient-start: #0d9488;
            --logo-gradient-end: #14b8a6;
            --greeting-bg: linear-gradient(135deg, #F0FDF9 0%, #E6FFFA 100%);
            --greeting-text: #0d9488;
            --user-name-color: #1e293b;
            --user-role-color: #14b8a6;
            --dropdown-bg: rgba(255, 255, 255, 0.98);
            --dropdown-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.15);
            --dropdown-border: rgba(20, 184, 166, 0.1);
            --item-hover: rgba(86, 240, 222, 0.2);
            --text-primary: #000000;
            --text-secondary: #64748b;
            --divider: rgba(20, 184, 166, 0.1);
            --accent: #0d9488;
            --badge-bg: #14b8a6;
            --cart-accent: #f59e0b;
        }

        /* Dark Theme */
        [data-theme="dark"] {
            --header-bg: rgba(15, 25, 45, 0.98);
            --header-border: rgba(20, 184, 166, 0.2);
            --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            --logo-gradient-start: #14b8a6;
            --logo-gradient-end: #5eead4;
            --greeting-bg: linear-gradient(135deg, rgba(20, 184, 166, 0.15) 0%, rgba(20, 184, 166, 0.05) 100%);
            --greeting-text: #5eead4;
            --user-name-color: #e2e8f0;
            --user-role-color: #5eead4;
            --dropdown-bg: rgba(30, 41, 59, 0.98);
            --dropdown-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.4);
            --dropdown-border: rgba(20, 184, 166, 0.15);
            --item-hover: rgba(86, 240, 222, 0.2);
            --text-primary: #ffffff;
            --text-secondary: #94a3b8;
            --divider: rgba(20, 184, 166, 0.15);
            --accent: #5eead4;
            --badge-bg: #14b8a6;
            --cart-accent: #fbbf24;
        }

        /* ===== GOOGLE FONTS with Khmer Support ===== */
        @import url('https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap');
        @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
            transition: background 0.3s ease;
            background: #f8fafc;
        }

        /* Khmer font for headings */
        h1, h2, h3, .logo-text h1, .user-name, .dropdown-item span {
            font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
            letter-spacing: 0.3px;
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] h1,
        html[lang="en"] h2,
        html[lang="en"] h3,
        html[lang="en"] .logo-text h1,
        html[lang="en"] .user-name,
        html[lang="en"] .dropdown-item span {
            font-family: 'Inter', 'Battambang', sans-serif;
        }

        /* ===== HEADER STYLES ===== */
        .client-header {
            background: var(--header-bg);
            backdrop-filter: blur(20px);
            box-shadow: var(--glass-shadow);
            border-bottom: 1px solid var(--header-border);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 12px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        /* Logo Section */
        .logo-section {
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            transition: transform 0.2s ease;
            text-decoration: none;
        }

        .logo-section:hover {
            transform: scale(1.02);
        }

        .logo-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--logo-gradient-start), var(--logo-gradient-end));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.25);
            position: relative;
            overflow: hidden;
        }

        .logo-icon::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.2), transparent);
            border-radius: 16px;
        }

        .logo-icon i {
            font-size: 26px;
            color: white;
            position: relative;
            z-index: 1;
        }

        /* Custom logo image styling */
        .logo-image {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            object-fit: cover;
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.25);
        }

        .logo-text h1 {
            font-size: 24px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--logo-gradient-start), var(--logo-gradient-end));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
            line-height: 1.2;
            letter-spacing: -0.5px;
        }

        .logo-text p {
            font-size: 10px;
            font-weight: 600;
            color: var(--logo-gradient-end);
            letter-spacing: 0.8px;
            text-transform: uppercase;
            opacity: 0.8;
            margin-top: 2px;
        }

        /* Header Right Section */
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        /* Navigation Icons - Cart, Favorites, Orders */
        .nav-icons {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-icon {
            position: relative;
            cursor: pointer;
            padding: 10px 16px;
            border-radius: 12px;
            transition: all 0.2s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-icon:hover {
            transform: translateY(-2px);
            background: var(--item-hover);
            border-color: var(--header-border);
        }

        .nav-icon i {
            font-size: 18px;
            color: var(--accent);
        }
        .nav-icon span {
            font-size: 15px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .icon-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            background: var(--badge-bg);
            color: white;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 20px;
            min-width: 20px;
            text-align: center;
            box-shadow: 0 2px 6px rgba(13, 148, 136, 0.4);
            transition: all 0.2s ease;
            display: inline-block;
        }

        .cart-icon .icon-badge {
            background: var(--cart-accent);
        }

        /* Greeting Section */
        .greeting-section {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            color: var(--greeting-text);
        }

        .greeting-section i {
            font-size: 16px;
        }

        /* Language Switcher - Icon Only with Flags */
        .lang-switcher {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 18px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: transparent;
            border: 1px solid var(--header-border);
        }

        .lang-switcher:hover {
            background: var(--item-hover);
            transform: translateY(-2px);
        }

        .lang-flag {
            width: 28px;
            height: 20px;
            border-radius: 4px;
            object-fit: cover;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
            transition: transform 0.2s ease;
        }

        .lang-switcher:hover .lang-flag {
            transform: scale(1.05);
        }

        .lang-divider {
            color: var(--text-secondary);
            font-size: 12px;
            margin: 0 2px;
        }

        /* Theme Toggle Button */
        .theme-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: transparent;
            border: 1px solid var(--header-border);
        }

        .theme-toggle:hover {
            transform: translateY(-2px);
            background: var(--item-hover);
        }

        .theme-toggle i {
            font-size: 16px;
            transition: transform 0.3s ease;
        }

        .theme-toggle .fa-sun {
            color: #f59e0b;
        }

        .theme-toggle .fa-moon {
            color: var(--accent);
        }

        .theme-toggle span {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-primary);
        }

        /* User Profile Dropdown Container */
        .user-dropdown {
            position: relative;
        }

        /* User Profile Button */
        .user-profile {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: transparent;
            /* border: 1px solid var(--header-border); */
        }

        .user-profile:hover {
            background: var(--item-hover);
            transform: translateY(-2px);
        }

        .user-avatar {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--logo-gradient-start), var(--logo-gradient-end));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.2);
            position: relative;
            overflow: hidden;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-avatar::after {
            content: '';
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 10px;
            height: 10px;
            background: #22c55e;
            border-radius: 50%;
            border: 2px solid var(--header-bg);
        }

        .user-avatar span {
            color: white;
            font-weight: 700;
            font-size: 18px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .user-name {
            font-size: 15px;
            font-weight: 700;
            color: var(--user-name-color);
            line-height: 1.3;
        }

        .user-status {
            font-size: 10px;
            font-weight: 600;
            color: var(--user-role-color);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .dropdown-icon i {
            font-size: 12px;
            color: var(--accent);
            transition: transform 0.3s ease;
        }

        .user-profile.active .dropdown-icon i {
            transform: rotate(180deg);
        }

        /* Dropdown Menu */
        .dropdown-menu {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            min-width: 280px;
            background: var(--dropdown-bg);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: var(--dropdown-shadow);
            border: 1px solid var(--dropdown-border);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
        }

        .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        /* Dropdown Header */
        .dropdown-header {
            padding: 20px;
            border-bottom: 1px solid var(--divider);
        }

        .dropdown-header .user-name {
            font-size: 16px;
            font-weight: 700;
        }

        .dropdown-header .user-email {
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        /* Dropdown Items */
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 20px;
            color: var(--text-primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .dropdown-item i {
            width: 20px;
            font-size: 16px;
            color: var(--accent);
        }

        .dropdown-item:hover {
            background: var(--item-hover);
            padding-left: 26px;
        }

        /* Divider */
        .dropdown-divider {
            height: 1px;
            background: var(--divider);
            margin: 8px 0;
        }

        /* Logout item special styling */
        .logout-item {
            color: #ef4444;
        }

        .logout-item i {
            color: #ef4444;
        }

        .logout-item:hover {
            background: rgba(239, 68, 68, 0.1);
        }

        /* Welcome badge */
        .welcome-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            margin-top: 8px;
            background: rgba(20, 184, 166, 0.15);
            color: var(--accent);
        }

        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            background: var(--greeting-bg);
            border: 1px solid var(--header-border);
            border-radius: 40px;
            padding: 10px 16px;
            cursor: pointer;
            font-size: 20px;
            color: var(--accent);
        }

        /* Responsive Design */
        @media (max-width: 1100px) {
            .header-container {
                padding: 12px 24px;
            }
            
            .nav-icon span {
                display: none;
            }
            
            .nav-icon {
                padding: 10px 12px;
            }
            
            .greeting-section span,
            .theme-toggle span {
                display: none;
            }
            
            .greeting-section,
            .theme-toggle,
            .lang-switcher,
            .user-profile {
                padding: 8px 14px;
            }
            
            .user-info {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                padding: 10px 20px;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .logo-text p {
                display: none;
            }
            
            .logo-text h1 {
                font-size: 20px;
            }
            
            .logo-icon {
                width: 40px;
                height: 40px;
            }
            
            .logo-icon i {
                font-size: 20px;
            }
            
            .logo-image {
                width: 40px;
                height: 40px;
            }
            
            .header-right {
                display: none;
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                padding-top: 20px;
            }
            
            .header-right.show {
                display: flex;
            }
            .nav-icons {
                justify-content: center;
            }
            
            .greeting-section,
            .theme-toggle,
            .lang-switcher {
                justify-content: center;
            }
            
            .user-dropdown {
                width: 100%;
            }
            
            .user-profile {
                width: 100%;
                justify-content: center;
            }
            
            .dropdown-menu {
                position: static;
                margin-top: 10px;
                width: 100%;
                box-shadow: none;
                transform: none;
            }
        }

        @media (max-width: 480px) {
            .header-container {
                padding: 8px 16px;
            }
            
            .logo-icon {
                width: 36px;
                height: 36px;
            }
            
            .logo-icon i {
                font-size: 18px;
            }
            
            .logo-image {
                width: 36px;
                height: 36px;
            }
            
            .logo-text h1 {
                font-size: 18px;
            }
            
            .nav-icon {
                padding: 8px 10px;
            }
            
            .nav-icon i {
                font-size: 16px;
            }
            
            .lang-flag {
                width: 24px;
                height: 16px;
            }
        }

        /* Animations */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        
        .icon-badge {
            animation: pulse 0.3s ease;
        }

        /* Flag specific styles */
        .cambodia-flag {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 23px;
            border-radius: 2px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
            margin-right: 8px;
        }

        .flag-icon {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<header class="client-header">
    <div class="header-container">
        <!-- Logo Section with dynamic logo image or default icon -->
        <a href="index.php" class="logo-section">
            <?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>
                <!-- Display uploaded logo image -->
                <img src="../uploads/<?= htmlspecialchars($site_logo) ?>" alt="<?= htmlspecialchars($site_name) ?>" class="logo-image">
            <?php else: ?>
                <!-- Display default icon -->
                <div class="logo-icon">
                    <i class="fas fa-burger"></i>
                </div>
            <?php endif; ?>
            <div class="logo-text">
                <h1><?= htmlspecialchars($site_name) ?></h1>
            </div>
            <!-- Cambodian Flag added here -->
            <div class="cambodia-flag">
                <img src="https://flagcdn.com/w160/kh.png" 
                    srcset="https://flagcdn.com/w40/kh.png 40w,
                            https://flagcdn.com/w80/kh.png 80w,
                            https://flagcdn.com/w160/kh.png 160w"
                    sizes="(max-width: 480px) 40px, 80px"
                    alt="ទង់ជាតិកម្ពុជា" class="flag-icon" loading="lazy">
            </div>
        </a>

        <!-- Mobile Menu Button -->
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Header Right Content -->
        <div class="header-right" id="headerRight">
            <!-- Navigation Icons for Client -->
            <div class="nav-icons">
                <a href="index.php" class="nav-icon">
                    <i class="fas fa-home"></i>
                    <span><?= t('home', $current_lang) ?></span>
                </a>
                <a href="menu.php" class="nav-icon">
                    <i class="fas fa-utensils"></i>
                    <span><?= t('menu', $current_lang) ?></span>
                </a>
                <!-- Cart Icon -->
                <a href="cart.php" class="nav-icon cart-icon" id="cartIcon">
                    <i class="fas fa-basket-shopping"></i>
                    <span><?= t('cart', $current_lang) ?></span>
                    <span class="icon-badge" id="cartBadge"><?= $cart_count ?></span>
                </a>
                
                <!-- Favorites Icon -->
                <a href="favorites.php" class="nav-icon" id="favoritesIcon">
                    <i class="fas fa-heart"></i>
                    <span><?= t('favorites', $current_lang) ?></span>
                    <span class="icon-badge" id="favoriteBadge"><?= $favorite_count ?></span>
                </a>
            </div>        
               
            <!-- Language Switcher - Icon Only with Flags (Khmer Flag + English Flag) -->
            <div class="lang-switcher" id="langSwitcher">
                <?php if ($current_lang === 'km'): ?>
                    <img src="https://flagcdn.com/w40/kh.png" alt="ភាសាខ្មែរ" class="lang-flag" title="ភាសាខ្មែរ">
                    <span class="lang-divider">|</span>
                    <img src="https://flagcdn.com/w40/gb.png" alt="English" class="lang-flag" title="English" style="opacity: 0.6;">
                <?php else: ?>
                    <img src="https://flagcdn.com/w40/gb.png" alt="English" class="lang-flag" title="English">
                    <span class="lang-divider">|</span>
                    <img src="https://flagcdn.com/w40/kh.png" alt="ភាសាខ្មែរ" class="lang-flag" title="ភាសាខ្មែរ" style="opacity: 0.6;">
                <?php endif; ?>
            </div>

            <!-- Theme Toggle Button -->
            <div class="theme-toggle" id="themeToggle">
                <i class="fas <?= $current_theme === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
                <span><?= $current_theme === 'dark' ? t('light_mode', $current_lang) : t('dark_mode', $current_lang) ?></span>
            </div>
            
            <?php if (isset($_SESSION['user_id'])): ?>
            <!-- User Dropdown (Only show if logged in) -->
            <div class="user-dropdown">
                <div class="user-profile" id="userProfileBtn">
                    <div class="user-avatar">
                        <?php if ($profile_image_url): ?>
                            <img src="<?= htmlspecialchars($profile_image_url) ?>" alt="User Avatar">
                        <?php else: ?>
                            <span><?= $avatar_text ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="user-info">
                        <span class="user-name"><?= $greeting ?>, <?= htmlspecialchars($_SESSION['user_name'] ?? t('guest_greeting', $current_lang)) ?></span>
                        <span class="user-status">
                            <i class="fas fa-user-check" style="font-size: 9px; margin-right: 4px;"></i>
                            <?= t('customer', $current_lang) ?>
                        </span>
                    </div>
                    <div class="dropdown-icon">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>

                <!-- Dropdown Menu -->
                <div class="dropdown-menu" id="dropdownMenu">
                    <div class="dropdown-header">
                        <div class="user-name"><?= htmlspecialchars($_SESSION['user_name'] ?? t('guest_greeting', $current_lang)) ?></div>
                        <div class="user-email"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></div>
                        <div class="welcome-badge">
                            <i class="fas fa-gem"></i> <?= t('member_badge', $current_lang) ?>
                        </div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user-circle"></i>
                        <span><?= t('my_profile', $current_lang) ?></span>
                    </a>
                    <a href="my_orders.php" class="dropdown-item">
                        <i class="fas fa-shopping-bag"></i>
                        <span><?= t('my_orders', $current_lang) ?></span>
                        <?php if ($pending_orders > 0): ?>
                            <span style="margin-left: auto; background: #f59e0b; color: white; padding: 2px 8px; border-radius: 20px; font-size: 10px;"><?= $pending_orders ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="favorites.php" class="dropdown-item">
                        <i class="fas fa-heart"></i>
                        <span><?= t('favorite_dishes', $current_lang) ?></span>
                        <?php if ($favorite_count > 0): ?>
                            <span style="margin-left: auto; background: #14b8a6; color: white; padding: 2px 8px; border-radius: 20px; font-size: 10px;"><?= $favorite_count ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="dropdown-item logout-item">
                        <i class="fas fa-sign-out-alt"></i>
                        <span><?= t('logout', $current_lang) ?></span>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <!-- Login Button for Guests -->
            <a href="login.php?redirect=menu.php" class="nav-icon" style="background: var(--logo-gradient-start);">
                <i class="fas fa-sign-in-alt" style="color: white;"></i>
                <span style="color: white;"><?= t('login', $current_lang) ?></span>
            </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<script>
// Theme toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const themeToggle = document.getElementById('themeToggle');
    const body = document.body;
    
    let currentTheme = body.getAttribute('data-theme') || 'light';
    
    function updateTheme(theme) {
        body.setAttribute('data-theme', theme);
        
        const icon = themeToggle.querySelector('i');
        const text = themeToggle.querySelector('span');
        
        if (theme === 'dark') {
            icon.className = 'fas fa-sun';
            text.textContent = '<?= t('light_mode', $current_lang) ?>';
        } else {
            icon.className = 'fas fa-moon';
            text.textContent = '<?= t('dark_mode', $current_lang) ?>';
        }
        
        const expiryDate = new Date();
        expiryDate.setDate(expiryDate.getDate() + 30);
        document.cookie = `client_theme=${theme}; expires=${expiryDate.toUTCString()}; path=/`;
        
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
    }
    
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            currentTheme = newTheme;
            updateTheme(newTheme);
        });
    }
    
    // Language Switcher Functionality - Toggle between Khmer and English using Flags
    const langSwitcher = document.getElementById('langSwitcher');
    let currentLang = '<?= $current_lang ?>';
    
    function switchLanguage(lang) {
        if (lang === currentLang) return;
        
        // Set cookie for language preference (expires in 30 days)
        const expiryDate = new Date();
        expiryDate.setDate(expiryDate.getDate() + 30);
        document.cookie = `client_language=${lang}; expires=${expiryDate.toUTCString()}; path=/`;
        
        // Reload the page to apply language change to all texts
        window.location.reload();
    }
    
    if (langSwitcher) {
        langSwitcher.addEventListener('click', function(e) {
            e.stopPropagation();
            
            // Toggle language between km and en
            const newLang = currentLang === 'km' ? 'en' : 'km';
            switchLanguage(newLang);
        });
    }
    
    <?php if (isset($_SESSION['user_id'])): ?>
    // Dropdown functionality (only if logged in)
    const userProfileBtn = document.getElementById('userProfileBtn');
    const dropdownMenu = document.getElementById('dropdownMenu');
    
    if (userProfileBtn && dropdownMenu) {
        userProfileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
            userProfileBtn.classList.toggle('active');
        });
        
        document.addEventListener('click', function(e) {
            if (!userProfileBtn.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('show');
                userProfileBtn.classList.remove('active');
            }
        });
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && dropdownMenu.classList.contains('show')) {
                dropdownMenu.classList.remove('show');
                userProfileBtn.classList.remove('active');
            }
        });
    }
    <?php endif; ?>
    
    // Mobile menu toggle
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const headerRight = document.getElementById('headerRight');
    
    if (mobileMenuBtn && headerRight) {
        mobileMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            headerRight.classList.toggle('show');
        });
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                if (!mobileMenuBtn.contains(e.target) && !headerRight.contains(e.target)) {
                    headerRight.classList.remove('show');
                }
            }
        });
    }
    
    body.style.transition = 'background-color 0.3s ease, color 0.3s ease';
    
    // Listen for system preference changes
    const darkModeMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    darkModeMediaQuery.addListener(function(e) {
        if (!document.cookie.includes('client_theme')) {
            const newTheme = e.matches ? 'dark' : 'light';
            currentTheme = newTheme;
            updateTheme(newTheme);
        }
    });
    
    // ===== DYNAMIC NOTIFICATION UPDATES =====
    // Function to update cart badge (shows 0 when empty)
    window.updateCartBadge = function(count) {
        const cartBadge = document.getElementById('cartBadge');
        if (cartBadge) {
            const newCount = parseInt(count) || 0;
            cartBadge.textContent = newCount;
            cartBadge.style.display = 'inline-block';
        }
    };
    
    // Function to update favorite badge (shows 0 when empty)
    window.updateFavoriteBadge = function(count) {
        const favoriteBadge = document.getElementById('favoriteBadge');
        if (favoriteBadge) {
            const newCount = parseInt(count) || 0;
            favoriteBadge.textContent = newCount;
            favoriteBadge.style.display = 'inline-block';
        }
    };
    
    // Function to update pending orders badge (shows 0 when empty)
    window.updatePendingBadge = function(count) {
        const pendingBadge = document.getElementById('pendingBadge');
        if (pendingBadge) {
            const newCount = parseInt(count) || 0;
            pendingBadge.textContent = newCount;
            pendingBadge.style.display = 'inline-block';
            pendingBadge.style.background = newCount > 0 ? '#f59e0b' : '#14b8a6';
        }
    };
});
</script>

</body>
</html>