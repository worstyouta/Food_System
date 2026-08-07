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
            echo json_encode(['success' => false, 'message' => 'សូមជ្រើសើសមុខម្ហូប']);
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

// Helper function to get food count by category
function getFoodCountByCategory($conn, $category_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM foods WHERE category_id = ? AND status = 1");
    if (!$stmt) return 0;
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'] ?? 0;
    $stmt->close();
    return $count;
}

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Homepage translations
$home_translations = [
    'km' => [
        'page_title' => 'បញ្ជាទិញអាហារឆ្ងាញ់ៗតាមអនឡាញ',
        'categories_title' => 'ប្រភេទមុខម្ហូប',
        'categories_subtitle' => 'ជ្រើសរើសមុខម្ហូបតាមចំណូលចិត្តរបស់អ្នក',
        'many_items' => 'មុខម្ហូប',
        'popular_title' => 'មុខម្ហូបពេញនិយម',
        'popular_subtitle' => 'មុខម្ហូបដែលអតិថិជនភាគច្រើនចូលចិត្តបញ្ជាទិញ',
        'popular_badge' => 'ពេញនិយម',
        'discount_title' => 'ការផ្តល់ជូនពិសេស',
        'discount_subtitle' => 'មុខម្ហូបដែលមានការបញ្ចុះតម្លៃពិសេសសម្រាប់អ្នក',
        'offer_badge' => 'OFF',
        'add_to_cart' => 'កន្ត្រក',
        'view_all_menu' => 'មើលមុខម្ហូបទាំងអស់',
        'features_fast_delivery_title' => 'ដឹកជញ្ជូនលឿន',
        'features_fast_delivery_desc' => 'រហ័ស និងងាយស្រួល',
        'features_variety_title' => 'មុខម្ហូបច្រើនជ្រើសរើស',
        'features_variety_desc' => 'ជ្រើសរើសមុខម្ហូបពីភោជនីយដ្ឋានល្បីៗ',
        'features_price_title' => 'តម្លៃសមរម្យ',
        'features_price_desc' => 'តម្លៃប្រកួតប្រជែង និងការបញ្ចុះតម្លៃ',
        'features_support_title' => 'សេវាកម្មអតិថិជន 24/7',
        'features_support_desc' => 'យើងខ្ញុំត្រៀមខ្លួនជួយអ្នកគ្រប់ពេល',
        'empty_popular' => 'មិនទាន់មានទិន្នន័យមុខម្ហូបពេញនិយម',
        'empty_popular_desc' => 'សូមរងចាំការបញ្ជាទិញពីអតិថិជន',
        'empty_discount' => 'មិនទាន់មានការផ្តល់ជូនពិសេស',
        'empty_discount_desc' => 'សូមរងចាំដំណើរការបន្ថែមការបញ្ចុះតម្លៃថ្មីៗ',
        'orders_count' => 'ដង',
    ],
    'en' => [
        'page_title' => 'Order Delicious Food Online',
        'categories_title' => 'Food Categories',
        'categories_subtitle' => 'Choose your favorite food category',
        'many_items' => 'items',
        'popular_title' => 'Popular Foods',
        'popular_subtitle' => 'Most ordered dishes by our customers',
        'popular_badge' => 'Popular',
        'discount_title' => 'Special Offers',
        'discount_subtitle' => 'Specially discounted dishes for you',
        'offer_badge' => 'OFF',
        'add_to_cart' => 'Cart',
        'view_all_menu' => 'View All Menu',
        'features_fast_delivery_title' => 'Fast Delivery',
        'features_fast_delivery_desc' => 'Quick and easy',
        'features_variety_title' => 'Wide Variety',
        'features_variety_desc' => 'Choose from famous restaurant dishes',
        'features_price_title' => 'Best Prices',
        'features_price_desc' => 'Competitive prices and special discounts',
        'features_support_title' => '24/7 Support',
        'features_support_desc' => 'We are always ready to help you',
        'empty_popular' => 'No popular food data yet',
        'empty_popular_desc' => 'Please wait for customer orders',
        'empty_discount' => 'No special offers yet',
        'empty_discount_desc' => 'Please wait for new discount promotions',
        'orders_count' => 'orders',
    ]
];

// Helper function for homepage translation
function ht($key, $lang) {
    global $home_translations;
    return isset($home_translations[$lang][$key]) ? $home_translations[$lang][$key] : $home_translations['km'][$key];
}

// ===== FETCH SLIDER IMAGES FROM DATABASE =====
$slider_query = "SELECT * FROM sliders WHERE status = 1 ORDER BY sort_order ASC, id ASC";
$slider_result = $conn->query($slider_query);
$sliders = [];
if ($slider_result && $slider_result->num_rows > 0) {
    while ($row = $slider_result->fetch_assoc()) {
        $sliders[] = $row;
    }
}
// If no sliders in database, use default ones with both languages
if (empty($sliders)) {
    if ($current_lang === 'en') {
        $sliders = [
            [
                'id' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1200&h=500&fit=crop',
                'title' => 'Welcome to FoodieExpress',
                'subtitle' => 'Modern online food ordering system - Easy, Fast & Reliable',
                'button_text' => 'Start Ordering',
                'button_link' => 'menu.php',
                'sort_order' => 1
            ],
            [
                'id' => 2,
                'image_url' => 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=1200&h=500&fit=crop',
                'title' => 'Delicious Variety of Dishes',
                'subtitle' => 'Choose your favorite food from popular restaurants',
                'button_text' => 'View Full Menu',
                'button_link' => 'menu.php',
                'sort_order' => 2
            ],
            [
                'id' => 3,
                'image_url' => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=1200&h=500&fit=crop',
                'title' => 'Fast & Reliable Delivery',
                'subtitle' => 'Get your food within 30-45 minutes with our trusted delivery service',
                'button_text' => 'Order Now',
                'button_link' => 'menu.php',
                'sort_order' => 3
            ]
        ];
    } else {
        $sliders = [
            [
                'id' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1200&h=500&fit=crop',
                'title' => 'សូមស្វាគមន៍មកកាន់ FoodieExpress',
                'subtitle' => 'ប្រព័ន្ធបញ្ជាទិញអាហារតាមអនឡាញទំនើប ងាយស្រួលប្រើប្រាស់ និងរហ័ស',
                'button_text' => 'ចាប់ផ្តើមបញ្ជាទិញ',
                'button_link' => 'menu.php',
                'sort_order' => 1
            ],
            [
                'id' => 2,
                'image_url' => 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=1200&h=500&fit=crop',
                'title' => 'មុខម្ហូបឆ្ងាញ់ៗ ជាច្រើនមុខ',
                'subtitle' => 'ជ្រើសរើសមុខម្ហូបដែលអ្នកចូលចិត្តពីភោជនីយដ្ឋានល្បីៗ',
                'button_text' => 'មើលម៉ឺនុយទាំងអស់',
                'button_link' => 'menu.php',
                'sort_order' => 2
            ],
            [
                'id' => 3,
                'image_url' => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=1200&h=500&fit=crop',
                'title' => 'ដឹកជញ្ជូនលឿន ទាន់ចិត្ត',
                'subtitle' => 'ទទួលបានអាហារក្នុងរយៈពេល 30-45 នាទី ជាមួយសេវាកម្មដឹកជញ្ជូនដែលអាចទុកចិត្តបាន',
                'button_text' => 'បញ្ជាទិញឥឡូវនេះ',
                'button_link' => 'menu.php',
                'sort_order' => 3
            ]
        ];
    }
}

// Get discounted foods for homepage (items with discount > 0)
$discounted_query = "SELECT f.*, c.name as category_name 
                     FROM foods f 
                     JOIN categories c ON f.category_id = c.id 
                     WHERE f.status = 1 AND f.discount > 0
                     ORDER BY f.discount DESC, f.id DESC LIMIT 9";
$discounted_result = $conn->query($discounted_query);

// Get popular foods based on order counts
$popular_query = "SELECT f.*, c.name as category_name, 
                         COALESCE(SUM(oi.quantity), 0) as total_ordered
                  FROM foods f 
                  JOIN categories c ON f.category_id = c.id 
                  LEFT JOIN order_items oi ON f.id = oi.food_id
                  WHERE f.status = 1
                  GROUP BY f.id
                  ORDER BY total_ordered DESC, f.id DESC 
                  LIMIT 9";
$popular_result = $conn->query($popular_query);

// Get all categories for display with images
$categories_query = "SELECT * FROM categories ORDER BY name LIMIT 6";
$categories_result = $conn->query($categories_query);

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

// Get current theme for body
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';

// Get site logo for hero slider (from admin settings)
$site_logo_hero = null;
$site_settings_query = "SELECT logo FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($site_settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_logo_hero = !empty($row['logo']) ? $row['logo'] : null;
}
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= htmlspecialchars($site_name ?? 'FoodExpress') ?></title>
    <meta name="description" content="<?= ht('page_title', $current_lang) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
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
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .food-title,
        html[lang="en"] .section-title,
        html[lang="en"] .category-card h3 {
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

        /* ===== SLIDE BAR / HERO SLIDER ===== */
        .hero-slider {
            position: relative;
            height: 500px;
            overflow: hidden;
        }

        .slider-container {
            position: relative;
            height: 100%;
        }

        .slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 0.8s ease;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .slide.active {
            opacity: 1;
        }

        .slide-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0.4) 100%);
        }

        .slide-content {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
            padding: 2rem;
        }

        .slide-content h2 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            animation: fadeInUp 0.6s ease;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .slide-content p {
            font-size: 1.2rem;
            max-width: 600px;
            margin-bottom: 2rem;
            animation: fadeInUp 0.6s ease 0.2s both;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .slide-btn {
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            padding: 12px 32px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            animation: fadeInUp 0.6s ease 0.4s both;
            border: none;
            cursor: pointer;
        }

        .slide-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13,148,136,0.3);
        }

        /* ===== SHOP LOGO IN HERO SLIDER ===== */
        .hero-logo {
            position: absolute;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 15;
            text-align: center;
            filter: drop-shadow(0 4px 12px rgba(0,0,0,0.3));
        }

        .hero-logo-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            background: transparent;
            padding: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.25);
            border: 2px solid rgba(255,255,255,0.3);
            transition: transform 0.3s ease;
        }

        .hero-logo-img:hover {
            transform: scale(1.05);
        }

        .hero-logo-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.25);
            border: 2px solid rgba(255,255,255,0.3);
        }

        .hero-logo-icon i {
            font-size: 40px;
            color: white;
        }

        .slider-nav {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            display: flex;
            justify-content: center;
            gap: 12px;
            z-index: 10;
        }

        .slider-dot {
            width: 12px;
            height: 12px;
            background: rgba(255,255,255,0.5);
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .slider-dot.active {
            background: #14b8a6;
            width: 30px;
            border-radius: 10px;
        }

        .slider-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(8px);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 10;
            color: white;
        }

        .slider-arrow:hover {
            background: rgba(13,148,136,0.8);
        }

        .slider-arrow.prev { left: 20px; }
        .slider-arrow.next { right: 20px; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Categories with Images */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 24px;
            margin-bottom: 60px;
        }

        .category-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 28px 20px;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--card-border);
            cursor: pointer;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(13, 148, 136, 0.15);
            border-color: #14b8a6;
        }

        .category-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #e6fffa, #ccfbf1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            overflow: hidden;
        }

        .category-icon img {
            width: 50px;
            height: 50px;
            object-fit: cover;
        }

        .category-icon i {
            font-size: 36px;
            color: #0d9488;
        }

        .category-card h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .category-card p {
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 6px;
        }

        /* Popular Badge */
        .popular-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: linear-gradient(135deg, #f59e0b, #dc2626);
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

        .popular-badge i {
            font-size: 12px;
        }

        /* Special Offer Badge */
        .special-offer-badge {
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

        .special-offer-badge i {
            font-size: 12px;
        }

        /* Discounted Foods Section - Special Styling */
        .discount-section {
            background: var(--discount-section-bg);
            border-radius: 32px;
            padding: 40px 30px;
            margin: 40px 0;
            position: relative;
            overflow: hidden;
            transition: background 0.3s ease;
        }

        .discount-section .section-title {
            color: #991b1b;
        }

        .discount-section .section-subtitle {
            color: #b45309;
        }

        /* Popular Section Styling */
        .popular-section {
            background: var(--popular-section-bg);
            border-radius: 32px;
            padding: 40px 30px;
            margin: 40px 0;
            position: relative;
            overflow: hidden;
            transition: background 0.3s ease;
        }

        .popular-section .section-title {
            color: #1e40af;
        }

        .popular-section .section-subtitle {
            color: #3b82f6;
        }

        .foods-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 32px;
        }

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

        /* FIXED PRICE STYLES - Using classes instead of :first-child/:last-child */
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

        .food-price .final-price,
        .food-price .regular-price {
            font-size: 28px;
            font-weight: 900;
            color: var(--primary);
        }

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

        /* Add to Cart Button */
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

        /* Features Section */
        .features {
            background: var(--feature-bg);
            margin-top: 60px;
            transition: background 0.3s ease;
            padding: 60px 0;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }

        .feature-card {
            text-align: center;
            padding: 24px;
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--card-bg);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 8px 20px rgba(13, 148, 136, 0.15);
        }

        .feature-icon i {
            font-size: 36px;
            color: #0d9488;
        }

        .feature-card h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text-primary);
        }

        .feature-card p {
            color: var(--text-secondary);
            line-height: 1.5;
        }

        /* Toast Notification */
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

        .section-title {
            text-align: center;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 16px;
            margin-top: 25px;
        }

        .section-subtitle {
            text-align: center;
            color: var(--text-secondary);
            margin-bottom: 48px;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 60px 24px;
        }

        @media (max-width: 768px) {
            .hero-slider { height: 400px; }
            .slide-content h2 { font-size: 1.8rem; }
            .slide-content p { font-size: 0.9rem; }
            .container { padding: 40px 20px; }
            .section-title { font-size: 28px; }
            .categories-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; }
            .category-card { padding: 20px 16px; }
            .category-icon { width: 60px; height: 60px; }
            .category-icon i { font-size: 28px; }
            .foods-grid { grid-template-columns: 1fr; gap: 20px; }
            .features-grid { gap: 24px; }
            .toast-notification { bottom: 16px; right: 16px; left: 16px; border-radius: 40px; }
            .discount-section, .popular-section { padding: 30px 20px; }
            .hero-logo-img, .hero-logo-icon { width: 60px; height: 60px; }
            .hero-logo-icon i { font-size: 30px; }
        }

        @media (max-width: 480px) {
            .hero-slider { height: 350px; }
            .slide-content h2 { font-size: 1.4rem; }
            .categories-grid { grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); }
            .category-card h3 { font-size: 14px; }
            .food-price .final-price,
            .food-price .regular-price { font-size: 24px; }
            .hero-logo-img, .hero-logo-icon { width: 50px; height: 50px; }
            .hero-logo-icon i { font-size: 24px; }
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

        .order-count {
            display: none;
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <div class="hero-slider">
        <!-- Shop Logo Overlay -->
        <div class="hero-logo">
            <?php if ($site_logo_hero && file_exists('../uploads/' . $site_logo_hero)): ?>
                <img src="../uploads/<?= htmlspecialchars($site_logo_hero) ?>" alt="<?= htmlspecialchars($site_name ?? 'FoodieExpress') ?>" class="hero-logo-img">
            <?php else: ?>
                <div class="hero-logo-icon">
                    <i class="fas fa-burger"></i>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="slider-container" id="sliderContainer">
            <?php foreach ($sliders as $index => $slider): ?>
                <div class="slide <?= $index === 0 ? 'active' : '' ?>" 
                     style="background-image: url('<?= htmlspecialchars($slider['image_url']) ?>');">
                    <div class="slide-overlay"></div>
                    <div class="slide-content">
                        <h2><?= htmlspecialchars($slider['title']) ?></h2>
                        <p><?= htmlspecialchars($slider['subtitle']) ?></p>
                        <a href="<?= htmlspecialchars($slider['button_link']) ?>" class="slide-btn">
                            <?= htmlspecialchars($slider['button_text']) ?> <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="slider-nav" id="sliderNav"></div>
        <div class="slider-arrow prev" id="prevSlide"><i class="fas fa-chevron-left"></i></div>
        <div class="slider-arrow next" id="nextSlide"><i class="fas fa-chevron-right"></i></div>
    </div>

    <!-- Categories Section with Images -->
    <div class="container">
        <h2 class="section-title"><?= ht('categories_title', $current_lang) ?></h2>
        <p class="section-subtitle"><?= ht('categories_subtitle', $current_lang) ?></p>
        
        <div class="categories-grid">
            <?php 
            if ($categories_result && $categories_result->num_rows > 0) {
                $categories_result->data_seek(0);
                while($category = $categories_result->fetch_assoc()): 
                    $itemCount = getFoodCountByCategory($conn, $category['id']);
            ?>
                <div class="category-card" onclick="window.location.href='menu.php?category=<?= $category['id'] ?>'">
                    <div class="category-icon">
                        <?php if (!empty($category['image'])): ?>
                            <img src="<?= htmlspecialchars($category['image']) ?>" alt="<?= htmlspecialchars($category['name']) ?>">
                        <?php else: ?>
                            <i class="fas fa-utensils"></i>
                        <?php endif; ?>
                    </div>
                    <h3><?= htmlspecialchars($category['name']) ?></h3>
                    <p><?= $itemCount ?> <?= ht('many_items', $current_lang) ?></p>
                </div>
            <?php 
                endwhile;
            } 
            ?>
        </div>
    </div>

    <!-- Popular Foods Section -->
    <div class="container">
        <div class="popular-section">
            <h2 class="section-title">
                <i class="fas fa-fire"></i> <?= ht('popular_title', $current_lang) ?>
            </h2>
            <p class="section-subtitle"><?= ht('popular_subtitle', $current_lang) ?></p>
            
            <?php if ($popular_result && $popular_result->num_rows > 0): ?>
                <div class="foods-grid" id="popularFoods">
                    <?php while($food = $popular_result->fetch_assoc()): 
                        $discount_price = $food['price'] - ($food['price'] * $food['discount'] / 100);
                        $has_discount = $food['discount'] > 0;
                        $is_favorite = in_array($food['id'], $favorite_ids);
                        $rating = round($food['rating'] ?? 0, 1);
                    ?>
                        <div class="food-card" data-food-id="<?= $food['id'] ?>" onclick="goToFoodDetail(<?= $food['id'] ?>, event)">
                            <?php if ($has_discount): ?>
                                <div class="special-offer-badge">
                                    <i class="fas fa-tag"></i>
                                    <span>-<?= $food['discount'] ?>% <?= ht('offer_badge', $current_lang) ?></span>
                                </div>
                            <?php else: ?>
                                <div class="popular-badge">
                                    <i class="fas fa-chart-line"></i>
                                    <span><?= ht('popular_badge', $current_lang) ?></span>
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
                                    <?php 
                                    $fullStars = floor($rating);
                                    $halfStar = ($rating - $fullStars) >= 0.5;
                                    for($i = 1; $i <= 5; $i++): 
                                    ?>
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
                                        <i class="fas fa-basket-shopping"></i> <?= ht('add_to_cart', $current_lang) ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-fire"></i>
                    <h3><?= ht('empty_popular', $current_lang) ?></h3>
                    <p><?= ht('empty_popular_desc', $current_lang) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Discounted Foods Section -->
    <div class="container">
        <div class="discount-section">
            <h2 class="section-title">
                <i class="fas fa-tags"></i> <?= ht('discount_title', $current_lang) ?>
            </h2>
            <p class="section-subtitle"><?= ht('discount_subtitle', $current_lang) ?></p>
            
            <?php if ($discounted_result && $discounted_result->num_rows > 0): ?>
                <div class="foods-grid" id="discountedFoods">
                    <?php while($food = $discounted_result->fetch_assoc()): 
                        $discount_price = $food['price'] - ($food['price'] * $food['discount'] / 100);
                        $is_favorite = in_array($food['id'], $favorite_ids);
                        $rating = round($food['rating'] ?? 0, 1);
                    ?>
                        <div class="food-card" data-food-id="<?= $food['id'] ?>" onclick="goToFoodDetail(<?= $food['id'] ?>, event)">
                            <div class="special-offer-badge">
                                <i class="fas fa-fire"></i>
                                <span>-<?= $food['discount'] ?>% <?= ht('offer_badge', $current_lang) ?></span>
                            </div>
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
                                    <span class="original-price">$<?= number_format($food['price'], 2) ?></span>
                                    <span class="final-price">$<?= number_format($discount_price, 2) ?></span>
                                </div>
                                <div class="food-rating">
                                    <?php 
                                    $fullStars = floor($rating);
                                    $halfStar = ($rating - $fullStars) >= 0.5;
                                    for($i = 1; $i <= 5; $i++): 
                                    ?>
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
                                        <i class="fas fa-basket-shopping"></i> <?= ht('add_to_cart', $current_lang) ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-tags"></i>
                    <h3><?= ht('empty_discount', $current_lang) ?></h3>
                    <p><?= ht('empty_discount_desc', $current_lang) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- View All Menu Button -->
    <div style="text-align: center; margin: 20px 0 40px;">
        <a href="menu.php" class="slide-btn" style="background: linear-gradient(135deg, #0d9488, #14b8a6); display: inline-flex;">
            <?= ht('view_all_menu', $current_lang) ?> <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-motorcycle"></i></div>
                    <h3><?= ht('features_fast_delivery_title', $current_lang) ?></h3>
                    <p><?= ht('features_fast_delivery_desc', $current_lang) ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-utensils"></i></div>
                    <h3><?= ht('features_variety_title', $current_lang) ?></h3>
                    <p><?= ht('features_variety_desc', $current_lang) ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-tags"></i></div>
                    <h3><?= ht('features_price_title', $current_lang) ?></h3>
                    <p><?= ht('features_price_desc', $current_lang) ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-headset"></i></div>
                    <h3><?= ht('features_support_title', $current_lang) ?></h3>
                    <p><?= ht('features_support_desc', $current_lang) ?></p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include_once 'includes/footer.php'; ?>

<script>
    // ===== SLIDER FUNCTIONALITY =====
    let currentSlide = 0;
    const slides = document.querySelectorAll('.slide');
    const dotsContainer = document.getElementById('sliderNav');
    const prevBtn = document.getElementById('prevSlide');
    const nextBtn = document.getElementById('nextSlide');
    
    function createDots() {
        if (!dotsContainer) return;
        dotsContainer.innerHTML = '';
        slides.forEach((_, index) => {
            const dot = document.createElement('div');
            dot.classList.add('slider-dot');
            if (index === currentSlide) dot.classList.add('active');
            dot.addEventListener('click', () => goToSlide(index));
            dotsContainer.appendChild(dot);
        });
    }
    
    function updateDots() {
        const dots = document.querySelectorAll('.slider-dot');
        dots.forEach((dot, index) => {
            dot.classList.toggle('active', index === currentSlide);
        });
    }
    
    function goToSlide(index) {
        if (slides.length === 0) return;
        slides[currentSlide].classList.remove('active');
        currentSlide = (index + slides.length) % slides.length;
        slides[currentSlide].classList.add('active');
        updateDots();
    }
    
    function nextSlide() { goToSlide(currentSlide + 1); }
    function prevSlide() { goToSlide(currentSlide - 1); }
    
    if (slides.length > 0) {
        createDots();
        if (prevBtn) prevBtn.addEventListener('click', prevSlide);
        if (nextBtn) nextBtn.addEventListener('click', nextSlide);
        setInterval(() => { nextSlide(); }, 5000);
    }
    
    // ===== NAVIGATION FUNCTION =====
    function goToFoodDetail(foodId, event) {
        if (event.target.closest('.add-to-cart-btn') || event.target.closest('.favorite-btn')) {
            return;
        }
        window.location.href = 'food_detail.php?id=' + foodId;
    }
    
    // ===== TOAST NOTIFICATION SYSTEM =====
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
    
    // ===== CART BADGE UPDATE =====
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
    
    // ===== TOGGLE FAVORITE =====
    function toggleFavorite(event, foodId, button) {
        if (event) {
            event.stopPropagation();
        }
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            const currentPage = window.location.href;
            const confirmMsg = '<?= $current_lang === 'en' ? 'Please login to add to favorites. Do you want to login now?' : 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទៅក្នុងបញ្ជីចូលចិត្ត។ តើអ្នកចង់ចូលប្រព័ន្ធឥឡូវនេះទេ?' ?>';
            if (confirm(confirmMsg)) {
                window.location.href = 'login.php?redirect=' + encodeURIComponent(currentPage);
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
                    button.title = '<?= $current_lang === 'en' ? 'Remove from favorites' : 'លុបចេញពីបញ្ជីចូលចិត្ត' ?>';
                } else {
                    icon.className = 'far fa-heart';
                    button.title = '<?= $current_lang === 'en' ? 'Add to favorites' : 'បន្ថែមទៅបញ្ជីចូលចិត្ត' ?>';
                }
            } else {
                showToast(data.message, 'error');
                icon.className = originalClass;
                if (data.redirect) {
                    const redirectUrl = data.redirect + '?redirect=' + encodeURIComponent(window.location.href);
                    setTimeout(() => window.location.href = redirectUrl, 2000);
                }
            }
        })
        .catch(error => {
            button.disabled = false;
            icon.className = originalClass;
            showToast('<?= $current_lang === 'en' ? 'An error occurred. Please try again.' : 'មានបញ្ហាក្នុងការដំណើរការ។ សូមព្យាយាមម្តងទៀត។' ?>', 'error');
        });
    }
    
    // ===== ADD TO CART =====
    function addToCart(event, foodId, button) {
        if (event) {
            event.stopPropagation();
        }
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            const currentPage = window.location.href;
            const confirmMsg = '<?= $current_lang === 'en' ? 'Please login to add items to cart. Do you want to login now?' : 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទំនិញទៅកន្ត្រក។ តើអ្នកចង់ចូលប្រព័ន្ធឥឡូវនេះទេ?' ?>';
            if (confirm(confirmMsg)) {
                window.location.href = 'login.php?redirect=' + encodeURIComponent(currentPage);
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
            body: 'action=add_to_cart&food_id=' + foodId + '&quantity=1'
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
                    const redirectUrl = data.redirect + '?redirect=' + encodeURIComponent(window.location.href);
                    setTimeout(() => window.location.href = redirectUrl, 2000);
                }
            }
        })
        .catch(error => {
            button.innerHTML = originalText;
            button.disabled = false;
            showToast('<?= $current_lang === 'en' ? 'An error occurred while adding to cart. Please try again.' : 'មានបញ្ហាក្នុងការបន្ថែមទំនិញ។ សូមព្យាយាមម្តងទៀត។' ?>', 'error');
        });
    }

    // ===== THEME SYNC WITH HEADER =====
    // Listen for theme changes from header and update body attribute
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });
</script>
</body>
</html>