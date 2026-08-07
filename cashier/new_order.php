<?php
session_start();
include("../database/db.php");

// Redirect to login if not logged in
if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../cashier/login.php");
    exit;
}

$cashier_id = $_SESSION['cashier_id'];
$cashier_name = $_SESSION['cashier_name'] ?? 'Cashier';

// Get site settings
$site_name = 'Foodie Express';
$site_settings_query = "SELECT site_name FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($site_settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : 'Foodie Express';
}

// Fetch all active food items for the order form
$foods_query = "SELECT f.*, c.name as category_name 
                FROM foods f 
                LEFT JOIN categories c ON f.category_id = c.id 
                WHERE f.status = 1 
                ORDER BY f.id DESC";
$foods_result = $conn->query($foods_query);

// Fetch all categories for filtering
$categories_query = "SELECT * FROM categories ORDER BY name ASC";
$categories_result = $conn->query($categories_query);

// Get theme from cookie
$current_theme = isset($_COOKIE['cashier_theme']) ? $_COOKIE['cashier_theme'] : 'light';

// Helper function to get greeting
$hour = date('H');
if ($hour < 12) {
    $greeting = "អរុណសួស្តី";
    $greeting_icon = "fa-sunrise";
} elseif ($hour < 18) {
    $greeting = "ទិវាសួស្តី";
    $greeting_icon = "fa-sun";
} else {
    $greeting = "សាយ័ណ្ហសួស្តី";
    $greeting_icon = "fa-moon";
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>បង្កើតការបញ្ជាទិញថ្មី | Cashier - <?= htmlspecialchars($site_name) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        /* ===== THEME VARIABLES - PINK CASHIER THEME ===== */
        :root {
            --body-bg: #fdf2f8;
            --card-bg: #ffffff;
            --card-border: 1px solid rgba(236, 72, 153, 0.2);
            --card-shadow: 0 10px 20px -8px rgba(0, 0, 0, 0.05);
            --card-hover-shadow: 0 24px 36px -16px rgba(236, 72, 153, 0.25);
            --text-primary: #831843;
            --text-secondary: #db2777;
            --text-muted: #9d6b7e;
            --input-border: #fce7f3;
            --input-focus: #ec4899;
            --input-bg: #ffffff;
            --btn-primary-bg: linear-gradient(105deg, #db2777, #ec4899);
            --btn-primary-hover: linear-gradient(105deg, #be185d, #db2777);
            --btn-secondary-bg: #fdf2f8;
            --btn-secondary-hover: #fce7f3;
            --btn-danger-bg: #ef4444;
            --btn-danger-hover: #dc2626;
            --btn-warning-bg: #f59e0b;
            --btn-warning-hover: #d97706;
            --accent-glow: rgba(236, 72, 153, 0.2);
            --cart-item-bg: #fff5f8;
            --cart-item-hover: #fdf2f8;
            --scrollbar-track: #fce7f3;
            --scrollbar-thumb: #ec4899;
        }

        [data-theme="dark"] {
            --body-bg: #1a0c17;
            --card-bg: #2d1b2c;
            --card-border: 1px solid rgba(236, 72, 153, 0.3);
            --card-shadow: 0 10px 20px -8px rgba(0, 0, 0, 0.2);
            --card-hover-shadow: 0 24px 36px -16px rgba(0, 0, 0, 0.4);
            --text-primary: #fdf2f8;
            --text-secondary: #f472b6;
            --text-muted: #9a6b82;
            --input-border: rgba(236, 72, 153, 0.3);
            --input-focus: #f472b6;
            --input-bg: #2d1b2c;
            --btn-primary-bg: linear-gradient(105deg, #db2777, #ec4899);
            --btn-primary-hover: linear-gradient(105deg, #be185d, #db2777);
            --btn-secondary-bg: rgba(236, 72, 153, 0.15);
            --btn-secondary-hover: rgba(236, 72, 153, 0.25);
            --btn-danger-bg: #ef4444;
            --btn-danger-hover: #dc2626;
            --btn-warning-bg: #f59e0b;
            --btn-warning-hover: #d97706;
            --accent-glow: rgba(236, 72, 153, 0.15);
            --cart-item-bg: #2d1b2c;
            --cart-item-hover: #3d2438;
            --scrollbar-track: #3d2438;
            --scrollbar-thumb: #f472b6;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
            background: var(--body-bg);
            overflow-x: hidden;
            transition: background 0.3s ease;
        }

        .cashier-wrapper {
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 24px 32px;
            transition: all 0.25s ease;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }

        /* Page Header */
        .page-header {
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            background: linear-gradient(135deg, #db2777 0%, #ec4899 50%, #f472b6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 6px;
        }

        .page-header p {
            color: var(--text-secondary);
            font-size: 0.85rem;
        }

        /* Two Column Layout */
        .order-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 28px;
        }

        @media (max-width: 1024px) {
            .order-layout {
                grid-template-columns: 1fr;
            }
        }

        /* Products Section */
        .products-section {
            background: var(--card-bg);
            border-radius: 24px;
            border: var(--card-border);
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }

        .section-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--input-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        .section-header h2 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-header h2 i {
            color: #ec4899;
        }

        /* Search and Filter */
        .search-filter {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 200px;
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #ec4899;
        }

        .search-box input {
            width: 100%;
            padding: 10px 16px 10px 40px;
            border: 1.5px solid var(--input-border);
            border-radius: 40px;
            font-size: 0.85rem;
            background: var(--input-bg);
            color: var(--text-primary);
            font-family: inherit;
        }

        .search-box input:focus {
            outline: none;
            border-color: #ec4899;
            box-shadow: 0 0 0 3px var(--accent-glow);
        }

        .filter-select {
            padding: 10px 16px;
            border: 1.5px solid var(--input-border);
            border-radius: 40px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-family: inherit;
            cursor: pointer;
        }

        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
            padding: 24px;
            max-height: 600px;
            overflow-y: auto;
        }

        .products-grid::-webkit-scrollbar {
            width: 6px;
        }

        .products-grid::-webkit-scrollbar-track {
            background: var(--scrollbar-track);
            border-radius: 10px;
        }

        .products-grid::-webkit-scrollbar-thumb {
            background: var(--scrollbar-thumb);
            border-radius: 10px;
        }

        .product-card {
            background: var(--cart-item-bg);
            border-radius: 16px;
            padding: 16px;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 1px solid var(--input-border);
            text-align: center;
        }

        .product-card:hover {
            transform: translateY(-3px);
            border-color: #ec4899;
            box-shadow: 0 8px 20px rgba(236, 72, 153, 0.15);
        }

        .product-image {
            width: 80px;
            height: 80px;
            margin: 0 auto 12px;
            border-radius: 16px;
            overflow: hidden;
            background: linear-gradient(135deg, #fdf2f8, #fce7f3);
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-name {
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--text-primary);
            margin-bottom: 6px;
        }

        .product-price {
            font-weight: 700;
            color: #ec4899;
            font-size: 1rem;
        }

        .product-price small {
            font-size: 0.7rem;
            font-weight: normal;
            color: var(--text-muted);
        }

        .product-category {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 6px;
        }

        /* Cart Section */
        .cart-section {
            background: var(--card-bg);
            border-radius: 24px;
            border: var(--card-border);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            display: flex;
            flex-direction: column;
            height: fit-content;
            position: sticky;
            top: 24px;
        }

        .cart-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--input-border);
            background: linear-gradient(135deg, rgba(236, 72, 153, 0.05), rgba(236, 72, 153, 0.02));
        }

        .cart-header h2 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart-items {
            flex: 1;
            padding: 16px;
            max-height: 400px;
            overflow-y: auto;
        }

        .cart-items::-webkit-scrollbar {
            width: 6px;
        }

        .cart-items::-webkit-scrollbar-track {
            background: var(--scrollbar-track);
            border-radius: 10px;
        }

        .cart-items::-webkit-scrollbar-thumb {
            background: var(--scrollbar-thumb);
            border-radius: 10px;
        }

        .cart-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: var(--cart-item-bg);
            border-radius: 16px;
            margin-bottom: 12px;
            transition: all 0.2s;
        }

        .cart-item:hover {
            background: var(--cart-item-hover);
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.85rem;
            margin-bottom: 4px;
        }

        .cart-item-price {
            font-size: 0.75rem;
            color: #ec4899;
        }

        .cart-item-quantity {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .qty-btn {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: 1px solid var(--input-border);
            background: var(--btn-secondary-bg);
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qty-btn:hover {
            background: #ec4899;
            color: white;
            border-color: #ec4899;
        }

        .cart-item-qty {
            font-weight: 600;
            color: var(--text-primary);
            min-width: 30px;
            text-align: center;
        }

        .cart-item-total {
            font-weight: 700;
            color: #ec4899;
            font-size: 0.85rem;
            min-width: 70px;
            text-align: right;
        }

        .remove-item {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 6px;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .remove-item:hover {
            color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
        }

        .empty-cart {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }

        /* Cart Summary */
        .cart-summary {
            padding: 20px 24px;
            border-top: 2px solid var(--input-border);
            background: var(--card-bg);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        .summary-row.total {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--input-border);
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .summary-row.total span:last-child {
            color: #ec4899;
        }

        /* Customer Section */
        .customer-section {
            margin-top: 20px;
        }

        .customer-section select,
        .customer-section input {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid var(--input-border);
            border-radius: 16px;
            font-size: 0.85rem;
            background: var(--input-bg);
            color: var(--text-primary);
            font-family: inherit;
            margin-bottom: 12px;
        }

        .customer-section select:focus,
        .customer-section input:focus {
            outline: none;
            border-color: #ec4899;
            box-shadow: 0 0 0 3px var(--accent-glow);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.85rem;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--btn-primary-bg);
            color: white;
        }

        .btn-primary:hover {
            background: var(--btn-primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(236, 72, 153, 0.3);
        }

        .btn-secondary {
            background: var(--btn-secondary-bg);
            color: var(--text-primary);
            border: 1px solid var(--input-border);
        }

        .btn-secondary:hover {
            background: var(--btn-secondary-hover);
        }

        .btn-danger {
            background: var(--btn-danger-bg);
            color: white;
        }

        .btn-danger:hover {
            background: var(--btn-danger-hover);
        }

        .btn-warning {
            background: var(--btn-warning-bg);
            color: white;
        }

        .btn-warning:hover {
            background: var(--btn-warning-hover);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Toast Notification */
        .notification-toast {
            position: fixed;
            bottom: 25px;
            right: 25px;
            color: white;
            padding: 12px 24px;
            border-radius: 60px;
            font-weight: 500;
            z-index: 21000;
            backdrop-filter: blur(12px);
            background: rgba(236, 72, 153, 0.95);
            display: flex;
            gap: 12px;
            align-items: center;
            animation: slideInRight 0.2s ease;
        }

        .notification-toast.error {
            background: rgba(220, 38, 38, 0.95);
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Greeting Banner */
        .greeting-banner {
            background: linear-gradient(135deg, rgba(236, 72, 153, 0.08), rgba(236, 72, 153, 0.04));
            border-radius: 20px;
            padding: 16px 24px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            border: 1px solid var(--input-border);
        }

        .greeting-banner i {
            font-size: 32px;
            color: #ec4899;
        }

        .greeting-banner h3 {
            font-size: 1rem;
            font-weight: 600;
        }

        .greeting-banner p {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">
<?php include("includes/header.php"); ?>
<?php include("includes/sidebar.php"); ?>

<div class="cashier-wrapper">
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-plus-circle"></i> បង្កើតការបញ្ជាទិញថ្មី</h1>
            <p>បន្ថែមមុខម្ហូបទៅក្នុងកន្ត្រក និងបញ្ចប់ការបញ្ជាទិញ</p>
        </div>

        <!-- Greeting Banner -->
        <div class="greeting-banner">
            <i class="fas <?= $greeting_icon ?>"></i>
            <div>
                <h3><?= $greeting ?> <?= htmlspecialchars($cashier_name) ?>! 👋</h3>
                <p>សូមស្វាគមន៍មកកាន់ប្រព័ន្ធបង្កើតការបញ្ជាទិញ។ ជ្រើសរើសមុខម្ហូបដើម្បីចាប់ផ្តើម។</p>
            </div>
        </div>

        <!-- Order Layout -->
        <div class="order-layout">
            <!-- Left Side: Products -->
            <div class="products-section">
                <div class="section-header">
                    <h2><i class="fas fa-utensils"></i> មុខម្ហូប</h2>
                    <div class="search-filter">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchFood" placeholder="ស្វែងរកមុខម្ហូប...">
                        </div>
                        <select id="categoryFilter" class="filter-select">
                            <option value="all">ប្រភេទទាំងអស់</option>
                            <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                                <?php while ($cat = $categories_result->fetch_assoc()): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="products-grid" id="productsGrid">
                    <?php if ($foods_result && $foods_result->num_rows > 0): ?>
                        <?php while ($food = $foods_result->fetch_assoc()): 
                            $imageSrc = !empty($food['image']) ? htmlspecialchars($food['image']) : '../assets/images/food-placeholder.png';
                            $price = $food['price'];
                            $discountedPrice = $food['discount'] > 0 ? $price * (1 - $food['discount'] / 100) : $price;
                            $displayPrice = $food['discount'] > 0 ? $discountedPrice : $price;
                            $originalPrice = $food['discount'] > 0 ? $price : null;
                        ?>
                            <div class="product-card" 
                                 data-id="<?= $food['id'] ?>" 
                                 data-name="<?= htmlspecialchars($food['name']) ?>" 
                                 data-price="<?= $displayPrice ?>" 
                                 data-original-price="<?= $originalPrice ?>"
                                 data-category="<?= $food['category_id'] ?>"
                                 data-image="<?= $imageSrc ?>"
                                 onclick="addToCart(this)">
                                <div class="product-image">
                                    <img src="<?= $imageSrc ?>" alt="<?= htmlspecialchars($food['name']) ?>" loading="lazy" onerror="this.src='../assets/images/food-placeholder.png'">
                                </div>
                                <div class="product-name"><?= htmlspecialchars($food['name']) ?></div>
                                <div class="product-price">
                                    $<?= number_format($displayPrice, 2) ?>
                                    <?php if ($originalPrice): ?>
                                        <small><del>$<?= number_format($originalPrice, 2) ?></del></small>
                                    <?php endif; ?>
                                </div>
                                <div class="product-category">
                                    <i class="fas fa-tag"></i> <?= htmlspecialchars($food['category_name'] ?? 'មុខម្ហូប') ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px; grid-column: 1/-1;">
                            <i class="fas fa-utensils" style="font-size: 48px; opacity: 0.5; margin-bottom: 16px; display: block;"></i>
                            <p>មិនទាន់មានមុខម្ហូបនៅឡើយទេ។</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Side: Cart -->
            <div class="cart-section">
                <div class="cart-header">
                    <h2><i class="fas fa-shopping-cart"></i> កន្ត្រកទំនិញ</h2>
                </div>
                <div class="cart-items" id="cartItems">
                    <div class="empty-cart">
                        <i class="fas fa-shopping-basket" style="font-size: 48px; opacity: 0.5; margin-bottom: 16px; display: block;"></i>
                        <p>កន្ត្រកទំនិញនៅទទេ</p>
                        <p style="font-size: 0.75rem;">សូមជ្រើសរើសមុខម្ហូបខាងឆ្វេង</p>
                    </div>
                </div>
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>ចំនួនសរុប:</span>
                        <span id="totalItems">0</span>
                    </div>
                    <div class="summary-row">
                        <span>តម្លៃសរុប:</span>
                        <span id="subtotal">$0.00</span>
                    </div>
                    <div class="summary-row total">
                        <span>ត្រូវបង់សរុប:</span>
                        <span id="totalAmount">$0.00</span>
                    </div>

                    <!-- Customer Selection -->
                    <div class="customer-section">
                        <select id="customerSelect">
                            <option value="0">ភ្ញៀវ (មិនមានគណនី)</option>
                            <option value="new">+ អតិថិជនថ្មី</option>
                        </select>
                        <div id="newCustomerFields" style="display: none;">
                            <input type="text" id="newCustomerName" placeholder="ឈ្មោះអតិថិជន">
                            <input type="tel" id="newCustomerPhone" placeholder="លេខទូរស័ព្ទ">
                            <input type="email" id="newCustomerEmail" placeholder="អ៊ីមែល">
                            <input type="text" id="newCustomerAddress" placeholder="អាសយដ្ឋាន">
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button class="btn btn-secondary" id="clearCartBtn" onclick="clearCart()">
                            <i class="fas fa-trash-alt"></i> សម្អាតទាំងអស់
                        </button>
                        <button class="btn btn-primary" id="checkoutBtn" onclick="processOrder()">
                            <i class="fas fa-check-circle"></i> បញ្ជាក់ការបញ្ជាទិញ
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    // Cart array
    let cart = [];
    let customers = [];

    // Load customers on page load
    async function loadCustomers() {
        try {
            const resp = await fetch('../api/cashier_customers.php');
            const data = await resp.json();
            if (data.success) {
                customers = data.customers;
                updateCustomerSelect();
            }
        } catch (err) {
            console.error('Error loading customers:', err);
        }
    }

    // Update customer dropdown
    function updateCustomerSelect() {
        const select = document.getElementById('customerSelect');
        if (!select) return;
        
        // Keep first two options
        while (select.options.length > 2) {
            select.remove(2);
        }
        
        customers.forEach(customer => {
            const option = document.createElement('option');
            option.value = customer.id;
            option.textContent = `${customer.name} (${customer.email || customer.phone || 'N/A'})`;
            select.appendChild(option);
        });
    }

    // Show/hide new customer fields
    document.getElementById('customerSelect')?.addEventListener('change', function() {
        const newCustomerFields = document.getElementById('newCustomerFields');
        if (this.value === 'new') {
            newCustomerFields.style.display = 'block';
        } else {
            newCustomerFields.style.display = 'none';
        }
    });

    // Add item to cart
    function addToCart(element) {
        const id = parseInt(element.dataset.id);
        const name = element.dataset.name;
        const price = parseFloat(element.dataset.price);
        
        // Check if item already in cart
        const existingItem = cart.find(item => item.id === id);
        
        if (existingItem) {
            existingItem.quantity++;
        } else {
            cart.push({
                id: id,
                name: name,
                price: price,
                quantity: 1
            });
        }
        
        updateCartDisplay();
        showToast(`បានបន្ថែម ${name} ទៅកន្ត្រក`, false);
    }

    // Update cart display
    function updateCartDisplay() {
        const cartContainer = document.getElementById('cartItems');
        const totalItemsSpan = document.getElementById('totalItems');
        const subtotalSpan = document.getElementById('subtotal');
        const totalAmountSpan = document.getElementById('totalAmount');
        
        if (cart.length === 0) {
            cartContainer.innerHTML = `
                <div class="empty-cart">
                    <i class="fas fa-shopping-basket" style="font-size: 48px; opacity: 0.5; margin-bottom: 16px; display: block;"></i>
                    <p>កន្ត្រកទំនិញនៅទទេ</p>
                    <p style="font-size: 0.75rem;">សូមជ្រើសរើសមុខម្ហូបខាងឆ្វេង</p>
                </div>
            `;
            totalItemsSpan.textContent = '0';
            subtotalSpan.textContent = '$0.00';
            totalAmountSpan.textContent = '$0.00';
            return;
        }
        
        let html = '';
        let totalItems = 0;
        let subtotal = 0;
        
        cart.forEach(item => {
            const itemTotal = item.price * item.quantity;
            totalItems += item.quantity;
            subtotal += itemTotal;
            
            html += `
                <div class="cart-item" data-id="${item.id}">
                    <div class="cart-item-info">
                        <div class="cart-item-name">${escapeHtml(item.name)}</div>
                        <div class="cart-item-price">$${item.price.toFixed(2)}</div>
                    </div>
                    <div class="cart-item-quantity">
                        <button class="qty-btn" onclick="updateQuantity(${item.id}, -1)">-</button>
                        <span class="cart-item-qty">${item.quantity}</span>
                        <button class="qty-btn" onclick="updateQuantity(${item.id}, 1)">+</button>
                    </div>
                    <div class="cart-item-total">$${itemTotal.toFixed(2)}</div>
                    <button class="remove-item" onclick="removeFromCart(${item.id})">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            `;
        });
        
        cartContainer.innerHTML = html;
        totalItemsSpan.textContent = totalItems;
        subtotalSpan.textContent = `$${subtotal.toFixed(2)}`;
        totalAmountSpan.textContent = `$${subtotal.toFixed(2)}`;
    }

    // Update quantity
    function updateQuantity(id, delta) {
        const item = cart.find(item => item.id === id);
        if (item) {
            item.quantity += delta;
            if (item.quantity <= 0) {
                removeFromCart(id);
            } else {
                updateCartDisplay();
            }
        }
    }

    // Remove item from cart
    function removeFromCart(id) {
        cart = cart.filter(item => item.id !== id);
        updateCartDisplay();
        showToast('បានដកមុខម្ហូបចេញពីកន្ត្រក', false);
    }

    // Clear entire cart
    function clearCart() {
        if (cart.length === 0) return;
        if (confirm('តើអ្នកប្រាកដជាចង់សម្អាតកន្ត្រកទាំងស្រុង?')) {
            cart = [];
            updateCartDisplay();
            showToast('បានសម្អាតកន្ត្រកទាំងស្រុង', false);
        }
    }

    // Process order
    async function processOrder() {
        if (cart.length === 0) {
            showToast('សូមបន្ថែមមុខម្ហូបទៅក្នុងកន្ត្រកមុនពេលបញ្ជាក់', true);
            return;
        }
        
        const customerSelect = document.getElementById('customerSelect');
        const customerId = customerSelect.value;
        let userId = null;
        
        // Handle new customer
        if (customerId === 'new') {
            const name = document.getElementById('newCustomerName').value.trim();
            const phone = document.getElementById('newCustomerPhone').value.trim();
            const email = document.getElementById('newCustomerEmail').value.trim();
            const address = document.getElementById('newCustomerAddress').value.trim();
            
            if (!name) {
                showToast('សូមបញ្ចូលឈ្មោះអតិថិជនថ្មី', true);
                return;
            }
            
            // Create new customer
            try {
                const formData = new URLSearchParams();
                formData.append('action', 'create_customer');
                formData.append('name', name);
                formData.append('phone', phone);
                formData.append('email', email);
                formData.append('address', address);
                
                const resp = await fetch('../api/cashier_customers.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                });
                const data = await resp.json();
                
                if (data.success) {
                    userId = data.customer_id;
                    showToast('បានបង្កើតអតិថិជនថ្មីដោយជោគជ័យ', false);
                } else {
                    showToast(data.message || 'បរាជ័យក្នុងការបង្កើតអតិថិជន', true);
                    return;
                }
            } catch (err) {
                showToast('កំហុសបណ្តាញ', true);
                return;
            }
        } else if (customerId !== '0') {
            userId = parseInt(customerId);
        }
        
        // Calculate total
        const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        
        // Prepare order data
        const orderData = {
            user_id: userId,
            total: total,
            items: cart.map(item => ({
                food_id: item.id,
                quantity: item.quantity,
                price: item.price
            }))
        };
        
        const checkoutBtn = document.getElementById('checkoutBtn');
        checkoutBtn.disabled = true;
        checkoutBtn.innerHTML = '<div class="loading-spinner"></div> កំពុងដំណើរការ...';
        
        try {
            const resp = await fetch('../api/cashier_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderData)
            });
            const data = await resp.json();
            
            if (data.success) {
                showToast('ការបញ្ជាទិញបានបញ្ចប់ដោយជោគជ័យ!', false);
                // Clear cart
                cart = [];
                updateCartDisplay();
                // Reset customer selection
                document.getElementById('customerSelect').value = '0';
                document.getElementById('newCustomerFields').style.display = 'none';
                document.getElementById('newCustomerName').value = '';
                document.getElementById('newCustomerPhone').value = '';
                document.getElementById('newCustomerEmail').value = '';
                document.getElementById('newCustomerAddress').value = '';
                
                // Optionally redirect to orders page
                setTimeout(() => {
                    window.location.href = 'orders.php';
                }, 1500);
            } else {
                showToast(data.message || 'បរាជ័យក្នុងការបង្កើតការបញ្ជាទិញ', true);
            }
        } catch (err) {
            console.error('Error:', err);
            showToast('កំហុសបណ្តាញ។ សូមព្យាយាមម្តងទៀត។', true);
        } finally {
            checkoutBtn.disabled = false;
            checkoutBtn.innerHTML = '<i class="fas fa-check-circle"></i> បញ្ជាក់ការបញ្ជាទិញ';
        }
    }

    // Search and filter functionality
    const searchInput = document.getElementById('searchFood');
    const categoryFilter = document.getElementById('categoryFilter');
    
    function filterProducts() {
        const searchTerm = searchInput.value.toLowerCase();
        const categoryId = categoryFilter.value;
        const products = document.querySelectorAll('.product-card');
        
        products.forEach(product => {
            const name = product.dataset.name.toLowerCase();
            const productCategory = product.dataset.category;
            
            const matchesSearch = name.includes(searchTerm);
            const matchesCategory = categoryId === 'all' || productCategory == categoryId;
            
            if (matchesSearch && matchesCategory) {
                product.style.display = '';
            } else {
                product.style.display = 'none';
            }
        });
    }
    
    searchInput.addEventListener('input', filterProducts);
    categoryFilter.addEventListener('change', filterProducts);

    // Helper functions
    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast' + (isError ? ' error' : '');
        toast.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    // Theme sync
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    // Load customers on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadCustomers();
        
        // Apply initial theme from body attribute
        const bodyTheme = document.body.getAttribute('data-theme');
        if (bodyTheme) {
            document.body.setAttribute('data-theme', bodyTheme);
        }
    });
</script>

</body>
</html>