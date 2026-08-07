<?php
session_start();
include("../database/db.php");

// Redirect to login if not logged in
if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../cashier/login.php");
    exit;
}

// Get cashier name for greeting
$cashier_name = $_SESSION['cashier_name'] ?? 'Cashier';

// Get site settings from database
$site_name = 'Foodie Express';
$site_settings_query = "SELECT site_name FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($site_settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : 'Foodie Express';
}

// Stats with error handling
$total_foods = $conn->query("SELECT COUNT(*) as total FROM foods")->fetch_assoc()['total'] ?? 0;
$total_categories = $conn->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc()['total'] ?? 0;
$total_customers = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'] ?? 0;
$total_orders = $conn->query("SELECT COUNT(*) as total FROM orders")->fetch_assoc()['total'] ?? 0;
$total_revenue = $conn->query("SELECT SUM(total) as revenue FROM orders")->fetch_assoc()['revenue'] ?? 0;
$pending_orders = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = 'Pending'")->fetch_assoc()['total'] ?? 0;
$today_orders = $conn->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'] ?? 0;

// Set timezone to Cambodia (UTC+7)
date_default_timezone_set('Asia/Phnom_Penh');

// Get current time greeting in Khmer
$hour = date('H');
if ($hour < 12) {
    $greeting = "អរុណសួស្តី"; // Good Morning
    $greeting_icon = "fa-sunrise";
} elseif ($hour < 18) {
    $greeting = "ទិវាសួស្តី"; // Good Afternoon
    $greeting_icon = "fa-sun";
} else {
    $greeting = "សាយ័ណ្ហសួស្តី"; // Good Evening
    $greeting_icon = "fa-moon";
}

// Recent orders with more details
$recent_orders_sql = "
    SELECT o.id, o.total, o.final_total, o.status, o.created_at, u.name as customer_name, 
           COUNT(oi.id) as items_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 5
";
$recent_orders = $conn->query($recent_orders_sql);

// Foods with discount
$discount_foods_sql = "
    SELECT f.id, f.name, f.price, f.discount, f.rating, f.image, c.name as category_name
    FROM foods f
    LEFT JOIN categories c ON f.category_id = c.id
    WHERE f.discount > 0
    ORDER BY f.discount DESC, f.id DESC
    LIMIT 5
";
$discount_foods = $conn->query($discount_foods_sql);

// Get top selling items
$top_items_sql = "
    SELECT f.name, f.image, COUNT(oi.id) as order_count, SUM(oi.quantity) as total_sold
    FROM foods f
    LEFT JOIN order_items oi ON f.id = oi.food_id
    GROUP BY f.id
    ORDER BY total_sold DESC
    LIMIT 3
";
$top_items = $conn->query($top_items_sql);

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['cashier_theme']) ? $_COOKIE['cashier_theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ផ្ទាំងគ្រប់គ្រង</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">
<style>    /* ===== PINK THEME VARIABLES (Original Green replaced with Pink) ===== */
    :root {
        /* Light Theme (Default) - Cashier Pink Accent */
        --body-bg: #fff5f8;
        --card-bg: #ffffff;
        --card-border: 1px solid #ffe2eb;
        --card-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 1px 2px rgba(0, 0, 0, 0.03);
        --card-hover-shadow: 0 20px 25px -12px rgba(236, 72, 153, 0.12), 0 4px 8px -6px rgba(0, 0, 0, 0.02);
        --text-primary: #2d1b2c;
        --text-secondary: #6b4c5c;
        --text-muted: #c9a9b8;
        --border-light: #ffe2eb;
        --border-lighter: #fff0f4;
        --icon-bg: #fff0f5;
        --accent-primary: #ec4899;
        --accent-primary-dark: #db2777;
        --accent-secondary: #f472b6;
        --accent-gradient: linear-gradient(135deg, #ec4899 0%, #f472b6 100%);
        --table-header-bg: #fff5f8;
        --table-row-hover: #fff0f5;
        --badge-pending-bg: #fff0e0;
        --badge-pending-text: #d97706;
        --badge-completed-bg: #e6f7f0;
        --badge-completed-text: #059669;
        --badge-processing-bg: #e0f2fe;
        --badge-processing-text: #2563eb;
        --badge-cancelled-bg: #ffe0e0;
        --badge-cancelled-text: #dc2626;
        --scrollbar-track: #ffe2eb;
        --scrollbar-thumb: #fbc4d4;
        --scrollbar-thumb-hover: #ec4899;
        --gradient-bg-start: #ffffff;
        --gradient-bg-end: #fff0f5;
    }

    /* Dark Theme (Pink-adapted) */
    [data-theme="dark"] {
        --body-bg: #1a0c17;
        --card-bg: #2d1b2c;
        --card-border: 1px solid #4a2c42;
        --card-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        --card-hover-shadow: 0 20px 25px -12px rgba(236, 72, 153, 0.3), 0 4px 8px -6px rgba(0, 0, 0, 0.2);
        --text-primary: #fde4f0;
        --text-secondary: #e9b8cd;
        --text-muted: #9a6b82;
        --border-light: #4a2c42;
        --border-lighter: #3a2435;
        --icon-bg: #4a1e3a;
        --accent-primary: #f472b6;
        --accent-secondary: #fb9fd2;
        --accent-gradient: linear-gradient(135deg, #f472b6 0%, #fb9fd2 100%);
        --table-header-bg: #1a0c17;
        --table-row-hover: #4a1e3a;
        --badge-pending-bg: #451a03;
        --badge-pending-text: #fbbf24;
        --badge-completed-bg: #064e3b;
        --badge-completed-text: #34d399;
        --badge-processing-bg: #1e3a8a;
        --badge-processing-text: #60a5fa;
        --badge-cancelled-bg: #7f1d1d;
        --badge-cancelled-text: #fca5a5;
        --scrollbar-track: #2d1b2c;
        --scrollbar-thumb: #9a6b82;
        --scrollbar-thumb-hover: #f472b6;
        --gradient-bg-start: #1a0c17;
        --gradient-bg-end: #4a1e3a;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        background: linear-gradient(135deg, var(--gradient-bg-start) 0%, var(--gradient-bg-end) 100%);
        overflow-x: hidden;
        transition: background 0.3s ease;
    }

    /* Khmer font for headings */
    p, h1, h2, h3, .stat-card h2, .card-header h2, .greeting-section h1, .top-item-name {
        font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        letter-spacing: 0.3px;
    }

    /* Cashier Wrapper */
    .cashier-wrapper {
        display: flex;
        min-height: 100vh;
    }

    /* Main Content */
    .main-content {
        flex: 1;
        margin-left: 280px;
        padding: 28px 36px;
        transition: all 0.3s ease;
    }

    @media (max-width: 768px) {
        .main-content {
            margin-left: 0;
            padding: 20px;
        }
    }

    /* Dashboard Header */
    .dashboard-header {
        margin-bottom: 32px;
    }

    .greeting-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 8px;
    }

    .greeting-section h1 {
        font-size: 28px;
        font-weight: 700;
        background: var(--accent-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -0.3px;
    }

    .date-badge {
        background: var(--card-bg);
        padding: 8px 18px;
        border-radius: 40px;
        font-size: 13px;
        font-weight: 500;
        color: var(--accent-primary);
        border: var(--card-border);
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s ease;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .date-badge i {
        font-size: 14px;
    }

    .dashboard-header p {
        color: var(--text-secondary);
        font-size: 14px;
        font-weight: 500;
        transition: color 0.3s ease;
        margin-top: 12px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 32px;
    }

    .stat-card {
        background: var(--card-bg);
        padding: 20px 22px;
        border-radius: 24px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: var(--card-border);
        position: relative;
        overflow: hidden;
    }

    .stat-card::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: var(--accent-gradient);
        transform: scaleX(0);
        transition: transform 0.4s ease;
        transform-origin: left;
    }

    .stat-card:hover::after {
        transform: scaleX(1);
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--card-hover-shadow);
        border-color: var(--accent-primary);
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        background: var(--icon-bg);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }

    .stat-icon i {
        font-size: 24px;
        color: var(--accent-primary);
    }

    .stat-card p {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: var(--text-muted);
        margin-bottom: 8px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .stat-card h2 {
        font-size: 32px;
        font-weight: 800;
        color: var(--text-primary);
        margin: 0;
        line-height: 1.2;
    }

    .stat-trend {
        font-size: 12px;
        color: var(--text-secondary);
        margin-top: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .stat-trend i {
        color: var(--accent-secondary);
    }

    /* Two Column Layout */
    .two-columns {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 24px;
        margin-bottom: 32px;
    }

    @media (max-width: 1024px) {
        .two-columns {
            grid-template-columns: 1fr;
        }
    }

    /* Card Styles */
    .card {
        background: var(--card-bg);
        border-radius: 24px;
        transition: all 0.3s ease;
        border: var(--card-border);
        overflow: hidden;
    }

    .card:hover {
        box-shadow: var(--card-hover-shadow);
        border-color: var(--accent-primary);
    }

    .card-header {
        padding: 18px 24px;
        border-bottom: 1px solid var(--border-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .card-header h2 {
        font-size: 18px;
        font-weight: 700;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-header h2 i {
        color: var(--accent-primary);
        font-size: 20px;
    }

    .card-body {
        padding: 20px 24px;
    }

    /* Table Styles */
    .table-wrapper {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    table th, table td {
        padding: 12px 10px;
        text-align: left;
        font-size: 13px;
        color: var(--text-primary);
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    table th {
        background: var(--table-header-bg);
        font-weight: 600;
        color: var(--accent-primary);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--border-light);
    }

    table tbody tr {
        transition: all 0.2s ease;
        border-bottom: 1px solid var(--border-lighter);
    }

    table tbody tr:last-child {
        border-bottom: none;
    }

    table tbody tr:hover {
        background: var(--table-row-hover);
    }

    .product-img-sm {
        width: 44px;
        height: 44px;
        object-fit: cover;
        border-radius: 12px;
        background: #f1f5f9;
    }

    .discount-badge {
        background: var(--accent-gradient);
        color: white;
        padding: 4px 10px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 700;
        display: inline-block;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .status-badge {
        padding: 4px 12px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .status-pending {
        background: var(--badge-pending-bg);
        color: var(--badge-pending-text);
    }

    .status-completed {
        background: var(--badge-completed-bg);
        color: var(--badge-completed-text);
    }

    .status-processing {
        background: var(--badge-processing-bg);
        color: var(--badge-processing-text);
    }
    .status-cancelled {
        background: var(--badge-cancelled-bg);
        color: var(--badge-cancelled-text);
    }

    .view-all {
        color: var(--accent-primary);
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .view-all:hover {
        color: var(--accent-primary-dark);
        gap: 10px;
    }

    /* Top Items List */
    .top-items-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .top-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 10px 12px;
        background: var(--icon-bg);
        border-radius: 16px;
        transition: all 0.2s ease;
    }

    .top-item:hover {
        transform: translateX(4px);
        background: var(--table-row-hover);
    }

    .top-item-rank {
        width: 32px;
        height: 32px;
        background: var(--accent-gradient);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        color: white;
        font-size: 14px;
        font-family: 'Moul', 'Battambang', sans-serif;
    }

    .top-item-img {
        width: 52px;
        height: 52px;
        object-fit: cover;
        border-radius: 12px;
    }

    .top-item-info {
        flex: 1;
    }

    .top-item-name {
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 4px;
        font-size: 14px;
    }

    .top-item-stats {
        font-size: 11px;
        color: var(--text-secondary);
        display: flex;
        gap: 12px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .top-item-stats i {
        color: var(--accent-secondary);
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: var(--text-muted);
    }

    .empty-state i {
        font-size: 48px;
        margin-bottom: 12px;
        opacity: 0.5;
    }

    .empty-state p {
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .empty-state a {
        color: var(--accent-primary);
        text-decoration: none;
    }

    /* Quick Action Buttons */
    .quick-actions {
        display: flex;
        gap: 12px;
        margin-top: 16px;
        flex-wrap: wrap;
    }

    .quick-btn {
        background: var(--accent-gradient);
        color: white;
        padding: 10px 20px;
        border-radius: 40px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .quick-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(236, 72, 153, 0.3);
        color: white;
    }

    /* Animations */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .stat-card, .card {
        animation: fadeInUp 0.5s ease backwards;
    }

    .stat-card:nth-child(1) { animation-delay: 0.05s; }
    .stat-card:nth-child(2) { animation-delay: 0.1s; }
    .stat-card:nth-child(3) { animation-delay: 0.15s; }
    .stat-card:nth-child(4) { animation-delay: 0.2s; }
    .stat-card:nth-child(5) { animation-delay: 0.25s; }

    /* Responsive */
    @media (max-width: 1024px) {
        .stats-grid {
            gap: 16px;
        }
        
        .stat-card {
            padding: 16px 18px;
        }
        
        .stat-card h2 {
            font-size: 26px;
        }
    }

    @media (max-width: 768px) {
        .card-header {
            padding: 14px 18px;
            flex-direction: column;
            align-items: flex-start;
        }
        
        .card-body {
            padding: 14px 18px;
        }
        
        table th, table td {
            font-size: 11px;
            padding: 8px 6px;
        }
        
        .greeting-section h1 {
            font-size: 22px;
        }
    }

    /* Custom Scrollbar */
    ::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    ::-webkit-scrollbar-track {
        background: var(--scrollbar-track);
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
        background: var(--scrollbar-thumb);
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: var(--scrollbar-thumb-hover);
    }
</style>
</head>

<body data-theme="<?= $current_theme ?>">
<?php include("includes/header.php"); ?>
<div class="cashier-wrapper">
<?php include("includes/sidebar.php"); ?>

<main class="main-content">

<div class="dashboard-header">
    <div class="greeting-section">
        <h1><?= $greeting ?>, <?= htmlspecialchars($cashier_name) ?></h1>
        <div class="date-badge">
            <i class="fas fa-calendar-alt"></i>
            <?php 
            // Get day names in Khmer
            $khmer_days = [
                'Monday' => 'ច័ន្ទ',
                'Tuesday' => 'អង្គារ',
                'Wednesday' => 'ពុធ',
                'Thursday' => 'ព្រហស្បតិ៍',
                'Friday' => 'សុក្រ',
                'Saturday' => 'សៅរ៍',
                'Sunday' => 'អាទិត្យ'
            ];
            $khmer_months = [
                'January' => 'មករា',
                'February' => 'កុម្ភៈ',
                'March' => 'មីនា',
                'April' => 'មេសា',
                'May' => 'ឧសភា',
                'June' => 'មិថុនា',
                'July' => 'កក្កដា',
                'August' => 'សីហា',
                'September' => 'កញ្ញា',
                'October' => 'តុលា',
                'November' => 'វិច្ឆិកា',
                'December' => 'ធ្នូ'
            ];
            $day_name = date('l');
            $month_name = date('F');
            $khmer_day = $khmer_days[$day_name] ?? $day_name;
            $khmer_month = $khmer_months[$month_name] ?? $month_name;
            echo $khmer_day . ', ' . date('j') . ' ' . $khmer_month . ' ' . date('Y');
            ?>
        </div>
    </div>
    <p>សូមស្វាគមន៍មកកាន់ផ្ទាំងគ្រប់គ្រងអ្នកគិតលុយ! នេះជាស្ថានភាពភោជនីយដ្ឋានរបស់អ្នកនៅថ្ងៃនេះ។</p>
    
    <!-- Quick Actions for Cashier -->
    <div class="quick-actions">
        <a href="new_order.php" class="quick-btn">
            <i class="fas fa-plus-circle"></i> បង្កើតការបញ្ជាទិញថ្មី
        </a>
        <a href="orders.php" class="quick-btn" style="background: linear-gradient(135deg, #475569, #334155);">
            <i class="fas fa-list"></i> គ្រប់គ្រងការបញ្ជាទិញ
        </a>
    </div>
</div>

<!-- STATS CARDS -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-utensils"></i>
        </div>
        <p>មុខម្ហូប</p>
        <h2><?= number_format($total_foods) ?></h2>
        <div class="stat-trend">
            <i class="fas fa-check-circle"></i>
            <span>កំពុងដំណើរការ</span>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-tags"></i>
        </div>
        <p>ប្រភេទ</p>
        <h2><?= number_format($total_categories) ?></h2>
        <div class="stat-trend">
            <i class="fas fa-folder-open"></i>
            <span>ប្រភេទមុខម្ហូប</span>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <p>អតិថិជន</p>
        <h2><?= number_format($total_customers) ?></h2>
        <div class="stat-trend">
            <i class="fas fa-user-plus"></i>
            <span>អ្នកប្រើប្រាស់បានចុះឈ្មោះ</span>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <p>ការបញ្ជាទិញសរុប</p>
        <h2><?= number_format($total_orders) ?></h2>
        <div class="stat-trend">
            <i class="fas fa-hourglass-half"></i>
            <span><?= $pending_orders ?> កំពុងរង់ចាំ</span>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <p>ចំណូល</p>
        <h2>$<?= number_format($total_revenue, 2) ?></h2>
        <div class="stat-trend">
            <i class="fas fa-calendar-day"></i>
            <span><?= $today_orders ?> ការបញ្ជាទិញថ្ងៃនេះ</span>
        </div>
    </div>
</div>

<div class="two-columns">
    <!-- RECENT ORDERS -->
    <div class="card">
        <div class="card-header">
            <h2>
                <i class="fas fa-clock"></i>
                ការបញ្ជាទិញថ្មីៗ
            </h2>
            <a href="orders.php" class="view-all">
                មើលទាំងអស់
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <div class="card-body">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>លេខសម្គាល់</th>
                            <th>អតិថិជន</th>
                            <th>មុខម្ហូប</th>
                            <th>សរុប</th>
                            <th>ស្ថានភាព</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if($recent_orders && $recent_orders->num_rows > 0): ?>
                        <?php while($order = $recent_orders->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?= $order['id'] ?></strong></td>
                                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td><?= $order['items_count'] ?? 0 ?> មុខ</div>
                                <td><strong>$<?= number_format($order['total'], 2) ?></strong></td>
                                <td>
                                    <span class="status-badge 
                                        <?= strtolower($order['status']) == 'pending' ? 'status-pending' :
                                           (strtolower($order['status']) == 'completed' ? 'status-completed' :
                                           (strtolower($order['status']) == 'processing' ? 'status-processing' : 'status-cancelled')) ?>">
                                        <?php 
                                        $status_khmer = [
                                            'Pending' => 'កំពុងរង់ចាំ',
                                            'Processing' => 'កំពុងដំណើរការ',
                                            'Completed' => 'បានបញ្ចប់',
                                            'Cancelled' => 'បានបោះបង់'
                                        ];
                                        echo $status_khmer[$order['status']] ?? $order['status'];
                                        ?>
                                    </span>
                                </div>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <p>មិនទាន់មានការបញ្ជាទិញ</p>
                            </div>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TOP SELLING ITEMS -->
    <div class="card">
        <div class="card-header">
            <h2>
                <i class="fas fa-trophy"></i>
                មុខម្ហូបលក់ដាច់
            </h2>
            <a href="foods.php" class="view-all">
                មើលទាំងអស់
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <div class="card-body">
            <?php if($top_items && $top_items->num_rows > 0): ?>
                <div class="top-items-list">
                    <?php $rank = 1; while($item = $top_items->fetch_assoc()): ?>
                        <div class="top-item">
                            <div class="top-item-rank"><?= $rank++ ?></div>
                            <img src="<?= !empty($item['image']) ? htmlspecialchars($item['image']) : '../assets/images/placeholder.png' ?>" 
                                 class="top-item-img" 
                                 alt="<?= htmlspecialchars($item['name']) ?>">
                            <div class="top-item-info">
                                <div class="top-item-name"><?= htmlspecialchars($item['name']) ?></div>
                                <div class="top-item-stats">
                                    <span><i class="fas fa-shopping-cart"></i> <?= $item['order_count'] ?? 0 ?> ការបញ្ជាទិញ</span>
                                    <span><i class="fas fa-box"></i> <?= $item['total_sold'] ?? 0 ?> បានលក់</span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-chart-simple"></i>
                    <p>មិនទាន់មានទិន្នន័យលក់</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- HOT DISCOUNTS -->
<div class="card">
    <div class="card-header">
        <h2>
            <i class="fas fa-fire"></i>
            ការបញ្ចុះតម្លៃពិសេស
        </h2>
        <a href="foods.php?discount=active" class="view-all">
            មើលការបញ្ចុះតម្លៃទាំងអស់
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    <div class="card-body">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>រូបភាព</th>
                        <th>មុខម្ហូប</th>
                        <th>ប្រភេទ</th>
                        <th>តម្លៃដើម</th>
                        <th>តម្លៃបញ្ចុះ</th>
                        <th>ពិន្ទុ</th>
                        <th>បញ្ចុះតម្លៃ</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($discount_foods && $discount_foods->num_rows > 0): ?>
                    <?php while($row = $discount_foods->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <img src="<?= !empty($row['image']) ? htmlspecialchars($row['image']) : '../assets/images/placeholder.png' ?>" 
                                     class="product-img-sm" 
                                     alt="<?= htmlspecialchars($row['name']) ?>">
                              </div>
                            <td><strong><?= htmlspecialchars($row['name']) ?></strong></div>
                            <td><?= htmlspecialchars($row['category_name'] ?? 'គ្មានប្រភេទ') ?></div>
                            <td><span style="text-decoration: line-through; color: var(--text-muted);">$<?= number_format($row['price'], 2) ?></span></div>
                            <td><strong style="color: var(--accent-primary);">$<?= number_format($row['price'] * (1 - $row['discount']/100), 2) ?></strong></div>
                            <td>
                                <i class="fas fa-star" style="color: #fbbf24;"></i>
                                <?= number_format($row['rating'], 1) ?>
                             </div>
                            <td><span class="discount-badge">-<?= $row['discount'] ?>% បញ្ចុះតម្លៃ</span></div>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            <i class="fas fa-gift"></i>
                            <p>មិនមានការបញ្ចុះតម្លៃសកម្មនៅពេលនេះទេ</p>
                        </div>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</main>

</div>

<script>
// Theme toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    // Find the theme toggle button in the header
    const themeToggle = document.getElementById('themeToggle');
    const body = document.body;
    
    // If theme toggle doesn't exist yet, wait for it
    if (!themeToggle) {
        // Create a mutation observer to wait for header to load
        const observer = new MutationObserver(function(mutations) {
            const toggle = document.getElementById('themeToggle');
            if (toggle) {
                initThemeToggle(toggle);
                observer.disconnect();
            }
        });
        
        observer.observe(document.body, { childList: true, subtree: true });
    } else {
        initThemeToggle(themeToggle);
    }
    
    function initThemeToggle(toggle) {
        // Get current theme from data attribute
        let currentTheme = body.getAttribute('data-theme') || 'light';
        
        // Function to update theme
        function updateTheme(theme) {
            body.setAttribute('data-theme', theme);
            
            // Update icon and text in toggle button
            const icon = toggle.querySelector('i');
            const text = toggle.querySelector('span');
            
            if (icon && text) {
                if (theme === 'dark') {
                    icon.className = 'fas fa-sun';
                    text.textContent = 'ភ្លឺ';
                } else {
                    icon.className = 'fas fa-moon';
                    text.textContent = 'ងងឹត';
                }
            }
            
            // Save to cookie (expires in 30 days)
            const expiryDate = new Date();
            expiryDate.setDate(expiryDate.getDate() + 30);
            document.cookie = `cashier_theme=${theme}; expires=${expiryDate.toUTCString()}; path=/`;
            
            // Dispatch event for other components to listen to theme changes
            window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
        }
        
        // Add click event to theme toggle
        toggle.addEventListener('click', function() {
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            currentTheme = newTheme;
            updateTheme(newTheme);
        });
        
        // Add transition class for smooth theme switching
        body.style.transition = 'background-color 0.3s ease, color 0.3s ease';
        
        // Listen for system preference changes (optional)
        const darkModeMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        darkModeMediaQuery.addListener(function(e) {
            if (!document.cookie.includes('cashier_theme')) {
                const newTheme = e.matches ? 'dark' : 'light';
                currentTheme = newTheme;
                updateTheme(newTheme);
            }
        });
    }
});
</script>

</body>
</html>