<?php

// Redirect to login if not logged in
if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../cashier/login.php");
    exit;
}

// Fetch cashier information from database (including profile_image)
$cashier_id = $_SESSION['cashier_id'];
$cashier_query = "SELECT full_name, email, phone, address, role, created_at, profile_image FROM users_admin WHERE id = ?";
$stmt = $conn->prepare($cashier_query);
$stmt->bind_param("i", $cashier_id);
$stmt->execute();
$cashier_result = $stmt->get_result();
$cashier_info = $cashier_result->fetch_assoc();

if ($cashier_info) {
    $_SESSION['cashier_name'] = $cashier_info['full_name'];
    $_SESSION['cashier_email'] = $cashier_info['email'];
    $_SESSION['cashier_role'] = $cashier_info['role'];
    $_SESSION['cashier_profile_image'] = $cashier_info['profile_image'] ?? null;
}

// Get site settings from database including logo
$site_name = 'Foodie Express';
$site_logo = null;
$site_settings_query = "SELECT site_name, logo FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($site_settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : 'Foodie Express';
    $site_logo = !empty($row['logo']) ? $row['logo'] : null;
}

$current_page = basename($_SERVER['PHP_SELF']);

// Get pending orders count
$pending_count = 0;
$pending_query = "SELECT COUNT(*) as count FROM orders WHERE status = 'Pending'";
$pending_result = $conn->query($pending_query);
if ($pending_result && $row = $pending_result->fetch_assoc()) {
    $pending_count = $row['count'];
}

// Get total customers count
$customers_count = 0;
$customers_query = "SELECT COUNT(*) as count FROM users";
$customers_result = $conn->query($customers_query);
if ($customers_result && $row = $customers_result->fetch_assoc()) {
    $customers_count = $row['count'];
}

// Cashier role configuration - UPDATED TO PINK COLOR SCHEME
$cashier_role = $_SESSION['cashier_role'] ?? 'cashier';
$role_display = 'អ្នកគិតលុយ'; // Cashier in Khmer
$role_icon = 'fa-cash-register';
$role_badge_class = 'cashier';
// Changed from green (#10B981) to pink (#ec4899)
$accent_color = '#ec4899';
$accent_gradient = 'linear-gradient(135deg, #ec4899 0%, #f472b6 100%)';

// Get profile image path
$profile_image = $_SESSION['cashier_profile_image'] ?? null;
$profile_image_url = null;
if ($profile_image && file_exists('../' . $profile_image)) {
    $profile_image_url = '../' . $profile_image;
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>របារចំហៀងអ្នកគិតលុយ</title>

<style>
    /* ===== GOOGLE FONTS with Khmer Support ===== */
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Moul&family=Battambang:wght@300;400;700&display=swap');
    @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

    /* ===== RESET & BASE ===== */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Battambang', 'Plus Jakarta Sans', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        background: #fdf2f8;
    }

    /* Khmer font for headings and important text */
    .logo-text h2, .profile-card h3, .nav-section-title span, .nav-links a span {
        font-family: 'Battambang', 'Plus Jakarta Sans', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        letter-spacing: 0.3px;
    }

    /* ===== SIDEBAR ===== */
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 280px;
        height: 100vh;
        background: rgba(45, 20, 40, 0.98);
        backdrop-filter: blur(10px);
        padding: 0;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        box-shadow: 8px 0 32px rgba(236, 72, 153, 0.12);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 1000;
        border-right: 1px solid rgba(236, 72, 153, 0.2);
    }

    /* Custom Scrollbar */
    .sidebar::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: rgba(236, 72, 153, 0.05);
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: #ec4899;
        border-radius: 10px;
    }

    /* Logo Section */
    .sidebar-logo {
        padding: 28px 24px;
        border-bottom: 1px solid rgba(236, 72, 153, 0.15);
        margin-bottom: 28px;
    }

    .logo-content {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    /* Logo icon styling */
    .logo-icon {
        width: 44px;
        height: 44px;
        background: <?= $accent_gradient ?>;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 16px rgba(236, 72, 153, 0.3);
        transition: transform 0.3s ease;
        overflow: hidden;
    }

    .logo-icon:hover {
        transform: scale(1.05);
    }

    .logo-icon i {
        font-size: 22px;
        color: white;
    }

    /* Custom logo image styling */
    .logo-image {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        object-fit: cover;
        box-shadow: 0 6px 16px rgba(236, 72, 153, 0.3);
        transition: transform 0.3s ease;
    }

    .logo-image:hover {
        transform: scale(1.05);
    }

    .logo-text h2 {
        font-size: 22px;
        font-weight: 800;
        background: <?= $accent_gradient ?>;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -0.5px;
        margin-bottom: 2px;
    }

    .logo-text p {
        font-size: 10px;
        font-weight: 600;
        color: #f472b6;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    /* Profile Section */
    .profile-section {
        padding: 0 20px 28px 20px;
        border-bottom: 1px solid rgba(236, 72, 153, 0.15);
        margin-bottom: 28px;
    }

    .profile-card {
        background: rgba(236, 72, 153, 0.05);
        border-radius: 20px;
        padding: 20px 16px;
        text-align: center;
        transition: all 0.3s ease;
        border: 1px solid rgba(236, 72, 153, 0.2);
        position: relative;
        overflow: hidden;
        cursor: pointer;
    }

    .profile-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: <?= $accent_gradient ?>;
    }

    .profile-card:hover {
        background: rgba(236, 72, 153, 0.12);
        transform: translateY(-3px);
        border-color: rgba(236, 72, 153, 0.4);
    }

    .profile-avatar {
        width: 80px;
        height: 80px;
        margin: 0 auto 14px;
        position: relative;
    }

    .profile-avatar img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #ec4899;
        box-shadow: 0 6px 16px rgba(236, 72, 153, 0.3);
        transition: transform 0.3s ease;
    }

    .profile-card:hover .profile-avatar img {
        transform: scale(1.05);
    }

    .profile-avatar .online-status {
        position: absolute;
        bottom: 6px;
        right: 4px;
        width: 14px;
        height: 14px;
        background: #22c55e;
        border-radius: 50%;
        border: 2px solid #2d1428;
        animation: pulse-green 2s infinite;
    }

    @keyframes pulse-green {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.2); opacity: 0.8; }
        100% { transform: scale(1); opacity: 1; }
    }

    .profile-card h3 {
        font-size: 17px;
        font-weight: 700;
        color: white;
        margin-bottom: 6px;
        word-break: break-word;
    }

    .profile-card p {
        font-size: 11px;
        font-weight: 500;
        color: #e9b8cd;
        margin-bottom: 14px;
        word-break: break-all;
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    .profile-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(236, 72, 153, 0.15);
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 10px;
        font-weight: 600;
        color: #f472b6;
        backdrop-filter: blur(4px);
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    .profile-badge.cashier {
        background: rgba(236, 72, 153, 0.15);
        color: #f472b6;
    }

    .profile-badge i {
        font-size: 10px;
    }

    /* Profile click hint */
    .profile-click-hint {
        position: absolute;
        bottom: 8px;
        right: 12px;
        font-size: 10px;
        color: #f472b6;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .profile-card:hover .profile-click-hint {
        opacity: 1;
    }

    /* Navigation Menu */
    .nav-menu {
        flex: 1;
        padding: 0 16px;
    }

    .nav-section {
        margin-bottom: 32px;
    }

    .nav-section-title {
        padding: 0 14px;
        margin-bottom: 14px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: #f472b6;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nav-section-title i {
        font-size: 10px;
    }

    .nav-section-title span {
        font-family: 'Battambang', 'Plus Jakarta Sans', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        font-size: 11px;
    }

    .nav-links {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .nav-links li {
        position: relative;
    }

    .nav-links a {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 16px;
        font-size: 14px;
        font-weight: 500;
        color: #d9b8cd;
        text-decoration: none;
        border-radius: 14px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    .nav-links a::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 0;
        height: 70%;
        background: #ec4899;
        border-radius: 0 4px 4px 0;
        transition: width 0.2s ease;
    }

    .nav-links a:hover::before {
        width: 3px;
    }

    .nav-links a:hover {
        background: rgba(236, 72, 153, 0.1);
        color: white;
        transform: translateX(5px);
    }

    .nav-links a.active {
        background: linear-gradient(135deg, rgba(236, 72, 153, 0.15) 0%, rgba(236, 72, 153, 0.05) 100%);
        color: #f472b6;
    }

    .nav-links a.active::before {
        width: 3px;
    }

    .nav-links a i {
        width: 22px;
        font-size: 18px;
        text-align: center;
        transition: all 0.2s ease;
    }

    .nav-links a:hover i {
        transform: scale(1.1);
        color: #f472b6;
    }

    .nav-links a.active i {
        color: #ec4899;
    }

    .nav-badge {
        margin-left: auto;
        background: #ec4899;
        padding: 2px 8px;
        border-radius: 30px;
        font-size: 10px;
        font-weight: 700;
        color: white;
        box-shadow: 0 2px 8px rgba(236, 72, 153, 0.4);
        animation: subtle-pulse 1.5s infinite;
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    @keyframes subtle-pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.85; transform: scale(1.05); }
    }

    /* Footer Section */
    .sidebar-footer {
        padding: 24px 20px 32px;
        border-top: 1px solid rgba(236, 72, 153, 0.15);
        margin-top: auto;
    }

    .version-info {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 10px;
        color: #9a6b82;
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    .version-info i {
        font-size: 11px;
        color: #f472b6;
    }

    .version-info span {
        letter-spacing: 0.3px;
    }

    /* Mobile Menu Toggle */
    .menu-toggle {
        display: none;
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 1100;
        background: <?= $accent_gradient ?>;
        border: none;
        width: 44px;
        height: 44px;
        border-radius: 14px;
        cursor: pointer;
        box-shadow: 0 4px 16px rgba(236, 72, 153, 0.4);
        transition: all 0.3s ease;
    }

    .menu-toggle:hover {
        transform: scale(1.05);
    }

    .menu-toggle i {
        color: white;
        font-size: 22px;
    }

    .overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(4px);
        z-index: 999;
        transition: all 0.3s ease;
    }

    /* ===== RESPONSIVE DESIGN ===== */
    @media (max-width: 1024px) {
        .sidebar {
            width: 260px;
        }
    }

    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
            width: 280px;
            box-shadow: none;
        }

        .sidebar.mobile-open {
            transform: translateX(0);
            box-shadow: 8px 0 32px rgba(0, 0, 0, 0.2);
        }

        .menu-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .overlay.show {
            display: block;
        }

        body {
            padding-left: 0;
        }
    }

    /* ===== ANIMATIONS ===== */
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-25px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    /* Tooltip for collapsed state (optional future feature) */
    .nav-links a span {
        transition: opacity 0.2s ease;
    }
</style>

</head>

<body>

<button class="menu-toggle" id="menuToggle">
    <i class="fas fa-bars-staggered"></i>
</button>
<div class="overlay" id="overlay"></div>

<aside class="sidebar" id="sidebar">
    <!-- Logo Section - Dynamic Site Name with Logo Image -->
    <div class="sidebar-logo">
        <div class="logo-content">
            <?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>
                <!-- Display uploaded logo image -->
                <img src="../uploads/<?= htmlspecialchars($site_logo) ?>" alt="<?= htmlspecialchars($site_name) ?>" class="logo-image">
            <?php else: ?>
                <!-- Display default icon -->
                <div class="logo-icon">
                    <i class="fas fa-cash-register"></i>
                </div>
            <?php endif; ?>
            <div class="logo-text">
                <h2><?= htmlspecialchars($site_name) ?></h2>
                <p>Admin Panel</p>
            </div>
        </div>
    </div>

    <!-- Profile Section - Dynamic Cashier Info -->
    <div class="profile-section">
        <div class="profile-card" onclick="window.location.href='profile.php'">
            <div class="profile-avatar">
                <?php if ($profile_image_url): ?>
                    <img src="<?= htmlspecialchars($profile_image_url) ?>" alt="<?= htmlspecialchars($_SESSION['cashier_name'] ?? 'Cashier') ?>">
                <?php else: ?>
                    <img src="https://ui-avatars.com/api/?background=ec4899&color=fff&bold=true&size=80&name=<?= urlencode($_SESSION['cashier_name'] ?? 'Cashier') ?>" alt="Cashier">
                <?php endif; ?>
                <span class="online-status"></span>
            </div>
            <h3><?= htmlspecialchars($_SESSION['cashier_name'] ?? 'អ្នកគិតលុយ') ?></h3>
            <p><?= htmlspecialchars($_SESSION['cashier_email'] ?? 'food@cashier.com') ?></p>
            <span class="profile-badge <?= $role_badge_class ?>">
                <i class="fas <?= $role_icon ?>"></i> <?= htmlspecialchars($role_display) ?>
            </span>
            <div class="profile-click-hint">
                <i class="fas fa-edit"></i> កែប្រែប្រវត្តិរូប
            </div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <div class="nav-menu">
        <div class="nav-section">
            <div class="nav-section-title">
                <i class="fas fa-grid-2"></i>
                <h1>ម៉ឺនុយដើម</h1>
            </div>
            <ul class="nav-links">
                <li>
                    <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                        <i class="fas fa-chart-pie"></i>
                        <span>ផ្ទាំងគ្រប់គ្រង</span>
                    </a>
                </li>
                <li>
                    <a href="foods.php" class="<?= $current_page == 'foods.php' ? 'active' : '' ?>">
                        <i class="fas fa-pizza-slice"></i>
                        <span>មុខម្ហូប</span>
                    </a>
                </li>
                <li>
                    <a href="categories.php" class="<?= $current_page == 'categories.php' ? 'active' : '' ?>">
                        <i class="fas fa-tags"></i>
                        <span>ប្រភេទ</span>
                    </a>
                </li>
                <li>
                    <a href="customers.php" class="<?= $current_page == 'customers.php' ? 'active' : '' ?>">
                        <i class="fas fa-user-group"></i>
                        <span>អតិថិជន</span>
                        <?php if ($current_page != 'customers.php' && $customers_count > 0): ?>
                            <span class="nav-badge"><?= $customers_count ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="orders.php" class="<?= $current_page == 'orders.php' ? 'active' : '' ?>">
                        <i class="fas fa-bag-shopping"></i>
                        <span>ការបញ្ជាទិញ</span>
                        <?php if ($current_page != 'orders.php' && $pending_count > 0): ?>
                            <span class="nav-badge"><?= $pending_count ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="settings.php" class="<?= $current_page == 'settings.php' ? 'active' : '' ?>">
                        <i class="fa-solid fa-gear"></i>
                        <span>ការកំណត់</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Footer Section -->
    <div class="sidebar-footer">
        <div class="version-info">
            <i class="fas fa-gem"></i>
            <span><?= htmlspecialchars($site_name) ?> - ប្រព័ន្ធអ្នកគិតលុយ v1.0.0</span>
            <span>© <?= date('Y') ?> កម្មវិធីសហគ្រាស</span>
        </div>
    </div>
</aside>

<script>
    // Mobile menu functionality
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');

    function toggleMenu() {
        sidebar.classList.toggle('mobile-open');
        overlay.classList.toggle('show');
        document.body.style.overflow = sidebar.classList.contains('mobile-open') ? 'hidden' : '';
    }

    function closeMenu() {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', toggleMenu);
    }
    
    if (overlay) {
        overlay.addEventListener('click', closeMenu);
    }

    // Close menu on window resize if screen becomes larger
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            closeMenu();
        }
    });

    // Active link indicator
    const currentLocation = window.location.pathname;
    const navLinks = document.querySelectorAll('.nav-links a');
    
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href && currentLocation.includes(href)) {
            link.classList.add('active');
        }
    });

    // Auto-refresh pending orders count every 30 seconds
    function refreshPendingCount() {
        fetch('get_pending_count.php')
            .then(response => response.json())
            .then(data => {
                const orderBadge = document.querySelector('a[href="orders.php"] .nav-badge');
                if (orderBadge) {
                    if (data.count > 0) {
                        orderBadge.textContent = data.count;
                        orderBadge.style.display = '';
                    } else {
                        orderBadge.style.display = 'none';
                    }
                }
            })
            .catch(error => console.error('Error fetching pending count:', error));
    }

    // Refresh every 30 seconds
    setInterval(refreshPendingCount, 30000);
</script>

</body>
</html>