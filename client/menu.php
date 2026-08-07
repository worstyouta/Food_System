<?php
// Start output buffering to prevent header issues
ob_start();

// Handle AJAX requests for cart and favorites FIRST - before any output
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    // Start session and include database
    session_start();
    include("../database/db.php");
    
    header('Content-Type: application/json');
    
    // Add to cart AJAX
    if (isset($_POST['action']) && $_POST['action'] == 'add_to_cart') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទំនិញ', 'redirect' => 'login.php']);
            exit;
        }
        
        $food_id = (int)$_POST['food_id'];
        $quantity = max(1, (int)$_POST['quantity']);
        $user_id = $_SESSION['user_id'];
        
        if ($food_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'សូមជ្រើសរើសមុខម្ហូប']);
            exit;
        }
        
        $food_check = $conn->prepare("SELECT id, name, price, discount, status FROM foods WHERE id = ?");
        $food_check->bind_param("i", $food_id);
        $food_check->execute();
        $food_result = $food_check->get_result();
        
        if ($food_result->num_rows === 0 || ($food = $food_result->fetch_assoc())['status'] != 1) {
            echo json_encode(['success' => false, 'message' => 'មុខម្ហូបនេះមិនអាចប្រើប្រាស់បានទេ']);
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
            $message = 'បានបន្ថែម ' . $food['name'] . ' បន្ថែមទៀតទៅកន្ត្រក';
        } else {
            $insert_cart = $conn->prepare("INSERT INTO cart (user_id, food_id, quantity, price) VALUES (?, ?, ?, ?)");
            $insert_cart->bind_param("iiid", $user_id, $food_id, $quantity, $final_price);
            $insert_cart->execute();
            $insert_cart->close();
            $message = 'បានបន្ថែម ' . $food['name'] . ' ទៅកន្ត្រកដោយជោគជ័យ';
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
    
    // Add to favorites AJAX
    if (isset($_POST['action']) && $_POST['action'] == 'add_to_favorites') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទៅក្នុងបញ្ជីចូលចិត្ត', 'redirect' => 'login.php']);
            exit;
        }
        
        $food_id = (int)$_POST['food_id'];
        $user_id = $_SESSION['user_id'];
        
        if ($food_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'សូមជ្រើសរើសមុខម្ហូប']);
            exit;
        }
        
        // Check if already in favorites
        $check_stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND food_id = ?");
        $check_stmt->bind_param("ii", $user_id, $food_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Remove from favorites (toggle)
            $favorite = $check_result->fetch_assoc();
            $delete_stmt = $conn->prepare("DELETE FROM favorites WHERE id = ?");
            $delete_stmt->bind_param("i", $favorite['id']);
            $delete_stmt->execute();
            
            // Get food name for message
            $food_stmt = $conn->prepare("SELECT name FROM foods WHERE id = ?");
            $food_stmt->bind_param("i", $food_id);
            $food_stmt->execute();
            $food_result = $food_stmt->get_result();
            $food_name = $food_result->fetch_assoc()['name'] ?? 'មុខម្ហូប';
            
            // Get updated favorite count
            $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
            $fav_count_query->bind_param("i", $user_id);
            $fav_count_query->execute();
            $fav_count_result = $fav_count_query->get_result();
            $fav_total = $fav_count_result->fetch_assoc();
            
            echo json_encode([
                'success' => true, 
                'action' => 'removed',
                'message' => 'បានលុប ' . $food_name . ' ចេញពីបញ្ជីចូលចិត្ត',
                'favorite_count' => (int)($fav_total['count'] ?? 0)
            ]);
            exit;
        } else {
            // Add to favorites
            $insert_stmt = $conn->prepare("INSERT INTO favorites (user_id, food_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $user_id, $food_id);
            
            if ($insert_stmt->execute()) {
                // Get food name for message
                $food_stmt = $conn->prepare("SELECT name FROM foods WHERE id = ?");
                $food_stmt->bind_param("i", $food_id);
                $food_stmt->execute();
                $food_result = $food_stmt->get_result();
                $food_name = $food_result->fetch_assoc()['name'] ?? 'មុខម្ហូប';
                
                // Get updated favorite count
                $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
                $fav_count_query->bind_param("i", $user_id);
                $fav_count_query->execute();
                $fav_count_result = $fav_count_query->get_result();
                $fav_total = $fav_count_result->fetch_assoc();
                
                echo json_encode([
                    'success' => true,
                    'action' => 'added',
                    'message' => 'បានបន្ថែម ' . $food_name . ' ទៅក្នុងបញ្ជីចូលចិត្ត',
                    'favorite_count' => (int)($fav_total['count'] ?? 0)
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'មិនអាចបន្ថែមទៅក្នុងបញ្ជីចូលចិត្តបានទេ']);
            }
            exit;
        }
    }
}

// Now include the client header
include_once 'includes/header.php';

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Menu page translations
$menu_translations = [
    'km' => [
        'page_title' => 'ម៉ឺនុយម្ហូប',
        'hero_title_default' => 'ម៉ឺនុយម្ហូបទាំងអស់',
        'hero_title_search' => 'លទ្ធផលស្វែងរក',
        'hero_title_category' => 'មុខម្ហូបតាមប្រភេទ',
        'hero_subtitle' => 'ស្វែងរកនិងជ្រើសរើសមុខម្ហូបដែលអ្នកចូលចិត្តពីភោជនីយដ្ឋានល្បីៗ ជាមួយការបញ្ចុះតម្លៃពិសេស',
        'search_placeholder' => 'ស្វែងរកមុខម្ហូប...',
        'search_button' => 'ស្វែងរក',
        'sort_newest' => 'ថ្មីជាងគេ',
        'sort_price_low' => 'តម្លៃទាបបំផុត',
        'sort_price_high' => 'តម្លៃខ្ពស់បំផុត',
        'sort_rating' => 'ការវាយតម្លៃខ្ពស់',
        'sort_discount' => 'ការបញ្ចុះតម្លៃ',
        'category_all' => 'ទាំងអស់',
        'empty_title' => 'រកមិនឃើញមុខម្ហូប',
        'empty_message' => 'សូមអភ័យទោស! យើងមិនឃើញមុខម្ហូបដែលអ្នកកំពុងស្វែងរកទេ។',
        'empty_back_button' => 'ត្រឡប់ទៅម៉ឺនុយទាំងអស់',
        'add_to_cart' => 'កន្ត្រក',
        'login_required' => 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទំនិញ',
        'error_occurred' => 'មានបញ្ហាក្នុងការដំណើរការ។ សូមព្យាយាមម្តងទៀត។',
        'search_shortcut' => 'Ctrl + K ដើម្បីស្វែងរក',
    ],
    'en' => [
        'page_title' => 'Food Menu',
        'hero_title_default' => 'All Food Menu',
        'hero_title_search' => 'Search Results',
        'hero_title_category' => 'Food by Category',
        'hero_subtitle' => 'Search and choose your favorite dishes from popular restaurants with special discounts',
        'search_placeholder' => 'Search for food...',
        'search_button' => 'Search',
        'sort_newest' => 'Newest',
        'sort_price_low' => 'Price: Low to High',
        'sort_price_high' => 'Price: High to Low',
        'sort_rating' => 'Top Rated',
        'sort_discount' => 'Best Discount',
        'category_all' => 'All',
        'empty_title' => 'No food found',
        'empty_message' => 'Sorry! We couldn\'t find the food you\'re looking for.',
        'empty_back_button' => 'Back to Full Menu',
        'add_to_cart' => 'Cart',
        'login_required' => 'Please login to add items to cart',
        'error_occurred' => 'An error occurred. Please try again.',
        'search_shortcut' => 'Ctrl + K to search',
    ]
];

// Helper function for menu translation
function mt($key, $lang) {
    global $menu_translations;
    return isset($menu_translations[$lang][$key]) ? $menu_translations[$lang][$key] : $menu_translations['km'][$key];
}

// Get all categories for display
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);

// Get foods based on category filter
$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$foods_query = "SELECT f.*, c.name as category_name 
                FROM foods f 
                JOIN categories c ON f.category_id = c.id 
                WHERE f.status = 1";

if ($selected_category > 0) {
    $foods_query .= " AND f.category_id = $selected_category";
}
if (!empty($search_query)) {
    $search_term = $conn->real_escape_string($search_query);
    $foods_query .= " AND (f.name LIKE '%$search_term%' OR f.description LIKE '%$search_term%')";
}

// Apply sorting
switch ($sort_by) {
    case 'price_low':
        $foods_query .= " ORDER BY f.price ASC";
        break;
    case 'price_high':
        $foods_query .= " ORDER BY f.price DESC";
        break;
    case 'rating':
        $foods_query .= " ORDER BY f.rating DESC";
        break;
    case 'discount':
        $foods_query .= " ORDER BY f.discount DESC";
        break;
    default:
        $foods_query .= " ORDER BY f.id DESC";
}

$foods_result = $conn->query($foods_query);

// Get user's favorite food IDs (to show heart icon filled)
$favorite_ids = [];
if (isset($_SESSION['user_id'])) {
    $fav_ids_query = "SELECT food_id FROM favorites WHERE user_id = ?";
    $fav_ids_stmt = $conn->prepare($fav_ids_query);
    $fav_ids_stmt->bind_param("i", $_SESSION['user_id']);
    $fav_ids_stmt->execute();
    $fav_ids_result = $fav_ids_stmt->get_result();
    while ($row = $fav_ids_result->fetch_assoc()) {
        $favorite_ids[] = $row['food_id'];
    }
}

// Get current time greeting
date_default_timezone_set('Asia/Phnom_Penh');
$current_hour = date('H');
if ($current_lang === 'en') {
    if ($current_hour < 12) {
        $greeting = "Good Morning";
    } elseif ($current_hour < 18) {
        $greeting = "Good Afternoon";
    } else {
        $greeting = "Good Evening";
    }
} else {
    if ($current_hour < 12) {
        $greeting = "អរុណសួស្តី";
    } elseif ($current_hour < 18) {
        $greeting = "ទិវាសួស្តី";
    } else {
        $greeting = "សាយ័ណ្ហសួស្តី";
    }
}

$site_name = $site_name ?? 'Food System';
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';

$hero_title = mt('hero_title_default', $current_lang);
$hero_icon = "🍜";
if (!empty($search_query)) {
    $hero_title = mt('hero_title_search', $current_lang) . " \"" . htmlspecialchars($search_query) . "\"";
    $hero_icon = "🔍";
} elseif ($selected_category > 0) {
    $hero_title = mt('hero_title_category', $current_lang);
    $hero_icon = "🍽️";
}
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= mt('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
            --filter-bar-bg: #ffffff;
            --hero-bg-start: #0a0f1e;
            --hero-bg-mid: #121826;
            --hero-bg-end: #1a1f2e;
            --hero-text: #a0a8c0;
            --chip-bg: #ffffff;
            --chip-text: #475569;
            --chip-border: #e2e8f0;
            --chip-active: linear-gradient(135deg, #14b8a6, #0d9488);
            --input-bg: #f8fafc;
            --input-border: #e2e8f0;
            --input-focus: #14b8a6;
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
            --filter-bar-bg: #1e293b;
            --hero-bg-start: #0f172a;
            --hero-bg-mid: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #94a3b8;
            --chip-bg: #1e293b;
            --chip-text: #cbd5e1;
            --chip-border: #334155;
            --chip-active: linear-gradient(135deg, #14b8a6, #0d9488);
            --input-bg: #334155;
            --input-border: #475569;
            --input-focus: #5eead4;
            --empty-state-bg: #1e293b;
            --shadow-sm: 0 10px 30px -10px rgba(0, 0, 0, 0.3);
        }

        html[lang="en"] body,
        html[lang="en"] .food-title,
        html[lang="en"] .category-chip,
        html[lang="en"] .filter-select,
        html[lang="en"] .search-box input,
        html[lang="en"] .search-box button {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif;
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

        /* Container */
        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        /* Filter Bar */
        .filter-bar {
            background: var(--filter-bar-bg);
            border-radius: 12px;
            padding: 20px 28px;
            margin-bottom: 48px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            border: 1px solid var(--card-border);
            margin-top: 40px;
        }

        .search-box {
            flex: 2;
            min-width: 260px;
            display: flex;
            gap: 12px;
        }

        .search-box input {
            flex: 1;
            padding: 14px 24px;
            border: 2px solid var(--input-border);
            border-radius: 18px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
            background: var(--input-bg);
            color: var(--text-primary);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--input-focus);
            background: var(--card-bg);
            box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.1);
        }

        .search-box button {
            padding: 14px 32px;
            background: linear-gradient(135deg, #14b8a6, #0d9488);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(20, 184, 166, 0.3);
        }

        .search-box button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(20, 184, 166, 0.4);
        }

        .filter-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 12px 24px;
            border: 2px solid var(--input-border);
            border-radius: 12px;
            background: var(--input-bg);
            font-family: inherit;
            cursor: pointer;
            font-weight: 600;
            color: var(--text-primary);
            transition: all 0.3s ease;
        }

        .filter-select:hover {
            border-color: var(--input-focus);
            background: var(--card-bg);
        }

        /* Category Chips - Matching Homepage Style */
        .category-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 32px;
            margin-bottom: 48px;
            justify-content: center;
        }

        .category-chip {
            padding: 10px 28px;
            background: var(--chip-bg);
            border-radius: 12px;
            text-decoration: none;
            color: var(--chip-text);
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--chip-border);
        }

        .category-chip.active {
            background: var(--chip-active);
            color: white;
            box-shadow: 0 8px 20px rgba(20, 184, 166, 0.35);
            border-color: transparent;
        }

        .category-chip:hover:not(.active) {
            background: var(--card-border);
            border-color: var(--input-focus);
            transform: translateY(-2px);
        }

        /* Food Grid - Exact Same as Homepage */
        .foods-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 32px;
            padding-bottom: 40px;
        }

        /* Food Card - Exact Same as Homepage */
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

        /* Price Styling - FIXED for both discount and no discount */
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

        /* Rating - Same as Homepage */
        .food-rating {
            margin: 12px 0;
            color: #fbbf24;
        }

        .food-rating span {
            color: var(--text-secondary);
            margin-left: 8px;
        }

        .card-actions {
            margin-top: 16px;
        }

        /* Favorite Button - Same as Homepage */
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

        /* Add to Cart Button - Same as Homepage */
        .add-to-cart-btn {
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

        .add-to-cart-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13, 148, 136, 0.3);
        }

        .add-to-cart-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Badges - Same as Homepage */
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
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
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
            box-shadow: 0 12px 24px rgba(0,0,0,0.2);
            animation: slideInRight 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            border: 1px solid rgba(255,255,255,0.15);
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
        }

        .empty-state a {
            display: inline-block;
            margin-top: 20px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            padding: 12px 28px;
            border-radius: 50px;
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
            border: 2px solid rgba(255,255,255,0.3);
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
            .filter-bar { flex-direction: column; align-items: stretch; padding: 20px; }
            .search-box { width: 100%; }
            .foods-grid { grid-template-columns: 1fr; gap: 20px; }
            .toast-notification { bottom: 16px; right: 16px; left: 16px; border-radius: 40px; }
        }

        @media (max-width: 480px) {
            .container { padding: 30px 16px; }
            .page-hero { padding: 40px 16px 50px; }
            .food-title { font-size: 16px; }
            .food-price .final-price,
            .food-price .regular-price { font-size: 24px; }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <section class="page-hero">
        <div class="hero-badge">
            <?= $greeting ?>!
        </div>
        <h1><?= $hero_icon ?> <?= $hero_title ?></h1>
        <p><?= mt('hero_subtitle', $current_lang) ?></p>
    </section>

    <div class="container">
        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" action="" class="search-box" id="searchForm">
                <input type="text" name="search" placeholder="<?= mt('search_placeholder', $current_lang) ?>" value="<?= htmlspecialchars($search_query) ?>">
                <?php if ($selected_category > 0): ?>
                    <input type="hidden" name="category" value="<?= $selected_category ?>">
                <?php endif; ?>
                <button type="submit"><i class="fas fa-search"></i> <?= mt('search_button', $current_lang) ?></button>
            </form>
            
            <div class="filter-group">
                <select class="filter-select" id="sortSelect" onchange="updateSort(this.value)">
                    <option value="newest" <?= $sort_by == 'newest' ? 'selected' : '' ?>><?= mt('sort_newest', $current_lang) ?></option>
                    <option value="price_low" <?= $sort_by == 'price_low' ? 'selected' : '' ?>><?= mt('sort_price_low', $current_lang) ?></option>
                    <option value="price_high" <?= $sort_by == 'price_high' ? 'selected' : '' ?>><?= mt('sort_price_high', $current_lang) ?></option>
                    <option value="rating" <?= $sort_by == 'rating' ? 'selected' : '' ?>><?= mt('sort_rating', $current_lang) ?></option>
                    <option value="discount" <?= $sort_by == 'discount' ? 'selected' : '' ?>><?= mt('sort_discount', $current_lang) ?></option>
                </select>
            </div>
        </div>

        <!-- Category Chips -->
        <div class="category-chips">
            <a href="?<?= http_build_query(array_merge($_GET, ['category' => 0])) ?>" class="category-chip <?= $selected_category == 0 ? 'active' : '' ?>"><?= mt('category_all', $current_lang) ?></a>
            <?php 
            $categories_result->data_seek(0);
            while($cat = $categories_result->fetch_assoc()): 
            ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['category' => $cat['id']])) ?>" class="category-chip <?= $selected_category == $cat['id'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($cat['name']) ?>
                </a>
            <?php endwhile; ?>
        </div>

        <!-- Foods Grid -->
        <?php if ($foods_result && $foods_result->num_rows > 0): ?>
            <div class="foods-grid" id="foodsGrid">
                <?php while($food = $foods_result->fetch_assoc()): 
                    $discount_price = $food['price'] - ($food['price'] * $food['discount'] / 100);
                    $has_discount = $food['discount'] > 0;
                    $is_favorite = in_array($food['id'], $favorite_ids);
                    $rating = round($food['rating'] ?? 0, 1);
                    $fullStars = floor($rating);
                    $halfStar = ($rating - $fullStars) >= 0.5;
                ?>
                    <div class="food-card" data-food-id="<?= $food['id'] ?>" onclick="goToFoodDetail(<?= $food['id'] ?>, event)">
                        <?php if ($has_discount): ?>
                            <div class="discount-badge">
                                <i class="fas fa-tag"></i> -<?= $food['discount'] ?>% OFF
                            </div>
                        <?php endif; ?>
                        <img src="<?= htmlspecialchars($food['image']) ?>" alt="<?= htmlspecialchars($food['name']) ?>" class="food-image" onerror="this.src='https://placehold.co/400x300?text=Food+Image'">
                        <div class="food-info">
                            <div class="food-header">
                                <h3 class="food-title"><?= htmlspecialchars($food['name']) ?></h3>
                                <button class="favorite-btn" onclick="toggleFavorite(event, <?= $food['id'] ?>, this)" title="<?= $is_favorite ? ($current_lang === 'en' ? 'Remove from favorites' : 'លុបចេញពីបញ្ជីចូលចិត្ត') : ($current_lang === 'en' ? 'Add to favorites' : 'បន្ថែមទៅបញ្ជីចូលចិត្ត') ?>">
                                    <i class="<?= $is_favorite ? 'fas fa-heart' : 'far fa-heart' ?>"></i>
                                </button>
                            </div>
                            <div class="food-category">
                                <i class="fas fa-tag"></i> <?= htmlspecialchars($food['category_name']) ?>
                            </div>
                            <!-- FIXED PRICE DISPLAY -->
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
                                <button class="add-to-cart-btn" onclick="addToCart(event, <?= $food['id'] ?>, this)">
                                    <i class="fas fa-basket-shopping"></i> <?= mt('add_to_cart', $current_lang) ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-utensils"></i>
                <h3><?= mt('empty_title', $current_lang) ?></h3>
                <p><?= mt('empty_message', $current_lang) ?></p>
                <a href="menu.php">
                    <i class="fas fa-arrow-left"></i> <?= mt('empty_back_button', $current_lang) ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include_once 'includes/footer.php'; ?>

<script>
    function goToFoodDetail(foodId, event) {
        if (event.target.closest('.add-to-cart-btn') || event.target.closest('.favorite-btn')) {
            return;
        }
        window.location.href = 'food_detail.php?id=' + foodId;
    }
    
    function updateSort(value) {
        const url = new URL(window.location.href);
        url.searchParams.set('sort', value);
        window.location.href = url.toString();
    }
    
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
    }
    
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
    
    function toggleFavorite(event, foodId, button) {
        if (event) event.stopPropagation();
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            const confirmMsg = '<?= $current_lang === 'en' ? 'Please login to add to favorites. Do you want to login now?' : 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទៅក្នុងបញ្ជីចូលចិត្ត។ តើអ្នកចង់ចូលប្រព័ន្ធឥឡូវនេះទេ?' ?>';
            if (confirm(confirmMsg)) {
                window.location.href = 'login.php';
            }
            return;
        <?php endif; ?>
        
        const icon = button.querySelector('i');
        const originalClass = icon.className;
        
        icon.className = 'fas fa-spinner fa-pulse';
        button.disabled = true;
        
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'action=add_to_favorites&food_id=' + foodId
        })
        .then(response => response.json())
        .then(data => {
            button.disabled = false;
            
            if (data.success) {
                showToast(data.message, 'success');
                if (data.favorite_count !== undefined) updateFavoriteBadge(data.favorite_count);
                if (data.action === 'added') {
                    icon.className = 'fas fa-heart';
                } else {
                    icon.className = 'far fa-heart';
                }
            } else {
                showToast(data.message, 'error');
                icon.className = originalClass;
                if (data.redirect) {
                    setTimeout(() => window.location.href = data.redirect, 2000);
                }
            }
        })
        .catch(error => {
            button.disabled = false;
            icon.className = originalClass;
            showToast('<?= mt('error_occurred', $current_lang) ?>', 'error');
        });
    }
    
    function addToCart(event, foodId, button, quantity = 1) {
        if (event) event.stopPropagation();
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            const confirmMsg = '<?= $current_lang === 'en' ? 'Please login to add items to cart. Do you want to login now?' : 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទំនិញទៅកន្ត្រក។ តើអ្នកចង់ចូលប្រព័ន្ធឥឡូវនេះទេ?' ?>';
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
            body: 'action=add_to_cart&food_id=' + foodId + '&quantity=' + quantity
        })
        .then(response => response.json())
        .then(data => {
            button.innerHTML = originalText;
            button.disabled = false;
            
            if (data.success) {
                showToast(data.message, 'success');
                if (data.cart_count !== undefined) updateCartBadge(data.cart_count);
                if (data.favorite_count !== undefined) updateFavoriteBadge(data.favorite_count);
                button.style.transform = 'scale(0.96)';
                setTimeout(() => { button.style.transform = ''; }, 150);
            } else {
                showToast(data.message, 'error');
                if (data.redirect) {
                    setTimeout(() => window.location.href = data.redirect, 2000);
                }
            }
        })
        .catch(error => {
            button.innerHTML = originalText;
            button.disabled = false;
            showToast('<?= mt('error_occurred', $current_lang) ?>', 'error');
        });
    }
    
    // Keyboard shortcut for search
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            const searchInput = document.querySelector('.search-box input');
            if (searchInput) searchInput.focus();
        }
    });

    // Theme sync with header
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });
</script>

</body>
</html>