<?php
session_start();
include("database/db.php");

// Fetch site settings from database
$site_name = "FoodieExpress";
$site_email = "";
$site_phone = "";
$site_address = "";
$site_logo = "";
$facebook_url = "";
$telegram_url = "";
$tiktok_url = "";

$settings_query = "SELECT site_name, site_email, site_phone, site_address, logo, facebook, telegram, tiktok FROM admin_settings WHERE id = 1 LIMIT 1";
$settings_result = $conn->query($settings_query);

if ($settings_result && $settings_result->num_rows > 0) {
    $settings = $settings_result->fetch_assoc();
    $site_name = !empty($settings['site_name']) ? $settings['site_name'] : "FoodieExpress";
    $site_email = $settings['site_email'] ?? "";
    $site_phone = $settings['site_phone'] ?? "";
    $site_address = $settings['site_address'] ?? "";
    $site_logo = $settings['logo'] ?? "";
    $facebook_url = $settings['facebook'] ?? "";
    $telegram_url = $settings['telegram'] ?? "";
    $tiktok_url = $settings['tiktok'] ?? "";
}

// Format social links properly
$facebook_link = !empty($facebook_url) ? $facebook_url : '#';
if (!empty($facebook_url) && strpos($facebook_url, 'http') !== 0) {
    if (strpos($facebook_url, 'facebook.com') === false && strpos($facebook_url, 'fb.com') === false) {
        $facebook_link = 'https://facebook.com/' . ltrim($facebook_url, '/@');
    }
}

$telegram_link = !empty($telegram_url) ? $telegram_url : '#';
if (!empty($telegram_url) && strpos($telegram_url, 'http') !== 0 && strpos($telegram_url, 't.me') !== 0) {
    $telegram_link = 'https://t.me/' . ltrim($telegram_url, '@');
}

$tiktok_link = !empty($tiktok_url) ? $tiktok_url : '#';
if (!empty($tiktok_url) && strpos($tiktok_url, 'http') !== 0) {
    if (strpos($tiktok_url, 'tiktok.com') === false) {
        $tiktok_link = 'https://tiktok.com/@' . ltrim($tiktok_url, '@');
    }
}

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

// Fetch dynamic statistics from database
$restaurant_count = 0;
$daily_orders = 0;
$total_users = 0;
$total_foods = 0;

$restaurant_query = "SELECT COUNT(*) as count FROM categories";
$restaurant_result = $conn->query($restaurant_query);
if ($restaurant_result && $restaurant_result->num_rows > 0) {
    $restaurant_count = $restaurant_result->fetch_assoc()['count'];
}

$foods_query = "SELECT COUNT(*) as count FROM foods WHERE status = 1";
$foods_result = $conn->query($foods_query);
if ($foods_result && $foods_result->num_rows > 0) {
    $total_foods = $foods_result->fetch_assoc()['count'];
}

$today = date('Y-m-d');
$orders_query = "SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = '$today'";
$orders_result = $conn->query($orders_query);
if ($orders_result && $orders_result->num_rows > 0) {
    $daily_orders = $orders_result->fetch_assoc()['count'];
}

$users_query = "SELECT COUNT(*) as count FROM users";
$users_result = $conn->query($users_query);
if ($users_result && $users_result->num_rows > 0) {
    $total_users = $users_result->fetch_assoc()['count'];
}

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['landing_theme']) ? $_COOKIE['landing_theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="km" data-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= htmlspecialchars($site_name) ?> - ប្រព័ន្ធគ្រប់គ្រងភោជនីយដ្ឋានទំនើប</title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?php if ($site_logo && file_exists('uploads/' . $site_logo)): ?>uploads/<?= htmlspecialchars($site_logo) ?><?php else: ?>assets/images/imageTitle.png<?php endif; ?>">
    <meta name="description" content="ប្រព័ន្ធគ្រប់គ្រងភោជនីយដ្ឋានទំនើបសម្រាប់អាជីវកម្មម្ហូបអាហារ និងការដឹកជញ្ជូន">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Theme Variables - Clean & Modern */
        :root {
            --bg-primary: #f8fafc;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --card-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.05), 0 1px 2px 0 rgba(0, 0, 0, 0.01);
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
        }

        /* Admin Orange Theme */
        :root {
            --admin-primary: #ea580c;
            --admin-primary-dark: #c2410c;
            --admin-primary-light: #f97316;
        }

        /* Cashier Pink Theme */
        :root {
            --cashier-primary: #db2777;
            --cashier-primary-dark: #be185d;
            --cashier-primary-light: #ec4899;
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --card-bg: #1e293b;
            --card-border: #334155;
            --card-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.25);
        }

        body {
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            transition: background 0.3s ease, color 0.3s ease;
        }

        /* Clean Container */
        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }

        /* Simple Theme Toggle Button - Fixed Style */
        .theme-toggle-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .theme-toggle-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            border-color: var(--admin-primary-light);
        }

        .theme-toggle-btn:active {
            transform: scale(0.95);
        }

        .theme-toggle-btn i {
            font-size: 22px;
            transition: all 0.3s ease;
        }

        .theme-toggle-btn .fa-sun {
            color: #f59e0b;
        }

        .theme-toggle-btn .fa-moon {
            color: #8b5cf6;
        }

        /* Hero Section */
        .hero {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 4rem;
        }

        .logo-wrapper {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            background: var(--card-bg);
            padding: 0.8rem 2.5rem;
            border-radius: 100px;
            margin-bottom: 2rem;
            border: 1px solid var(--card-border);
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .logo-wrapper:hover {
            transform: translateY(-2px);
            box-shadow: 0 25px 35px -12px rgba(0, 0, 0, 0.1);
        }

        .logo-img {
            max-width: 48px;
            max-height: 48px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 12px;
        }

        .logo-placeholder {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--admin-primary), var(--admin-primary-light));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(234, 88, 12, 0.25);
        }

        .logo-placeholder i {
            font-size: 1.8rem;
            color: white;
        }

        .logo-text {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.3px;
        }

        .hero h1 {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--admin-primary), var(--admin-primary-light));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero p {
            font-size: 1.1rem;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* Cards Grid */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }

        .card {
            background: var(--card-bg);
            border-radius: 1.5rem;
            overflow: hidden;
            border: 1px solid var(--card-border);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: var(--card-shadow);
        }

        .card.admin:hover {
            border-color: var(--admin-primary-light);
        }

        .card.admin .card-header {
            background: linear-gradient(135deg, var(--admin-primary), var(--admin-primary-light));
        }

        .card.admin .card-btn {
            background: rgba(234,88,12,0.1);
            color: var(--admin-primary);
        }

        .card.admin:hover .card-btn {
            background: var(--admin-primary);
            color: white;
        }

        .card.cashier:hover {
            border-color: var(--cashier-primary-light);
        }

        .card.cashier .card-header {
            background: linear-gradient(135deg, var(--cashier-primary), var(--cashier-primary-light));
        }

        .card.cashier .card-btn {
            background: rgba(219,39,119,0.1);
            color: var(--cashier-primary);
        }

        .card.cashier:hover .card-btn {
            background: var(--cashier-primary);
            color: white;
        }

        .card-header {
            padding: 2rem 1.5rem;
            text-align: center;
        }

        .card-icon {
            width: 64px;
            height: 64px;
            background: rgba(255,255,255,0.2);
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .card-icon i {
            font-size: 2rem;
            color: white;
        }

        .card-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.5rem;
        }

        .card-header p {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.85);
        }

        .card-footer {
            padding: 1.5rem;
            text-align: center;
        }

        .card-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            padding: 0.75rem 1.5rem;
            border-radius: 0.9rem;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
            width: 100%;
        }

        .card-btn i {
            transition: transform 0.2s;
        }

        .card:hover .card-btn i {
            transform: translateX(4px);
        }

        /* Stats Section */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.5rem;
            margin: 3rem 0;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 1.5rem;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid var(--card-border);
            transition: all 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            border-color: var(--admin-primary-light);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--admin-primary);
            display: block;
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Social Media Section */
        .social-section {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1rem;
            margin: 3rem 0 2rem;
        }

        .social-item {
            background: var(--card-bg);
            border-radius: 2rem;
            padding: 0.6rem 1.2rem;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.8rem;
            color: var(--text-secondary);
            border: 1px solid var(--card-border);
            text-decoration: none;
            transition: all 0.2s;
        }

        .social-item:hover {
            transform: translateY(-2px);
        }

        .social-item i {
            font-size: 1rem;
        }

        .social-item.facebook:hover {
            border-color: #1877f2;
            color: #1877f2;
        }

        .social-item.facebook:hover i {
            color: #1877f2;
        }

        .social-item.telegram:hover {
            border-color: #0088cc;
            color: #0088cc;
        }

        .social-item.telegram:hover i {
            color: #0088cc;
        }

        .social-item.tiktok:hover {
            border-color: #000000;
            color: #000000;
        }

        .social-item.tiktok:hover i {
            color: #000000;
        }

        /* Contact Section */
        .contact-section {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1rem;
            margin: 2rem 0 2rem;
        }

        .contact-item {
            background: var(--card-bg);
            border-radius: 2rem;
            padding: 0.6rem 1.2rem;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.8rem;
            color: var(--text-secondary);
            border: 1px solid var(--card-border);
            text-decoration: none;
            transition: all 0.2s;
        }

        .contact-item:hover {
            border-color: var(--admin-primary);
            transform: translateY(-2px);
        }

        .contact-item i {
            color: var(--admin-primary);
        }

        /* Footer */
        .footer {
            text-align: center;
            padding-top: 2rem;
            margin-top: 2rem;
            border-top: 1px solid var(--card-border);
            color: var(--text-muted);
            font-size: 0.75rem;
        }

        .footer a {
            color: var(--admin-primary);
            text-decoration: none;
            margin: 0 0.5rem;
        }

        .footer a:hover {
            text-decoration: underline;
        }


        .animate {
            animation: fadeUp 0.5s ease forwards;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 2rem 1.5rem;
            }
            .hero h1 {
                font-size: 2rem;
            }
            .hero p {
                font-size: 1rem;
            }
            .cards-grid {
                grid-template-columns: 1fr;
            }
            .logo-wrapper {
                padding: 0.6rem 1.8rem;
            }
            .logo-img, .logo-placeholder {
                width: 36px;
                height: 36px;
            }
            .logo-placeholder i {
                font-size: 1.3rem;
            }
            .logo-text {
                font-size: 1.2rem;
            }
            .theme-toggle-btn {
                bottom: 20px;
                right: 20px;
                width: 44px;
                height: 44px;
            }
            .theme-toggle-btn i {
                font-size: 18px;
            }
        }

        @media (max-width: 480px) {
            .theme-toggle-btn {
                bottom: 15px;
                right: 15px;
                width: 40px;
                height: 40px;
            }
            .theme-toggle-btn i {
                font-size: 16px;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<!-- Simple Theme Toggle Button -->
<button class="theme-toggle-btn" id="themeToggleBtn" title="Switch theme">
    <i class="fas <?= $current_theme === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
</button>

<div class="container">
    <!-- Hero Section -->
    <div class="hero animate">
        <div class="logo-wrapper">
            <?php if (!empty($logo_path) && file_exists($logo_path)): ?>
                <img src="<?= htmlspecialchars($logo_path) ?>" alt="<?= htmlspecialchars($site_name) ?>" class="logo-img">
            <?php else: ?>
                    <img src="assets/images/imageTitle.png" alt="<?= htmlspecialchars($site_name) ?>" class="logo-img">
            <?php endif; ?>
            <span class="logo-text"><?= htmlspecialchars($site_name) ?></span>
        </div>
        <h1>គ្រប់គ្រងភោជនីយដ្ឋាន<br>ឆ្លាតវៃ</h1>
        <p>ប្រព័ន្ធគ្រប់គ្រងទំនើបសម្រាប់អាជីវកម្មម្ហូបអាហារ និងការដឹកជញ្ជូន</p>
    </div>

    <!-- Portal Cards -->
    <div class="cards-grid">
        <a href="admin/login.php" class="card admin animate" style="animation-delay: 0.1s">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-crown"></i>
                </div>
                <h2>ផ្ទាំងគ្រប់គ្រង</h2>
                <p>សម្រាប់អ្នកគ្រប់គ្រង និងអភិបាលកិច្ច</p>
            </div>
            <div class="card-footer">
                <div class="card-btn">
                    <span>ចូលទៅគ្រប់គ្រង</span>
                    <i class="fas fa-arrow-right"></i>
                </div>
            </div>
        </a>

        <a href="cashier/login.php" class="card cashier animate" style="animation-delay: 0.2s">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-cash-register"></i>
                </div>
                <h2>ផ្ទាំងអ្នកគិតលុយ</h2>
                <p>សម្រាប់ប្រតិបត្តិករផ្នែកលក់</p>
            </div>
            <div class="card-footer">
                <div class="card-btn">
                    <span>ចូលទៅផ្ទាំងអ្នកគិតលុយ</span>
                    <i class="fas fa-arrow-right"></i>
                </div>
            </div>
        </a>
    </div>

    <!-- Stats Section -->
    <div class="stats-grid">
        <div class="stat-card animate" style="animation-delay: 0.3s">
            <span class="stat-number"><?= number_format($restaurant_count) ?>+</span>
            <span class="stat-label">ភោជនីយដ្ឋាន</span>
        </div>
        <div class="stat-card animate" style="animation-delay: 0.4s">
            <span class="stat-number"><?= number_format($total_foods) ?>+</span>
            <span class="stat-label">មុខម្ហូប</span>
        </div>
        <div class="stat-card animate" style="animation-delay: 0.5s">
            <span class="stat-number"><?= number_format($daily_orders) ?>+</span>
            <span class="stat-label">ការបញ្ជាទិញប្រចាំថ្ងៃ</span>
        </div>
        <div class="stat-card animate" style="animation-delay: 0.6s">
            <span class="stat-number"><?= number_format($total_users) ?>+</span>
            <span class="stat-label">អតិថិជនសកម្ម</span>
        </div>
    </div>

    <!-- Social Media Section -->
    <div class="social-section">
        <?php if (!empty($facebook_url) && $facebook_url != '#'): ?>
            <a href="<?= htmlspecialchars($facebook_link) ?>" target="_blank" class="social-item facebook">
                <i class="fab fa-facebook-f"></i>
                <span>Facebook</span>
            </a>
        <?php endif; ?>
        <?php if (!empty($telegram_url) && $telegram_url != '#'): ?>
            <a href="<?= htmlspecialchars($telegram_link) ?>" target="_blank" class="social-item telegram">
                <i class="fab fa-telegram-plane"></i>
                <span>Telegram</span>
            </a>
        <?php endif; ?>
        <?php if (!empty($tiktok_url) && $tiktok_url != '#'): ?>
            <a href="<?= htmlspecialchars($tiktok_link) ?>" target="_blank" class="social-item tiktok">
                <i class="fab fa-tiktok"></i>
                <span>TikTok</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Contact Section -->
    <?php if (!empty($site_email) || !empty($site_phone) || !empty($site_address)): ?>
    <div class="contact-section">
        <?php if (!empty($site_phone)): ?>
            <a href="tel:<?= htmlspecialchars($site_phone) ?>" class="contact-item">
                <i class="fas fa-phone-alt"></i>
                <span><?= htmlspecialchars($site_phone) ?></span>
            </a>
        <?php endif; ?>
        <?php if (!empty($site_email)): ?>
            <a href="mailto:<?= htmlspecialchars($site_email) ?>" class="contact-item">
                <i class="fas fa-envelope"></i>
                <span><?= htmlspecialchars($site_email) ?></span>
            </a>
        <?php endif; ?>
        <?php if (!empty($site_address)): ?>
            <div class="contact-item">
                <i class="fas fa-location-dot"></i>
                <span><?= htmlspecialchars($site_address) ?></span>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="footer">
        <p>&copy; <?= date('Y') ?> <strong><?= htmlspecialchars($site_name) ?></strong> — ប្រព័ន្ធគ្រប់គ្រងភោជនីយដ្ឋានឆ្លាតវៃ</p>
        <p style="margin-top: 0.5rem;">
            <a href="#"><i class="fas fa-headset"></i> ជំនួយ</a>
        </p>
    </div>
</div>

<script>
    // Simple Theme Toggle Functionality
    (function() {
        const themeBtn = document.getElementById('themeToggleBtn');
        const body = document.body;
        const html = document.documentElement;
        
        if (!themeBtn) return;
        
        let currentTheme = body.getAttribute('data-theme') || 'light';
        
        function setTheme(theme) {
            // Update attributes
            body.setAttribute('data-theme', theme);
            html.setAttribute('data-theme', theme);
            
            // Update icon
            const icon = themeBtn.querySelector('i');
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
                themeBtn.setAttribute('title', 'Switch to Light Mode');
            } else {
                icon.className = 'fas fa-moon';
                themeBtn.setAttribute('title', 'Switch to Dark Mode');
            }
            
            // Save to cookie
            const expiryDate = new Date();
            expiryDate.setDate(expiryDate.getDate() + 30);
            document.cookie = `landing_theme=${theme}; expires=${expiryDate.toUTCString()}; path=/`;
            
            // Dispatch event for other components
            window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
        }
        
        // Toggle theme on click
        themeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            currentTheme = newTheme;
            setTheme(newTheme);
            
            // Add simple click animation
            this.style.transform = 'scale(0.9)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
        
        // Animation for fade-up elements
        const animateElements = document.querySelectorAll('.animate');
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        
        animateElements.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.5s ease';
            observer.observe(el);
        });
        
        // Listen for system preference changes
        const darkModeMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        darkModeMediaQuery.addEventListener('change', function(e) {
            if (!document.cookie.includes('landing_theme')) {
                const newTheme = e.matches ? 'dark' : 'light';
                currentTheme = newTheme;
                setTheme(newTheme);
            }
        });
    })();
</script>

</body>
</html>