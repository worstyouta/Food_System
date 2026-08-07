<?php
// Start output buffering to prevent header issues
ob_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the client header which handles session, database connection, and user data
include_once 'includes/header.php';

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Checkout page translations
$checkout_translations = [
    'km' => [
        'page_title' => 'ធីការបញ្ជាទិញ',
        'hero_title' => 'ធីការបញ្ជាទិញ',
        'hero_subtitle' => 'សូមបំពេញព័ត៌មានខាងក្រោមដើម្បីបញ្ជាក់ការបញ្ជាទិញរបស់អ្នក',
        'order_success_title' => 'ការបញ្ជាទិញរបស់អ្នកបានជោគជ័យ!',
        'order_success_message' => 'សូមអរគុណសម្រាប់ការបញ្ជាទិញរបស់អ្នក។ យើងនឹងដំណើរការការបញ្ជាទិញរបស់អ្នកឱ្យបានឆាប់បំផុត។',
        'view_orders' => 'មើលការបញ្ជាទិញរបស់ខ្ញុំ',
        'continue_shopping' => 'បន្តការដើរទិញឥវ៉ាន់',
        'back_home' => 'ត្រឡប់ទៅទំព័រដើម',
        'customer_info' => 'ព័ត៌មានអតិថិជន',
        'full_name' => 'ឈ្មោះពេញ',
        'phone' => 'លេខទូរស័ព្ទ',
        'delivery_info' => 'ព័ត៌មានដឹកជញ្ជូន',
        'delivery_type' => 'ប្រភេទនៃការដឹកជញ្ជូន',
        'delivery_address' => 'ដឹកជញ្ជូនតាមអាសយដ្ឋាន',
        'pickup' => 'មកយកដោយខ្លួនឯង',
        'address' => 'អាសយដ្ឋាន',
        'notes' => 'កំណត់ចំណាំបន្ថែម (ស្រេចចិត្ត)',
        'notes_placeholder' => 'ឧទាហរណ៍៖ សូមប្រញាប់ផង, ទូរស័ព្ទមុនមកដល់...',
        'payment_method' => 'វិធីសាស្ត្រទូទាត់',
        'cash' => 'Cash',
        'khqr_pay' => 'KHQR Pay',
        'khqr_title' => 'បង់ប្រាក់តាម KHQR',
        'khqr_scan' => 'សូម Scan QR Code ខាងឆ្វេង និងបង់ប្រាក់ចំនួនខាងលើ',
        'khqr_upload' => 'បន្ទាប់ពីបង់ប្រាក់រួច សូមបង្ហោះរូបភាពបង្កាន់ដៃ (ស្គ្រីនស៊ុត ឬរូបថត)',
        'transaction_image' => 'រូបភាពបង្កាន់ដៃ',
        'select_file' => 'ជ្រើសរើសឯកសារ',
        'file_types' => 'ឯកសារដែលអាចប្រើបាន: JPG, PNG, GIF, WEBP, PDF (ទំហំអតិបរមា 5MB)',
        'no_khqr' => 'មិនមានរូបភាព KHQR',
        'contact_admin' => 'សូមទាក់ទងអ្នកគ្រប់គ្រង',
        'confirm_order' => 'បញ្ជាក់ការបញ្ជាទិញ',
        'order_summary' => 'សង្ខេបការបញ្ជាទិញ',
        'subtotal' => 'ទឹកប្រាក់សរុប',
        'discount' => 'បញ្ចុះតម្លៃ',
        'delivery_fee' => 'ថ្លៃដឹកជញ្ជូន',
        'free' => 'ឥតគិតថ្លៃ',
        'total' => 'សរុបត្រូវបង់',
        'sugar' => 'ស្ករ',
        'quantity' => 'ចំនួន',
        'upload_instruction' => 'សូមបង់ប្រាក់ចំនួន',
        'amount_to_pay' => 'ចំនួនទឹកប្រាក់ត្រូវបង់',
        'please_enter_name' => 'សូមបញ្ចូលឈ្មោះពេញរបស់អ្នក',
        'please_enter_phone' => 'សូមបញ្ចូលលេខទូរស័ព្ទ',
        'please_enter_address' => 'សូមបញ្ចូលអាសយដ្ឋានសម្រាប់ការដឹកជញ្ជូន',
        'please_upload_receipt' => 'សូមបង្ហោះរូបភាពបង្កាន់ដៃបង់ប្រាក់',
        'invalid_file_type' => 'សូមប្រើប្រាស់ឯកសារប្រភេទ JPG, PNG, GIF, WEBP, ឬ PDF ប៉ុណ្ណោះ។',
        'upload_failed' => 'បរាជ័យក្នុងការបង្ហោះរូបភាពបង្កាន់ដៃ។',
        'order_error' => 'មានបញ្ហាក្នុងការដំណើរការការបញ្ជាទិញ។ សូមព្យាយាមម្តងទៀត។',
        'order_success' => 'ការបញ្ជាទិញរបស់អ្នកបានជោគជ័យ!',
    ],
    'en' => [
        'page_title' => 'Checkout',
        'hero_title' => 'Checkout',
        'hero_subtitle' => 'Please fill in the information below to confirm your order',
        'order_success_title' => 'Your Order is Successful!',
        'order_success_message' => 'Thank you for your order. We will process your order as soon as possible.',
        'view_orders' => 'View My Orders',
        'continue_shopping' => 'Continue Shopping',
        'back_home' => 'Back to Home',
        'customer_info' => 'Customer Information',
        'full_name' => 'Full Name',
        'phone' => 'Phone Number',
        'delivery_info' => 'Delivery Information',
        'delivery_type' => 'Delivery Type',
        'delivery_address' => 'Delivery to Address',
        'pickup' => 'Pickup',
        'address' => 'Address',
        'notes' => 'Additional Notes (Optional)',
        'notes_placeholder' => 'Example: Please hurry, call before arriving...',
        'payment_method' => 'Payment Method',
        'cash' => 'Cash',
        'khqr_pay' => 'KHQR Pay',
        'khqr_title' => 'Pay with KHQR',
        'khqr_scan' => 'Please scan the QR code on the left and pay the amount above',
        'khqr_upload' => 'After payment, please upload the receipt image (screenshot or photo)',
        'transaction_image' => 'Receipt Image',
        'select_file' => 'Select File',
        'file_types' => 'Allowed file types: JPG, PNG, GIF, WEBP, PDF (Max size 5MB)',
        'no_khqr' => 'No KHQR image available',
        'contact_admin' => 'Please contact administrator',
        'confirm_order' => 'Confirm Order',
        'order_summary' => 'Order Summary',
        'subtotal' => 'Subtotal',
        'discount' => 'Discount',
        'delivery_fee' => 'Delivery Fee',
        'free' => 'Free',
        'total' => 'Total',
        'sugar' => 'Sugar',
        'quantity' => 'Quantity',
        'upload_instruction' => 'Please pay the amount',
        'amount_to_pay' => 'Amount to pay',
        'please_enter_name' => 'Please enter your full name',
        'please_enter_phone' => 'Please enter your phone number',
        'please_enter_address' => 'Please enter your address for delivery',
        'please_upload_receipt' => 'Please upload the receipt image',
        'invalid_file_type' => 'Please use JPG, PNG, GIF, WEBP, or PDF file format only.',
        'upload_failed' => 'Failed to upload receipt image.',
        'order_error' => 'There was an error processing your order. Please try again.',
        'order_success' => 'Your order has been placed successfully!',
    ]
];

// Helper function for checkout translation
function ct($key, $lang) {
    global $checkout_translations;
    return isset($checkout_translations[$lang][$key]) ? $checkout_translations[$lang][$key] : $checkout_translations['km'][$key];
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get KHQR image from settings
$khqr_image = null;
$settings_query = "SELECT khqr_image FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
if ($settings_result && $settings_result->num_rows > 0) {
    $settings_row = $settings_result->fetch_assoc();
    $khqr_image = $settings_row['khqr_image'];
}

// Get cart items with size and sugar options
$cart_query = "SELECT 
                c.id as cart_id, 
                c.quantity, 
                c.price as cart_price,
                c.size_id,
                c.size_name,
                c.sugar_id,
                c.sugar_name,
                f.* 
               FROM cart c 
               JOIN foods f ON c.food_id = f.id 
               WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_query);

if (!$cart_stmt) {
    die("Error preparing cart query: " . $conn->error);
}

$cart_stmt->bind_param("i", $_SESSION['user_id']);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

$cart_items = [];
$subtotal = 0;

while ($item = $cart_result->fetch_assoc()) {
    $discount_percent = $item['discount'] ?? 0;
    $original_price = $item['price'];
    $discounted_price = $original_price - ($original_price * $discount_percent / 100);
    
    // Add size adjustment if present
    $size_adjustment = 0;
    $size_name_display = null;
    if ($item['size_id'] > 0 && $item['size_name']) {
        $size_query = $conn->prepare("SELECT price_adjustment FROM size WHERE id = ?");
        $size_query->bind_param("i", $item['size_id']);
        $size_query->execute();
        $size_result = $size_query->get_result();
        if ($size_row = $size_result->fetch_assoc()) {
            $size_adjustment = $size_row['price_adjustment'];
            $discounted_price += $size_adjustment;
            $size_name_display = $item['size_name'];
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
        'size_name' => $size_name_display,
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
$coupon_percent = 0;

if (isset($_SESSION['coupon_discount'])) {
    $coupon_percent = $_SESSION['coupon_discount'];
    $discount_amount = $subtotal * ($coupon_percent / 100);
}

$free_shipping = isset($_SESSION['free_shipping']) && $_SESSION['free_shipping'] === true;

// Default delivery type for calculation
$default_delivery_type = isset($_POST['delivery_type']) ? $_POST['delivery_type'] : 'delivery';
$current_charge = ($default_delivery_type == 'delivery' && !$free_shipping) ? $delivery_fee : 0;
$default_total = $subtotal - $discount_amount + $current_charge;

// Get user data from database
$user_address = '';
$user_phone = '';
$user_name = '';

if (isset($_SESSION['user_id'])) {
    $user_query = "SELECT name, phone, address FROM users WHERE id = ?";
    $user_stmt = $conn->prepare($user_query);
    
    if ($user_stmt) {
        $user_stmt->bind_param("i", $_SESSION['user_id']);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        if ($user_data = $user_result->fetch_assoc()) {
            $user_name = $user_data['name'] ?? '';
            $user_phone = $user_data['phone'] ?? '';
            $user_address = $user_data['address'] ?? '';
        }
        $user_stmt->close();
    }
}

// Handle form submission
$order_placed = false;
$order_id = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['place_order'])) {
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $delivery_type = $_POST['delivery_type'];
        $payment_method = $_POST['payment_method'];
        $notes = trim($_POST['notes'] ?? '');
        
        // Handle transaction file upload for non-cash payments
        $transaction_filename = null;
        $transaction_upload_error = null;
        
        if ($payment_method != 'Cash') {
            if (isset($_FILES['transaction_image']) && $_FILES['transaction_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/transactions/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['transaction_image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $temp_filename = 'temp_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
                    $upload_path = $upload_dir . $temp_filename;
                    
                    if (!move_uploaded_file($_FILES['transaction_image']['tmp_name'], $upload_path)) {
                        $transaction_upload_error = ct('upload_failed', $current_lang);
                    } else {
                        $transaction_filename = $temp_filename;
                    }
                } else {
                    $transaction_upload_error = ct('invalid_file_type', $current_lang);
                }
            } else {
                $transaction_upload_error = ct('please_upload_receipt', $current_lang);
            }
        }
        
        // Calculate delivery charge based on selection
        $final_delivery_charge = ($delivery_type == 'delivery' && !$free_shipping) ? $delivery_fee : 0;
        $final_total_amount = $subtotal - $discount_amount + $final_delivery_charge;
        
        // Validation
        if (empty($full_name)) {
            $errors[] = ct('please_enter_name', $current_lang);
        }
        if (empty($phone)) {
            $errors[] = ct('please_enter_phone', $current_lang);
        }
        if (empty($address) && $delivery_type == 'delivery') {
            $errors[] = ct('please_enter_address', $current_lang);
        }
        
        if ($payment_method != 'Cash' && $transaction_upload_error) {
            $errors[] = $transaction_upload_error;
        }
        
        if (empty($errors)) {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                $full_address = $address;
                
                // Determine initial status based on payment method
                $initial_status = ($payment_method != 'Cash') ? 'Pending' : 'Pending';
                
                $order_query = "INSERT INTO orders (user_id, total, delivery_fee, final_total, address, notes, payment_method, status, transaction_image, created_at) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $order_stmt = $conn->prepare($order_query);

                if (!$order_stmt) {
                    throw new Exception("Database error: " . $conn->error);
                }
                $order_stmt->bind_param("idddsssss", 
                    $_SESSION['user_id'],   
                    $subtotal,               
                    $final_delivery_charge, 
                    $final_total_amount,    
                    $full_address,          
                    $notes,
                    $payment_method,
                    $initial_status,
                    $transaction_filename
                );
                
                if (!$order_stmt->execute()) {
                    throw new Exception("Failed to execute order insert: " . $order_stmt->error);
                }
                
                $order_id = $order_stmt->insert_id;
                $order_stmt->close();
                
                // If transaction file was uploaded, rename it with the order ID
                if ($transaction_filename && file_exists('../uploads/transactions/' . $transaction_filename)) {
                    $file_extension = pathinfo($transaction_filename, PATHINFO_EXTENSION);
                    $new_filename = 'transaction_' . $order_id . '_' . time() . '.' . $file_extension;
                    $old_path = '../uploads/transactions/' . $transaction_filename;
                    $new_path = '../uploads/transactions/' . $new_filename;
                    
                    if (rename($old_path, $new_path)) {
                        $update_stmt = $conn->prepare("UPDATE orders SET transaction_image = ? WHERE id = ?");
                        $update_stmt->bind_param("si", $new_filename, $order_id);
                        $update_stmt->execute();
                        $update_stmt->close();
                    }
                }
                
                // Insert order items with size and sugar options
                $item_query = "INSERT INTO order_items (order_id, food_id, size_id, size_name, sugar_id, sugar_name, quantity, price, discount, total) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $item_stmt = $conn->prepare($item_query);

                if (!$item_stmt) {
                    throw new Exception("Failed to prepare items: " . $conn->error);
                }

                foreach ($cart_items as $item) {
                    $item_total = $item['total'];
                    $item_discount = $item['discount'];
                    $size_id = $item['size_id'] ?? 0;
                    $size_name = $item['size_name'] ?? null;
                    $sugar_id = $item['sugar_id'] ?? 0;
                    $sugar_name = $item['sugar_name'] ?? null;
                    
                    $item_stmt->bind_param("iiissiiddd", 
                        $order_id, 
                        $item['food_id'],
                        $size_id,
                        $size_name,
                        $sugar_id,
                        $sugar_name,
                        $item['quantity'], 
                        $item['discounted_price'], 
                        $item_discount, 
                        $item_total
                    );
                    
                    if (!$item_stmt->execute()) {
                        throw new Exception("Failed to save item: " . $item_stmt->error);
                    }
                }
                $item_stmt->close();
                
                // Clear cart
                $clear_cart = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
                if (!$clear_cart) {
                    throw new Exception("Failed to prepare clear cart");
                }
                
                $clear_cart->bind_param("i", $_SESSION['user_id']);
                if (!$clear_cart->execute()) {
                    throw new Exception("Failed to clear cart");
                }
                $clear_cart->close();
                
                // Clear coupons
                unset($_SESSION['coupon_discount']);
                unset($_SESSION['free_shipping']);
                unset($_SESSION['coupon_code']);
                
                // Commit transaction
                $conn->commit();
                
                $order_placed = true;
                $_SESSION['order_success'] = true;
                $_SESSION['last_order_id'] = $order_id;
                
                // Redirect to success page
                header("Location: checkout.php?order_success=1&order_id=" . $order_id);
                exit;
                
            } catch (Exception $e) {
                $conn->rollback();
                // Clean up uploaded file if exists
                if ($transaction_filename && file_exists('../uploads/transactions/' . $transaction_filename)) {
                    unlink('../uploads/transactions/' . $transaction_filename);
                }
                $errors[] = ct('order_error', $current_lang);
                error_log("Checkout error: " . $e->getMessage());
            }
        }
    }
}

// Check for order success
if (isset($_GET['order_success']) && isset($_GET['order_id'])) {
    $order_placed = true;
    $order_id = (int)$_GET['order_id'];
    
    // Clear session data
    unset($_SESSION['coupon_discount']);
    unset($_SESSION['free_shipping']);
    unset($_SESSION['coupon_code']);
}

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
    <title><?= ct('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name ?? 'Food') ?></title>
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
            --form-bg: #ffffff;
            --input-bg: #ffffff;
            --input-border: #e2e8f0;
            --radio-bg: #f8fafc;
            --radio-hover: #f0fdfa;
            --payment-bg: #ffffff;
            --payment-border: #e2e8f0;
            --payment-hover: #f0fdfa;
            --alert-error-bg: #fee2e2;
            --alert-error-text: #dc2626;
            --alert-success-bg: #d1fae5;
            --alert-success-text: #065f46;
            --success-icon-bg: linear-gradient(135deg, #d1fae5, #a7f3d0);
            --shadow-sm: 0 4px 20px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 10px 40px rgba(0, 0, 0, 0.1);
            --khqr-border: #e2e8f0;
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: #1e293b;
            --card-border: #334155;
            --hero-bg-start: #020617;
            --hero-bg-end: #0f172a;
            --hero-text: #94a3b8;
            --form-bg: #1e293b;
            --input-bg: #334155;
            --input-border: #475569;
            --radio-bg: #0f172a;
            --radio-hover: #1e293b;
            --payment-bg: #1e293b;
            --payment-border: #334155;
            --payment-hover: #0f172a;
            --alert-error-bg: #7f1d1d;
            --alert-error-text: #f87171;
            --alert-success-bg: #064e3b;
            --alert-success-text: #a7f3d0;
            --success-icon-bg: linear-gradient(135deg, #064e3b, #065f46);
            --shadow-sm: 0 4px 20px rgba(0, 0, 0, 0.2);
            --shadow-md: 0 10px 40px rgba(0, 0, 0, 0.3);
            --khqr-border: #475569;
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .order-item-name,
        html[lang="en"] .form-section-title,
        html[lang="en"] .btn-place-order {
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

        .page-hero {
            background: linear-gradient(135deg, var(--hero-bg-start) 0%, var(--hero-bg-end) 100%);
            padding: 40px 24px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .page-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.05)" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,186.7C384,192,480,224,576,234.7C672,245,768,235,864,208C960,181,1056,139,1152,128C1248,117,1344,139,1392,149.3L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            opacity: 0.3;
        }
        
        .hero-badge {
            display: inline-block;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            padding: 8px 16px;
            border-radius: 40px;
            font-size: 14px;
            margin-bottom: 16px;
            position: relative;
            z-index: 1;
        }
        
        .page-hero h1 { 
            font-size: 36px; 
            font-weight: 700; 
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
        }
        
        .page-hero p { 
            color: var(--hero-text); 
            font-size: 16px;
            position: relative;
            z-index: 1;
        }
        
        .container { 
            max-width: 1300px; 
            margin: 0 auto; 
            padding: 40px 24px; 
        }
        
        .checkout-wrapper { 
            display: grid; 
            grid-template-columns: 1fr 380px; 
            gap: 30px;
            padding-top: 40px;
            padding-bottom: 40px;
        }
        
        /* KHQR Section Styles inside form */
        .khqr-payment-section {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            margin-top: 24px;
            margin-bottom: 24px;
            border: 2px solid var(--khqr-border);
            transition: all 0.3s ease;
        }
        
        .khqr-payment-section.hidden {
            display: none;
        }
        
        .khqr-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--khqr-border);
        }
        
        .khqr-header i {
            font-size: 28px;
            color: #0d9488;
        }
        
        .khqr-header h4 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
        }
        
        .khqr-content {
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            justify-content: center;
        }
        
        .khqr-code {
            flex: 0 0 200px;
            text-align: center;
        }
        
        .khqr-code img {
            width: 100%;
            max-width: 200px;
            border-radius: 16px;
            border: 2px solid var(--khqr-border);
            background: white;
            padding: 10px;
        }
        
        .khqr-code .khqr-placeholder {
            width: 200px;
            height: 200px;
            background: var(--input-bg);
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 2px dashed var(--khqr-border);
        }
        
        .khqr-code .khqr-placeholder i {
            font-size: 48px;
            color: #0d9488;
        }
        
        .khqr-code .khqr-placeholder p {
            font-size: 12px;
            color: var(--text-secondary);
        }
        
        .khqr-upload {
            flex: 1;
            min-width: 250px;
        }
        
        .amount-info {
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            padding: 12px 20px;
            border-radius: 40px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .amount-info span {
            font-size: 20px;
            font-weight: 800;
        }
        
        .upload-instruction {
            background: var(--radio-bg);
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13px;
        }
        
        .upload-instruction i {
            color: #0d9488;
            margin-right: 8px;
        }
        
        .file-input-group {
            margin-bottom: 16px;
        }
        
        .file-input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px;
            color: var(--text-primary);
        }
        
        .file-input-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 16px;
            background: var(--input-bg);
            border: 2px dashed var(--khqr-border);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 13px;
            color: var(--text-primary);
        }
        
        .file-input-label:hover {
            border-color: #0d9488;
            background: var(--radio-hover);
        }
        
        .file-input-label i {
            font-size: 18px;
            color: #0d9488;
        }
        
        #fileName {
            margin-top: 6px;
            font-size: 11px;
            color: var(--text-secondary);
        }
        
        .order-summary {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 100px;
            height: fit-content;
            transition: all 0.3s ease;
            border: 1px solid var(--card-border);
        }
        
        .order-summary h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--card-border);
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-primary);
        }
        
        .order-summary h3 i {
            color: #14b8a6;
        }
        
        .order-items { 
            max-height: 450px; 
            overflow-y: auto; 
            margin-bottom: 20px;
            scrollbar-width: thin;
        }
        
        .order-item {
            display: flex;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid var(--card-border);
            transition: all 0.3s ease;
        }
        
        .order-item:hover {
            transform: translateX(5px);
        }
        
        .order-item-image {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            object-fit: cover;
            background: var(--input-bg);
        }
        
        .order-item-details { 
            flex: 1; 
        }
        
        .order-item-name { 
            font-size: 14px; 
            font-weight: 600; 
            margin-bottom: 4px;
            color: var(--text-primary);
        }
        
        .order-item-options {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin: 6px 0;
        }
        
        .order-option-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            background: var(--radio-bg);
            border-radius: 12px;
            font-size: 10px;
            font-weight: 500;
            color: var(--text-secondary);
        }
        
        .order-option-badge i {
            font-size: 9px;
            color: #14b8a6;
        }
        
        .order-item-price { 
            font-size: 12px; 
            color: var(--text-secondary); 
        }
        
        .order-item-quantity { 
            font-size: 12px; 
            color: #0d9488; 
        }
        
        .order-item-total { 
            font-weight: 600; 
            color: #0d9488; 
            min-width: 70px;
            text-align: right;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 16px;
            font-size: 15px;
            padding: 8px 0;
            color: var(--text-primary);
        }
        
        .summary-row.total {
            font-size: 20px;
            font-weight: 700;
            color: #0d9488;
            padding-top: 16px;
            border-top: 2px solid var(--card-border);
            margin-top: 16px;
        }
        
        .checkout-form {
            background: var(--form-bg);
            border-radius: 28px;
            padding: 32px;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            border: 1px solid var(--card-border);
        }
        
        .form-section { 
            margin-bottom: 32px; 
        }
        
        .form-section-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--text-primary);
            position: relative;
            padding-bottom: 8px;
        }
        
        .form-section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            background: #14b8a6;
            border-radius: 3px;
        }
        
        .form-section-title i { 
            color: #14b8a6; 
            font-size: 20px;
        }
        
        .form-group { 
            margin-bottom: 24px; 
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }
        
        .form-group label .required { 
            color: #ef4444; 
            margin-left: 4px;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--input-border);
            border-radius: 16px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
            background: var(--input-bg);
            color: var(--text-primary);
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #14b8a6;
            box-shadow: 0 0 0 4px rgba(20, 184, 166, 0.1);
            transform: translateY(-1px);
        }
        
        .radio-group { 
            display: flex; 
            gap: 24px; 
            flex-wrap: wrap; 
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 10px 16px;
            background: var(--radio-bg);
            border-radius: 40px;
            transition: all 0.3s ease;
            color: var(--text-primary);
        }
        
        .radio-option:hover {
            background: var(--radio-hover);
            transform: translateY(-2px);
        }
        
        .radio-option input { 
            width: auto; 
            cursor: pointer;
            accent-color: #14b8a6;
        }
        
        .payment-methods {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }
        
        .payment-option {
            flex: 1;
            min-width: 100px;
            padding: 16px 12px;
            border: 2px solid var(--payment-border);
            border-radius: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--payment-bg);
        }
        
        .payment-option:hover {
            border-color: #14b8a6;
            background: var(--payment-hover);
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(20, 184, 166, 0.15);
        }
        
        .payment-option.selected {
            border-color: #14b8a6;
            background: var(--payment-hover);
            box-shadow: 0 4px 12px rgba(20, 184, 166, 0.2);
        }
        
        .payment-option i {
            font-size: 28px;
            color: #0d9488;
            margin-bottom: 8px;
            display: block;
        }
        
        .payment-option .payment-name { 
            font-size: 13px; 
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 20px;
            margin-bottom: 28px;
            display: flex;
            align-items: flex-start;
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
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .error-list { 
            margin: 0; 
            padding-left: 20px; 
        }
        
        .btn-place-order {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-place-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(13, 148, 136, 0.3);
        }
        
        .btn-place-order:active {
            transform: translateY(0);
        }
        
        .btn-place-order:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .success-container {
            text-align: center;
            padding: 60px 40px;
            background: var(--card-bg);
            border-radius: 32px;
            box-shadow: var(--shadow-md);
            animation: fadeInUp 0.5s ease;
            border: 1px solid var(--card-border);
            margin-top: 40px;
            margin-bottom: 40px;
        }
        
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
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: var(--success-icon-bg);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(16, 185, 129, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }
        
        .success-icon i { 
            font-size: 48px; 
            color: #10b981; 
        }
        
        .success-container h2 { 
            font-size: 28px; 
            margin-bottom: 12px; 
            color: var(--text-primary);
        }
        
        .order-number {
            font-size: 24px;
            font-weight: 800;
            color: #0d9488;
            margin: 16px 0;
            letter-spacing: 1px;
        }
        
        .success-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        
        .btn-primary, .btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .btn-primary { 
            background: #0d9488; 
            color: white; 
            box-shadow: 0 2px 8px rgba(13, 148, 136, 0.3);
        }
        
        .btn-primary:hover { 
            background: #0f766e; 
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.4);
        }
        
        .btn-outline {
            border: 2px solid #0d9488;
            color: #0d9488;
            background: transparent;
        }
        
        .btn-outline:hover { 
            background: #0d9488; 
            color: white;
            transform: translateY(-2px);
        }
        
        @media (max-width: 900px) {
            .checkout-wrapper { 
                grid-template-columns: 1fr; 
            }
            .order-summary { 
                position: static; 
                order: 2; 
            }
            .checkout-form { 
                order: 1; 
            }
            .khqr-content {
                flex-direction: column;
                align-items: center;
            }
        }
        
        @media (max-width: 768px) {
            .page-hero h1 { 
                font-size: 28px; 
            }
            .container { 
                padding: 24px 16px; 
            }
            .checkout-form { 
                padding: 24px; 
            }
            .payment-option { 
                min-width: 80px; 
                padding: 12px; 
            }
            .payment-option i { 
                font-size: 24px; 
            }
            .payment-option .payment-name { 
                font-size: 11px; 
            }
            .success-container {
                padding: 40px 20px;
            }
            .success-container h2 {
                font-size: 24px;
            }
            .order-number {
                font-size: 20px;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <section class="page-hero">
        <div class="hero-badge">
            <i class="fas fa-<?= $greeting_icon ?>"></i> <?= $greeting ?>!
        </div>
        <h1><i class="fas fa-credit-card"></i> <?= ct('hero_title', $current_lang) ?></h1>
        <p><?= ct('hero_subtitle', $current_lang) ?></p>
    </section>

    <div class="container">
        <?php if ($order_placed): ?>
            <div class="success-container">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2><?= ct('order_success_title', $current_lang) ?></h2>
                <p><?= ct('order_success_message', $current_lang) ?></p>
                <div class="order-number">
                    #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?>
                </div>
                <div class="success-buttons">
                    <a href="my_orders.php" class="btn-primary"><i class="fas fa-receipt"></i> <?= ct('view_orders', $current_lang) ?></a>
                    <a href="menu.php" class="btn-outline"><i class="fas fa-utensils"></i> <?= ct('continue_shopping', $current_lang) ?></a>
                    <a href="index.php" class="btn-outline"><i class="fas fa-home"></i> <?= ct('back_home', $current_lang) ?></a>
                </div>
            </div>
        <?php else: ?>
            <div class="checkout-wrapper">
                <div class="checkout-form">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <ul class="error-list">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" enctype="multipart/form-data" id="checkoutForm">
                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="fas fa-user"></i>
                                <span><?= ct('customer_info', $current_lang) ?></span>
                            </div>
                            <div class="form-group">
                                <label><?= ct('full_name', $current_lang) ?> <span class="required">*</span></label>
                                <input type="text" name="full_name" value="<?= htmlspecialchars($user_name) ?>" placeholder="<?= ct('full_name', $current_lang) ?>" required>
                            </div>
                            <div class="form-group">
                                <label><?= ct('phone', $current_lang) ?> <span class="required">*</span></label>
                                <input type="tel" name="phone" value="<?= htmlspecialchars($user_phone) ?>" placeholder="<?= ct('phone', $current_lang) ?>" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="fas fa-truck"></i>
                                <span><?= ct('delivery_info', $current_lang) ?></span>
                            </div>
                            <div class="form-group">
                                <label><?= ct('delivery_type', $current_lang) ?> <span class="required">*</span></label>
                                <div class="radio-group">
                                    <label class="radio-option">
                                        <input type="radio" name="delivery_type" value="delivery" checked>
                                        <span><?= ct('delivery_address', $current_lang) ?></span>
                                    </label>
                                    <label class="radio-option">
                                        <input type="radio" name="delivery_type" value="pickup">
                                        <span><?= ct('pickup', $current_lang) ?></span>
                                    </label>
                                </div>
                            </div>
                            <div class="form-group" id="addressField">
                                <label><?= ct('address', $current_lang) ?> <span class="required">*</span></label>
                                <textarea name="address" rows="3" placeholder="<?= ct('address', $current_lang) ?>"><?= htmlspecialchars($user_address) ?></textarea>
                            </div>
                            <div class="form-group">
                                <label><?= ct('notes', $current_lang) ?></label>
                                <textarea name="notes" rows="2" placeholder="<?= ct('notes_placeholder', $current_lang) ?>"></textarea>
                            </div>
                        </div>

                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="fas fa-wallet"></i>
                                <span><?= ct('payment_method', $current_lang) ?></span>
                            </div>
                            <div class="payment-methods" id="paymentMethods">
                                <div class="payment-option" data-payment="Cash">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <div class="payment-name"><?= ct('cash', $current_lang) ?></div>
                                </div>
                                <div class="payment-option" data-payment="KHQR">
                                    <i class="fas fa-qrcode"></i>
                                    <div class="payment-name"><?= ct('khqr_pay', $current_lang) ?></div>
                                </div>
                            </div>
                            <input type="hidden" name="payment_method" id="paymentMethodInput" value="Cash">
                        </div>

                        <!-- KHQR Payment Section - Only shows when non-cash payment is selected -->
                        <div class="khqr-payment-section hidden" id="khqrSection">
                            <div class="khqr-header">
                                <i class="fas fa-qrcode"></i>
                                <h4><?= ct('khqr_title', $current_lang) ?></h4>
                            </div>
                            <div class="khqr-content">
                                <div class="khqr-code">
                                    <?php if (!empty($khqr_image) && file_exists('../uploads/' . $khqr_image)): ?>
                                        <img src="../uploads/<?= htmlspecialchars($khqr_image) ?>" alt="KHQR Code">
                                    <?php else: ?>
                                        <div class="khqr-placeholder">
                                            <i class="fas fa-qrcode"></i>
                                            <p><?= ct('no_khqr', $current_lang) ?></p>
                                            <small><?= ct('contact_admin', $current_lang) ?></small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="khqr-upload">
                                    <div class="amount-info">
                                        <i class="fas fa-dollar-sign"></i> <?= ct('amount_to_pay', $current_lang) ?>: <span id="khqrTotalAmount">$<?= number_format($default_total, 2) ?></span>
                                    </div>
                                    <div class="upload-instruction">
                                        <i class="fas fa-info-circle"></i> <?= ct('khqr_scan', $current_lang) ?>
                                    </div>
                                    <div class="upload-instruction">
                                        <i class="fas fa-mobile-alt"></i> <?= ct('khqr_upload', $current_lang) ?>
                                    </div>
                                    <div class="file-input-group">
                                        <label><i class="fas fa-image"></i> <?= ct('transaction_image', $current_lang) ?> <span class="required">*</span></label>
                                        <div class="file-input-wrapper">
                                            <input type="file" name="transaction_image" id="transactionImage" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf">
                                            <div class="file-input-label">
                                                <i class="fas fa-cloud-upload-alt"></i>
                                                <span><?= ct('select_file', $current_lang) ?></span>
                                            </div>
                                        </div>
                                        <div id="fileName"></div>
                                        <small style="color: var(--text-secondary); font-size: 11px;"><?= ct('file_types', $current_lang) ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" name="place_order" class="btn-place-order" id="placeOrderBtn">
                            <i class="fas fa-check-circle"></i> <?= ct('confirm_order', $current_lang) ?>
                        </button>
                    </form>
                </div>

                <div class="order-summary">
                    <h3><i class="fas fa-shopping-bag"></i> <?= ct('order_summary', $current_lang) ?></h3>
                    <div class="order-items">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="order-item">
                            <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="order-item-image" onerror="this.src='https://placehold.co/60x60?text=Food'">
                            <div class="order-item-details">
                                <div class="order-item-name"><?= htmlspecialchars($item['name']) ?></div>
                                <?php if ($item['size_name'] || $item['sugar_name']): ?>
                                <div class="order-item-options">
                                    <?php if ($item['size_name']): ?>
                                        <span class="order-option-badge">
                                            <i class="fas fa-expand-alt"></i> <?= htmlspecialchars($item['size_name']) ?>
                                            <?php if ($item['size_adjustment'] > 0): ?>
                                                <span style="color: #ef4444;">(+$<?= number_format($item['size_adjustment'], 2) ?>)</span>
                                            <?php elseif ($item['size_adjustment'] < 0): ?>
                                                <span style="color: #10b981;">(-$<?= number_format(abs($item['size_adjustment']), 2) ?>)</span>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($item['sugar_name']): ?>
                                        <span class="order-option-badge">
                                            <i class="fas fa-cube"></i> <?= ct('sugar', $current_lang) ?> <?= htmlspecialchars($item['sugar_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <div class="order-item-price">$<?= number_format($item['discounted_price'], 2) ?></div>
                                <div class="order-item-quantity"><?= ct('quantity', $current_lang) ?>: <?= $item['quantity'] ?></div>
                            </div>
                            <div class="order-item-total">$<?= number_format($item['total'], 2) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="summary-row">
                        <span><?= ct('subtotal', $current_lang) ?></span>
                        <span>$<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <?php if ($discount_amount > 0): ?>
                    <div class="summary-row">
                        <span><?= ct('discount', $current_lang) ?> (<?= $coupon_percent ?>%)</span>
                        <span style="color: #10b981;">-$<?= number_format($discount_amount, 2) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="summary-row">
                        <span><?= ct('delivery_fee', $current_lang) ?></span>
                        <span id="deliveryFeeDisplay">
                            <?php 
                            if ($default_delivery_type == 'delivery' && !$free_shipping) {
                                echo '$' . number_format($delivery_fee, 2);
                            } else {
                                echo '<span style="color: #10b981;">' . ct('free', $current_lang) . '</span>';
                            }
                            ?>
                        </span>
                    </div>
                    <div class="summary-row total">
                        <span><?= ct('total', $current_lang) ?></span>
                        <span id="totalDisplay">
                            <?php 
                            $current_charge = ($default_delivery_type == 'delivery' && !$free_shipping) ? $delivery_fee : 0;
                            echo '$' . number_format($subtotal - $discount_amount + $current_charge, 2);
                            ?>
                        </span>
                    </div>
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

    // Payment method selection
    const paymentOptions = document.querySelectorAll('.payment-option');
    const paymentMethodInput = document.getElementById('paymentMethodInput');
    const khqrSection = document.getElementById('khqrSection');
    const transactionImage = document.getElementById('transactionImage');
    
    // Function to toggle KHQR section visibility
    function toggleKhqrSection() {
        const selectedPayment = document.querySelector('.payment-option.selected');
        if (selectedPayment) {
            const paymentMethod = selectedPayment.getAttribute('data-payment');
            if (paymentMethod !== 'Cash') {
                khqrSection.classList.remove('hidden');
                if (transactionImage) transactionImage.required = true;
            } else {
                khqrSection.classList.add('hidden');
                if (transactionImage) transactionImage.required = false;
            }
        }
    }
    
    if (paymentOptions.length > 0) {
        paymentOptions.forEach(option => {
            option.addEventListener('click', function() {
                paymentOptions.forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
                paymentMethodInput.value = this.getAttribute('data-payment');
                toggleKhqrSection();
                // Update total in KHQR section when delivery type changes
                updateKhqrTotal();
            });
        });
        // Set default selected
        const defaultPayment = document.querySelector('.payment-option[data-payment="Cash"]');
        if (defaultPayment) defaultPayment.classList.add('selected');
        toggleKhqrSection();
    }
    
    // Update KHQR total amount
    function updateKhqrTotal() {
        const deliveryTypeRadio = document.querySelector('input[name="delivery_type"]:checked');
        const subtotal = <?= $subtotal ?>;
        const discountAmount = <?= $discount_amount ?>;
        const deliveryFee = <?= $delivery_fee ?>;
        const freeShipping = <?= $free_shipping ? 'true' : 'false' ?>;
        
        let deliveryCharge = 0;
        if (deliveryTypeRadio && deliveryTypeRadio.value === 'delivery' && !freeShipping) {
            deliveryCharge = deliveryFee;
        }
        
        const finalTotal = subtotal - discountAmount + deliveryCharge;
        const khqrTotalSpan = document.getElementById('khqrTotalAmount');
        if (khqrTotalSpan) {
            khqrTotalSpan.innerHTML = '$' + finalTotal.toFixed(2);
        }
    }
    
    // Toggle address field and update totals based on delivery type
    function toggleAddressField() {
        const deliveryTypeRadio = document.querySelector('input[name="delivery_type"]:checked');
        if (deliveryTypeRadio) {
            const deliveryType = deliveryTypeRadio.value;
            const addressField = document.getElementById('addressField');
            if (addressField) {
                if (deliveryType === 'pickup') {
                    addressField.style.display = 'none';
                    const addressTextarea = addressField.querySelector('textarea');
                    if (addressTextarea) addressTextarea.removeAttribute('required');
                } else {
                    addressField.style.display = 'block';
                    const addressTextarea = addressField.querySelector('textarea');
                    if (addressTextarea) addressTextarea.setAttribute('required', 'required');
                }
            }
            
            // Update totals
            const subtotal = <?= $subtotal ?>;
            const discountAmount = <?= $discount_amount ?>;
            const deliveryFee = <?= $delivery_fee ?>;
            const freeShipping = <?= $free_shipping ? 'true' : 'false' ?>;
            const deliveryFeeSpan = document.getElementById('deliveryFeeDisplay');
            const totalSpan = document.getElementById('totalDisplay');
            
            let deliveryCharge = 0;
            if (deliveryType === 'delivery' && !freeShipping) {
                deliveryCharge = deliveryFee;
                deliveryFeeSpan.innerHTML = '$' + deliveryCharge.toFixed(2);
            } else {
                deliveryFeeSpan.innerHTML = '<span style="color: #10b981;"><?= ct('free', $current_lang) ?></span>';
            }
            
            const finalTotal = subtotal - discountAmount + deliveryCharge;
            totalSpan.innerHTML = '$' + finalTotal.toFixed(2);
            
            // Also update KHQR section total
            updateKhqrTotal();
        }
    }
    
    // Initialize address field state
    toggleAddressField();
    
    // Add event listeners to delivery type radios
    const deliveryRadios = document.querySelectorAll('input[name="delivery_type"]');
    deliveryRadios.forEach(radio => {
        radio.addEventListener('change', toggleAddressField);
    });
    
    // File input display filename
    if (transactionImage) {
        transactionImage.addEventListener('change', function() {
            const fileNameSpan = document.getElementById('fileName');
            if (this.files && this.files[0]) {
                fileNameSpan.innerHTML = '<i class="fas fa-check-circle" style="color: #10b981;"></i> ' + this.files[0].name;
                fileNameSpan.style.marginTop = '6px';
                fileNameSpan.style.fontSize = '11px';
                fileNameSpan.style.color = '#10b981';
            } else {
                fileNameSpan.innerHTML = '';
            }
        });
    }
</script>

</body>
</html>