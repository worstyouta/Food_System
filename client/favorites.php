<?php
// Start output buffering to prevent header issues
ob_start();

// Handle AJAX requests for cart and favorites
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    // Start session and include database
    session_start();
    include("../database/db.php");
    
    // Get language for AJAX responses
    $ajax_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';
    
    // AJAX translations
    $ajax_translations = [
        'km' => [
            'login_required' => 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទំនិញ',
            'select_food' => 'សូមជ្រើសរើសមុខម្ហូប',
            'not_available' => 'មុខម្ហូបនេះមិនអាចប្រើប្រាស់បានទេ',
            'added_more' => 'បានបន្ថែម %s បន្ថែមទៀតទៅកន្ត្រក',
            'added_success' => 'បានបន្ថែម %s ទៅកន្ត្រកដោយជោគជ័យ',
            'removed_fav' => 'បានលុប %s ចេញពីបញ្ជីចូលចិត្ត',
            'added_fav' => 'បានបន្ថែម %s ទៅក្នុងបញ្ជីចូលចិត្ត',
            'remove_fav_success' => 'បានលុបចេញពីបញ្ជីចូលចិត្តដោយជោគជ័យ',
            'remove_fav_error' => 'មិនអាចលុបចេញពីបញ្ជីចូលចិត្តបានទេ',
            'fav_login_required' => 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទៅក្នុងបញ្ជីចូលចិត្ត',
        ],
        'en' => [
            'login_required' => 'Please login to add items to cart',
            'select_food' => 'Please select a food item',
            'not_available' => 'This food item is not available',
            'added_more' => 'Added more %s to cart',
            'added_success' => 'Added %s to cart successfully',
            'removed_fav' => 'Removed %s from favorites',
            'added_fav' => 'Added %s to favorites',
            'remove_fav_success' => 'Removed from favorites successfully',
            'remove_fav_error' => 'Could not remove from favorites',
            'fav_login_required' => 'Please login to add to favorites',
        ]
    ];
    
    function ajax_t($key, $lang, $replace = null) {
        global $ajax_translations;
        $text = isset($ajax_translations[$lang][$key]) ? $ajax_translations[$lang][$key] : $ajax_translations['km'][$key];
        if ($replace) {
            $text = sprintf($text, $replace);
        }
        return $text;
    }
    
    header('Content-Type: application/json');
    
    // Add to cart AJAX
    if (isset($_POST['action']) && $_POST['action'] == 'add_to_cart') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => ajax_t('login_required', $ajax_lang), 'redirect' => 'login.php']);
            exit;
        }
        
        $food_id = (int)$_POST['food_id'];
        $quantity = max(1, (int)$_POST['quantity']);
        $user_id = $_SESSION['user_id'];
        
        if ($food_id <= 0) {
            echo json_encode(['success' => false, 'message' => ajax_t('select_food', $ajax_lang)]);
            exit;
        }
        
        $food_check = $conn->prepare("SELECT id, name, price, discount, status FROM foods WHERE id = ?");
        $food_check->bind_param("i", $food_id);
        $food_check->execute();
        $food_result = $food_check->get_result();
        
        if ($food_result->num_rows === 0 || ($food = $food_result->fetch_assoc())['status'] != 1) {
            echo json_encode(['success' => false, 'message' => ajax_t('not_available', $ajax_lang)]);
            exit;
        }
        
        $original_price = $food['price'];
        $discount_percent = $food['discount'];
        $final_price = $original_price - ($original_price * $discount_percent / 100);
        
        $check_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND food_id = ?");
        $check_cart->bind_param("ii", $user_id, $food_id);
        $check_cart->execute();
        $cart_result = $check_cart->get_result();
        
        if ($cart_result->num_rows > 0) {
            $cart_item = $cart_result->fetch_assoc();
            $new_quantity = $cart_item['quantity'] + $quantity;
            $update_cart = $conn->prepare("UPDATE cart SET quantity = ?, price = ? WHERE id = ?");
            $update_cart->bind_param("idi", $new_quantity, $final_price, $cart_item['id']);
            $update_cart->execute();
            $update_cart->close();
            $message = ajax_t('added_more', $ajax_lang, $food['name']);
        } else {
            $insert_cart = $conn->prepare("INSERT INTO cart (user_id, food_id, quantity, price) VALUES (?, ?, ?, ?)");
            $insert_cart->bind_param("iiid", $user_id, $food_id, $quantity, $final_price);
            $insert_cart->execute();
            $insert_cart->close();
            $message = ajax_t('added_success', $ajax_lang, $food['name']);
        }
        
        // Get updated cart count
        $cart_count_query = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $cart_count_query->bind_param("i", $user_id);
        $cart_count_query->execute();
        $count_result = $cart_count_query->get_result();
        $cart_total = $count_result->fetch_assoc();
        $cartCount = (int)($cart_total['total'] ?? 0);
        
        // Get updated favorite count
        $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
        $fav_count_query->bind_param("i", $user_id);
        $fav_count_query->execute();
        $fav_count_result = $fav_count_query->get_result();
        $fav_total = $fav_count_result->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'cart_count' => $cartCount,
            'favorite_count' => (int)($fav_total['count'] ?? 0)
        ]);
        exit;
    }
    
    // Toggle favorite (add/remove)
    if (isset($_POST['action']) && $_POST['action'] == 'toggle_favorite') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => ajax_t('fav_login_required', $ajax_lang), 'redirect' => 'login.php']);
            exit;
        }
        
        $food_id = (int)$_POST['food_id'];
        $user_id = $_SESSION['user_id'];
        
        if ($food_id <= 0) {
            echo json_encode(['success' => false, 'message' => ajax_t('select_food', $ajax_lang)]);
            exit;
        }
        
        // Get food name for message
        $food_stmt = $conn->prepare("SELECT name FROM foods WHERE id = ?");
        $food_stmt->bind_param("i", $food_id);
        $food_stmt->execute();
        $food_result = $food_stmt->get_result();
        $food_name = $food_result->fetch_assoc()['name'] ?? 'មុខម្ហូប';
        
        // Check if already in favorites
        $check_stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND food_id = ?");
        $check_stmt->bind_param("ii", $user_id, $food_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Remove from favorites
            $favorite = $check_result->fetch_assoc();
            $delete_stmt = $conn->prepare("DELETE FROM favorites WHERE id = ?");
            $delete_stmt->bind_param("i", $favorite['id']);
            $delete_stmt->execute();
            
            // Get updated favorite count
            $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
            $fav_count_query->bind_param("i", $user_id);
            $fav_count_query->execute();
            $fav_count_result = $fav_count_query->get_result();
            $fav_total = $fav_count_result->fetch_assoc();
            
            echo json_encode([
                'success' => true, 
                'action' => 'removed',
                'message' => ajax_t('removed_fav', $ajax_lang, $food_name),
                'favorite_count' => (int)($fav_total['count'] ?? 0)
            ]);
            exit;
        } else {
            // Add to favorites
            $insert_stmt = $conn->prepare("INSERT INTO favorites (user_id, food_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $user_id, $food_id);
            $insert_stmt->execute();
            
            // Get updated favorite count
            $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
            $fav_count_query->bind_param("i", $user_id);
            $fav_count_query->execute();
            $fav_count_result = $fav_count_query->get_result();
            $fav_total = $fav_count_result->fetch_assoc();
            
            echo json_encode([
                'success' => true,
                'action' => 'added',
                'message' => ajax_t('added_fav', $ajax_lang, $food_name),
                'favorite_count' => (int)($fav_total['count'] ?? 0)
            ]);
            exit;
        }
    }
    
    // Remove from favorites by favorite_id
    if (isset($_POST['action']) && $_POST['action'] == 'remove_from_favorites') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => ajax_t('fav_login_required', $ajax_lang)]);
            exit;
        }
        
        $favorite_id = (int)$_POST['favorite_id'];
        $user_id = $_SESSION['user_id'];
        
        $delete_stmt = $conn->prepare("DELETE FROM favorites WHERE id = ? AND user_id = ?");
        $delete_stmt->bind_param("ii", $favorite_id, $user_id);
        
        if ($delete_stmt->execute()) {
            // Get updated favorite count
            $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
            $fav_count_query->bind_param("i", $user_id);
            $fav_count_query->execute();
            $fav_count_result = $fav_count_query->get_result();
            $fav_total = $fav_count_result->fetch_assoc();
            
            echo json_encode([
                'success' => true, 
                'message' => ajax_t('remove_fav_success', $ajax_lang),
                'favorite_count' => (int)($fav_total['count'] ?? 0)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => ajax_t('remove_fav_error', $ajax_lang)]);
        }
        exit;
    }
}

// Now include the client header
include_once 'includes/header.php';

// Get language preference from cookie or default to Khmer (from header)
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Translations for favorites page
$fav_page_translations = [
    'km' => [
        'page_title' => 'មុខម្ហូបដែលចូលចិត្ត',
        'hero_title' => 'មុខម្ហូបដែលចូលចិត្ត',
        'hero_subtitle' => 'រក្សាទុកមុខម្ហូបដែលអ្នកចូលចិត្តសម្រាប់ការបញ្ជាទិញងាយស្រួល',
        'empty_title' => 'មិនទាន់មានមុខម្ហូបដែលចូលចិត្ត',
        'empty_message' => 'ចាប់ផ្តើមបន្ថែមមុខម្ហូបដែលអ្នកចូលចិត្តដោយចុចលើរូបសញ្ញា ❤️ នៅលើទំព័រម៉ឺនុយ',
        'empty_button' => 'រកមើលម៉ឺនុយ',
        'add_to_cart' => 'កន្ត្រក',
        'remove' => 'លុប',
        'remove_confirm' => 'តើអ្នកចង់លុបមុខម្ហូបនេះចេញពីបញ្ជីចូលចិត្តមែនទេ?',
        'login_required' => 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទំនិញ',
        'error_occurred' => 'មានបញ្ហាក្នុងការដំណើរការ។ សូមព្យាយាមម្តងទៀត។',
    ],
    'en' => [
        'page_title' => 'Favorite Foods',
        'hero_title' => 'Favorite Foods',
        'hero_subtitle' => 'Save your favorite dishes for easy ordering',
        'empty_title' => 'No favorite foods yet',
        'empty_message' => 'Start adding your favorite dishes by clicking the ❤️ icon on the menu page',
        'empty_button' => 'Browse Menu',
        'add_to_cart' => 'Cart',
        'remove' => 'Remove',
        'remove_confirm' => 'Are you sure you want to remove this food from favorites?',
        'login_required' => 'Please login to add items to cart',
        'error_occurred' => 'An error occurred. Please try again.',
    ]
];

// Favorites page translation function
function fav_t($key, $lang) {
    global $fav_page_translations;
    return isset($fav_page_translations[$lang][$key]) ? $fav_page_translations[$lang][$key] : $fav_page_translations['km'][$key];
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get user's favorite foods
$favorites_query = "SELECT f.*, c.name as category_name, fav.id as favorite_id
                    FROM favorites fav
                    JOIN foods f ON fav.food_id = f.id
                    JOIN categories c ON f.category_id = c.id
                    WHERE fav.user_id = ? AND f.status = 1
                    ORDER BY fav.created_at DESC";
$favorites_stmt = $conn->prepare($favorites_query);
$favorites_stmt->bind_param("i", $_SESSION['user_id']);
$favorites_stmt->execute();
$favorites_result = $favorites_stmt->get_result();

$favorite_count = $favorites_result->num_rows;

// Get site name
$site_name = $site_name ?? 'Food System';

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

// Get current theme from cookie (set by header)
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= fav_t('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?></title>
    <meta name="description" content="<?= fav_t('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ===== THEME VARIABLES - Matching Homepage ===== */
        :root {
            --bg-primary: #f8fafc;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --popular-section-bg: #ffffff;
            --discount-section-bg: #ffffff;
            --feature-bg: linear-gradient(135deg, #f0fdfa, #e6fffa);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --primary: #0d9488;
            --hero-bg-start: #0a0f1e;
            --hero-bg-mid: #121826;
            --hero-bg-end: #1a1f2e;
            --hero-text: #a0a8c0;
            --empty-state-bg: #ffffff;
            --shadow-sm: 0 10px 30px -10px rgba(0, 0, 0, 0.08);
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: #1e293b;
            --card-border: #334155;
            --popular-section-bg: linear-gradient(135deg, #1e293b, #0f172a);
            --discount-section-bg: linear-gradient(135deg, #1e293b, #0f172a);
            --feature-bg: linear-gradient(135deg, #0f172a, #1e293b);
            --hero-bg-start: #0f172a;
            --hero-bg-mid: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #94a3b8;
            --empty-state-bg: #1e293b;
            --shadow-sm: 0 10px 30px -10px rgba(0, 0, 0, 0.3);
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .food-title,
        html[lang="en"] .add-to-cart,
        html[lang="en"] .remove-favorite {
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

        /* Page Hero - Matching Homepage */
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

        /* Favorites Grid - Same as Homepage */
        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 32px;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        /* Food Card - Same as Homepage (Square Images) */
        .food-card {
            position: relative;
            overflow: hidden;
            border-radius: 30px;
            background: var(--card-bg);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--card-border);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .food-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        /* Square Image - Same as Homepage */
        .food-image {
            width: 100%;
            height: 240px;
            object-fit: cover;
        }

        .food-info {
            padding: 24px;
        }

        .food-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .food-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-primary);
            margin: 0;
            flex: 1;
        }

        .food-category {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 12px;
        }

        .food-category i {
            margin-right: 6px;
        }

        .food-rating {
            margin: 12px 0;
            color: #fbbf24;
        }

        .food-rating span {
            color: var(--text-secondary);
            margin-left: 8px;
        }

        /* Price Styling - Fixed to show discount correctly */
        .food-price {
            margin: 12px 0;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .food-price .original-price {
            text-decoration: line-through;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
        }

        .food-price .final-price {
            font-size: 28px;
            font-weight: 900;
            color: var(--primary);
        }

        .food-price .regular-price {
            font-size: 28px;
            font-weight: 900;
            color: var(--primary);
        }

        /* Favorite Button - Heart Icon */
        .favorite-btn {
            background: var(--card-bg);
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            color: var(--text-secondary);
        }

        .favorite-btn:hover {
            transform: scale(1.05);
            background: #fee2e2;
        }

        .favorite-btn .fas.fa-heart {
            color: #ef4444;
        }

        /* Discount Badge - Same as Homepage */
        .discount-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            z-index: 10;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        /* Card Actions - Two Buttons Side by Side */
        .card-actions {
            display: flex;
            gap: 12px;
            margin-top: 16px;
        }

        .add-to-cart {
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            width: 50%;
        }

        .add-to-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13, 148, 136, 0.3);
        }

        .add-to-cart:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        /* Toast Notification - Same as Homepage */
        .toast-notification {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #1e293b;
            backdrop-filter: blur(12px);
            color: white;
            padding: 14px 24px;
            border-radius: 60px;
            z-index: 9999;
            font-family: inherit;
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.2);
            animation: slideInRight 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.15);
            cursor: pointer;
        }

        .toast-notification.success { background: #0d9488; }
        .toast-notification.error { background: #ef4444; }
        .toast-notification.warning { background: #f59e0b; }
        .toast-notification.info { background: #3b82f6; }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }

        /* Empty State - Same as Homepage */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: var(--card-bg);
            border-radius: 24px;
            border: 1px solid var(--card-border);
            margin-top: 40px;
            margin-bottom: 40px;
        }

        .empty-state i {
            font-size: 48px;
            color: var(--text-secondary);
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--text-primary);
        }

        .empty-state p {
            color: var(--text-secondary);
            margin-bottom: 20px;
        }

        .empty-state a {
            display: inline-block;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            padding: 12px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .empty-state a:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(13, 148, 136, 0.3);
        }

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive - Same as Homepage */
        @media (max-width: 768px) {
            .page-hero h1 { font-size: 32px; }
            .page-hero { padding: 50px 20px 60px; }
            .hero-badge { font-size: 11px; }
            .container { padding: 30px 20px; }
            .favorites-grid { grid-template-columns: 1fr; gap: 20px; }
            .toast-notification { bottom: 16px; right: 16px; left: 16px; border-radius: 40px; }
        }

        @media (max-width: 480px) {
            .page-hero { padding: 40px 16px 50px; }
            .food-title { font-size: 16px; }
            .food-price .final-price { font-size: 24px; }
            .food-price .regular-price { font-size: 24px; }
            .card-actions { flex-direction: column; }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <!-- Page Hero -->
    <section class="page-hero">
        <div class="hero-badge">
            <i class="fas fa-<?= $greeting_icon ?>"></i> <?= $greeting ?>!
        </div>
        <h1><i class="fas fa-heart" style="background: white; -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;"></i> <?= fav_t('hero_title', $current_lang) ?></h1>
        <p><?= fav_t('hero_subtitle', $current_lang) ?></p>
    </section>

    <div class="container">
        <?php if ($favorite_count > 0): ?>
            <div class="favorites-grid">
                <?php while($food = $favorites_result->fetch_assoc()): 
                    $discount_price = $food['price'] - ($food['price'] * $food['discount'] / 100);
                    $has_discount = $food['discount'] > 0;
                    $rating = round($food['rating'] ?? 0, 1);
                    $fullStars = floor($rating);
                    $halfStar = ($rating - $fullStars) >= 0.5;
                ?>
                    <div class="food-card" data-food-id="<?= $food['id'] ?>" data-favorite-id="<?= $food['favorite_id'] ?>" onclick="goToFoodDetail(<?= $food['id'] ?>, event)">
                        <?php if ($has_discount): ?>
                            <div class="discount-badge">
                                <i class="fas fa-tag"></i> -<?= $food['discount'] ?>% OFF
                            </div>
                        <?php endif; ?>
                        <img src="<?= htmlspecialchars($food['image']) ?>" alt="<?= htmlspecialchars($food['name']) ?>" class="food-image" onerror="this.src='https://placehold.co/400x300?text=Food+Image'">
                        <div class="food-info">
                            <div class="food-header">
                                <h3 class="food-title"><?= htmlspecialchars($food['name']) ?></h3>
                                <button class="favorite-btn" onclick="toggleFavorite(event, <?= $food['id'] ?>, this)" title="<?= $current_lang === 'en' ? 'Remove from favorites' : 'លុបចេញពីបញ្ជីចូលចិត្ត' ?>">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </div>
                            <div class="food-category">
                                <i class="fas fa-tag"></i> <?= htmlspecialchars($food['category_name']) ?>
                            </div>
                            <!-- FIXED PRICE DISPLAY - Shows discount correctly -->
                            <div class="food-price">
                                <?php if ($has_discount): ?>
                                    <span class="original-price">$<?= number_format($food['price'], 2) ?></span>
                                    <span class="final-price">$<?= number_format($discount_price, 2) ?></span>
                                <?php else: ?>
                                    <span class="regular-price">$<?= number_format($food['price'], 2) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="food-rating">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <?php if($i <= $fullStars): ?>
                                        <i class="fas fa-star"></i>
                                    <?php elseif($halfStar && $i == $fullStars + 1): ?>
                                        <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <span>(<?= number_format($rating, 1) ?>)</span>
                            </div>
                            <div class="card-actions">
                                <button class="add-to-cart" onclick="addToCart(event, <?= $food['id'] ?>, this)">
                                    <i class="fas fa-basket-shopping"></i> <?= fav_t('add_to_cart', $current_lang) ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-heart-broken"></i>
                <h3><?= fav_t('empty_title', $current_lang) ?></h3>
                <p><?= fav_t('empty_message', $current_lang) ?></p>
                <a href="menu.php"> <?= fav_t('empty_button', $current_lang) ?></a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include_once 'includes/footer.php'; ?>

<script>
    // ===== THEME SYNC WITH HEADER =====
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    // Navigation function - go to food detail page
    function goToFoodDetail(foodId, event) {
        if (event.target.closest('.add-to-cart') || event.target.closest('.favorite-btn') || event.target.closest('.remove-favorite')) {
            return;
        }
        window.location.href = 'food_detail.php?id=' + foodId;
    }
    
    // Modern Toast Notification System
    function showToast(message, type = 'success', autoHide = true) {
        const existingToast = document.querySelector('.toast-notification');
        if (existingToast) {
            existingToast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => existingToast.remove(), 300);
        }
        
        const toast = document.createElement('div');
        toast.className = `toast-notification ${type}`;
        
        let icon = 'fa-check-circle';
        if (type === 'error') icon = 'fa-exclamation-circle';
        else if (type === 'warning') icon = 'fa-exclamation-triangle';
        else if (type === 'info') icon = 'fa-info-circle';
        
        toast.innerHTML = `<i class="fas ${icon}"></i> ${message}`;
        
        toast.addEventListener('click', function() {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        });
        
        document.body.appendChild(toast);
        
        if (autoHide) {
            setTimeout(() => {
                if (toast && toast.parentNode) {
                    toast.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => toast.remove(), 300);
                }
            }, 4000);
        }
    }
    
    // Update cart badge
    function updateCartBadge(count) {
        const cartBadge = document.getElementById('cartBadge');
        if (cartBadge) {
            if (count > 0) {
                cartBadge.textContent = count;
                cartBadge.style.display = 'inline-block';
            } else {
                cartBadge.textContent = '';
                cartBadge.style.display = 'none';
            }
        }
        
        const iconBadges = document.querySelectorAll('.icon-badge');
        iconBadges.forEach(badge => {
            const parent = badge.closest('.cart-icon, .nav-icon');
            if (parent && parent.querySelector('i.fa-shopping-cart')) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.textContent = '';
                    badge.style.display = 'none';
                }
            }
        });
    }
    
    // Update favorite badge
    function updateFavoriteBadge(count) {
        const favoriteBadge = document.getElementById('favoriteBadge');
        if (favoriteBadge) {
            if (count > 0) {
                favoriteBadge.textContent = count;
                favoriteBadge.style.display = 'inline-block';
            } else {
                favoriteBadge.textContent = '';
                favoriteBadge.style.display = 'none';
            }
        }
    }
    
    // Add to cart function
    function addToCart(event, foodId, button) {
        event.stopPropagation();
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            const confirmMsg = '<?= fav_t('login_required', $current_lang) ?>. <?= $current_lang === 'en' ? 'Do you want to login now?' : 'តើអ្នកចង់ចូលប្រព័ន្ធឥឡូវនេះទេ?' ?>';
            if (confirm(confirmMsg)) {
                window.location.href = 'login.php';
            }
            return;
        <?php endif; ?>
        
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-pulse"></i>';
        button.disabled = true;
        
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `action=add_to_cart&food_id=${foodId}&quantity=1`
        })
        .then(response => response.json())
        .then(data => {
            button.innerHTML = originalText;
            button.disabled = false;
            
            if (data.success) {
                showToast(data.message, 'success');
                updateCartBadge(data.cart_count);
                if (data.favorite_count !== undefined) {
                    updateFavoriteBadge(data.favorite_count);
                }
                button.style.transform = 'scale(0.96)';
                setTimeout(() => {
                    button.style.transform = '';
                }, 200);
            } else {
                showToast(data.message, 'error');
                if (data.redirect) {
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 2000);
                }
            }
        })
        .catch(error => {
            button.innerHTML = originalText;
            button.disabled = false;
            console.error('Error:', error);
            showToast('<?= fav_t('error_occurred', $current_lang) ?>', 'error');
        });
    }
    
    // Remove from favorites
    function removeFavorite(event, favoriteId, foodId, button) {
        event.stopPropagation();
        
        const confirmMsg = '<?= fav_t('remove_confirm', $current_lang) ?>';
        if (!confirm(confirmMsg)) {
            return;
        }
        
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-pulse"></i>';
        button.disabled = true;
        
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `action=remove_from_favorites&favorite_id=${favoriteId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                if (data.favorite_count !== undefined) {
                    updateFavoriteBadge(data.favorite_count);
                }
                const card = button.closest('.food-card');
                if (card) {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.8)';
                    card.style.transition = 'all 0.3s ease';
                    setTimeout(() => {
                        card.remove();
                        const remainingCards = document.querySelectorAll('.food-card');
                        if (remainingCards.length === 0) {
                            location.reload();
                        }
                    }, 300);
                }
            } else {
                showToast(data.message, 'error');
                button.innerHTML = originalText;
                button.disabled = false;
            }
        })
        .catch(error => {
            button.innerHTML = originalText;
            button.disabled = false;
            console.error('Error:', error);
            showToast('<?= fav_t('error_occurred', $current_lang) ?>', 'error');
        });
    }
    
    // Toggle favorite (for heart icon - removes from favorites page)
    function toggleFavorite(event, foodId, button) {
        event.stopPropagation();
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            const confirmMsg = '<?= $current_lang === 'en' ? 'Please login to add to favorites. Do you want to login now?' : 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទៅក្នុងបញ្ជីចូលចិត្ត។ តើអ្នកចង់ចូលប្រព័ន្ធឥឡូវនេះទេ?' ?>';
            if (confirm(confirmMsg)) {
                window.location.href = 'login.php';
            }
            return;
        <?php endif; ?>
        
        const icon = button.querySelector('i');
        icon.className = 'fas fa-spinner fa-pulse';
        button.disabled = true;
        
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `action=toggle_favorite&food_id=${foodId}`
        })
        .then(response => response.json())
        .then(data => {
            button.disabled = false;
            
            if (data.success) {
                showToast(data.message, 'success');
                if (data.favorite_count !== undefined) {
                    updateFavoriteBadge(data.favorite_count);
                }
                if (data.action === 'removed') {
                    const card = button.closest('.food-card');
                    if (card) {
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.8)';
                        card.style.transition = 'all 0.3s ease';
                        setTimeout(() => {
                            card.remove();
                            const remainingCards = document.querySelectorAll('.food-card');
                            if (remainingCards.length === 0) {
                                location.reload();
                            }
                        }, 300);
                    }
                }
            } else {
                showToast(data.message, 'error');
                icon.className = 'fas fa-heart';
                if (data.redirect) {
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 2000);
                }
            }
        })
        .catch(error => {
            button.disabled = false;
            icon.className = 'fas fa-heart';
            console.error('Error:', error);
            showToast('<?= fav_t('error_occurred', $current_lang) ?>', 'error');
        });
    }
</script>

</body>
</html>