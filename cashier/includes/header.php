<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../database/db.php");

// Redirect to login if not logged in
if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../cashier/login.php");
    exit;
}

// Refresh cashier data from DB (including role and profile_image)
$stmt = $conn->prepare("SELECT full_name, role, profile_image FROM users_admin WHERE id=?");
$stmt->bind_param("i", $_SESSION['cashier_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    $_SESSION['cashier_name'] = $row['full_name'];
    $_SESSION['cashier_role'] = $row['role']; // Store role in session
    $_SESSION['cashier_profile_image'] = $row['profile_image'] ?? null;
}

// Get site settings
$site_name = 'FoodExpress';
$site_logo = null;
$site_settings_query = "SELECT site_name, logo FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($site_settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : 'FoodExpress';
    $site_logo = !empty($row['logo']) ? $row['logo'] : null;
}

// Set timezone to Cambodia (UTC+7)
date_default_timezone_set('Asia/Phnom_Penh');

// Get current time greeting in Khmer
$current_hour = date('H');
if ($current_hour < 12) {
    $greeting = "អរុណសួស្តី"; // Good Morning
    $greeting_icon = "fa-cloud-sun";
} elseif ($current_hour < 18) {
    $greeting = "ទិវាសួស្តី"; // Good Afternoon
    $greeting_icon = "fa-sun";
} else {
    $greeting = "សាយ័ណ្ហសួស្តី"; // Good Evening
    $greeting_icon = "fa-moon";
}

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['cashier_theme']) ? $_COOKIE['cashier_theme'] : 'light';

// Get pending orders count for cashier
$pending_notifications = 0;
$pending_query = "SELECT COUNT(*) as count FROM orders WHERE status = 'Pending'";
$pending_result = $conn->query($pending_query);
if ($pending_result && $row = $pending_result->fetch_assoc()) {
    $pending_notifications = $row['count'];
}

// Get role display name and icon - fixed to cashier with pink theme
$cashier_role = $_SESSION['cashier_role'] ?? 'cashier';
$role_display = "អ្នកគិតលុយ"; // Cashier in Khmer
$role_icon = 'fa-cash-register';
$role_color = '#ec4899'; // Changed to pink

// Get profile image
$profile_image = $_SESSION['cashier_profile_image'] ?? null;
$profile_image_url = null;
if ($profile_image && file_exists('../' . $profile_image)) {
    $profile_image_url = '../' . $profile_image;
}
$avatar_text = strtoupper(substr($_SESSION['cashier_name'] ?? 'C', 0, 1));
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>../uploads/<?= htmlspecialchars($site_logo) ?><?php else: ?>../assets/images/category-placeholder.png<?php endif; ?>">
    <style>
        /* ===== PINK THEME VARIABLES (Changed from Green to Pink) ===== */
        :root {
            /* Light Theme (Default) - Pink Accent */
            --header-bg: rgba(255, 255, 255, 0.95);
            --header-border: rgba(236, 72, 153, 0.2);
            --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            --logo-gradient-start: #ec4899;
            --logo-gradient-end: #f472b6;
            --greeting-bg: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);
            --greeting-text: #db2777;
            --user-name-color: #1e293b;
            --user-role-color: #ec4899;
            --dropdown-bg: rgba(255, 255, 255, 0.98);
            --dropdown-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.15);
            --dropdown-border: rgba(236, 72, 153, 0.1);
            --item-hover: rgba(236, 72, 153, 0.08);
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --divider: rgba(236, 72, 153, 0.1);
            --accent: #ec4899;
        }

        /* Dark Theme (Pink-adapted) */
        [data-theme="dark"] {
            --header-bg: #2d1b2c;
            --header-border: rgba(236, 72, 153, 0.25);
            --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            --logo-gradient-start: #f472b6;
            --logo-gradient-end: #fb9fd2;
            --greeting-bg: linear-gradient(135deg, rgba(236, 72, 153, 0.15) 0%, rgba(236, 72, 153, 0.05) 100%);
            --greeting-text: #f472b6;
            --user-name-color: #e2e8f0;
            --user-role-color: #f472b6;
            --dropdown-bg: #2d1b2c;
            --dropdown-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.4);
            --dropdown-border: rgba(236, 72, 153, 0.15);
            --item-hover: rgba(236, 72, 153, 0.12);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --divider: rgba(236, 72, 153, 0.15);
            --accent: #f472b6;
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
        }

        /* Khmer font for headings */
        h1, h2, h3, .logo-text h1, .user-name, .dropdown-item span {
            font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
            letter-spacing: 0.3px;
        }

        /* ===== HEADER STYLES ===== */
        .cashier-header {
            margin-left: 280px;
            height: 72px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--header-bg);
            backdrop-filter: blur(20px);
            padding: 0 32px;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid var(--header-border);
            box-shadow: var(--glass-shadow);
            transition: all 0.3s ease;
        }

        /* Logo Section */
        .logo-section {
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            transition: transform 0.2s ease;
            position: relative;
        }

        .logo-section:hover {
            transform: scale(1.02);
        }

        .logo-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--logo-gradient-start), var(--logo-gradient-end));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(236, 72, 153, 0.25);
            position: relative;
            overflow: hidden;
        }

        .logo-icon::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.2), transparent);
            border-radius: 14px;
        }

        .logo-icon i {
            font-size: 24px;
            color: white;
            position: relative;
            z-index: 1;
        }

        .logo-text h1 {
            font-size: 22px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--logo-gradient-start), var(--logo-gradient-end));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
            line-height: 1.2;
            letter-spacing: -0.5px;
        }

        .logo-text span {
            font-size: 10px;
            font-weight: 600;
            color: var(--logo-gradient-end);
            letter-spacing: 0.8px;
            text-transform: uppercase;
            opacity: 0.8;
            font-family: 'Battambang', 'Inter', sans-serif;
        }
        
        /* Cashier role styling */
        .user-role {
            display: inline-flex;
            align-items: center;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-family: 'Battambang', 'Inter', sans-serif;
        }

        .user-role[data-role="cashier"] {
            color: #ec4899;
        }

        /* Role badge in dropdown header */
        .role-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            margin-top: 6px;
            font-family: 'Battambang', 'Inter', sans-serif;
        }

        .role-badge.cashier {
            background: rgba(236, 72, 153, 0.15);
            color: #ec4899;
        }

        /* Header Right Section */
        .header-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        /* Notification Bell */
        .notification-bell {
            position: relative;
            cursor: pointer;
            padding: 10px;
            border-radius: 12px;
            transition: all 0.2s ease;
            background: var(--greeting-bg);
        }

        .notification-bell:hover {
            transform: translateY(-2px);
        }

        .notification-bell i {
            font-size: 20px;
            color: var(--accent);
        }

        .notification-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #ec4899;
            color: white;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 20px;
            min-width: 18px;
            text-align: center;
            box-shadow: 0 2px 6px rgba(236, 72, 153, 0.4);
            font-family: 'Battambang', 'Inter', sans-serif;
        }

        /* Greeting Section */
        .greeting-section {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 20px;
            background: var(--greeting-bg);
            border-radius: 40px;
            font-size: 13px;
            font-weight: 600;
            color: var(--greeting-text);
            border: 1px solid var(--header-border);
            transition: all 0.3s ease;
            font-family: 'Battambang', 'Inter', sans-serif;
        }

        .greeting-section i {
            font-size: 16px;
        }

        /* Theme Toggle Button */
        .theme-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 18px;
            background: var(--greeting-bg);
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid var(--header-border);
            font-family: 'Battambang', 'Inter', sans-serif;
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
            color: #FFB347;
        }

        .theme-toggle .fa-moon {
            color: var(--accent);
        }

        .theme-toggle span {
            font-size: 13px;
            font-weight: 500;
            color: var(--greeting-text);
        }

        /* User Profile Dropdown Container */
        .user-dropdown {
            position: relative;
        }

        /* User Profile Button */
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 18px 6px 8px;
            background: var(--greeting-bg);
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 1px solid var(--header-border);
        }

        .user-profile:hover {
            background: var(--item-hover);
            transform: translateY(-2px);
        }

        .user-avatar {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--logo-gradient-start), var(--logo-gradient-end));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(236, 72, 153, 0.2);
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
            font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .user-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--user-name-color);
            line-height: 1.3;
        }

        .user-role {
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
            min-width: 260px;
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
            padding: 16px 20px;
            border-bottom: 1px solid var(--divider);
        }

        .dropdown-header .user-email {
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 4px;
            font-family: 'Battambang', 'Inter', sans-serif;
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
            font-family: 'Battambang', 'Inter', sans-serif;
        }

        .dropdown-item i {
            width: 20px;
            font-size: 16px;
            color: var(--accent);
        }

        .dropdown-item:hover {
            background: var(--item-hover);
            padding-left: 24px;
        }

        /* Divider */
        .dropdown-divider {
            height: 1px;
            background: var(--divider);
            margin: 6px 0;
        }

        /* Logout item special styling */
        .logout-item {
            color: #ec4899;
        }

        .logout-item i {
            color: #ec4899;
        }

        .logout-item:hover {
            background: rgba(236, 72, 153, 0.1);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .cashier-header {
                margin-left: 260px;
                padding: 0 24px;
            }
            
            .user-info, .greeting-section span, .theme-toggle span {
                display: none;
            }
            
            .greeting-section, .theme-toggle, .user-profile {
                padding: 8px 14px;
            }
        }

        @media (max-width: 768px) {
            .cashier-header {
                margin-left: 0;
                padding: 0 20px;
                height: 64px;
            }
            
            .logo-text span {
                display: none;
            }
            
            .logo-text h1 {
                font-size: 18px;
            }
            
            .logo-icon {
                width: 36px;
                height: 36px;
            }
            
            .logo-icon i {
                font-size: 18px;
            }
            
            .greeting-section, .theme-toggle {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .cashier-header {
                padding: 0 16px;
            }
            
            .user-profile {
                padding: 6px 12px 6px 6px;
            }
            
            .user-avatar {
                width: 34px;
                height: 34px;
            }
            
            .user-avatar span {
                font-size: 14px;
            }
            
            .dropdown-icon {
                display: none;
            }
            
            .notification-bell {
                display: none;
            }
        }

        /* Animations */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .notification-bell .fa-bell {
            animation: pulse 2s infinite;
        }
        
        /* Cashier-specific accent glow - Pink version */
        .cashier-header .logo-icon {
            box-shadow: 0 6px 16px rgba(236, 72, 153, 0.35);
        }
        
        .cashier-header .notification-bell .fa-bell {
            color: #ec4899;
        }

        /* Flag specific styles */
        .cambodia-flag {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 46px;
            background: var(--greeting-bg);
            color: var(--greeting-text);
            border: 1px solid var(--header-border);
            height: 34px;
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
<header class="cashier-header">
    <div class="logo-section" onclick="window.location.href='dashboard.php'">
            <!-- Cambodian Flag added here -->
            <div class="cambodia-flag">
                <img src="https://flagcdn.com/w160/kh.png" 
                    srcset="https://flagcdn.com/w40/kh.png 40w,
                            https://flagcdn.com/w80/kh.png 80w,
                            https://flagcdn.com/w160/kh.png 160w"
                        sizes="(max-width: 480px) 40px, 80px"
                alt="ទង់ជាតិកម្ពុជា" class="flag-icon" loading="lazy">
            </div>
        <div class="logo-text">
            <h1><?= htmlspecialchars($site_name) ?></h1>
        </div>
    </div>
    <div class="header-right">
            <!-- Notification Bell -->
            <div class="notification-bell" id="notificationBell">
                <i class="fas fa-bell"></i>
                <?php if ($pending_notifications > 0): ?>
                    <span class="notification-badge"><?= $pending_notifications ?></span>
                    <?php endif; ?>
            </div>

            <div class="greeting-section">
                <i class="fas <?= $greeting_icon ?>"></i>
                <span><?= $greeting ?></span>
            </div>
        
            <!-- Theme Toggle Button -->
            <div class="theme-toggle" id="themeToggle">
                <i class="fas <?= $current_theme === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
                <span><?= $current_theme === 'dark' ? 'ភ្លឺ' : 'ងងឹត' ?></span>
            </div>
        
            <!-- User Dropdown -->
            <div class="user-dropdown">
                <div class="user-profile" id="userProfileBtn">
                    <div class="user-avatar">
                        <?php if ($profile_image_url): ?>
                            <img src="<?= htmlspecialchars($profile_image_url) ?>" alt="Cashier Avatar">
                        <?php else: ?>
                            <span><?= $avatar_text ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars($_SESSION['cashier_name'] ?? 'អ្នកគិតលុយ') ?></span>
                        <span class="user-role" data-role="cashier">
                            <i class="fas <?= $role_icon ?>" style="font-size: 10px; margin-right: 5px;"></i>
                            <?= htmlspecialchars($role_display) ?>
                        </span>
                    </div>
                    <div class="dropdown-icon">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>

                <!-- Dropdown Menu -->
                <div class="dropdown-menu" id="dropdownMenu">
                    <div class="dropdown-header">
                        <div class="user-name" style="font-size: 14px;"><?= htmlspecialchars($_SESSION['cashier_name'] ?? 'អ្នកគិតលុយ') ?></div>
                        <div class="user-email"><?= htmlspecialchars($_SESSION['cashier_email'] ?? 'cashier@foodieexpress.com') ?></div>
                        <div class="role-badge cashier">
                            <i class="fas <?= $role_icon ?>"></i> <?= htmlspecialchars($role_display) ?>
                        </div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user-astronaut"></i>
                        <span>ប្រវត្តិរូបរបស់ខ្ញុំ</span>
                    </a>
                    <a href="settings.php" class="dropdown-item">
                        <i class="fas fa-sliders-h"></i>
                        <span>ការកំណត់</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="../cashier/logout.php" class="dropdown-item logout-item">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>ចាកចេញ</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
// Theme toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const themeToggle = document.getElementById('themeToggle');
    const body = document.body;
    
    // Get current theme from data attribute
    let currentTheme = body.getAttribute('data-theme') || 'light';
    
    // Function to update theme
    function updateTheme(theme) {
        body.setAttribute('data-theme', theme);
        
        // Update icon and text
        const icon = themeToggle.querySelector('i');
        const text = themeToggle.querySelector('span');
        
        if (theme === 'dark') {
            icon.className = 'fas fa-sun';
            text.textContent = 'ភ្លឺ';
        } else {
            icon.className = 'fas fa-moon';
            text.textContent = 'ងងឹត';
        }
        
        // Save to cookie (expires in 30 days)
        const expiryDate = new Date();
        expiryDate.setDate(expiryDate.getDate() + 30);
        document.cookie = `cashier_theme=${theme}; expires=${expiryDate.toUTCString()}; path=/`;
        
        // Dispatch event for other components
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
    }
    
    // Add click event to theme toggle
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            currentTheme = newTheme;
            updateTheme(newTheme);
        });
    }
    
    // Dropdown functionality
    const userProfileBtn = document.getElementById('userProfileBtn');
    const dropdownMenu = document.getElementById('dropdownMenu');
    
    if (userProfileBtn && dropdownMenu) {
        // Toggle dropdown on button click
        userProfileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
            userProfileBtn.classList.toggle('active');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userProfileBtn.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('show');
                userProfileBtn.classList.remove('active');
            }
        });
        
        // Close dropdown on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && dropdownMenu.classList.contains('show')) {
                dropdownMenu.classList.remove('show');
                userProfileBtn.classList.remove('active');
            }
        });
    }
    
    // Smooth transition for body
    body.style.transition = 'background-color 0.3s ease, color 0.3s ease';
    
    // Notification bell click handler
    const notificationBell = document.getElementById('notificationBell');
    if (notificationBell) {
        notificationBell.addEventListener('click', function() {
            window.location.href = 'orders.php';
        });
    }
    
    // Listen for system preference changes
    const darkModeMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    darkModeMediaQuery.addListener(function(e) {
        if (!document.cookie.includes('cashier_theme')) {
            const newTheme = e.matches ? 'dark' : 'light';
            currentTheme = newTheme;
            updateTheme(newTheme);
        }
    });
});
</script>
</body>
</html>