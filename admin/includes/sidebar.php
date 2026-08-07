<?php

// Redirect to login if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

// Fetch admin information from database (including role and profile_image)
$admin_id = $_SESSION['admin_id'];
$admin_query = "SELECT full_name, email, phone, address, role, created_at, profile_image FROM users_admin WHERE id = ?";
$stmt = $conn->prepare($admin_query);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin_result = $stmt->get_result();
$admin_info = $admin_result->fetch_assoc();

if ($admin_info) {
    $_SESSION['admin_name'] = $admin_info['full_name'];
    $_SESSION['admin_email'] = $admin_info['email'];
    $_SESSION['admin_role'] = $admin_info['role']; // Store role in session
    $_SESSION['admin_profile_image'] = $admin_info['profile_image'] ?? null;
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

// Get unread contact messages count
$unread_contact_count = 0;
$contact_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$contact_result = $conn->query($contact_query);
if ($contact_result && $row = $contact_result->fetch_assoc()) {
    $unread_contact_count = $row['count'];
}

// Role-based configuration with Khmer translations
$admin_role = $_SESSION['admin_role'] ?? 'cashier';
if ($admin_role === 'admin') {
    $role_display = 'អ្នកគ្រប់គ្រង'; // Administrator in Khmer
    $role_icon = 'fas fa-crown';
    $role_badge_class = 'admin';
} else {
    $role_display = 'អ្នកគិតលុយ'; // Cashier in Khmer
    $role_icon = 'fa-cash-register';
    $role_badge_class = 'cashier';
}

// Get profile image path
$profile_image = $_SESSION['admin_profile_image'] ?? null;
$profile_image_url = null;
if ($profile_image && file_exists('../' . $profile_image)) {
    $profile_image_url = '../' . $profile_image;
}

// Function to check if user has access to a page
function hasAccess($required_role) {
    $current_role = $_SESSION['admin_role'] ?? 'cashier';
    if ($required_role === 'admin') {
        return $current_role === 'admin';
    }
    return true; // Cashier can access pages marked as 'both' or 'cashier'
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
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
        background: #f5f7fb;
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
        background: rgba(10, 25, 47, 0.98);
        backdrop-filter: blur(10px);
        padding: 0;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        box-shadow: 8px 0 32px rgba(0, 0, 0, 0.12);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 1000;
        border-right: 1px solid rgba(255, 255, 255, 0.08);
    }

    /* Custom Scrollbar */
    .sidebar::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.05);
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: #ff6b35;
        border-radius: 10px;
    }

    /* Logo Section */
    .sidebar-logo {
        padding: 28px 24px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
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
        background: linear-gradient(135deg, #ff6b35 0%, #ff8c42 100%);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 16px rgba(255, 107, 53, 0.3);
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
        box-shadow: 0 6px 16px rgba(255, 107, 53, 0.3);
        transition: transform 0.3s ease;
    }

    .logo-image:hover {
        transform: scale(1.05);
    }

    .logo-text h2 {
        font-size: 22px;
        font-weight: 800;
        background: linear-gradient(135deg, #ff6b35 0%, #ffb347 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -0.5px;
        margin-bottom: 2px;
    }

    .logo-text p {
        font-size: 10px;
        font-weight: 600;
        color: #ffb347;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    /* Profile Section */
    .profile-section {
        padding: 0 20px 28px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 28px;
    }

    .profile-card {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 20px;
        padding: 20px 16px;
        text-align: center;
        transition: all 0.3s ease;
        border: 1px solid rgba(255, 107, 53, 0.15);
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
        background: linear-gradient(90deg, #ff6b35, #ffb347);
    }

    .profile-card:hover {
        background: rgba(255, 107, 53, 0.08);
        transform: translateY(-3px);
        border-color: rgba(255, 107, 53, 0.3);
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
        border: 3px solid #ff6b35;
        box-shadow: 0 6px 16px rgba(255, 107, 53, 0.3);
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
        border: 2px solid #0a192f;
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
        color: #94a3b8;
        margin-bottom: 14px;
        word-break: break-all;
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    .profile-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 107, 53, 0.15);
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 10px;
        font-weight: 600;
        color: #ffb347;
        backdrop-filter: blur(4px);
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    .profile-badge.admin {
        background: rgba(255, 107, 53, 0.15);
        color: #ffb347;
    }

    .profile-badge.cashier {
        background: rgba(16, 185, 129, 0.15);
        color: #10B981;
    }

    .profile-badge i {
        font-size: 10px;
    }

    /* Role-based menu item hover effects */
    .nav-links a[data-role="admin-only"]:hover {
        background: rgba(255, 107, 53, 0.1);
    }

    .nav-links a[data-role="cashier-only"]:hover {
        background: rgba(16, 185, 129, 0.1);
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
        color: #ffb347;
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
        color: #b9c3d4;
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
        background: #ff6b35;
        border-radius: 0 4px 4px 0;
        transition: width 0.2s ease;
    }

    .nav-links a:hover::before {
        width: 3px;
    }

    .nav-links a:hover {
        background: rgba(255, 107, 53, 0.1);
        color: white;
        transform: translateX(5px);
    }

    .nav-links a.active {
        background: linear-gradient(135deg, rgba(255, 107, 53, 0.15) 0%, rgba(255, 107, 53, 0.05) 100%);
        color: #ffb347;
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
        color: #ffb347;
    }

    .nav-links a.active i {
        color: #ff6b35;
    }

    .nav-badge {
        margin-left: auto;
        background: #ff6b35;
        padding: 2px 8px;
        border-radius: 30px;
        font-size: 10px;
        font-weight: 700;
        color: white;
        box-shadow: 0 2px 8px rgba(255, 107, 53, 0.4);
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
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        margin-top: auto;
    }

    .version-info {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 10px;
        color: #64748b;
        font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
    }

    .version-info i {
        font-size: 11px;
        color: #ffb347;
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
        background: linear-gradient(135deg, #ff6b35, #ff8c42);
        border: none;
        width: 44px;
        height: 44px;
        border-radius: 14px;
        cursor: pointer;
        box-shadow: 0 4px 16px rgba(255, 107, 53, 0.4);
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

    /* Profile link indicator */
    .profile-click-hint {
        position: absolute;
        bottom: 8px;
        right: 12px;
        font-size: 10px;
        color: #ffb347;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .profile-card:hover .profile-click-hint {
        opacity: 1;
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
                    <i class="fas fa-utensils"></i>
                </div>
            <?php endif; ?>
            <div class="logo-text">
                <h2><?= htmlspecialchars($site_name) ?></h2>
                <p>Admin Panel</p>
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
                
                <!-- Admin-only menu items -->
                <?php if ($admin_role === 'admin'): ?>
                <li>
                    <a href="users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">
                        <i class="fas fa-users"></i>
                        <span>គ្រប់គ្រងអ្នកប្រើប្រាស់</span>
                    </a>
                </li>
                <?php endif; ?>
                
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
                    <a href="sliders.php" class="<?= $current_page == 'sliders.php' ? 'active' : '' ?>">
                        <i class="fas fa-images"></i>
                        <span>រូបភាព</span>
                    </a>
                </li>
                <!-- Settings - Admin only -->
                <?php if ($admin_role === 'admin'): ?>
                <li>
                    <a href="settings.php" class="<?= $current_page == 'settings.php' ? 'active' : '' ?>">
                        <i class="fas fa-gear"></i>
                        <span>ការកំណត់</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- Footer Section -->
    <div class="sidebar-footer">
        <div class="version-info">
            <i class="fas fa-gem"></i>
            <span><?= htmlspecialchars($site_name) ?> - វេទិកាអាជីវកម្ម v1.0.0</span>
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

    menuToggle.addEventListener('click', toggleMenu);
    overlay.addEventListener('click', closeMenu);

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
        if (href === currentLocation.split('/').pop()) {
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

    // Refresh contact unread count every 30 seconds
    function refreshContactCount() {
        fetch('get_contact_count.php')
            .then(response => response.json())
            .then(data => {
                const contactBadge = document.querySelector('a[href="contacts.php"] .nav-badge');
                if (contactBadge) {
                    if (data.count > 0) {
                        contactBadge.textContent = data.count;
                        contactBadge.style.display = '';
                    } else {
                        contactBadge.style.display = 'none';
                    }
                }
            })
            .catch(error => console.error('Error fetching contact count:', error));
    }

    // Refresh every 30 seconds
    setInterval(refreshPendingCount, 30000);
    setInterval(refreshContactCount, 30000);
</script>

</body>
</html>