<?php
// Start output buffering to prevent header issues
ob_start();

// Include the client header which handles session, database connection, and user data
include_once 'includes/header.php';

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Track order page translations
$track_translations = [
    'km' => [
        'page_title' => 'តាមដានការបញ្ជាទិញ',
        'back_button' => 'ត្រឡប់ទៅការបញ្ជាទិញរបស់ខ្ញុំ',
        'order_number' => 'ការបញ្ជាទិញ',
        'payment_method' => 'វិធីសាស្ត្រទូទាត់',
        'cash' => 'សាច់ប្រាក់',
        'card' => 'កាត',
        'order_status' => 'ស្ថានភាពការបញ្ជាទិញ',
        'status_pending_title' => 'បានទទួលការបញ្ជាទិញ',
        'status_pending_desc' => 'ការបញ្ជាទិញរបស់អ្នកបានទទួលដោយជោគជ័យ',
        'status_processing_title' => 'កំពុងរៀបចំម្ហូប',
        'status_processing_desc' => 'ភោជនីយដ្ឋានកំពុងរៀបចំម្ហូបរបស់អ្នក',
        'status_completed_title' => 'បានបញ្ចប់',
        'status_completed_desc' => 'ការបញ្ជាទិញរបស់អ្នកបានបញ្ចប់',
        'status_cancelled_title' => 'បានបោះបង់',
        'status_cancelled_desc' => 'ការបញ្ជាទិញត្រូវបានបោះបង់',
        'eta_title' => 'ពេលវេលាប៉ាន់ស្មានដឹកជញ្ជូន',
        'delivery_address' => 'អាសយដ្ឋានដឹកជញ្ជូន',
        'recipient_name' => 'ឈ្មោះអ្នកទទួល',
        'phone_number' => 'លេខទូរស័ព្ទ',
        'address' => 'អាសយដ្ឋាន',
        'not_provided' => 'មិនមាន',
        'payment_info' => 'ព័ត៌មានការទូទាត់',
        'subtotal' => 'ទឹកប្រាក់សរុប',
        'discount' => 'បញ្ចុះតម្លៃ',
        'delivery_fee' => 'ថ្លៃដឹកជញ្ជូន',
        'total' => 'សរុបត្រូវបង់',
        'ordered_items' => 'មុខម្ហូបដែលបានបញ្ជាទិញ',
        'quantity' => 'ចំនួន',
        'sugar' => 'ស្ករ',
        'cancel_order' => 'បោះបង់ការបញ្ជាទិញ',
        'reorder' => 'បញ្ជាទិញម្តងទៀត',
        'continue_shopping' => 'បន្តការបញ្ជាទិញ',
        'cancel_confirm' => 'តើអ្នកពិតជាចង់បោះបង់ការបញ្ជាទិញនេះមែនទេ?',
        'reorder_confirm' => 'តើអ្នកចង់បញ្ជាទិញម្ហូបទាំងនេះម្តងទៀតមែនទេ?',
        'cancel_success' => 'ការបញ្ជាទិញរបស់អ្នកត្រូវបានបោះបង់!',
        'cancel_error' => 'មិនអាចបោះបង់ការបញ្ជាទិញបានទេ។ សូមព្យាយាមម្តងទៀត។',
        'cancel_not_allowed' => 'មិនអាចបោះបង់ការបញ្ជាទិញនេះបានទេ។',
        'reorder_error' => 'មិនអាចបន្ថែមទៅកន្ត្រកបានទេ។ មុខម្ហូបខ្លះអាចមិនមានទៀតទេ។',
        'order_not_found' => 'មិនឃើញការបញ្ជាទិញ',
    ],
    'en' => [
        'page_title' => 'Track Order',
        'back_button' => 'Back to My Orders',
        'order_number' => 'Order',
        'payment_method' => 'Payment Method',
        'cash' => 'Cash',
        'card' => 'Card',
        'order_status' => 'Order Status',
        'status_pending_title' => 'Order Received',
        'status_pending_desc' => 'Your order has been received successfully',
        'status_processing_title' => 'Preparing Food',
        'status_processing_desc' => 'Restaurant is preparing your food',
        'status_completed_title' => 'Completed',
        'status_completed_desc' => 'Your order has been completed',
        'status_cancelled_title' => 'Cancelled',
        'status_cancelled_desc' => 'Order has been cancelled',
        'eta_title' => 'Estimated Delivery Time',
        'delivery_address' => 'Delivery Address',
        'recipient_name' => 'Recipient Name',
        'phone_number' => 'Phone Number',
        'address' => 'Address',
        'not_provided' => 'Not provided',
        'payment_info' => 'Payment Information',
        'subtotal' => 'Subtotal',
        'discount' => 'Discount',
        'delivery_fee' => 'Delivery Fee',
        'total' => 'Total',
        'ordered_items' => 'Ordered Items',
        'quantity' => 'Quantity',
        'sugar' => 'Sugar',
        'cancel_order' => 'Cancel Order',
        'reorder' => 'Reorder',
        'continue_shopping' => 'Continue Shopping',
        'cancel_confirm' => 'Are you sure you want to cancel this order?',
        'reorder_confirm' => 'Do you want to reorder these items?',
        'cancel_success' => 'Your order has been cancelled!',
        'cancel_error' => 'Failed to cancel order. Please try again.',
        'cancel_not_allowed' => 'Cannot cancel this order.',
        'reorder_error' => 'Cannot add to cart. Some items may no longer be available.',
        'order_not_found' => 'Order not found',
    ]
];

// Helper function for track translation
function tt($key, $lang) {
    global $track_translations;
    return isset($track_translations[$lang][$key]) ? $track_translations[$lang][$key] : $track_translations['km'][$key];
}

// Handle reorder from tracking page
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
    $items_stmt->close();
    
    if ($items_added > 0) {
        $_SESSION['success_message'] = tt('reorder_success', $current_lang);
        header("Location: cart.php");
        exit;
    } else {
        $_SESSION['error_message'] = tt('reorder_error', $current_lang);
        header("Location: my_orders.php");
        exit;
    }
}

// Handle cancel order from tracking page
if (isset($_POST['cancel_order']) && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    $user_id = $_SESSION['user_id'];
    
    // Check if order exists and is pending
    $check_order = $conn->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
    $check_order->bind_param("ii", $order_id, $user_id);
    $check_order->execute();
    $order_result = $check_order->get_result();
    $order_data = $order_result->fetch_assoc();
    $check_order->close();
    
    if ($order_data && $order_data['status'] == 'Pending') {
        // Update order status to Cancelled
        $cancel_stmt = $conn->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?");
        $cancel_stmt->bind_param("i", $order_id);
        
        if ($cancel_stmt->execute()) {
            $_SESSION['success_message'] = tt('cancel_success', $current_lang);
            header("Location: my_orders.php");
            exit;
        } else {
            $_SESSION['error_message'] = tt('cancel_error', $current_lang);
            header("Location: track_order.php?id=" . $order_id);
            exit;
        }
        $cancel_stmt->close();
    } else {
        $_SESSION['error_message'] = tt('cancel_not_allowed', $current_lang);
        header("Location: my_orders.php");
        exit;
    }
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header("Location: my_orders.php");
    exit;
}

// Get order details
$order_query = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$order_stmt->execute();
$order_result = $order_stmt->get_result();
$order = $order_result->fetch_assoc();
$order_stmt->close();

if (!$order) {
    $_SESSION['error_message'] = tt('order_not_found', $current_lang);
    header("Location: my_orders.php");
    exit;
}

// Get order items with size and sugar options
$items_query = "SELECT oi.*, f.name, f.image, s.price_adjustment as size_price_adjustment 
                FROM order_items oi 
                JOIN foods f ON oi.food_id = f.id 
                LEFT JOIN size s ON oi.size_id = s.id
                WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

// Status timeline configuration with translations
$status_timeline = [
    'Pending' => [
        'icon' => 'fa-clock',
        'title_key' => 'status_pending_title',
        'description_key' => 'status_pending_desc',
        'color' => '#f59e0b'
    ],
    'Processing' => [
        'icon' => 'fa-utensils',
        'title_key' => 'status_processing_title',
        'description_key' => 'status_processing_desc',
        'color' => '#3b82f6'
    ],
    'Completed' => [
        'icon' => 'fa-check-circle',
        'title_key' => 'status_completed_title',
        'description_key' => 'status_completed_desc',
        'color' => '#10b981'
    ],
    'Cancelled' => [
        'icon' => 'fa-times-circle',
        'title_key' => 'status_cancelled_title',
        'description_key' => 'status_cancelled_desc',
        'color' => '#ef4444'
    ]
];

// Get current status index
$status_order = ['Pending', 'Processing', 'Completed'];
$current_status = $order['status'];
$current_index = array_search($current_status, $status_order);

// Calculate estimated delivery time (30-45 minutes from order time)
$order_time = strtotime($order['created_at']);
$estimated_time_min = $order_time + (30 * 60);
$estimated_time_max = $order_time + (45 * 60);

// Get user info from session
$user_name = $_SESSION['user_name'] ?? '';
$user_phone = $_SESSION['user_phone'] ?? '';
$user_address = $_SESSION['user_address'] ?? '';

// Get status badge class
function getStatusBadgeClass($status) {
    switch($status) {
        case 'Pending': return 'pending';
        case 'Processing': return 'processing';
        case 'Completed': return 'completed';
        case 'Cancelled': return 'cancelled';
        default: return 'pending';
    }
}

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
    <title><?= tt('page_title', $current_lang) ?> #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?> - <?= htmlspecialchars($site_name) ?></title>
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
            --timeline-bg: #ffffff;
            --timeline-line: #e2e8f0;
            --option-badge-bg: #f1f5f9;
            --option-badge-text: #475569;
            --eta-box-bg: linear-gradient(135deg, #f0fdfa, #e6fffa);
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.05);
            --border-color: #e2e8f0;
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: #1e293b;
            --card-border: #334155;
            --timeline-bg: #1e293b;
            --timeline-line: #334155;
            --option-badge-bg: #334155;
            --option-badge-text: #cbd5e1;
            --eta-box-bg: linear-gradient(135deg, #0f172a, #1e293b);
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.2);
            --border-color: #334155;
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .item-name,
        html[lang="en"] .btn-primary,
        html[lang="en"] .btn-secondary,
        html[lang="en"] .btn-danger {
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

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        .back-btn {
            padding-top: 25px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #14b8a6;
            text-decoration: none;
            margin-bottom: 24px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateX(-5px);
        }

        .order-header-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            border: 1px solid var(--card-border);
        }

        .order-info h2 {
            font-size: 20px;
            margin-bottom: 8px;
            color: var(--text-primary);
        }

        .order-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 8px;
        }

        .order-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .order-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 14px;
        }

        .order-status-badge.pending { background: #fef3c7; color: #d97706; }
        .order-status-badge.processing { background: #e0f2fe; color: #0284c7; }
        .order-status-badge.completed { background: #d1fae5; color: #059669; }
        .order-status-badge.cancelled { background: #fee2e2; color: #dc2626; }

        [data-theme="dark"] .order-status-badge.pending { background: #78350f; color: #fbbf24; }
        [data-theme="dark"] .order-status-badge.processing { background: #1e3a8a; color: #60a5fa; }
        [data-theme="dark"] .order-status-badge.completed { background: #064e3b; color: #34d399; }
        [data-theme="dark"] .order-status-badge.cancelled { background: #7f1d1d; color: #f87171; }

        .timeline-section {
            background: var(--timeline-bg);
            border-radius: 24px;
            padding: 32px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .timeline-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-primary);
        }

        .timeline {
            position: relative;
            display: flex;
            justify-content: space-between;
            margin: 40px 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            top: 40px;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--timeline-line);
            z-index: 1;
        }

        .timeline-step {
            position: relative;
            z-index: 2;
            text-align: center;
            flex: 1;
        }

        .timeline-icon {
            width: 80px;
            height: 80px;
            background: var(--card-bg);
            border: 3px solid var(--timeline-line);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            transition: all 0.3s ease;
            position: relative;
        }

        .timeline-step.completed .timeline-icon {
            border-color: #10b981;
            background: #d1fae5;
        }

        .timeline-step.active .timeline-icon {
            border-color: #14b8a6;
            background: #e6fffa;
            animation: pulse 2s infinite;
        }

        [data-theme="dark"] .timeline-step.completed .timeline-icon {
            background: #064e3b;
        }

        [data-theme="dark"] .timeline-step.active .timeline-icon {
            background: #0f172a;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .timeline-icon i {
            font-size: 32px;
            color: var(--text-secondary);
        }

        .timeline-step.completed .timeline-icon i {
            color: #10b981;
        }

        .timeline-step.active .timeline-icon i {
            color: #14b8a6;
        }

        .timeline-title-step {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-primary);
        }

        .timeline-desc {
            font-size: 12px;
            color: var(--text-secondary);
            line-height: 1.4;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .info-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-primary);
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { font-weight: 500; color: var(--text-secondary); }
        .info-value { font-weight: 600; color: var(--text-primary); }

        .items-list {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .item {
            display: flex;
            gap: 16px;
            padding: 16px 0;
            border-bottom: 1px solid var(--border-color);
        }
        .item:last-child { border-bottom: none; }

        .item-image {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            object-fit: cover;
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--text-primary);
        }

        .item-options {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 4px;
            margin-bottom: 6px;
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

        .item-meta {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .item-price {
            font-weight: 600;
            color: #0d9488;
            min-width: 80px;
            text-align: right;
        }

        .action-buttons {
            padding-bottom: 25px;
            display: flex;
            gap: 16px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', sans-serif;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(13, 148, 136, 0.4); }

        .btn-secondary {
            background: var(--card-bg);
            border: 1px solid #14b8a6;
            color: #14b8a6;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        .btn-secondary:hover { background: #e6fffa; }

        [data-theme="dark"] .btn-secondary:hover { background: #0f172a; }

        .btn-danger {
            background: var(--card-bg);
            border: 1px solid #ef4444;
            color: #ef4444;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', sans-serif;
        }
        .btn-danger:hover { background: #fee2e2; }

        [data-theme="dark"] .btn-danger:hover { background: #7f1d1d; color: #f87171; }

        .eta-box {
            background: var(--eta-box-bg);
            border-radius: 16px;
            padding: 16px;
            text-align: center;
            margin-top: 20px;
            border: 1px solid var(--card-border);
        }
        .eta-box i { font-size: 24px; color: #14b8a6; margin-bottom: 8px; }
        .eta-box h4 { font-size: 14px; color: var(--text-secondary); margin-bottom: 4px; }
        .eta-box .time { font-size: 20px; font-weight: 700; color: #0d9488; }

        @media (max-width: 900px) {
            .details-grid { grid-template-columns: 1fr; }
            .timeline::before { display: none; }
            .timeline { flex-direction: column; gap: 30px; }
            .timeline-step { display: flex; gap: 20px; align-items: center; text-align: left; }
            .timeline-icon { margin: 0; width: 60px; height: 60px; }
        }

        @media (max-width: 768px) {
            .order-header-card { flex-direction: column; align-items: flex-start; }
            .action-buttons { flex-direction: column; }
            .action-buttons .btn-primary, 
            .action-buttons .btn-secondary, 
            .action-buttons .btn-danger { 
                text-align: center; 
                justify-content: center; 
                width: 100%;
            }
            .container { padding: 24px 16px; }
            .item { flex-direction: column; align-items: center; text-align: center; }
            .item-price { text-align: center; }
            .item-options { justify-content: center; }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <div class="container">
        <!-- Back Button -->
        <a href="my_orders.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> <?= tt('back_button', $current_lang) ?>
        </a>

        <!-- Order Header -->
        <div class="order-header-card">
            <div class="order-info">
                <h2><?= tt('order_number', $current_lang) ?> #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></h2>
                <div class="order-meta">
                    <span><i class="far fa-calendar-alt"></i> <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                    <span><i class="fas fa-credit-card"></i> <?= tt('payment_method', $current_lang) ?>: <?= htmlspecialchars($order['payment_method'] ?? tt('cash', $current_lang)) ?></span>
                </div>
            </div>
            <div class="order-status-badge <?= getStatusBadgeClass($order['status']) ?>">
                <i class="fas <?= $status_timeline[$order['status']]['icon'] ?>"></i>
                <?= tt($status_timeline[$order['status']]['title_key'], $current_lang) ?>
            </div>
        </div>

        <!-- Status Timeline -->
        <div class="timeline-section">
            <div class="timeline-title">
                <i class="fas fa-chart-line"></i>
                <span><?= tt('order_status', $current_lang) ?></span>
            </div>
            <div class="timeline">
                <?php foreach ($status_order as $index => $status): 
                    $is_completed = $current_index >= $index;
                    $is_active = $current_status == $status;
                    $status_data = $status_timeline[$status];
                ?>
                    <div class="timeline-step <?= $is_completed ? 'completed' : '' ?> <?= $is_active ? 'active' : '' ?>">
                        <div class="timeline-icon">
                            <i class="fas <?= $status_data['icon'] ?>"></i>
                        </div>
                        <div class="timeline-title-step"><?= tt($status_data['title_key'], $current_lang) ?></div>
                        <div class="timeline-desc"><?= tt($status_data['description_key'], $current_lang) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($order['status'] != 'Completed' && $order['status'] != 'Cancelled'): ?>
            <div class="eta-box">
                <i class="fas fa-clock"></i>
                <h4><?= tt('eta_title', $current_lang) ?></h4>
                <div class="time">
                    <?= date('H:i', $estimated_time_min) ?> - <?= date('H:i', $estimated_time_max) ?>
                </div>
                <small style="color: var(--text-secondary);">(<?= date('d/m/Y', $estimated_time_min) ?>)</small>
            </div>
            <?php endif; ?>
        </div>

        <!-- Order Details -->
        <div class="details-grid">
            <div class="info-card">
                <div class="card-title">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?= tt('delivery_address', $current_lang) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label"><?= tt('recipient_name', $current_lang) ?></span>
                    <span class="info-value"><?= htmlspecialchars($user_name) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label"><?= tt('phone_number', $current_lang) ?></span>
                    <span class="info-value"><?= htmlspecialchars($user_phone ?: tt('not_provided', $current_lang)) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label"><?= tt('address', $current_lang) ?></span>
                    <span class="info-value"><?= htmlspecialchars($order['address'] ?? $user_address ?: tt('not_provided', $current_lang)) ?></span>
                </div>
            </div>

            <div class="info-card">
                <div class="card-title">
                    <i class="fas fa-credit-card"></i>
                    <span><?= tt('payment_info', $current_lang) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label"><?= tt('payment_method', $current_lang) ?></span>
                    <span class="info-value"><?= htmlspecialchars($order['payment_method'] ?? tt('cash', $current_lang)) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label"><?= tt('subtotal', $current_lang) ?></span>
                    <span class="info-value">$<?= number_format($order['total'] ?? 0, 2) ?></span>
                </div>
                <?php if (($order['discount'] ?? 0) > 0): ?>
                <div class="info-row">
                    <span class="info-label"><?= tt('discount', $current_lang) ?></span>
                    <span class="info-value" style="color: #10b981;">-$<?= number_format($order['discount'], 2) ?></span>
                </div>
                <?php endif; ?>
                <div class="info-row">
                    <span class="info-label"><?= tt('delivery_fee', $current_lang) ?></span>
                    <span class="info-value">$<?= number_format($order['delivery_fee'] ?? 1.50, 2) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label"><?= tt('total', $current_lang) ?></span>
                    <span class="info-value" style="font-size: 18px; color: #0d9488;">$<?= number_format($order['final_total'] ?? $order['total'], 2) ?></span>
                </div>
            </div>
        </div>

        <!-- Items List -->
        <div class="items-list">
            <div class="card-title">
                <i class="fas fa-utensils"></i>
                <span><?= tt('ordered_items', $current_lang) ?></span>
            </div>
            <?php while($item = $items_result->fetch_assoc()): 
                $size_adjustment = $item['size_price_adjustment'] ?? 0;
            ?>
            <div class="item">
                <img src="<?= htmlspecialchars($item['image'] ?? 'https://placehold.co/70x70?text=Food') ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image" onerror="this.src='https://placehold.co/70x70?text=Food'">
                <div class="item-details">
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
                                <i class="fas fa-cube"></i> <?= tt('sugar', $current_lang) ?> <?= htmlspecialchars($item['sugar_name']) ?>%
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div class="item-meta"><?= tt('quantity', $current_lang) ?>: <?= $item['quantity'] ?> x $<?= number_format($item['price'], 2) ?></div>
                </div>
                <div class="item-price">$<?= number_format($item['total'] ?? ($item['price'] * $item['quantity']), 2) ?></div>
            </div>
            <?php endwhile; ?>
            <?php $items_stmt->close(); ?>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <?php if ($order['status'] == 'Pending'): ?>
                <form method="POST" action="" onsubmit="return confirm('<?= tt('cancel_confirm', $current_lang) ?>');">
                    <input type="hidden" name="order_id" value="<?= $order_id ?>">
                    <button type="submit" name="cancel_order" class="btn-danger">
                        <i class="fas fa-times"></i> <?= tt('cancel_order', $current_lang) ?>
                    </button>
                </form>
            <?php endif; ?>
            
            <form method="POST" action="" onsubmit="return confirm('<?= tt('reorder_confirm', $current_lang) ?>');">
                <input type="hidden" name="order_id" value="<?= $order_id ?>">
                <button type="submit" name="reorder" class="btn-primary">
                    <i class="fas fa-redo-alt"></i> <?= tt('reorder', $current_lang) ?>
                </button>
            </form>
            
            <a href="menu.php" class="btn-secondary">
                <i class="fas fa-utensils"></i> <?= tt('continue_shopping', $current_lang) ?>
            </a>
        </div>
    </div>
</main>

<?php include_once 'includes/footer.php'; ?>

<script>
    // ===== THEME SYNC WITH HEADER =====
    // Listen for theme changes from header and update body attribute
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    <?php if ($order['status'] == 'Pending' || $order['status'] == 'Processing'): ?>
    // Auto refresh every 30 seconds to update status
    setTimeout(() => {
        location.reload();
    }, 30000);
    <?php endif; ?>
</script>

</body>
</html>