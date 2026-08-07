<?php
// Start output buffering at the VERY TOP - before ANY output
ob_start();

// Start session and include header
session_start();
include_once 'includes/header.php';

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// My Orders page translations
$orders_translations = [
    'km' => [
        'page_title' => 'ការបញ្ជាទិញរបស់ខ្ញុំ',
        'hero_title' => 'ការបញ្ជាទិញរបស់ខ្ញុំ',
        'hero_subtitle' => 'មើលប្រវត្តិការបញ្ជាទិញ និងតាមដានស្ថានភាពបច្ចុប្បន្ន',
        'hero_badge' => 'ប្រវត្តិការបញ្ជាទិញ',
        'filter_all' => 'ទាំងអស់',
        'filter_pending' => 'កំពុងរងចាំ',
        'filter_processing' => 'កំពុងដំណើរការ',
        'filter_completed' => 'បានបញ្ចប់',
        'filter_cancelled' => 'បានបោះបង់',
        'order_number' => 'លេខបញ្ជា',
        'order_date' => 'កាលបរិច្ឆេទ',
        'payment_method' => 'វិធីសាស្ត្រទូទាត់',
        'cash' => 'សាច់ប្រាក់',
        'card' => 'កាត',
        'status_pending' => 'កំពុងរងចាំ',
        'status_processing' => 'កំពុងដំណើរការ',
        'status_completed' => 'បានបញ្ចប់',
        'status_cancelled' => 'បានបោះបង់',
        'subtotal' => 'ទឹកប្រាក់សរុប',
        'discount' => 'បញ្ចុះតម្លៃ',
        'delivery_fee' => 'ថ្លៃដឹកជញ្ជូន',
        'total' => 'សរុបត្រូវបង់',
        'sugar' => 'ស្ករ',
        'reorder' => 'បញ្ជាទិញម្តងទៀត',
        'cancel_order' => 'បោះបង់ការបញ្ជាទិញ',
        'track_order' => 'តាមដានការបញ្ជាទិញ',
        'reorder_confirm' => 'តើអ្នកចង់បញ្ជាទិញម្ហូបទាំងនេះម្តងទៀតមែនទេ?',
        'cancel_confirm' => 'តើអ្នកពិតជាចង់បោះបង់ការបញ្ជាទិញនេះមែនទេ?',
        'cancel_success' => 'ការបញ្ជាទិញរបស់អ្នកត្រូវបានបោះបង់!',
        'cancel_error' => 'មិនអាចបោះបង់ការបញ្ជាទិញបានទេ។ សូមព្យាយាមម្តងទៀត។',
        'cancel_not_allowed' => 'មិនអាចបោះបង់ការបញ្ជាទិញនេះបានទេ។',
        'reorder_error' => 'មិនអាចបន្ថែមទៅកន្ត្រកបានទេ។ មុខម្ហូបខ្លះអាចមិនមានទៀតទេ។',
        'reorder_success' => 'បានបន្ថែមទៅកន្ត្រកដោយជោគជ័យ!',
        'empty_title' => 'មិនទាន់មានការបញ្ជាទិញ',
        'empty_message' => 'អ្នកមិនទាន់មានការបញ្ជាទិញនៅឡើយទេ',
        'start_ordering' => 'ចាប់ផ្តើមបញ្ជាទិញ',
        'unit_price' => 'តម្លៃក្នុងមួយ',
        'x_times' => '×',
    ],
    'en' => [
        'page_title' => 'My Orders',
        'hero_title' => 'My Orders',
        'hero_subtitle' => 'View order history and track current status',
        'hero_badge' => 'Order History',
        'filter_all' => 'All',
        'filter_pending' => 'Pending',
        'filter_processing' => 'Processing',
        'filter_completed' => 'Completed',
        'filter_cancelled' => 'Cancelled',
        'order_number' => 'Order #',
        'order_date' => 'Date',
        'payment_method' => 'Payment',
        'cash' => 'Cash',
        'card' => 'Card',
        'status_pending' => 'Pending',
        'status_processing' => 'Processing',
        'status_completed' => 'Completed',
        'status_cancelled' => 'Cancelled',
        'subtotal' => 'Subtotal',
        'discount' => 'Discount',
        'delivery_fee' => 'Delivery Fee',
        'total' => 'Total',
        'sugar' => 'Sugar',
        'reorder' => 'Reorder',
        'cancel_order' => 'Cancel Order',
        'track_order' => 'Track Order',
        'reorder_confirm' => 'Do you want to reorder these items?',
        'cancel_confirm' => 'Are you sure you want to cancel this order?',
        'cancel_success' => 'Your order has been cancelled!',
        'cancel_error' => 'Failed to cancel order. Please try again.',
        'cancel_not_allowed' => 'Cannot cancel this order.',
        'reorder_error' => 'Cannot add to cart. Some items may no longer be available.',
        'reorder_success' => 'Added to cart successfully!',
        'empty_title' => 'No orders yet',
        'empty_message' => 'You haven\'t placed any orders yet',
        'start_ordering' => 'Start Ordering',
        'unit_price' => 'Unit price',
        'x_times' => '×',
    ]
];

// Helper function for orders translation
function ot($key, $lang) {
    global $orders_translations;
    return isset($orders_translations[$lang][$key]) ? $orders_translations[$lang][$key] : $orders_translations['km'][$key];
}

// Handle reorder
if (isset($_POST['reorder']) && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    $user_id = $_SESSION['user_id'];
    
    // Get all items from the order including size and sugar options
    $items_query = "SELECT food_id, quantity, size_id, size_name, sugar_id, sugar_name FROM order_items WHERE order_id = ?";
    $items_stmt = $conn->prepare($items_query);
    $items_stmt->bind_param("i", $order_id);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    
    $items_added = 0;
    
    while ($item = $items_result->fetch_assoc()) {
        // Get current food info
        $food_check = $conn->prepare("SELECT id, name, price, discount, status, has_size_options, has_sugar_options FROM foods WHERE id = ? AND status = 1");
        $food_check->bind_param("i", $item['food_id']);
        $food_check->execute();
        $food_result = $food_check->get_result();
        
        if ($food_row = $food_result->fetch_assoc()) {
            // Calculate price with discount
            $final_price = $food_row['price'] - ($food_row['price'] * $food_row['discount'] / 100);
            
            // Add size price adjustment if applicable
            $size_id = $item['size_id'] ?? 0;
            $size_name = $item['size_name'] ?? null;
            if ($size_id > 0 && $food_row['has_size_options']) {
                $size_query = $conn->prepare("SELECT price_adjustment FROM size WHERE id = ?");
                $size_query->bind_param("i", $size_id);
                $size_query->execute();
                $size_result = $size_query->get_result();
                if ($size_row = $size_result->fetch_assoc()) {
                    $final_price += $size_row['price_adjustment'];
                }
                $size_query->close();
            }
            
            // Check if already in cart with same options
            $check_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND food_id = ? AND COALESCE(size_id,0) = ? AND COALESCE(sugar_id,0) = ?");
            $check_cart->bind_param("iiii", $user_id, $item['food_id'], $size_id, $item['sugar_id']);
            $check_cart->execute();
            $cart_result = $check_cart->get_result();
            
            if ($cart_result->num_rows > 0) {
                $cart_item = $cart_result->fetch_assoc();
                $new_quantity = $cart_item['quantity'] + $item['quantity'];
                $update_cart = $conn->prepare("UPDATE cart SET quantity = ?, price = ? WHERE id = ?");
                $update_cart->bind_param("idi", $new_quantity, $final_price, $cart_item['id']);
                $update_cart->execute();
                $update_cart->close();
            } else {
                $insert_cart = $conn->prepare("INSERT INTO cart (user_id, food_id, quantity, price, size_id, size_name, sugar_id, sugar_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $insert_cart->bind_param("iiidissi", $user_id, $item['food_id'], $item['quantity'], $final_price, $size_id, $size_name, $item['sugar_id'], $item['sugar_name']);
                $insert_cart->execute();
                $insert_cart->close();
            }
            $items_added++;
        }
        $food_check->close();
    }
    
    if ($items_added > 0) {
        $_SESSION['success_message'] = ot('reorder_success', $current_lang);
        header("Location: cart.php");
        exit;
    } else {
        $_SESSION['error_message'] = ot('reorder_error', $current_lang);
        header("Location: my_orders.php");
        exit;
    }
}

// Handle cancel order
if (isset($_POST['cancel_order']) && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    $user_id = $_SESSION['user_id'];
    
    // Check if order exists and is pending
    $check_order = $conn->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
    $check_order->bind_param("ii", $order_id, $user_id);
    $check_order->execute();
    $order_result = $check_order->get_result();
    $order_data = $order_result->fetch_assoc();
    
    if ($order_data && $order_data['status'] == 'Pending') {
        // Update order status to Cancelled
        $cancel_stmt = $conn->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?");
        $cancel_stmt->bind_param("i", $order_id);
        
        if ($cancel_stmt->execute()) {
            $_SESSION['success_message'] = ot('cancel_success', $current_lang);
        } else {
            $_SESSION['error_message'] = ot('cancel_error', $current_lang);
        }
        $cancel_stmt->close();
    } else {
        $_SESSION['error_message'] = ot('cancel_not_allowed', $current_lang);
    }
    $check_order->close();
    header("Location: my_orders.php");
    exit;
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build orders query
$orders_query = "SELECT * FROM orders WHERE user_id = ?";
if ($status_filter != 'all') {
    $orders_query .= " AND status = ?";
}
$orders_query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";

$orders_stmt = $conn->prepare($orders_query);
if ($status_filter != 'all') {
    $orders_stmt->bind_param("isii", $_SESSION['user_id'], $status_filter, $limit, $offset);
} else {
    $orders_stmt->bind_param("iii", $_SESSION['user_id'], $limit, $offset);
}
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();

// Get total orders for pagination
$count_query = "SELECT COUNT(*) as total FROM orders WHERE user_id = ?";
if ($status_filter != 'all') {
    $count_query .= " AND status = ?";
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param("is", $_SESSION['user_id'], $status_filter);
} else {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param("i", $_SESSION['user_id']);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_orders = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $limit);

// Status badges configuration with translations
$status_badges = [
    'Pending' => ['class' => 'pending', 'icon' => 'fa-clock', 'text_key' => 'status_pending'],
    'Processing' => ['class' => 'processing', 'icon' => 'fa-spinner', 'text_key' => 'status_processing'],
    'Completed' => ['class' => 'completed', 'icon' => 'fa-check-circle', 'text_key' => 'status_completed'],
    'Cancelled' => ['class' => 'cancelled', 'icon' => 'fa-times-circle', 'text_key' => 'status_cancelled']
];

// Get current theme from cookie (set by header)
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';

// Get current time greeting based on language
date_default_timezone_set('Asia/Phnom_Penh');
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
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= ot('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ===== THEME VARIABLES ===== */
        :root {
            --bg-primary: #f8fafc;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --hero-bg-start: #0f172a;
            --hero-bg-end: #1e293b;
            --hero-text: #94a3b8;
            --filter-bg: #ffffff;
            --hero-bg-mid: #121826;
            --hero-bg-end: #1a1f2e;
            --filter-btn-bg: #f1f5f9;
            --filter-btn-text: #475569;
            --order-header-bg: #f8fafc;
            --option-badge-bg: #f1f5f9;
            --option-badge-text: #475569;
            --alert-success-bg: #d1fae5;
            --alert-success-text: #059669;
            --alert-error-bg: #fee2e2;
            --alert-error-text: #dc2626;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.1);
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --hero-bg-mid: #121826;
            --hero-bg-end: #1a1f2e;
            --card-bg: #1e293b;
            --card-border: #334155;
            --hero-bg-start: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #94a3b8;
            --filter-bg: #1e293b;
            --filter-btn-bg: #334155;
            --filter-btn-text: #cbd5e1;
            --order-header-bg: #0f172a;
            --option-badge-bg: #334155;
            --option-badge-text: #cbd5e1;
            --alert-success-bg: #064e3b;
            --alert-success-text: #34d399;
            --alert-error-bg: #7f1d1d;
            --alert-error-text: #f87171;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.2);
            --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.3);
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .item-name,
        html[lang="en"] .filter-btn,
        html[lang="en"] .btn-reorder,
        html[lang="en"] .btn-cancel,
        html[lang="en"] .btn-track {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .main-content {
            flex: 1;
        }

        /* Hero Section - Matching Homepage */
        .page-hero {
            background: linear-gradient(135deg, var(--hero-bg-start) 0%, var(--hero-bg-mid) 50%, var(--hero-bg-end) 100%);
            padding: 60px 24px 70px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .page-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(20, 184, 166, 0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
            pointer-events: none;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .hero-badge {
            display: inline-block;
            background: rgba(20, 184, 166, 0.2);
            backdrop-filter: blur(10px);
            padding: 8px 20px;
            border-radius: 60px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 24px;
            letter-spacing: 0.8px;
            border: 1px solid rgba(20, 184, 166, 0.3);
        }

        .page-hero h1 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 20px;
            background: white;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-hero p {
            color: var(--hero-text);
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.7;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }

        .alert-success {
            background: var(--alert-success-bg);
            color: var(--alert-success-text);
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: var(--alert-error-bg);
            color: var(--alert-error-text);
            border-left: 4px solid #ef4444;
        }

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

        .status-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 30px;
            background: var(--filter-bg);
            padding: 16px 20px;
            border-radius: 18px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
            margin-top: 30px;
        }

        .filter-btn {
            padding: 8px 20px;
            border-radius: 12px;
            background: var(--filter-btn-bg);
            color: var(--filter-btn-text);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .filter-btn.active {
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
        }

        .filter-btn:hover {
            background: #14b8a6;
            color: white;
        }

        .orders-list {
            display: flex;
            flex-direction: column;
            gap: 24px;
            padding-bottom: 40px;
        }

        .order-card {
            background: var(--card-bg);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            border: 1px solid var(--card-border);
        }

        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            background: var(--order-header-bg);
            border-bottom: 1px solid var(--card-border);
            flex-wrap: wrap;
            gap: 16px;
        }

        .order-info {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }

        .order-info-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .order-info-item i {
            color: #14b8a6;
            width: 16px;
        }

        .order-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
        }

        .order-status.pending { background: #fef3c7; color: #d97706; }
        .order-status.processing { background: #e0f2fe; color: #0284c7; }
        .order-status.completed { background: #d1fae5; color: #059669; }
        .order-status.cancelled { background: #fee2e2; color: #dc2626; }

        [data-theme="dark"] .order-status.pending { background: #78350f; color: #fbbf24; }
        [data-theme="dark"] .order-status.processing { background: #1e3a8a; color: #60a5fa; }
        [data-theme="dark"] .order-status.completed { background: #064e3b; color: #34d399; }
        [data-theme="dark"] .order-status.cancelled { background: #7f1d1d; color: #f87171; }

        .order-body {
            padding: 20px 24px;
        }

        .order-items {
            margin-bottom: 20px;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--card-border);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-info {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .item-options {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 4px;
        }

        .item-option-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            background: var(--option-badge-bg);
            border-radius: 12px;
            font-size: 10px;
            font-weight: 500;
            color: var(--option-badge-text);
        }

        .item-option-badge i {
            font-size: 9px;
            color: #14b8a6;
        }

        .item-price-info {
            text-align: right;
        }

        .item-unit-price {
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: 2px;
        }

        .item-total {
            font-weight: 600;
            color: #0d9488;
        }

        .order-summary {
            display: flex;
            justify-content: flex-end;
            padding-top: 16px;
            border-top: 1px solid var(--card-border);
        }

        .summary-details {
            text-align: right;
        }

        .summary-row {
            display: flex;
            gap: 30px;
            margin-bottom: 8px;
            font-size: 14px;
            color: var(--text-primary);
        }

        .summary-row.total {
            font-size: 18px;
            font-weight: 700;
            color: #0d9488;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed var(--card-border);
        }

        .order-actions {
            display: flex;
            gap: 12px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--card-border);
            flex-wrap: wrap;
        }

        .btn-reorder {
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: inherit;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-reorder:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.4);
        }

        .btn-cancel {
            background: none;
            border: 1px solid #ef4444;
            color: #ef4444;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: #ef4444;
            color: white;
        }

        .btn-track {
            background: none;
            border: 1px solid #14b8a6;
            color: #14b8a6;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: inherit;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-track:hover {
            background: #14b8a6;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--card-border);
            margin-bottom: 40px;
        }

        .empty-state i {
            font-size: 80px;
            color: var(--text-secondary);
            margin-bottom: 24px;
        }

        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 12px;
            color: var(--text-primary);
        }

        .empty-state p {
            color: var(--text-secondary);
            margin-bottom: 24px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 10px 16px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-secondary);
            transition: all 0.3s ease;
        }

        .pagination a.active, .pagination a:hover {
            background: #14b8a6;
            color: white;
            border-color: #14b8a6;
        }

        .pagination .disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .page-hero h1 { font-size: 28px; }
            .order-header { flex-direction: column; align-items: flex-start; }
            .order-info { flex-direction: column; gap: 8px; }
            .order-actions { flex-direction: column; }
            .order-actions .btn-reorder,
            .order-actions .btn-cancel,
            .order-actions .btn-track {
                width: 100%;
                justify-content: center;
            }
            .status-filters { border-radius: 20px; justify-content: center; }
            .container { padding: 24px 16px; }
            .order-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .item-price-info {
                text-align: left;
                width: 100%;
            }
            .summary-row {
                justify-content: space-between;
                width: 100%;
                gap: 20px;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <section class="page-hero">
        <div class="hero-badge">
            <i class="fas fa-receipt"></i> <?= ot('hero_badge', $current_lang) ?>
        </div>
        <h1><i class="fas fa-receipt"></i> <?= ot('hero_title', $current_lang) ?></h1>
        <p><?= ot('hero_subtitle', $current_lang) ?></p>
    </section>

    <div class="container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= $_SESSION['success_message'] ?></span>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= $_SESSION['error_message'] ?></span>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <div class="status-filters">
            <a href="?status=all" class="filter-btn <?= $status_filter == 'all' ? 'active' : '' ?>"><?= ot('filter_all', $current_lang) ?></a>
            <a href="?status=Pending" class="filter-btn <?= $status_filter == 'Pending' ? 'active' : '' ?>"><i class="fas fa-clock"></i> <?= ot('filter_pending', $current_lang) ?></a>
            <a href="?status=Processing" class="filter-btn <?= $status_filter == 'Processing' ? 'active' : '' ?>"><i class="fas fa-spinner"></i> <?= ot('filter_processing', $current_lang) ?></a>
            <a href="?status=Completed" class="filter-btn <?= $status_filter == 'Completed' ? 'active' : '' ?>"><i class="fas fa-check-circle"></i> <?= ot('filter_completed', $current_lang) ?></a>
            <a href="?status=Cancelled" class="filter-btn <?= $status_filter == 'Cancelled' ? 'active' : '' ?>"><i class="fas fa-times-circle"></i> <?= ot('filter_cancelled', $current_lang) ?></a>
        </div>

        <?php if ($orders_result && $orders_result->num_rows > 0): ?>
            <div class="orders-list">
                <?php while($order = $orders_result->fetch_assoc()): 
                    $status_config = $status_badges[$order['status']] ?? $status_badges['Pending'];
                    $status_text = ot($status_config['text_key'], $current_lang);
                    $items_stmt = $conn->prepare("SELECT oi.*, f.name FROM order_items oi JOIN foods f ON oi.food_id = f.id WHERE oi.order_id = ?");
                    $items_stmt->bind_param("i", $order['id']);
                    $items_stmt->execute();
                    $items_result = $items_stmt->get_result();
                ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-info">
                                <div class="order-info-item">
                                    <i class="fas fa-hashtag"></i>
                                    <span><?= ot('order_number', $current_lang) ?> #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></span>
                                </div>
                                <div class="order-info-item">
                                    <i class="far fa-calendar-alt"></i>
                                    <span><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                                </div>
                                <div class="order-info-item">
                                    <i class="fas fa-credit-card"></i>
                                    <span><?= htmlspecialchars($order['payment_method'] ?? ot('cash', $current_lang)) ?></span>
                                </div>
                            </div>
                            <div class="order-status <?= $status_config['class'] ?>">
                                <i class="fas <?= $status_config['icon'] ?>"></i>
                                <span><?= $status_text ?></span>
                            </div>
                        </div>
                        
                        <div class="order-body">
                            <div class="order-items">
                                <?php while($item = $items_result->fetch_assoc()): 
                                    $size_adjustment = 0;
                                    if ($item['size_id'] > 0 && $item['size_name']) {
                                        $size_query = $conn->prepare("SELECT price_adjustment FROM size WHERE id = ?");
                                        $size_query->bind_param("i", $item['size_id']);
                                        $size_query->execute();
                                        $size_result = $size_query->get_result();
                                        if ($size_row = $size_result->fetch_assoc()) {
                                            $size_adjustment = $size_row['price_adjustment'];
                                        }
                                        $size_query->close();
                                    }
                                ?>
                                    <div class="order-item">
                                        <div class="item-info">
                                            <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                                            <?php if ($item['size_name'] || $item['sugar_name']): ?>
                                            <div class="item-options">
                                                <?php if ($item['size_name']): ?>
                                                    <span class="item-option-badge">
                                                        <i class="fas fa-expand-alt"></i> <?= htmlspecialchars($item['size_name']) ?>
                                                        <?php if ($size_adjustment > 0): ?>
                                                            <span style="color: #ef4444;">(+$<?= number_format($size_adjustment, 2) ?>)</span>
                                                        <?php elseif ($size_adjustment < 0): ?>
                                                            <span style="color: #10b981;">(-$<?= number_format(abs($size_adjustment), 2) ?>)</span>
                                                        <?php endif; ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($item['sugar_name']): ?>
                                                    <span class="item-option-badge">
                                                        <i class="fas fa-cube"></i> <?= ot('sugar', $current_lang) ?> <?= htmlspecialchars($item['sugar_name']) ?>%
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                            <div class="item-unit-price">$<?= number_format($item['price'], 2) ?> <?= ot('x_times', $current_lang) ?> <?= $item['quantity'] ?></div>
                                        </div>
                                        <div class="item-price-info">
                                            <div class="item-total">$<?= number_format($item['total'] ?? ($item['price'] * $item['quantity']), 2) ?></div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            
                            <div class="order-summary">
                                <div class="summary-details">
                                    <div class="summary-row">
                                        <span><?= ot('subtotal', $current_lang) ?>:</span>
                                        <span>$<?= number_format($order['total'] ?? 0, 2) ?></span>
                                    </div>
                                    <?php if (($order['discount'] ?? 0) > 0): ?>
                                    <div class="summary-row">
                                        <span><?= ot('discount', $current_lang) ?>:</span>
                                        <span>-$<?= number_format($order['discount'] ?? 0, 2) ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <div class="summary-row">
                                        <span><?= ot('delivery_fee', $current_lang) ?>:</span>
                                        <span>$<?= number_format($order['delivery_fee'] ?? 1.50, 2) ?></span>
                                    </div>
                                    <div class="summary-row total">
                                        <span><?= ot('total', $current_lang) ?>:</span>
                                        <span>$<?= number_format($order['final_total'] ?? $order['total'], 2) ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="order-actions">
                                <form method="POST" style="display: inline;" onsubmit="return confirm('<?= ot('reorder_confirm', $current_lang) ?>');">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button type="submit" name="reorder" class="btn-reorder">
                                        <i class="fas fa-redo-alt"></i> <?= ot('reorder', $current_lang) ?>
                                    </button>
                                </form>
                                
                                <?php if ($order['status'] == 'Pending'): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('<?= ot('cancel_confirm', $current_lang) ?>');">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button type="submit" name="cancel_order" class="btn-cancel">
                                        <i class="fas fa-times"></i> <?= ot('cancel_order', $current_lang) ?>
                                    </button>
                                </form>
                                <?php endif; ?>
                                
                                <a href="track_order.php?id=<?= $order['id'] ?>" class="btn-track">
                                    <i class="fas fa-map-marker-alt"></i> <?= ot('track_order', $current_lang) ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-receipt"></i>
                <h3><?= ot('empty_title', $current_lang) ?></h3>
                <p><?= ot('empty_message', $current_lang) ?></p>
                <a href="menu.php" class="btn-reorder" style="text-decoration: none; display: inline-block;">
                    <?= ot('start_ordering', $current_lang) ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
    <?php ob_end_flush(); ?>
</main>

<?php include_once 'includes/footer.php'; ?>

<script>
    // ===== THEME SYNC WITH HEADER =====
    // Listen for theme changes from header and update body attribute
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            alert.style.transition = 'all 0.3s ease';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
</script>

</body>
</html>