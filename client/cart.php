<?php
// Start output buffering to prevent header issues
ob_start();
session_start(); // Start session at the beginning

// Include database connection for all cases
include("../database/db.php");

// Check if database connection exists
if (!$conn) {
    die("Database connection failed");
}

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Cart page translations
$cart_translations = [
    'km' => [
        'page_title' => 'កន្ត្រកទំនិញ',
        'hero_title' => 'កន្ត្រកទំនិញ',
        'hero_subtitle' => 'ពិនិត្យមើលទំនិញរបស់អ្នក និងបញ្ជាក់ការបញ្ជាទិញ',
        'empty_cart_title' => 'កន្ត្រករបស់អ្នកនៅទទេ',
        'empty_cart_message' => 'ទំនិញដែលអ្នកបន្ថែមនឹងបង្ហាញនៅទីនេះ',
        'empty_cart_button' => 'ចាប់ផ្តើមបញ្ជាទិញ',
        'cart_items' => 'ទំនិញក្នុងកន្ត្រក',
        'clear_cart' => 'លុបទាំងអស់',
        'clear_cart_confirm' => 'តើអ្នកពិតជាចង់លុបទំនិញទាំងអស់មែនទេ?',
        'remove_item_confirm' => 'តើអ្នកចង់លុប',
        'remove_from_cart' => 'ចេញពីកន្ត្រកមែនទេ?',
        'remove' => 'លុប',
        'sugar' => 'ស្ករ',
        'discount' => 'បញ្ចុះ',
        'update_success' => 'បានធ្វើបច្ចុប្បន្នភាពចំនួនទំនិញដោយជោគជ័យ!',
        'remove_success' => 'បានលុបទំនិញចេញពីកន្ត្រកដោយជោគជ័យ!',
        'clear_cart_success' => 'បានលុបទំនិញទាំងអស់ចេញពីកន្ត្រក!',
        'coupon_applied' => 'បានអនុវត្តកូដបញ្ចុះតម្លៃ',
        'coupon_invalid' => 'កូដបញ្ចុះតម្លៃមិនត្រឹមត្រូវ! សូមសាកល្បង WELCOME20 ឬ FREESHIP',
        'coupon_removed' => 'បានលុបកូដបញ្ចុះតម្លៃដោយជោគជ័យ!',
        'coupon_placeholder' => 'បញ្ចូលកូដបញ្ចុះតម្លៃ',
        'apply_coupon' => 'អនុវត្ត',
        'coupon_used' => 'បានប្រើកូដ',
        'coupon_remove' => 'លុប',
        'coupon_try' => 'សាកល្បងកូដ: WELCOME20 (20%) ឬ FREESHIP (ដឹកជញ្ជូនឥតគិតថ្លៃ)',
        'summary_title' => 'សង្ខេបការបញ្ជាទិញ',
        'subtotal' => 'ទឹកប្រាក់សរុប',
        'delivery_fee' => 'ថ្លៃដឹកជញ្ជូន',
        'free_shipping' => 'ឥតគិតថ្លៃ',
        'total' => 'សរុបត្រូវបង់',
        'checkout' => 'បន្តការបញ្ជាទិញ',
        'continue_shopping' => 'បន្តការដើរទិញទំនិញ',
        'update_error' => 'មានបញ្ហាក្នុងការធ្វើបច្ចុប្បន្នភាពបរិមាណ',
    ],
    'en' => [
        'page_title' => 'Shopping Cart',
        'hero_title' => 'Shopping Cart',
        'hero_subtitle' => 'Review your items and confirm your order',
        'empty_cart_title' => 'Your cart is empty',
        'empty_cart_message' => 'Items you add will appear here',
        'empty_cart_button' => 'Start Ordering',
        'cart_items' => 'Items in Cart',
        'clear_cart' => 'Clear All',
        'clear_cart_confirm' => 'Are you sure you want to remove all items?',
        'remove_item_confirm' => 'Are you sure you want to remove',
        'remove_from_cart' => 'from cart?',
        'remove' => 'Remove',
        'sugar' => 'Sugar',
        'discount' => 'Discount',
        'update_success' => 'Cart quantity updated successfully!',
        'remove_success' => 'Item removed from cart successfully!',
        'clear_cart_success' => 'All items removed from cart!',
        'coupon_applied' => 'Coupon code applied successfully',
        'coupon_invalid' => 'Invalid coupon code! Try WELCOME20 or FREESHIP',
        'coupon_removed' => 'Coupon code removed successfully!',
        'coupon_placeholder' => 'Enter coupon code',
        'apply_coupon' => 'Apply',
        'coupon_used' => 'Coupon used',
        'coupon_remove' => 'Remove',
        'coupon_try' => 'Try codes: WELCOME20 (20% off) or FREESHIP (Free delivery)',
        'summary_title' => 'Order Summary',
        'subtotal' => 'Subtotal',
        'delivery_fee' => 'Delivery Fee',
        'free_shipping' => 'Free',
        'total' => 'Total',
        'checkout' => 'Proceed to Checkout',
        'continue_shopping' => 'Continue Shopping',
        'update_error' => 'Failed to update quantity',
    ]
];

// Helper function for cart translation
function ct($key, $lang) {
    global $cart_translations;
    return isset($cart_translations[$lang][$key]) ? $cart_translations[$lang][$key] : $cart_translations['km'][$key];
}

// Handle POST requests for form submissions (non-AJAX)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    
    // Update cart quantity
    if (isset($_POST['update_cart'])) {
        $cart_id = (int)$_POST['cart_id'];
        $quantity = max(1, (int)$_POST['quantity']);
        
        $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $update_stmt->bind_param("iii", $quantity, $cart_id, $_SESSION['user_id']);
        $update_stmt->execute();
        $update_stmt->close();
        
        $_SESSION['success_message'] = ct('update_success', $current_lang);
        header("Location: cart.php");
        exit;
    }
    
    // Remove single item
    if (isset($_POST['remove_item'])) {
        $cart_id = (int)$_POST['cart_id'];
        
        $delete_stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $delete_stmt->bind_param("ii", $cart_id, $_SESSION['user_id']);
        $delete_stmt->execute();
        $delete_stmt->close();
        
        $_SESSION['success_message'] = ct('remove_success', $current_lang);
        header("Location: cart.php");
        exit;
    }
    
    // Clear entire cart
    if (isset($_POST['clear_cart'])) {
        $clear_stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $clear_stmt->bind_param("i", $_SESSION['user_id']);
        $clear_stmt->execute();
        $clear_stmt->close();
        
        $_SESSION['warning_message'] = ct('clear_cart_success', $current_lang);
        header("Location: cart.php");
        exit;
    }
    
    // Apply coupon
    if (isset($_POST['apply_coupon'])) {
        $coupon_code = trim($_POST['coupon_code']);
        
        if ($coupon_code == 'WELCOME20') {
            $_SESSION['coupon_discount'] = 20;
            $_SESSION['coupon_code'] = $coupon_code;
            $_SESSION['success_message'] = ct('coupon_applied', $current_lang) . " WELCOME20 (20% " . ct('discount', $current_lang) . ")!";
        } elseif ($coupon_code == 'FREESHIP') {
            $_SESSION['free_shipping'] = true;
            $_SESSION['coupon_code'] = $coupon_code;
            $_SESSION['success_message'] = ct('coupon_applied', $current_lang) . " FREESHIP (" . ct('free_shipping', $current_lang) . " " . ct('delivery_fee', $current_lang) . ")!";
        } else {
            $_SESSION['error_message'] = ct('coupon_invalid', $current_lang);
        }
        
        header("Location: cart.php");
        exit;
    }
    
    // Remove coupon
    if (isset($_POST['remove_coupon'])) {
        unset($_SESSION['coupon_discount']);
        unset($_SESSION['free_shipping']);
        unset($_SESSION['coupon_code']);
        $_SESSION['info_message'] = ct('coupon_removed', $current_lang);
        header("Location: cart.php");
        exit;
    }
}

// Handle AJAX requests for cart operations
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    // Add to cart AJAX with size and sugar support
    if (isset($_POST['action']) && $_POST['action'] == 'add_to_cart') {
        $food_id = (int)$_POST['food_id'];
        $quantity = max(1, (int)$_POST['quantity']);
        $user_id = $_SESSION['user_id'];
        
        $size_id = isset($_POST['size_id']) && !empty($_POST['size_id']) ? (int)$_POST['size_id'] : 0;
        $size_name = isset($_POST['size_name']) ? trim($_POST['size_name']) : null;
        $sugar_id = isset($_POST['sugar_id']) && !empty($_POST['sugar_id']) ? (int)$_POST['sugar_id'] : 0;
        $sugar_name = isset($_POST['sugar_name']) ? trim($_POST['sugar_name']) : null;
        
        $size_id_db = $size_id > 0 ? $size_id : null;
        $sugar_id_db = $sugar_id > 0 ? $sugar_id : null;
        
        if ($food_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'សូមជ្រើសរើសមុខម្ហូប']);
            exit;
        }
        
        $food_check = $conn->prepare("SELECT id, name, price, discount, status, has_size_options, has_sugar_options FROM foods WHERE id = ?");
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
        
        if ($size_id > 0 && $food['has_size_options']) {
            $size_query = $conn->prepare("SELECT price_adjustment FROM size WHERE id = ? AND food_id = ?");
            $size_query->bind_param("ii", $size_id, $food_id);
            $size_query->execute();
            $size_result = $size_query->get_result();
            if ($size_row = $size_result->fetch_assoc()) {
                $final_price += $size_row['price_adjustment'];
            }
            $size_query->close();
        }
        
        if ($size_id_db === null && $sugar_id_db === null) {
            $check_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND food_id = ? AND size_id IS NULL AND sugar_id IS NULL");
            $check_cart->bind_param("ii", $user_id, $food_id);
        } elseif ($size_id_db === null) {
            $check_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND food_id = ? AND size_id IS NULL AND sugar_id = ?");
            $check_cart->bind_param("iii", $user_id, $food_id, $sugar_id_db);
        } elseif ($sugar_id_db === null) {
            $check_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND food_id = ? AND size_id = ? AND sugar_id IS NULL");
            $check_cart->bind_param("iii", $user_id, $food_id, $size_id_db);
        } else {
            $check_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND food_id = ? AND size_id = ? AND sugar_id = ?");
            $check_cart->bind_param("iiii", $user_id, $food_id, $size_id_db, $sugar_id_db);
        }
        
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
            if ($size_id_db === null && $sugar_id_db === null) {
                $insert_cart = $conn->prepare("INSERT INTO cart (user_id, food_id, quantity, price, size_id, size_name, sugar_id, sugar_name) VALUES (?, ?, ?, ?, NULL, ?, NULL, ?)");
                $insert_cart->bind_param("iiidss", $user_id, $food_id, $quantity, $final_price, $size_name, $sugar_name);
            } elseif ($size_id_db === null) {
                $insert_cart = $conn->prepare("INSERT INTO cart (user_id, food_id, quantity, price, size_id, size_name, sugar_id, sugar_name) VALUES (?, ?, ?, ?, NULL, ?, ?, ?)");
                $insert_cart->bind_param("iiidiss", $user_id, $food_id, $quantity, $final_price, $size_name, $sugar_id_db, $sugar_name);
            } elseif ($sugar_id_db === null) {
                $insert_cart = $conn->prepare("INSERT INTO cart (user_id, food_id, quantity, price, size_id, size_name, sugar_id, sugar_name) VALUES (?, ?, ?, ?, ?, ?, NULL, ?)");
                $insert_cart->bind_param("iiidiis", $user_id, $food_id, $quantity, $final_price, $size_id_db, $size_name, $sugar_name);
            } else {
                $insert_cart = $conn->prepare("INSERT INTO cart (user_id, food_id, quantity, price, size_id, size_name, sugar_id, sugar_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $insert_cart->bind_param("iiidiisi", $user_id, $food_id, $quantity, $final_price, $size_id_db, $size_name, $sugar_id_db, $sugar_name);
            }
            
            if ($insert_cart->execute()) {
                $message = 'បានបន្ថែម ' . $food['name'] . ' ទៅកន្ត្រកដោយជោគជ័យ';
            } else {
                echo json_encode(['success' => false, 'message' => 'មានបញ្ហាក្នុងការបន្ថែមទំនិញ: ' . $conn->error]);
                exit;
            }
            $insert_cart->close();
        }
        $food_check->close();
        $check_cart->close();
        
        $cart_count_query = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $cart_count_query->bind_param("i", $user_id);
        $cart_count_query->execute();
        $count_result = $cart_count_query->get_result();
        $cart_total = $count_result->fetch_assoc();
        $cart_count_query->close();
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'cart_count' => $cart_total['total'] ?? 0
        ]);
        exit;
    }
    
    // Update cart quantity AJAX
    if (isset($_POST['action']) && $_POST['action'] == 'update_cart') {
        $cart_id = (int)$_POST['cart_id'];
        $quantity = max(1, (int)$_POST['quantity']);
        $user_id = $_SESSION['user_id'];
        
        // First, update the quantity
        $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $update->bind_param("iii", $quantity, $cart_id, $user_id);
        
        if (!$update->execute()) {
            echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $conn->error]);
            $update->close();
            exit;
        }
        $update->close();
        
        // Get the updated cart item with price calculation
        $item_query = $conn->prepare("
            SELECT 
                c.quantity,
                (f.price - (f.price * f.discount / 100) + COALESCE(s.price_adjustment, 0)) as unit_price
            FROM cart c 
            JOIN foods f ON c.food_id = f.id 
            LEFT JOIN size s ON c.size_id = s.id
            WHERE c.id = ? AND c.user_id = ?
        ");
        $item_query->bind_param("ii", $cart_id, $user_id);
        $item_query->execute();
        $item_result = $item_query->get_result();
        $item_data = $item_result->fetch_assoc();
        
        if (!$item_data) {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
            $item_query->close();
            exit;
        }
        
        $new_total = $item_data['unit_price'] * $quantity;
        $item_query->close();
        
        // Get new subtotal for all items
        $subtotal_query = $conn->prepare("
            SELECT SUM(
                (f.price - (f.price * f.discount / 100) + COALESCE(s.price_adjustment, 0)) * c.quantity
            ) as subtotal 
            FROM cart c 
            JOIN foods f ON c.food_id = f.id 
            LEFT JOIN size s ON c.size_id = s.id
            WHERE c.user_id = ?
        ");
        $subtotal_query->bind_param("i", $user_id);
        $subtotal_query->execute();
        $subtotal_result = $subtotal_query->get_result();
        $subtotal_data = $subtotal_result->fetch_assoc();
        $new_subtotal = $subtotal_data['subtotal'] ?? 0;
        $subtotal_query->close();
        
        // Get updated cart count
        $cart_count_query = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $cart_count_query->bind_param("i", $user_id);
        $cart_count_query->execute();
        $count_result = $cart_count_query->get_result();
        $cart_total = $count_result->fetch_assoc();
        $cart_count_query->close();
        
        echo json_encode([
            'success' => true, 
            'new_total' => $new_total,
            'new_subtotal' => $new_subtotal,
            'cart_count' => $cart_total['total'] ?? 0
        ]);
        exit;
    }
    
    // Remove cart item AJAX
    if (isset($_POST['action']) && $_POST['action'] == 'remove_item') {
        $cart_id = (int)$_POST['cart_id'];
        $user_id = $_SESSION['user_id'];
        
        $delete = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $delete->bind_param("ii", $cart_id, $user_id);
        
        if ($delete->execute()) {
            // Get updated cart count
            $cart_count_query = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
            $cart_count_query->bind_param("i", $user_id);
            $cart_count_query->execute();
            $count_result = $cart_count_query->get_result();
            $cart_total = $count_result->fetch_assoc();
            $cart_count_query->close();
            
            echo json_encode([
                'success' => true,
                'cart_count' => $cart_total['total'] ?? 0
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Delete failed']);
        }
        $delete->close();
        exit;
    }
    
    // Get cart count AJAX
    if (isset($_POST['action']) && $_POST['action'] == 'get_cart_count') {
        $user_id = $_SESSION['user_id'];
        $count_query = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $count_query->bind_param("i", $user_id);
        $count_query->execute();
        $count_result = $count_query->get_result();
        $cart_total = $count_result->fetch_assoc();
        $count_query->close();
        
        echo json_encode(['cart_count' => $cart_total['total'] ?? 0]);
        exit;
    }
    
    // Get cart totals AJAX (for recalculating after deletion)
    if (isset($_POST['action']) && $_POST['action'] == 'get_cart_totals') {
        $user_id = $_SESSION['user_id'];
        
        // Get subtotal with all calculations
        $subtotal_query = $conn->prepare("
            SELECT SUM(
                (f.price - (f.price * f.discount / 100) + COALESCE(s.price_adjustment, 0)) * c.quantity
            ) as subtotal 
            FROM cart c 
            JOIN foods f ON c.food_id = f.id 
            LEFT JOIN size s ON c.size_id = s.id
            WHERE c.user_id = ?
        ");
        $subtotal_query->bind_param("i", $user_id);
        $subtotal_query->execute();
        $subtotal_result = $subtotal_query->get_result();
        $subtotal_data = $subtotal_result->fetch_assoc();
        $subtotal = $subtotal_data['subtotal'] ?? 0;
        $subtotal_query->close();
        
        // Calculate discount if coupon applied
        $discount_amount = 0;
        if (isset($_SESSION['coupon_discount'])) {
            $discount_amount = $subtotal * ($_SESSION['coupon_discount'] / 100);
        }
        
        // Calculate delivery fee
        $delivery_fee = 0.25;
        $free_shipping = isset($_SESSION['free_shipping']) && $_SESSION['free_shipping'] === true;
        $delivery_charge = $free_shipping ? 0 : $delivery_fee;
        
        $total = $subtotal - $discount_amount + $delivery_charge;
        
        echo json_encode([
            'success' => true,
            'subtotal' => $subtotal,
            'discount_amount' => $discount_amount,
            'delivery_charge' => $delivery_charge,
            'total' => $total,
            'free_shipping' => $free_shipping
        ]);
        exit;
    }
    
    // Clear cart AJAX
    if (isset($_POST['action']) && $_POST['action'] == 'clear_cart') {
        $user_id = $_SESSION['user_id'];
        
        $clear_stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $clear_stmt->bind_param("i", $user_id);
        $success = $clear_stmt->execute();
        $clear_stmt->close();
        
        echo json_encode(['success' => $success, 'cart_count' => 0]);
        exit;
    }
}

// Now include the header after all redirects are handled
include_once 'includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get cart items with size and sugar options
$cart_query = "SELECT 
                c.id as cart_id, 
                c.quantity, 
                c.price as cart_price,
                IFNULL(c.size_id, 0) as size_id,
                c.size_name,
                IFNULL(c.sugar_id, 0) as sugar_id,
                c.sugar_name,
                f.* 
               FROM cart c 
               JOIN foods f ON c.food_id = f.id 
               WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_query);
$cart_stmt->bind_param("i", $_SESSION['user_id']);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

$cart_items = [];
$subtotal = 0;

while ($item = $cart_result->fetch_assoc()) {
    $discount_percent = $item['discount'] ?? 0;
    $original_price = $item['price'];
    $discounted_price = $original_price - ($original_price * $discount_percent / 100);
    
    $size_adjustment = 0;
    if ($item['size_id'] > 0) {
        $size_query = $conn->prepare("SELECT price_adjustment FROM size WHERE id = ?");
        $size_query->bind_param("i", $item['size_id']);
        $size_query->execute();
        $size_result = $size_query->get_result();
        if ($size_row = $size_result->fetch_assoc()) {
            $size_adjustment = $size_row['price_adjustment'];
            $discounted_price += $size_adjustment;
        }
        $size_query->close();
    }
    
    $item_total = $discounted_price * $item['quantity'];
    
    $cart_items[] = [
        'cart_id' => $item['cart_id'],
        'food_id' => $item['id'],
        'name' => $item['name'],
        'image' => $item['image'],
        'original_price' => $original_price,
        'discounted_price' => $discounted_price,
        'discount' => $discount_percent,
        'size_id' => $item['size_id'],
        'size_name' => $item['size_name'],
        'sugar_id' => $item['sugar_id'],
        'sugar_name' => $item['sugar_name'],
        'size_adjustment' => $size_adjustment,
        'quantity' => $item['quantity'],
        'total' => $item_total
    ];
    $subtotal += $item_total;
}
$cart_stmt->close();

// Calculate totals
$delivery_fee = 0.25;
$discount_amount = 0;

if (isset($_SESSION['coupon_discount'])) {
    $discount_amount = $subtotal * ($_SESSION['coupon_discount'] / 100);
}

$free_shipping = isset($_SESSION['free_shipping']) && $_SESSION['free_shipping'] === true;
$delivery_charge = $free_shipping ? 0 : $delivery_fee;

$total = $subtotal - $discount_amount + $delivery_charge;
$cart_count = count($cart_items);

// Get current time greeting based on language
date_default_timezone_set('Asia/Phnom_Penh');
$current_hour = date('H');
if ($current_lang === 'en') {
    if ($current_hour < 12) {
        $greeting = "Good Morning";
        $greeting_icon = "cloud-sun";
    } elseif ($current_hour < 18) {
        $greeting = "Good Afternoon";
        $greeting_icon = "sun";
    } else {
        $greeting = "Good Evening";
        $greeting_icon = "moon";
    }
} else {
    if ($current_hour < 12) {
        $greeting = "អរុណសួស្តី";
        $greeting_icon = "cloud-sun";
    } elseif ($current_hour < 18) {
        $greeting = "ទិវាសួស្តី";
        $greeting_icon = "sun";
    } else {
        $greeting = "សាយ័ណ្ហសួស្តី";
        $greeting_icon = "moon";
    }
}

$site_name = isset($site_name) ? $site_name : 'Food System';

$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
$warning_message = isset($_SESSION['warning_message']) ? $_SESSION['warning_message'] : '';
$info_message = isset($_SESSION['info_message']) ? $_SESSION['info_message'] : '';

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
unset($_SESSION['warning_message']);
unset($_SESSION['info_message']);

// Get current theme from cookie (set by header)
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= ct('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?></title>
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
            --hero-bg-start: #0a0f1e;
            --hero-bg-mid: #121826;
            --hero-bg-end: #1a1f2e;
            --hero-text: #a0a8c0;
            --alert-success-bg: #d1fae5;
            --alert-success-text: #059669;
            --alert-error-bg: #fee2e2;
            --alert-error-text: #dc2626;
            --alert-warning-bg: #fef3c7;
            --alert-warning-text: #d97706;
            --alert-info-bg: #dbeafe;
            --alert-info-text: #2563eb;
            --option-badge-bg: #f1f5f9;
            --option-badge-text: #475569;
            --border-color: #e2e8f0;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 2px 12px rgba(0, 0, 0, 0.05);
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: #1e293b;
            --card-border: #334155;
            --hero-bg-start: #0f172a;
            --hero-bg-mid: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #94a3b8;
            --alert-success-bg: #064e3b;
            --alert-success-text: #34d399;
            --alert-error-bg: #7f1d1d;
            --alert-error-text: #f87171;
            --alert-warning-bg: #78350f;
            --alert-warning-text: #fbbf24;
            --alert-info-bg: #1e3a8a;
            --alert-info-text: #60a5fa;
            --option-badge-bg: #334155;
            --option-badge-text: #cbd5e1;
            --border-color: #334155;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.2);
            --shadow-md: 0 2px 12px rgba(0, 0, 0, 0.2);
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .cart-item-name,
        html[lang="en"] .checkout-btn,
        html[lang="en"] .continue-shopping {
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        .alert-container {
            position: fixed;
            top: 90px;
            right: 20px;
            left: auto;
            z-index: 9999;
            max-width: 400px;
            width: 100%;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInRight 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            position: relative;
            cursor: pointer;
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

        .alert-warning {
            background: var(--alert-warning-bg);
            color: var(--alert-warning-text);
            border-left: 4px solid #f59e0b;
        }

        .alert-info {
            background: var(--alert-info-bg);
            color: var(--alert-info-text);
            border-left: 4px solid #3b82f6;
        }

        .alert i {
            font-size: 20px;
        }

        .alert-content {
            flex: 1;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-close {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: inherit;
            opacity: 0.6;
            transition: opacity 0.2s;
        }

        .alert-close:hover {
            opacity: 1;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .cart-wrapper {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 30px;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        .cart-items {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 20px;
        }

        .cart-header h2 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .clear-cart {
            background: none;
            border: none;
            color: #ef4444;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .clear-cart:hover {
            color: #dc2626;
        }

        .cart-item {
            display: flex;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item-image {
            width: 100px;
            height: 100px;
            border-radius: 16px;
            object-fit: cover;
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-name {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--text-primary);
        }

        .cart-item-options {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 8px 0;
        }

        .option-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            background: var(--option-badge-bg);
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
            color: var(--option-badge-text);
        }

        .option-badge i {
            font-size: 10px;
            color: #14b8a6;
        }

        .cart-item-price {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .cart-item-price span {
            text-decoration: line-through;
            margin-right: 8px;
        }

        .cart-item-discount {
            color: #10b981;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .quantity-btn {
            width: 32px;
            height: 32px;
            background: var(--option-badge-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: inherit;
            color: var(--text-primary);
        }

        .quantity-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .quantity-btn:hover:not(:disabled) {
            background: var(--card-border);
        }

        .quantity-input {
            width: 50px;
            text-align: center;
            padding: 6px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-family: inherit;
            background: var(--card-bg);
            color: var(--text-primary);
        }

        .remove-item {
            background: none;
            border: none;
            color: #ef4444;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .remove-item:hover {
            color: #dc2626;
        }

        .cart-item-total {
            text-align: right;
            min-width: 100px;
        }

        .cart-item-total .total-price {
            font-size: 18px;
            font-weight: 700;
            color: #0d9488;
        }

        .cart-summary {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 100px;
            border: 1px solid var(--card-border);
        }

        .cart-summary h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 16px;
            font-size: 15px;
            color: var(--text-primary);
        }

        .summary-row.total {
            font-size: 20px;
            font-weight: 700;
            color: #0d9488;
            padding-top: 16px;
            border-top: 2px solid var(--border-color);
            margin-top: 16px;
        }

        .coupon-section {
            margin: 20px 0;
            padding: 16px 0;
            border-top: 1px solid var(--border-color);
            border-bottom: 1px solid var(--border-color);
        }

        .coupon-input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .coupon-input {
            flex: 1;
            padding: 10px 14px;
            border: 1px solid var(--border-color);
            border-radius: 40px;
            font-family: inherit;
            background: var(--card-bg);
            color: var(--text-primary);
        }

        .coupon-btn {
            padding: 10px 20px;
            background: #0d9488;
            border: none;
            border-radius: 40px;
            color: white;
            cursor: pointer;
            font-family: inherit;
        }

        .coupon-info {
            font-size: 12px;
            color: #10b981;
            margin-top: 8px;
        }

        .remove-coupon {
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', sans-serif;
            color: #ef4444;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 12px;
            margin-left: 10px;
        }

        .checkout-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(13, 148, 136, 0.3);
        }

        .continue-shopping {
            display: block;
            text-align: center;
            color: #14b8a6;
            text-decoration: none;
            margin-top: 16px;
        }

        .empty-cart {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--card-border);
            margin-top: 40px;
            margin-bottom: 40px;
        }

        .empty-cart i {
            font-size: 80px;
            color: var(--text-secondary);
            margin-bottom: 24px;
        }

        .empty-cart h3 {
            font-size: 24px;
            margin-bottom: 12px;
            color: var(--text-primary);
        }

        .empty-cart p {
            color: var(--text-secondary);
            margin-bottom: 24px;
        }

        .shop-now-btn {
            display: inline-block;
            padding: 14px 32px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .shop-now-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(13, 148, 136, 0.3);
        }

        @media (max-width: 900px) {
            .cart-wrapper {
                grid-template-columns: 1fr;
            }
            .cart-summary {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .cart-item {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            .cart-item-actions {
                justify-content: center;
            }
            .cart-item-total {
                text-align: center;
            }
            .page-hero h1 {
                font-size: 28px;
            }
            .container {
                padding: 24px 16px;
            }
            .alert-container {
                top: 70px;
                right: 10px;
                left: 10px;
                max-width: none;
            }
            .cart-item-options {
                justify-content: center;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <div class="alert-container" id="alertContainer"></div>

    <section class="page-hero">
        <div class="hero-badge">
            <?= $greeting ?>!
        </div>
        <h1><i class="fas fa-basket-shopping"></i> <?= ct('hero_title', $current_lang) ?></h1>
        <p><?= ct('hero_subtitle', $current_lang) ?></p>
    </section>

    <div class="container">
        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-basket-shopping"></i>
                <h3><?= ct('empty_cart_title', $current_lang) ?></h3>
                <p><?= ct('empty_cart_message', $current_lang) ?></p>
                <a href="menu.php" class="shop-now-btn"><?= ct('empty_cart_button', $current_lang) ?></a>
            </div>
        <?php else: ?>
            <div class="cart-wrapper">
                <div class="cart-items">
                    <div class="cart-header">
                        <h2><i class="fas fa-list"></i> <?= ct('cart_items', $current_lang) ?> (<span id="cartItemCount"><?= count($cart_items) ?></span>)</h2>
                        <button type="button" onclick="clearCart()" class="clear-cart">
                            <i class="fas fa-trash-alt"></i> <?= ct('clear_cart', $current_lang) ?>
                        </button>
                    </div>
                    
                    <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item" data-cart-id="<?= $item['cart_id'] ?>">
                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-image" onerror="this.src='https://placehold.co/100x100?text=Food'">
                        
                        <div class="cart-item-details">
                            <h3 class="cart-item-name"><?= htmlspecialchars($item['name']) ?></h3>
                            
                            <div class="cart-item-options">
                                <?php if ($item['size_name']): ?>
                                    <span class="option-badge">
                                        <i class="fas fa-expand-alt"></i> <?= htmlspecialchars($item['size_name']) ?>
                                        <?php if ($item['size_adjustment'] > 0): ?>
                                            <span style="color: #ef4444;">(+$<?= number_format($item['size_adjustment'], 2) ?>)</span>
                                        <?php elseif ($item['size_adjustment'] < 0): ?>
                                            <span style="color: #10b981;">(-$<?= number_format(abs($item['size_adjustment']), 2) ?>)</span>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($item['sugar_name']): ?>
                                    <span class="option-badge">
                                        <i class="fas fa-cube"></i> <?= ct('sugar', $current_lang) ?> <?= htmlspecialchars($item['sugar_name']) ?>%
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="cart-item-price">
                                <?php if ($item['discount'] > 0): ?>
                                    <span>$<?= number_format($item['original_price'], 2) ?></span>
                                    $<?= number_format($item['discounted_price'], 2) ?>
                                <?php else: ?>
                                    $<?= number_format($item['original_price'], 2) ?>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($item['discount'] > 0): ?>
                                <div class="cart-item-discount">
                                    <i class="fas fa-tag"></i> <?= ct('discount', $current_lang) ?> <?= $item['discount'] ?>%
                                </div>
                            <?php endif; ?>
                            
                            <div class="cart-item-actions">
                                <div class="quantity-control">
                                    <button type="button" class="quantity-btn" data-action="decrease" data-cart-id="<?= $item['cart_id'] ?>" data-current-qty="<?= $item['quantity'] ?>">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <span class="quantity-input" id="qty_<?= $item['cart_id'] ?>"><?= $item['quantity'] ?></span>
                                    <button type="button" class="quantity-btn" data-action="increase" data-cart-id="<?= $item['cart_id'] ?>" data-current-qty="<?= $item['quantity'] ?>">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                                
                                <button type="button" class="remove-item" onclick="removeCartItem(<?= $item['cart_id'] ?>, this)">
                                    <i class="fas fa-trash"></i> <?= ct('remove', $current_lang) ?>
                                </button>
                            </div>
                        </div>
                        
                        <div class="cart-item-total">
                            <div class="total-price" id="total_<?= $item['cart_id'] ?>">$<?= number_format($item['total'], 2) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <h3><i class="fas fa-calculator"></i> <?= ct('summary_title', $current_lang) ?></h3>
                    
                    <div class="summary-row">
                        <span><?= ct('subtotal', $current_lang) ?></span>
                        <span id="subtotal_amount">$<?= number_format($subtotal, 2) ?></span>
                    </div>
                    
                    <?php if ($discount_amount > 0): ?>
                    <div class="summary-row" id="discount_row">
                        <span><?= ct('discount', $current_lang) ?> (<?= $_SESSION['coupon_discount'] ?>%)</span>
                        <span style="color: #10b981;" id="discount_amount">-$<?= number_format($discount_amount, 2) ?></span>
                    </div>
                    <?php else: ?>
                    <div class="summary-row" id="discount_row" style="display: none;">
                        <span><?= ct('discount', $current_lang) ?></span>
                        <span style="color: #10b981;" id="discount_amount">-$0.00</span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row">
                        <span><?= ct('delivery_fee', $current_lang) ?></span>
                        <span id="delivery_fee"><?= $free_shipping ? '<span style="color: #10b981;"><i class="fas fa-gift"></i> ' . ct('free_shipping', $current_lang) . '</span>' : '$' . number_format($delivery_charge, 2) ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span><?= ct('total', $current_lang) ?></span>
                        <span id="total_amount">$<?= number_format($total, 2) ?></span>
                    </div>
                    
                    <div class="coupon-section">
                        <form method="POST" id="couponForm">
                            <div class="coupon-input-group">
                                <input type="text" name="coupon_code" id="coupon_code" class="coupon-input" placeholder="<?= ct('coupon_placeholder', $current_lang) ?>" <?= isset($_SESSION['coupon_code']) ? 'disabled' : '' ?>>
                                <button type="submit" name="apply_coupon" class="coupon-btn" <?= isset($_SESSION['coupon_code']) ? 'disabled' : '' ?>>
                                    <i class="fas fa-ticket-alt"></i> <?= ct('apply_coupon', $current_lang) ?>
                                </button>
                            </div>
                        </form>
                        
                        <?php if (isset($_SESSION['coupon_code'])): ?>
                            <div class="coupon-info">
                                <i class="fas fa-check-circle"></i> <?= ct('coupon_used', $current_lang) ?>: <strong><?= $_SESSION['coupon_code'] ?></strong>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="remove_coupon" class="remove-coupon">
                                        <i class="fas fa-times"></i> <?= ct('coupon_remove', $current_lang) ?>
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="coupon-info">
                                <i class="fas fa-info-circle"></i> <?= ct('coupon_try', $current_lang) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <a href="checkout.php" class="checkout-btn">
                        <i class="fas fa-arrow-right"></i> <?= ct('checkout', $current_lang) ?>
                    </a>
                    
                    <a href="menu.php" class="continue-shopping">
                        <i class="fas fa-arrow-left"></i> <?= ct('continue_shopping', $current_lang) ?>
                    </a>
                </div>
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

    function showAlert(message, type = 'success', autoHide = true) {
        const alertContainer = document.getElementById('alertContainer');
        if (!alertContainer) return;
        
        const alertId = 'alert_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.id = alertId;
        alertDiv.innerHTML = `
            <i class="fas ${icons[type] || 'fa-bell'}"></i>
            <div class="alert-content">${message}</div>
            <button class="alert-close" onclick="closeAlert('${alertId}')">&times;</button>
        `;
        
        alertDiv.addEventListener('click', function(e) {
            if (e.target !== alertDiv && !e.target.classList.contains('alert-close')) {
                closeAlert(alertId);
            }
        });
        
        alertContainer.appendChild(alertDiv);
        
        if (autoHide) {
            setTimeout(() => {
                closeAlert(alertId);
            }, 5000);
        }
    }
    
    function closeAlert(alertId) {
        const alertElement = document.getElementById(alertId);
        if (alertElement) {
            alertElement.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => {
                alertElement.remove();
            }, 300);
        }
    }
    
    // Function to update header cart badge
    function updateHeaderCartBadge(count) {
        // Try to find cart badge in header by different possible selectors
        const cartBadge = document.getElementById('cartBadge');
        if (cartBadge) {
            if (count > 0) {
                cartBadge.textContent = count;
                cartBadge.style.display = 'inline-block';
            } else {
                cartBadge.textContent = '0';
                cartBadge.style.display = 'inline-block';
            }
        }
        
        // Also try other common selectors
        const cartBadges = document.querySelectorAll('.cart-badge, .cart-count, .badge');
        cartBadges.forEach(badge => {
            if (badge.id !== 'cartBadge') {
                badge.textContent = count;
                if (count == 0) {
                    badge.style.display = 'none';
                } else {
                    badge.style.display = 'inline-flex';
                }
            }
        });
        
        // Dispatch custom event for header to listen to
        window.dispatchEvent(new CustomEvent('cartCountUpdated', { 
            detail: { count: count } 
        }));
    }
    
    // Function to get current cart count from server
    async function refreshCartCount() {
        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'action=get_cart_count'
            });
            
            const data = await response.json();
            if (data.cart_count !== undefined) {
                updateHeaderCartBadge(data.cart_count);
                // Also update the cart item count on page
                const cartItemCountSpan = document.getElementById('cartItemCount');
                if (cartItemCountSpan) {
                    cartItemCountSpan.textContent = data.cart_count;
                }
                return data.cart_count;
            }
        } catch (error) {
            console.error('Error refreshing cart count:', error);
        }
        return 0;
    }
    
    // Function to update quantity
    async function updateQuantity(cartId, newQuantity, button) {
        if (newQuantity < 1) return false;
        
        button.disabled = true;
        const originalIcon = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-pulse"></i>';
        
        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `action=update_cart&cart_id=${cartId}&quantity=${newQuantity}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update quantity display
                const qtySpan = document.getElementById(`qty_${cartId}`);
                if (qtySpan) {
                    qtySpan.textContent = newQuantity;
                }
                
                // Update item total
                const itemTotalElement = document.getElementById(`total_${cartId}`);
                if (itemTotalElement && data.new_total) {
                    itemTotalElement.textContent = '$' + parseFloat(data.new_total).toFixed(2);
                }
                
                // Update subtotal and totals
                if (data.new_subtotal !== undefined) {
                    const subtotalElement = document.getElementById('subtotal_amount');
                    if (subtotalElement) {
                        subtotalElement.textContent = '$' + parseFloat(data.new_subtotal).toFixed(2);
                    }
                    
                    // Recalculate discount based on new subtotal
                    let discountAmount = 0;
                    const discountAmountElem = document.getElementById('discount_amount');
                    const discountRow = document.getElementById('discount_row');
                    
                    <?php if (isset($_SESSION['coupon_discount'])): ?>
                    discountAmount = data.new_subtotal * <?= $_SESSION['coupon_discount'] ?> / 100;
                    if (discountAmountElem) {
                        discountAmountElem.textContent = '-$' + discountAmount.toFixed(2);
                    }
                    if (discountRow && discountAmount > 0) {
                        discountRow.style.display = 'flex';
                    } else if (discountRow) {
                        discountRow.style.display = 'none';
                    }
                    <?php else: ?>
                    if (discountRow) {
                        discountRow.style.display = 'none';
                    }
                    <?php endif; ?>
                    
                    // Get delivery fee
                    let deliveryFee = 0.25;
                    const deliveryFeeElem = document.getElementById('delivery_fee');
                    if (deliveryFeeElem && deliveryFeeElem.innerHTML.includes('free_shipping')) {
                        deliveryFee = 0;
                    }
                    
                    // Update total
                    const totalElement = document.getElementById('total_amount');
                    if (totalElement) {
                        const newTotal = data.new_subtotal - discountAmount + deliveryFee;
                        totalElement.textContent = '$' + newTotal.toFixed(2);
                    }
                }
                
                // Update header cart badge with the new count from response
                if (data.cart_count !== undefined) {
                    updateHeaderCartBadge(data.cart_count);
                    const cartItemCountSpan = document.getElementById('cartItemCount');
                    if (cartItemCountSpan) {
                        cartItemCountSpan.textContent = data.cart_count;
                    }
                } else {
                    await refreshCartCount();
                }
                
                showAlert('<?= ct('update_success', $current_lang) ?>', 'success');
                return true;
            } else {
                showAlert(data.message || '<?= ct('update_error', $current_lang) ?>', 'error');
                return false;
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('<?= ct('update_error', $current_lang) ?>', 'error');
            return false;
        } finally {
            button.disabled = false;
            button.innerHTML = originalIcon;
        }
    }
    
    // Function to remove cart item
    async function removeCartItem(cartId, button) {
        if (!confirm('<?= ct('remove_item_confirm', $current_lang) ?> <?= ct('remove_from_cart', $current_lang) ?>')) return false;
        
        button.disabled = true;
        const originalHTML = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-pulse"></i>';
        
        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `action=remove_item&cart_id=${cartId}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                const cartItem = button.closest('.cart-item');
                if (cartItem) {
                    cartItem.remove();
                }
                
                // Update header cart badge
                if (data.cart_count !== undefined) {
                    updateHeaderCartBadge(data.cart_count);
                    const cartItemCountSpan = document.getElementById('cartItemCount');
                    if (cartItemCountSpan) {
                        cartItemCountSpan.textContent = data.cart_count;
                    }
                } else {
                    await refreshCartCount();
                }
                
                const remainingItems = document.querySelectorAll('.cart-item').length;
                if (remainingItems === 0) {
                    location.reload();
                } else {
                    // Wait a moment then recalculate totals
                    setTimeout(() => {
                        recalculateCartTotals();
                    }, 100);
                }
                
                showAlert('<?= ct('remove_success', $current_lang) ?>', 'success');
                return true;
            } else {
                showAlert(data.message || 'Error removing item', 'error');
                return false;
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('Error removing item', 'error');
            return false;
        } finally {
            button.disabled = false;
            button.innerHTML = originalHTML;
        }
    }
    
    // Function to clear entire cart
    async function clearCart() {
        if (!confirm('<?= ct('clear_cart_confirm', $current_lang) ?>')) return;
        
        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'action=clear_cart'
            });
            
            const data = await response.json();
            
            if (data.success) {
                updateHeaderCartBadge(0);
                showAlert('<?= ct('clear_cart_success', $current_lang) ?>', 'success');
                location.reload();
            } else {
                showAlert('Error clearing cart', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('Error clearing cart', 'error');
        }
    }
    
    // Function to recalculate totals after removal
    async function recalculateCartTotals() {
        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'action=get_cart_totals'
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update subtotal
                const subtotalElement = document.getElementById('subtotal_amount');
                if (subtotalElement) {
                    subtotalElement.textContent = '$' + parseFloat(data.subtotal).toFixed(2);
                }
                
                // Update discount amount if exists
                const discountAmountElem = document.getElementById('discount_amount');
                const discountRow = document.getElementById('discount_row');
                if (discountAmountElem && data.discount_amount > 0) {
                    discountAmountElem.textContent = '-$' + parseFloat(data.discount_amount).toFixed(2);
                    if (discountRow) {
                        discountRow.style.display = 'flex';
                    }
                } else if (discountRow) {
                    discountRow.style.display = 'none';
                }
                
                // Update delivery fee display
                const deliveryFeeElem = document.getElementById('delivery_fee');
                if (deliveryFeeElem) {
                    if (data.free_shipping) {
                        deliveryFeeElem.innerHTML = '<span style="color: #10b981;"><i class="fas fa-gift"></i> <?= ct('free_shipping', $current_lang) ?></span>';
                    } else {
                        deliveryFeeElem.innerHTML = '$' + parseFloat(data.delivery_charge).toFixed(2);
                    }
                }
                
                // Update total
                const totalElement = document.getElementById('total_amount');
                if (totalElement) {
                    totalElement.textContent = '$' + parseFloat(data.total).toFixed(2);
                }
            }
        } catch (error) {
            console.error('Error recalculating totals:', error);
            // Fallback: reload page if recalc fails
            setTimeout(() => {
                location.reload();
            }, 1500);
        }
    }
    
    // Handle quantity button clicks
    document.addEventListener('DOMContentLoaded', function() {
        const quantityBtns = document.querySelectorAll('.quantity-btn');
        
        quantityBtns.forEach(btn => {
            btn.addEventListener('click', async function(e) {
                e.preventDefault();
                
                const cartId = this.getAttribute('data-cart-id');
                const currentQty = parseInt(this.getAttribute('data-current-qty'));
                const action = this.getAttribute('data-action');
                
                let newQuantity = currentQty;
                if (action === 'increase') {
                    newQuantity = currentQty + 1;
                } else if (action === 'decrease') {
                    newQuantity = currentQty - 1;
                }
                
                if (newQuantity < 1) return;
                
                this.setAttribute('data-current-qty', newQuantity);
                
                const parent = this.parentElement;
                const siblingBtns = parent.querySelectorAll('.quantity-btn');
                siblingBtns.forEach(sibling => {
                    sibling.setAttribute('data-current-qty', newQuantity);
                });
                
                const success = await updateQuantity(cartId, newQuantity, this);
                
                if (!success) {
                    siblingBtns.forEach(sibling => {
                        sibling.setAttribute('data-current-qty', currentQty);
                    });
                }
            });
        });
        
        // Refresh cart count on page load to ensure header is in sync
        refreshCartCount();
    });
    
    // Display alerts from PHP session
    <?php if ($success_message): ?>
        showAlert('<?= addslashes($success_message) ?>', 'success', true);
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        showAlert('<?= addslashes($error_message) ?>', 'error', true);
    <?php endif; ?>
    
    <?php if ($warning_message): ?>
        showAlert('<?= addslashes($warning_message) ?>', 'warning', true);
    <?php endif; ?>
    
    <?php if ($info_message): ?>
        showAlert('<?= addslashes($info_message) ?>', 'info', true);
    <?php endif; ?>
</script>

</body>
</html>