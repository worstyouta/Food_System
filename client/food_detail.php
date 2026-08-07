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
            echo json_encode(['success' => false, 'message' => 'Please login to add items to cart', 'redirect' => 'login.php']);
            exit;
        }
        
        $food_id = (int)$_POST['food_id'];
        $quantity = max(1, (int)$_POST['quantity']);
        $user_id = $_SESSION['user_id'];
        
        // Get size and sugar options
        $size_id = isset($_POST['size_id']) && !empty($_POST['size_id']) ? (int)$_POST['size_id'] : 0;
        $size_name = isset($_POST['size_name']) ? trim($_POST['size_name']) : null;
        $sugar_id = isset($_POST['sugar_id']) && !empty($_POST['sugar_id']) ? (int)$_POST['sugar_id'] : 0;
        $sugar_name = isset($_POST['sugar_name']) ? trim($_POST['sugar_name']) : null;
        
        if ($food_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please select a food item']);
            exit;
        }
        
        if (!$conn) {
            echo json_encode(['success' => false, 'message' => 'Database connection failed']);
            exit;
        }
        
        $food_check = $conn->prepare("SELECT id, name, price, discount, status, has_size_options, has_sugar_options FROM foods WHERE id = ?");
        if (!$food_check) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            exit;
        }
        $food_check->bind_param("i", $food_id);
        $food_check->execute();
        $food_result = $food_check->get_result();
        
        if ($food_result->num_rows === 0 || ($food = $food_result->fetch_assoc())['status'] != 1) {
            echo json_encode(['success' => false, 'message' => 'This food item is not available']);
            exit;
        }
        
        $original_price = $food['price'];
        $discount_percent = $food['discount'];
        $final_price = $original_price - ($original_price * $discount_percent / 100);
        
        // Add size price adjustment if applicable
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
        
        // Check if item already exists in cart with same size and sugar options
        $check_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND food_id = ? AND COALESCE(size_id,0) = ? AND COALESCE(sugar_id,0) = ?");
        $check_cart->bind_param("iiii", $user_id, $food_id, $size_id, $sugar_id);
        $check_cart->execute();
        $cart_result = $check_cart->get_result();
        
        if ($cart_result->num_rows > 0) {
            $cart_item = $cart_result->fetch_assoc();
            $new_quantity = $cart_item['quantity'] + $quantity;
            $update_cart = $conn->prepare("UPDATE cart SET quantity = ?, price = ? WHERE id = ?");
            if ($update_cart) {
                $update_cart->bind_param("idi", $new_quantity, $final_price, $cart_item['id']);
                $update_cart->execute();
                $update_cart->close();
            }
            $message = 'Added more ' . $food['name'] . ' to cart';
        } else {
            $insert_cart = $conn->prepare("INSERT INTO cart (user_id, food_id, quantity, price, size_id, size_name, sugar_id, sugar_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($insert_cart) {
                $insert_cart->bind_param("iiidissi", $user_id, $food_id, $quantity, $final_price, $size_id, $size_name, $sugar_id, $sugar_name);
                $insert_cart->execute();
                $insert_cart->close();
            }
            $message = 'Added ' . $food['name'] . ' to cart successfully';
        }
        $check_cart->close();
        $food_check->close();
        
        // Get updated cart count
        $cart_count_query = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $cartCount = 0;
        if ($cart_count_query) {
            $cart_count_query->bind_param("i", $user_id);
            $cart_count_query->execute();
            $count_result = $cart_count_query->get_result();
            $cart_total = $count_result->fetch_assoc();
            $cartCount = (int)($cart_total['total'] ?? 0);
            $cart_count_query->close();
        }
        
        // Get updated favorite count
        $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
        $favCount = 0;
        if ($fav_count_query) {
            $fav_count_query->bind_param("i", $user_id);
            $fav_count_query->execute();
            $fav_count_result = $fav_count_query->get_result();
            $fav_total = $fav_count_result->fetch_assoc();
            $favCount = (int)($fav_total['count'] ?? 0);
            $fav_count_query->close();
        }
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'cart_count' => $cartCount,
            'favorite_count' => $favCount
        ]);
        exit;
    }
    
    // Add to favorites AJAX - TOGGLE FAVORITE
    if (isset($_POST['action']) && $_POST['action'] == 'add_to_favorites') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Please login to add to favorites', 'redirect' => 'login.php']);
            exit;
        }
        
        $food_id = (int)$_POST['food_id'];
        $user_id = $_SESSION['user_id'];
        
        if ($food_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please select a food item']);
            exit;
        }
        
        // Check if already in favorites
        $check_stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND food_id = ?");
        if (!$check_stmt) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            exit;
        }
        $check_stmt->bind_param("ii", $user_id, $food_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Remove from favorites
            $favorite = $check_result->fetch_assoc();
            $delete_stmt = $conn->prepare("DELETE FROM favorites WHERE id = ?");
            if ($delete_stmt) {
                $delete_stmt->bind_param("i", $favorite['id']);
                $delete_stmt->execute();
                $delete_stmt->close();
            }
            
            // Get food name for message
            $food_name = 'Food item';
            $food_stmt = $conn->prepare("SELECT name FROM foods WHERE id = ?");
            if ($food_stmt) {
                $food_stmt->bind_param("i", $food_id);
                $food_stmt->execute();
                $food_result = $food_stmt->get_result();
                if ($food_row = $food_result->fetch_assoc()) {
                    $food_name = $food_row['name'];
                }
                $food_stmt->close();
            }
            
            // Get updated favorite count
            $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
            $favCount = 0;
            if ($fav_count_query) {
                $fav_count_query->bind_param("i", $user_id);
                $fav_count_query->execute();
                $fav_count_result = $fav_count_query->get_result();
                $fav_total = $fav_count_result->fetch_assoc();
                $favCount = (int)($fav_total['count'] ?? 0);
                $fav_count_query->close();
            }
            
            echo json_encode([
                'success' => true,
                'action' => 'removed',
                'message' => 'Removed ' . $food_name . ' from favorites',
                'favorite_count' => $favCount
            ]);
            exit;
        } else {
            // Add to favorites
            $insert_stmt = $conn->prepare("INSERT INTO favorites (user_id, food_id) VALUES (?, ?)");
            if (!$insert_stmt) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
                exit;
            }
            $insert_stmt->bind_param("ii", $user_id, $food_id);
            
            if ($insert_stmt->execute()) {
                // Get food name for message
                $food_name = 'Food item';
                $food_stmt = $conn->prepare("SELECT name FROM foods WHERE id = ?");
                if ($food_stmt) {
                    $food_stmt->bind_param("i", $food_id);
                    $food_stmt->execute();
                    $food_result = $food_stmt->get_result();
                    if ($food_row = $food_result->fetch_assoc()) {
                        $food_name = $food_row['name'];
                    }
                    $food_stmt->close();
                }
                
                // Get updated favorite count
                $fav_count_query = $conn->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
                $favCount = 0;
                if ($fav_count_query) {
                    $fav_count_query->bind_param("i", $user_id);
                    $fav_count_query->execute();
                    $fav_count_result = $fav_count_query->get_result();
                    $fav_total = $fav_count_result->fetch_assoc();
                    $favCount = (int)($fav_total['count'] ?? 0);
                    $fav_count_query->close();
                }
                
                echo json_encode([
                    'success' => true,
                    'action' => 'added',
                    'message' => 'Added ' . $food_name . ' to favorites',
                    'favorite_count' => $favCount
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Could not add to favorites']);
            }
            $insert_stmt->close();
            exit;
        }
        $check_stmt->close();
    }
    
    // Handle rating submission with comment via AJAX
    if (isset($_POST['action']) && $_POST['action'] == 'submit_rating') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Please login to rate', 'redirect' => 'login.php']);
            exit;
        }
        
        $food_id = (int)$_POST['food_id'];
        $rating = (int)$_POST['rating'];
        $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
        $user_id = $_SESSION['user_id'];
        
        if ($food_id <= 0 || $rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
            exit;
        }
        
        // Check if user already rated
        $check_stmt = $conn->prepare("SELECT id FROM ratings WHERE user_id = ? AND food_id = ?");
        $check_stmt->bind_param("ii", $user_id, $food_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing rating
            $update_stmt = $conn->prepare("UPDATE ratings SET rating = ?, comment = ?, updated_at = NOW() WHERE user_id = ? AND food_id = ?");
            $update_stmt->bind_param("isii", $rating, $comment, $user_id, $food_id);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Insert new rating
            $insert_stmt = $conn->prepare("INSERT INTO ratings (user_id, food_id, rating, comment) VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("iiis", $user_id, $food_id, $rating, $comment);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $check_stmt->close();
        
        // Calculate new average rating
        $avg_stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM ratings WHERE food_id = ?");
        $avg_stmt->bind_param("i", $food_id);
        $avg_stmt->execute();
        $avg_result = $avg_stmt->get_result();
        $avg_data = $avg_result->fetch_assoc();
        $new_avg_rating = round($avg_data['avg_rating'], 1);
        $new_total = $avg_data['total'];
        $avg_stmt->close();
        
        // Update foods table
        $update_food = $conn->prepare("UPDATE foods SET rating = ? WHERE id = ?");
        $update_food->bind_param("di", $new_avg_rating, $food_id);
        $update_food->execute();
        $update_food->close();
        
        // Get rating counts for percentages
        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $count_stmt = $conn->prepare("SELECT rating, COUNT(*) as count FROM ratings WHERE food_id = ? GROUP BY rating");
        $count_stmt->bind_param("i", $food_id);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        while ($row = $count_result->fetch_assoc()) {
            $counts[(int)$row['rating']] = $row['count'];
        }
        $count_stmt->close();
        
        $percentages = [];
        for ($i = 5; $i >= 1; $i--) {
            $percentages[$i] = $new_total > 0 ? round(($counts[$i] / $new_total) * 100) : 0;
        }
        
        // Get user info for the review
        $user_name = 'User';
        $user_stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
        if ($user_stmt) {
            $user_stmt->bind_param("i", $user_id);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            if ($user_row = $user_result->fetch_assoc()) {
                $user_name = $user_row['name'];
            }
            $user_stmt->close();
        }
        
        // Get current language for review display
        $current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';
        $review_lang = $current_lang === 'en' ? 'en' : 'km';
        
        // Generate review HTML
        $review_html = '
        <div class="review-item new-review">
            <div class="review-header">
                <div class="reviewer-name">
                    <i class="fas fa-user-circle"></i> ' . htmlspecialchars($user_name) . '
                </div>
                <div class="review-stars">';
        for ($i = 1; $i <= 5; $i++) {
            if ($i <= $rating) {
                $review_html .= '<i class="fas fa-star"></i>';
            } elseif ($i - 0.5 <= $rating) {
                $review_html .= '<i class="fas fa-star-half-alt"></i>';
            } else {
                $review_html .= '<i class="far fa-star"></i>';
            }
        }
        $review_html .= '</div>
                <div class="review-date">' . ($review_lang === 'en' ? 'New' : 'ថ្មី') . '</div>
            </div>
            <div class="review-comment">' . htmlspecialchars($comment ?: ($review_lang === 'en' ? 'No comment' : 'គ្មានមតិ')) . '</div>
        </div>';
        
        echo json_encode([
            'success' => true,
            'message' => ($current_lang === 'en' ? 'Rating submitted successfully!' : 'បានវាយតម្លៃដោយជោគជ័យ!'),
            'new_rating' => $new_avg_rating,
            'new_total_ratings' => $new_total,
            'percentages' => $percentages,
            'review_html' => $review_html
        ]);
        exit;
    }
}

// Now include the client header
include_once 'includes/header.php';

// Check if database connection exists
if (!isset($conn) || !$conn) {
    die("Database connection failed. Please check your configuration.");
}

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Food detail page translations
$food_translations = [
    'km' => [
        'page_title' => 'ព័ត៌មានលម្អិតមុខម្ហូប',
        'hero_title' => 'ព័ត៌មានលម្អិតមុខម្ហូប',
        'hero_subtitle' => 'ស្វែងយល់ពីព័ត៌មានលម្អិត និងតម្លៃអាហារូបត្ថម្ភ',
        'saved_amount' => 'សន្សំ',
        'no_description' => 'គ្មានការពណ៌នា',
        'select_size' => 'ជ្រើសរើសទំហំ',
        'sugar_level' => 'កម្រិតស្ករ',
        'total' => 'សរុប',
        'add_to_cart' => 'បន្ថែមទៅកន្ត្រក',
        'save' => 'រក្សាទុក',
        'saved' => 'បានរក្សាទុក',
        'customer_ratings' => 'ការវាយតម្លៃពីអតិថិជន',
        'based_on' => 'ផ្អែកលើការវាយតម្លៃ',
        'ratings' => 'មតិ',
        'rate_this_food' => 'តើអ្នកចូលចិត្តមុខម្ហូបនេះទេ?',
        'login_to_rate' => 'ចូលគណនី',
        'login_to_rate_text' => 'ដើម្បីវាយតម្លៃ',
        'already_rated' => 'អ្នកបានវាយតម្លៃ',
        'add_comment' => 'បន្ថែមមតិយោបល់របស់អ្នក (ស្រេចចិត្ត)...',
        'submit_rating' => 'ផ្ញើការវាយតម្លៃ',
        'rating_hint' => 'ចុចលើផ្កាយដើម្បីជ្រើសរើសពិន្ទុ បន្ទាប់មកបញ្ចូលមតិ',
        'customer_comments' => 'មតិអតិថិជន',
        'no_reviews' => 'មិនទាន់មានការវាយតម្លៃនៅឡើយទេ',
        'no_comment' => 'គ្មានមតិ',
        'related_foods' => 'មុខម្ហូបស្រដៀងគ្នា',
        'please_select_rating' => 'សូមជ្រើសរើសពិន្ទុវាយតម្លៃ',
        'sending' => 'កំពុងផ្ញើ...',
    ],
    'en' => [
        'page_title' => 'Food Details',
        'hero_title' => 'Food Details',
        'hero_subtitle' => 'Discover detailed information and nutritional values',
        'saved_amount' => 'Save',
        'no_description' => 'No description',
        'select_size' => 'Select Size',
        'sugar_level' => 'Sugar Level',
        'total' => 'Total',
        'add_to_cart' => 'Add to Cart',
        'save' => 'Save',
        'saved' => 'Saved',
        'customer_ratings' => 'Customer Ratings',
        'based_on' => 'Based on',
        'ratings' => 'reviews',
        'rate_this_food' => 'Do you like this food?',
        'login_to_rate' => 'Login',
        'login_to_rate_text' => 'to rate',
        'already_rated' => 'You rated',
        'add_comment' => 'Add your comment (optional)...',
        'submit_rating' => 'Submit Rating',
        'rating_hint' => 'Click on stars to select rating, then add comment',
        'customer_comments' => 'Customer Comments',
        'no_reviews' => 'No reviews yet',
        'no_comment' => 'No comment',
        'related_foods' => 'Related Foods',
        'please_select_rating' => 'Please select a rating',
        'sending' => 'Sending...',
    ]
];

// Helper function for food detail translation
function fdt($key, $lang) {
    global $food_translations;
    return isset($food_translations[$lang][$key]) ? $food_translations[$lang][$key] : $food_translations['km'][$key];
}

// Get food ID from URL
$food_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($food_id <= 0) {
    header("Location: menu.php");
    exit;
}

// Get food details
$food_query = "SELECT f.*, c.name as category_name 
               FROM foods f 
               JOIN categories c ON f.category_id = c.id 
               WHERE f.id = ? AND f.status = 1";
$food_stmt = $conn->prepare($food_query);
if (!$food_stmt) {
    die("Prepare failed for food query: " . $conn->error);
}
$food_stmt->bind_param("i", $food_id);
$food_stmt->execute();
$food_result = $food_stmt->get_result();
$food = $food_result->fetch_assoc();

if (!$food) {
    header("Location: menu.php");
    exit;
}
$food_stmt->close();

// Get size options for this food
$size_options = [];
if ($food['has_size_options'] == 1) {
    $size_query = "SELECT * FROM size WHERE food_id = ? ORDER BY sort_order ASC";
    $size_stmt = $conn->prepare($size_query);
    if ($size_stmt) {
        $size_stmt->bind_param("i", $food_id);
        $size_stmt->execute();
        $size_result = $size_stmt->get_result();
        while ($size = $size_result->fetch_assoc()) {
            $size_options[] = $size;
        }
        $size_stmt->close();
    }
}

// Get sugar options for this food
$sugar_options = [];
if ($food['has_sugar_options'] == 1) {
    $sugar_query = "SELECT * FROM sugar_levels WHERE food_id = ? ORDER BY sort_order ASC";
    $sugar_stmt = $conn->prepare($sugar_query);
    if ($sugar_stmt) {
        $sugar_stmt->bind_param("i", $food_id);
        $sugar_stmt->execute();
        $sugar_result = $sugar_stmt->get_result();
        while ($sugar = $sugar_result->fetch_assoc()) {
            $sugar_options[] = $sugar;
        }
        $sugar_stmt->close();
    }
}

// Get related foods (same category)
$related_query = "SELECT f.*, c.name as category_name 
                  FROM foods f 
                  JOIN categories c ON f.category_id = c.id 
                  WHERE f.category_id = ? AND f.id != ? AND f.status = 1 
                  LIMIT 4";
$related_stmt = $conn->prepare($related_query);
if (!$related_stmt) {
    $related_result = null;
} else {
    $related_stmt->bind_param("ii", $food['category_id'], $food_id);
    $related_stmt->execute();
    $related_result = $related_stmt->get_result();
}

// Calculate discounted price
$discount_price = $food['price'] - ($food['price'] * $food['discount'] / 100);
$has_discount = $food['discount'] > 0;
$saved_amount = $food['price'] - $discount_price;

// Get user's favorite status
$is_favorite = false;
if (isset($_SESSION['user_id'])) {
    $fav_check = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND food_id = ?");
    if ($fav_check) {
        $fav_check->bind_param("ii", $_SESSION['user_id'], $food_id);
        $fav_check->execute();
        $fav_result = $fav_check->get_result();
        $is_favorite = $fav_result->num_rows > 0;
        $fav_check->close();
    }
}

// Get customer reviews
$reviews_query = "SELECT r.*, u.name as user_name 
                  FROM ratings r 
                  JOIN users u ON r.user_id = u.id 
                  WHERE r.food_id = ? 
                  ORDER BY r.created_at DESC LIMIT 10";
$reviews_stmt = $conn->prepare($reviews_query);
if (!$reviews_stmt) {
    $reviews_result = null;
} else {
    $reviews_stmt->bind_param("i", $food_id);
    $reviews_stmt->execute();
    $reviews_result = $reviews_stmt->get_result();
}

// Calculate average rating
$avg_rating = round($food['rating'], 1);

// Get rating counts
$rating_counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$total_ratings = 0;
$ratings_count_stmt = $conn->prepare("SELECT rating, COUNT(*) as count FROM ratings WHERE food_id = ? GROUP BY rating");
if ($ratings_count_stmt) {
    $ratings_count_stmt->bind_param("i", $food_id);
    $ratings_count_stmt->execute();
    $ratings_count_result = $ratings_count_stmt->get_result();
    while ($row = $ratings_count_result->fetch_assoc()) {
        $rating_counts[(int)$row['rating']] = $row['count'];
        $total_ratings += $row['count'];
    }
    $ratings_count_stmt->close();
}

// Check if user has already rated
$user_rated = false;
$user_rating_value = 0;
$user_comment = '';
if (isset($_SESSION['user_id'])) {
    $user_rating_check = $conn->prepare("SELECT rating, comment FROM ratings WHERE user_id = ? AND food_id = ?");
    if ($user_rating_check) {
        $user_rating_check->bind_param("ii", $_SESSION['user_id'], $food_id);
        $user_rating_check->execute();
        $user_rating_result = $user_rating_check->get_result();
        if ($user_rating_result->num_rows > 0) {
            $user_rated = true;
            $user_data = $user_rating_result->fetch_assoc();
            $user_rating_value = $user_data['rating'];
            $user_comment = $user_data['comment'] ?? '';
        }
        $user_rating_check->close();
    }
}

// Get current time greeting
date_default_timezone_set('Asia/Phnom_Penh');
$current_hour = date('H');
if ($current_lang === 'en') {
    if ($current_hour < 12) {
        $greeting = "Good Morning";
        $greeting_icon = "sun";
    } elseif ($current_hour < 18) {
        $greeting = "Good Afternoon";
        $greeting_icon = "cloud-sun";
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

// Get site name
$site_name = isset($site_name) ? $site_name : 'Food System';

// Calculate base price with discount
$base_price = $has_discount ? $discount_price : $food['price'];
// Get default size adjustment if exists
$default_size_adjustment = !empty($size_options) ? $size_options[0]['price_adjustment'] : 0;
$default_unit_price = $base_price + $default_size_adjustment;

// Get current theme from cookie (set by header)
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= htmlspecialchars($food['name']) ?> - <?= htmlspecialchars($site_name) ?></title>
    <meta name="description" content="<?= htmlspecialchars(substr($food['description'] ?? '', 0, 150)) ?>">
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
            --hero-bg-mid: #121826;
            --hero-text: #94a3b8;
            --option-bg: #f8fafc;
            --option-border: #e2e8f0;
            --option-btn-bg: #ffffff;
            --option-btn-border: #e2e8f0;
            --option-btn-hover: #f0fdfa;
            --option-btn-active: #14b8a6;
            --quantity-bg: #f8fafc;
            --btn-favorite-bg: #ffffff;
            --btn-favorite-border: #e2e8f0;
            --btn-favorite-hover: #fee2e2;
            --rate-section-bg: linear-gradient(135deg, #f0fdfa, #e6fffa);
            --review-item-border: #f1f5f9;
            --review-new-bg: #f0fdfa;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.05);
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: #1e293b;
            --card-border: #334155;
            --hero-bg-start: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #94a3b8;
            --option-bg: #0f172a;
            --option-border: #334155;
            --option-btn-bg: #1e293b;
            --option-btn-border: #334155;
            --option-btn-hover: #0f172a;
            --option-btn-active: #14b8a6;
            --quantity-bg: #0f172a;
            --hero-bg-mid: #0f172a;
            --hero-bg-end: #0f172a;
            --btn-favorite-bg: #1e293b;
            --btn-favorite-border: #334155;
            --btn-favorite-hover: #7f1d1d;
            --rate-section-bg: linear-gradient(135deg, #0f172a, #1e293b);
            --review-item-border: #334155;
            --review-new-bg: #0f172a;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.2);
            --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.2);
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

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .product-title,
        html[lang="en"] .option-label,
        html[lang="en"] .btn-add-to-cart,
        html[lang="en"] .btn-favorite {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif;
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

        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 48px;
            background: var(--card-bg);
            border-radius: 32px;
            padding: 32px;
            margin-bottom: 48px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--card-border);
            margin-top: 40px;
        }

        .product-image {
            position: relative;
            border-radius: 24px;
            overflow: hidden;
            background: var(--option-bg);
        }

        .product-image img {
            width: 100%;
            height: auto;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .product-image:hover img {
            transform: scale(1.05);
        }

        .discount-badge-large {
            position: absolute;
            top: 20px;
            left: 20px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            padding: 8px 16px;
            border-radius: 40px;
            font-size: 14px;
            font-weight: 700;
            z-index: 5;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .product-category {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e6fffa;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            color: #14b8a6;
            margin-bottom: 16px;
        }

        [data-theme="dark"] .product-category {
            background: #0f172a;
        }

        .product-title {
            font-size: 32px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 16px;
        }

        .product-rating {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .stars {
            display: flex;
            align-items: center;
            gap: 4px;
            color: #fbbf24;
        }

        .stars i {
            font-size: 18px;
        }

        .rating-value {
            font-weight: 700;
            color: var(--text-primary);
        }

        .reviews-count {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .product-price {
            margin-bottom: 20px;
        }

        .current-price {
            font-size: 36px;
            font-weight: 800;
            color: #0d9488;
        }

        .old-price {
            font-size: 20px;
            font-weight: 500;
            color: var(--text-secondary);
            text-decoration: line-through;
            margin-left: 12px;
        }

        .saved-badge {
            display: inline-block;
            background: #d1fae5;
            color: #059669;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 12px;
        }

        [data-theme="dark"] .saved-badge {
            background: #064e3b;
        }

        .product-description {
            color: var(--text-secondary);
            line-height: 1.7;
            margin-bottom: 24px;
        }

        .option-group {
            margin: 20px 0;
            padding: 16px;
            background: var(--option-bg);
            border-radius: 12px;
            border: 1px solid var(--option-border);
        }

        .option-group.hidden {
            display: none;
        }

        .option-label {
            display: block;
            font-weight: 600;
            margin-bottom: 12px;
            color: var(--text-primary);
            font-size: 14px;
        }

        .option-label i {
            color: #14b8a6;
            margin-right: 8px;
        }

        .size-options, .sugar-options {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .size-option-btn, .sugar-option-btn {
            padding: 8px 20px;
            border: 2px solid var(--option-btn-border);
            background: var(--option-btn-bg);
            border-radius: 8px;
            font-family: inherit;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 14px;
            color: var(--text-primary);
        }

        .size-option-btn:hover, .sugar-option-btn:hover {
            border-color: #14b8a6;
            background: var(--option-btn-hover);
        }

        .size-option-btn.active, .sugar-option-btn.active {
            background: var(--option-btn-active);
            border-color: var(--option-btn-active);
            color: white;
        }

        .price-add {
            color: #ef4444;
            font-size: 11px;
            margin-left: 6px;
        }

        .price-sub {
            color: #10b981;
            font-size: 11px;
            margin-left: 6px;
        }

        .size-option-btn.active .price-add,
        .size-option-btn.active .price-sub {
            color: white;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 16px;
            margin: 20px 0;
            padding: 12px;
            background: var(--quantity-bg);
            border-radius: 60px;
            max-width: 200px;
            border: 1px solid var(--option-border);
        }

        .quantity-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--card-bg);
            border: 1px solid var(--option-border);
            color: #0d9488;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .quantity-btn:hover {
            background: #0d9488;
            color: white;
            border-color: #0d9488;
            transform: scale(1.05);
        }

        .quantity-btn:active {
            transform: scale(0.95);
        }

        .quantity-value {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            min-width: 40px;
            text-align: center;
        }

        .action-buttons {
            display: flex;
            gap: 16px;
            margin-top: 24px;
        }

        .btn-add-to-cart {
            flex: 2;
            background: #0d9488;
            border: none;
            padding: 14px 24px;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 16px;
        }

        .btn-add-to-cart:hover {
            background: #0f766e;
            transform: translateY(-2px);
        }

        .btn-favorite {
            flex: 1;
            background: var(--btn-favorite-bg);
            border: 2px solid var(--btn-favorite-border);
            padding: 14px 24px;
            border-radius: 12px;
            color: #ef4444;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 16px;
        }

        .btn-favorite:hover {
            border-color: #ef4444;
            background: var(--btn-favorite-hover);
            transform: translateY(-2px);
        }

        .btn-favorite.active {
            background: #ef4444;
            color: white;
            border-color: #ef4444;
        }

        .total-price {
            margin-top: 12px;
            font-size: 18px;
            color: var(--text-primary);
            font-weight: 600;
        }

        .total-price span {
            color: #0d9488;
            font-size: 24px;
            font-weight: 800;
        }

        .rating-summary {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 32px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .summary-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-primary);
        }

        .rating-overview {
            display: flex;
            gap: 40px;
            align-items: center;
            flex-wrap: wrap;
        }

        .average-rating {
            text-align: center;
        }

        .average-number {
            font-size: 48px;
            font-weight: 800;
            color: var(--text-primary);
        }

        .average-stars {
            margin: 8px 0;
        }

        .average-stars i {
            font-size: 20px;
        }

        .rating-bars {
            flex: 1;
        }

        .rating-bar-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .rating-star-label {
            width: 60px;
            font-size: 13px;
            color: var(--text-primary);
        }

        .bar-container {
            flex: 1;
            height: 8px;
            background: var(--option-border);
            border-radius: 10px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            background: #fbbf24;
            border-radius: 10px;
            transition: width 0.5s ease;
        }

        .rating-percent {
            width: 45px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .rate-section {
            background: var(--rate-section-bg);
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 32px;
            text-align: center;
            border: 1px solid var(--card-border);
        }

        .rate-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--text-primary);
        }

        .rate-stars {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .rate-star {
            font-size: 32px;
            cursor: pointer;
            transition: all 0.2s ease;
            color: #cbd5e1;
        }

        .rate-star:hover,
        .rate-star.active {
            color: #fbbf24;
            transform: scale(1.1);
        }

        .comment-input {
            width: 100%;
            max-width: 500px;
            margin: 16px auto;
            padding: 12px 16px;
            border: 1px solid var(--option-border);
            border-radius: 60px;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
            background: var(--card-bg);
            color: var(--text-primary);
            transition: all 0.3s ease;
        }

        .comment-input:focus {
            outline: none;
            border-color: #14b8a6;
            box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.1);
        }

        .submit-rating-btn {
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
        }

        .submit-rating-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.3);
        }

        .submit-rating-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .already-rated {
            color: #10b981;
            font-size: 14px;
            margin-top: 12px;
        }

        .reviews-section {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 32px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .review-item {
            padding: 20px 0;
            border-bottom: 1px solid var(--review-item-border);
        }

        .review-item:last-child {
            border-bottom: none;
        }

        .review-item.new-review {
            animation: slideInUp 0.5s ease;
            background: var(--review-new-bg);
            margin: -20px 0 0 0;
            padding: 20px;
            border-radius: 16px;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 8px;
        }

        .reviewer-name {
            font-weight: 700;
            color: var(--text-primary);
        }

        .review-stars {
            display: flex;
            gap: 4px;
            color: #fbbf24;
            font-size: 13px;
        }

        .review-date {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .review-comment {
            color: var(--text-secondary);
            line-height: 1.6;
            font-size: 14px;
        }

        .related-section {
            margin-top: 48px;
        }

        .related-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-primary);
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 24px;
            padding-bottom: 40px;
        }

        .related-card {
            background: var(--card-bg);
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            border: 1px solid var(--card-border);
        }

        .related-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .related-image {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }

        .related-info {
            padding: 16px;
        }

        .related-name {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--text-primary);
        }

        .related-price {
            font-size: 18px;
            font-weight: 700;
            color: #0d9488;
        }

        .related-price span {
            font-size: 12px;
            font-weight: normal;
            color: var(--text-secondary);
            text-decoration: line-through;
        }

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

        .selected-rating {
            color: #fbbf24;
        }

        @media (max-width: 900px) {
            .product-detail {
                grid-template-columns: 1fr;
                gap: 32px;
            }
            
            .rating-overview {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 768px) {
            .page-hero h1 { font-size: 28px; }
            .container { padding: 24px 16px; }
            .product-title { font-size: 24px; }
            .current-price { font-size: 28px; }
            .action-buttons { flex-direction: column; }
            .quantity-selector { max-width: 100%; justify-content: center; }
            .related-grid { grid-template-columns: 1fr; }
            .toast-notification { bottom: 16px; right: 16px; left: 16px; border-radius: 40px; }
            .comment-input { max-width: 100%; }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <section class="page-hero">
        <div class="hero-badge">
            <i class="fas fa-<?= $greeting_icon ?>"></i> <?= $greeting ?>!
        </div>
        <h1><i class="fas fa-info-circle"></i> <?= fdt('hero_title', $current_lang) ?></h1>
        <p><?= fdt('hero_subtitle', $current_lang) ?></p>
    </section>

    <div class="container">
        <div class="product-detail">
            <div class="product-image">
                <?php if ($has_discount): ?>
                    <div class="discount-badge-large">
                        <i class="fas fa-tag"></i> -<?= $food['discount'] ?>%
                    </div>
                <?php endif; ?>
                <img src="<?= htmlspecialchars($food['image']) ?>" alt="<?= htmlspecialchars($food['name']) ?>" onerror="this.src='https://placehold.co/600x400?text=Food+Image'">
            </div>

            <div class="product-info">
                <div class="product-category">
                    <i class="fas fa-folder"></i> <?= htmlspecialchars($food['category_name']) ?>
                </div>
                <h1 class="product-title"><?= htmlspecialchars($food['name']) ?></h1>
                
                <div class="product-rating" id="productRating">
                    <div class="stars" id="ratingStars">
                        <?php 
                        $rating_show = round($food['rating']);
                        for($i = 1; $i <= 5; $i++): 
                        ?>
                            <?php if($i <= $rating_show): ?>
                                <i class="fas fa-star"></i>
                            <?php elseif($i - 0.5 <= $food['rating']): ?>
                                <i class="fas fa-star-half-alt"></i>
                            <?php else: ?>
                                <i class="far fa-star"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <span class="rating-value" id="ratingValue"><?= number_format($food['rating'], 1) ?></span>
                    <span class="reviews-count" id="reviewsCount">(<?= $total_ratings ?> <?= fdt('ratings', $current_lang) ?>)</span>
                </div>

                <div class="product-price">
                    <?php if ($has_discount): ?>
                        <span class="old-price">$<?= number_format($food['price'], 2) ?></span>
                        <span class="current-price" id="unitPrice">$<?= number_format($default_unit_price, 2) ?></span>
                        <span class="saved-badge">
                            <i class="fas fa-save"></i> <?= fdt('saved_amount', $current_lang) ?> $<?= number_format($saved_amount, 2) ?>
                        </span>
                    <?php else: ?>
                        <span class="current-price" id="unitPrice">$<?= number_format($default_unit_price, 2) ?></span>
                    <?php endif; ?>
                </div>

                <div class="product-description">
                    <?= nl2br(htmlspecialchars($food['description'] ?? fdt('no_description', $current_lang))) ?>
                </div>

                <!-- Size Options -->
                <div class="option-group <?= empty($size_options) ? 'hidden' : '' ?>" id="sizeOptionGroup">
                    <label class="option-label">
                        <i class="fas fa-expand-alt"></i> <?= fdt('select_size', $current_lang) ?>
                    </label>
                    <div class="size-options" id="sizeOptions">
                        <?php foreach ($size_options as $index => $size): ?>
                        <button type="button" 
                                class="size-option-btn <?= $index === 0 ? 'active' : '' ?>" 
                                data-size-id="<?= $size['id'] ?>"
                                data-size-name="<?= htmlspecialchars($size['name']) ?>"
                                data-price-adjustment="<?= $size['price_adjustment'] ?>"
                                onclick="selectSize(this)">
                            <?= htmlspecialchars($size['name']) ?>
                            <?php if ($size['price_adjustment'] > 0): ?>
                                <span class="price-add">+$<?= number_format($size['price_adjustment'], 2) ?></span>
                            <?php elseif ($size['price_adjustment'] < 0): ?>
                                <span class="price-sub">-$<?= number_format(abs($size['price_adjustment']), 2) ?></span>
                            <?php endif; ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Sugar Level Options -->
                <div class="option-group <?= empty($sugar_options) ? 'hidden' : '' ?>" id="sugarOptionGroup">
                    <label class="option-label">
                        <i class="fas fa-cube"></i> <?= fdt('sugar_level', $current_lang) ?>
                    </label>
                    <div class="sugar-options" id="sugarOptions">
                        <?php foreach ($sugar_options as $index => $sugar): ?>
                        <button type="button" 
                                class="sugar-option-btn <?= $index === 0 ? 'active' : '' ?>" 
                                data-sugar-id="<?= $sugar['id'] ?>"
                                data-sugar-name="<?= htmlspecialchars($sugar['name']) ?>"
                                onclick="selectSugar(this)">
                            <?= htmlspecialchars($sugar['name']) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Quantity Selector -->
                <div class="quantity-selector">
                    <button class="quantity-btn" onclick="changeQuantity(-1)">
                        <i class="fas fa-minus"></i>
                    </button>
                    <span class="quantity-value" id="quantityValue">1</span>
                    <button class="quantity-btn" onclick="changeQuantity(1)">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>

                <!-- Total Price Display -->
                <div class="total-price">
                    <?= fdt('total', $current_lang) ?>: <span id="totalPrice">$<?= number_format($default_unit_price, 2) ?></span>
                </div>

                <div class="action-buttons">
                    <button class="btn-add-to-cart" id="addToCartBtn">
                        <i class="fas fa-basket-shopping"></i> <?= fdt('add_to_cart', $current_lang) ?>
                    </button>
                    <button class="btn-favorite <?= $is_favorite ? 'active' : '' ?>" onclick="toggleFavorite(<?= $food['id'] ?>, this)">
                        <i class="fas fa-heart"></i> <?= $is_favorite ? fdt('saved', $current_lang) : fdt('save', $current_lang) ?>
                    </button>
                </div>
            </div>
        </div>

        <div class="rating-summary" id="ratingSummary">
            <div class="summary-title">
                <i class="fas fa-chart-line"></i>
                <span><?= fdt('customer_ratings', $current_lang) ?></span>
            </div>
            <div class="rating-overview">
                <div class="average-rating">
                    <div class="average-number" id="avgRatingNumber"><?= number_format($avg_rating, 1) ?></div>
                    <div class="average-stars" id="avgRatingStars">
                        <?php 
                        for($i = 1; $i <= 5; $i++): 
                        ?>
                            <?php if($i <= round($avg_rating)): ?>
                                <i class="fas fa-star" style="color: #fbbf24;"></i>
                            <?php elseif($i - 0.5 <= $avg_rating): ?>
                                <i class="fas fa-star-half-alt" style="color: #fbbf24;"></i>
                            <?php else: ?>
                                <i class="far fa-star" style="color: #fbbf24;"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <div class="reviews-count" id="totalReviewsCount"><?= fdt('based_on', $current_lang) ?> <?= $total_ratings ?> <?= fdt('ratings', $current_lang) ?></div>
                </div>
                <div class="rating-bars" id="ratingBars">
                    <?php for($i = 5; $i >= 1; $i--): ?>
                    <div class="rating-bar-item" data-rating="<?= $i ?>">
                        <div class="rating-star-label"><?= $i ?> <i class="fas fa-star"></i></div>
                        <div class="bar-container">
                            <div class="bar-fill" style="width: <?= $total_ratings > 0 ? ($rating_counts[$i] / $total_ratings) * 100 : 0 ?>%;"></div>
                        </div>
                        <div class="rating-percent"><?= $total_ratings > 0 ? round(($rating_counts[$i] / $total_ratings) * 100) : 0 ?>%</div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <div class="rate-section" id="rateSection">
            <div class="rate-title">
                <i class="fas fa-star"></i> <?= fdt('rate_this_food', $current_lang) ?>
            </div>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <p><a href="login.php" style="color: #14b8a6;"><?= fdt('login_to_rate', $current_lang) ?></a> <?= fdt('login_to_rate_text', $current_lang) ?></p>
            <?php elseif ($user_rated): ?>
                <div class="already-rated" id="alreadyRatedMessage">
                    <i class="fas fa-check-circle"></i> <?= fdt('already_rated', $current_lang) ?> <?= $user_rating_value ?> <i class="fas fa-star"></i> 
                    <?php if ($user_comment): ?>
                        <br><small>"<?= htmlspecialchars($user_comment) ?>"</small>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="rate-stars" id="rateStars">
                    <i class="far fa-star rate-star" data-value="1"></i>
                    <i class="far fa-star rate-star" data-value="2"></i>
                    <i class="far fa-star rate-star" data-value="3"></i>
                    <i class="far fa-star rate-star" data-value="4"></i>
                    <i class="far fa-star rate-star" data-value="5"></i>
                </div>
                <textarea id="ratingComment" class="comment-input" placeholder="<?= fdt('add_comment', $current_lang) ?>"></textarea>
                <div>
                    <button id="submitRatingBtn" class="submit-rating-btn" disabled>
                        <i class="fas fa-paper-plane"></i> <?= fdt('submit_rating', $current_lang) ?>
                    </button>
                </div>
                <p style="font-size: 13px; color: var(--text-secondary); margin-top: 12px;"><?= fdt('rating_hint', $current_lang) ?></p>
            <?php endif; ?>
        </div>

        <div class="reviews-section">
            <div class="summary-title">
                <i class="fas fa-comments"></i>
                <span><?= fdt('customer_comments', $current_lang) ?></span>
            </div>
            <div id="reviewsList">
                <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
                    <?php while($review = $reviews_result->fetch_assoc()): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <div class="reviewer-name">
                                <i class="fas fa-user-circle"></i> <?= htmlspecialchars($review['user_name']) ?>
                            </div>
                            <div class="review-stars">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <?php if($i <= $review['rating']): ?>
                                        <i class="fas fa-star"></i>
                                    <?php elseif($i - 0.5 <= $review['rating']): ?>
                                        <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <div class="review-date">
                                <?= date('d/m/Y', strtotime($review['created_at'])) ?>
                            </div>
                        </div>
                        <div class="review-comment">
                            <?= htmlspecialchars($review['comment'] ?? fdt('no_comment', $current_lang)) ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; color: var(--text-secondary); padding: 20px;"><?= fdt('no_reviews', $current_lang) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($related_result && $related_result->num_rows > 0): ?>
        <div class="related-section">
            <div class="related-title">
                <i class="fas fa-utensils"></i>
                <span><?= fdt('related_foods', $current_lang) ?></span>
            </div>
            <div class="related-grid">
                <?php while($related = $related_result->fetch_assoc()): 
                    $related_discount_price = $related['price'] - ($related['price'] * $related['discount'] / 100);
                ?>
                    <div class="related-card" onclick="window.location.href='food_detail.php?id=<?= $related['id'] ?>'">
                        <img src="<?= htmlspecialchars($related['image']) ?>" alt="<?= htmlspecialchars($related['name']) ?>" class="related-image" onerror="this.src='https://placehold.co/250x160?text=Food'">
                        <div class="related-info">
                            <div class="related-name"><?= htmlspecialchars($related['name']) ?></div>
                            <div class="related-price">
                                <?php if ($related['discount'] > 0): ?>
                                    <span>$<?= number_format($related['price'], 2) ?></span>
                                    $<?= number_format($related_discount_price, 2) ?>
                                <?php else: ?>
                                    $<?= number_format($related['price'], 2) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php include_once 'includes/footer.php'; ?>

<script>
    // ===== THEME SYNC WITH HEADER =====
    // Listen for theme changes from header and update body attribute
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    let selectedRatingValue = 0;
    let currentQuantity = 1;
    
    // Base price without size adjustment
    let basePrice = <?= $base_price ?>;
    
    // Size and sugar variables
    let selectedSizeId = <?= !empty($size_options) ? $size_options[0]['id'] : 0 ?>;
    let selectedSizeName = '<?= !empty($size_options) ? addslashes($size_options[0]['name']) : '' ?>';
    let selectedSizeAdjustment = <?= !empty($size_options) ? $size_options[0]['price_adjustment'] : 0 ?>;
    let selectedSugarId = <?= !empty($sugar_options) ? $sugar_options[0]['id'] : 0 ?>;
    let selectedSugarName = '<?= !empty($sugar_options) ? addslashes($sugar_options[0]['name']) : '' ?>';
    
    // Current unit price
    let unitPrice = basePrice + selectedSizeAdjustment;
    
    // Quantity functions
    function changeQuantity(delta) {
        let newQuantity = currentQuantity + delta;
        if (newQuantity < 1) newQuantity = 1;
        if (newQuantity > 99) newQuantity = 99;
        
        currentQuantity = newQuantity;
        document.getElementById('quantityValue').textContent = currentQuantity;
        
        // Update total price
        updateTotalPrice();
    }
    
    // Update total price display
    function updateTotalPrice() {
        const total = unitPrice * currentQuantity;
        document.getElementById('totalPrice').textContent = '$' + total.toFixed(2);
    }
    
    // Update unit price display
    function updateUnitPrice() {
        document.getElementById('unitPrice').textContent = '$' + unitPrice.toFixed(2);
        updateTotalPrice();
    }
    
    // Size selection function
    function selectSize(button) {
        // Get data from button
        const sizeId = parseInt(button.getAttribute('data-size-id'));
        const sizeName = button.getAttribute('data-size-name');
        const priceAdjustment = parseFloat(button.getAttribute('data-price-adjustment'));
        
        // Update UI
        document.querySelectorAll('.size-option-btn').forEach(btn => btn.classList.remove('active'));
        button.classList.add('active');
        
        // Update variables
        selectedSizeId = sizeId;
        selectedSizeName = sizeName;
        selectedSizeAdjustment = priceAdjustment;
        
        // Recalculate unit price
        unitPrice = basePrice + selectedSizeAdjustment;
        
        // Update displays
        updateUnitPrice();
    }
    
    // Sugar selection function
    function selectSugar(button) {
        // Get data from button
        const sugarId = parseInt(button.getAttribute('data-sugar-id'));
        const sugarName = button.getAttribute('data-sugar-name');
        
        // Update UI
        document.querySelectorAll('.sugar-option-btn').forEach(btn => btn.classList.remove('active'));
        button.classList.add('active');
        
        // Update variables
        selectedSugarId = sugarId;
        selectedSugarName = sugarName;
    }
    
    // Add to cart function
    function addToCartWithQuantity() {
        const button = document.getElementById('addToCartBtn');
        const originalText = button.innerHTML;
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            if (confirm('<?= $current_lang === 'en' ? 'Please login to add items to cart. Do you want to login now?' : 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទំនិញទៅកន្ត្រក។ តើអ្នកចង់ចូលប្រព័ន្ធឥឡូវនេះទេ?' ?>')) {
                window.location.href = 'login.php';
            }
            return;
        <?php endif; ?>
        
        button.innerHTML = '<i class="fas fa-spinner fa-pulse"></i>';
        button.disabled = true;
        
        let postData = `action=add_to_cart&food_id=<?= $food_id ?>&quantity=${currentQuantity}`;
        
        <?php if (!empty($size_options)): ?>
        postData += `&size_id=${selectedSizeId}&size_name=${encodeURIComponent(selectedSizeName)}`;
        <?php endif; ?>
        
        <?php if (!empty($sugar_options)): ?>
        postData += `&sugar_id=${selectedSugarId}&sugar_name=${encodeURIComponent(selectedSugarName)}`;
        <?php endif; ?>
        
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: postData
        })
        .then(response => response.json())
        .then(data => {
            button.innerHTML = originalText;
            button.disabled = false;
            
            if (data.success) {
                showToast(data.message, 'success');
                if (data.cart_count !== undefined) updateCartBadge(data.cart_count);
                button.style.transform = 'scale(0.96)';
                setTimeout(() => { button.style.transform = ''; }, 200);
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
            console.error('Error:', error);
            showToast('<?= $current_lang === 'en' ? 'An error occurred while adding to cart. Please try again.' : 'មានបញ្ហាក្នុងការបន្ថែមទំនិញ។ សូមព្យាយាមម្តងទៀត។' ?>', 'error');
        });
    }
    
    // Attach event listener to add to cart button
    document.getElementById('addToCartBtn').addEventListener('click', addToCartWithQuantity);
    
    function showToast(message, type = 'success') {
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
        
        setTimeout(() => {
            if (toast && toast.parentNode) {
                toast.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }
        }, 4000);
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
    
    function updateRatingDisplay(data) {
        document.getElementById('avgRatingNumber').textContent = data.new_rating.toFixed(1);
        document.getElementById('ratingValue').textContent = data.new_rating.toFixed(1);
        
        document.getElementById('totalReviewsCount').textContent = `<?= fdt('based_on', $current_lang) ?> ${data.new_total_ratings} <?= fdt('ratings', $current_lang) ?>`;
        document.getElementById('reviewsCount').textContent = `(${data.new_total_ratings} <?= fdt('ratings', $current_lang) ?>)`;
        
        const avgStarsContainer = document.getElementById('avgRatingStars');
        const fullStars = Math.floor(data.new_rating);
        const hasHalfStar = (data.new_rating - fullStars) >= 0.5;
        
        avgStarsContainer.innerHTML = '';
        for (let i = 1; i <= 5; i++) {
            if (i <= fullStars) {
                avgStarsContainer.innerHTML += '<i class="fas fa-star" style="color: #fbbf24;"></i>';
            } else if (i === fullStars + 1 && hasHalfStar) {
                avgStarsContainer.innerHTML += '<i class="fas fa-star-half-alt" style="color: #fbbf24;"></i>';
            } else {
                avgStarsContainer.innerHTML += '<i class="far fa-star" style="color: #fbbf24;"></i>';
            }
        }
        
        const productStarsContainer = document.getElementById('ratingStars');
        productStarsContainer.innerHTML = '';
        for (let i = 1; i <= 5; i++) {
            if (i <= fullStars) {
                productStarsContainer.innerHTML += '<i class="fas fa-star"></i>';
            } else if (i === fullStars + 1 && hasHalfStar) {
                productStarsContainer.innerHTML += '<i class="fas fa-star-half-alt"></i>';
            } else {
                productStarsContainer.innerHTML += '<i class="far fa-star"></i>';
            }
        }
        
        for (let i = 5; i >= 1; i--) {
            const barItem = document.querySelector(`.rating-bar-item[data-rating="${i}"]`);
            if (barItem) {
                const barFill = barItem.querySelector('.bar-fill');
                const percentSpan = barItem.querySelector('.rating-percent');
                const percentage = data.percentages[i];
                barFill.style.width = percentage + '%';
                percentSpan.textContent = percentage + '%';
            }
        }
    }
    
    function toggleFavorite(foodId, button) {
        <?php if (!isset($_SESSION['user_id'])): ?>
            if (confirm('<?= $current_lang === 'en' ? 'Please login to add to favorites. Do you want to login now?' : 'សូមចូលប្រព័ន្ធដើម្បីបន្ថែមទៅក្នុងបញ្ជីចូលចិត្ត។ តើអ្នកចង់ចូលប្រព័ន្ធឥឡូវនេះទេ?' ?>')) {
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
            body: `action=add_to_favorites&food_id=${foodId}`
        })
        .then(response => response.json())
        .then(data => {
            button.disabled = false;
            
            if (data.success) {
                showToast(data.message, 'success');
                if (data.favorite_count !== undefined) {
                    updateFavoriteBadge(data.favorite_count);
                }
                
                if (data.action === 'added') {
                    button.innerHTML = '<i class="fas fa-heart"></i> <?= fdt('saved', $current_lang) ?>';
                    button.classList.add('active');
                } else {
                    button.innerHTML = '<i class="fas fa-heart"></i> <?= fdt('save', $current_lang) ?>';
                    button.classList.remove('active');
                }
            } else {
                showToast(data.message, 'error');
                button.innerHTML = originalText;
                button.classList.remove('active');
                if (data.redirect) {
                    setTimeout(() => window.location.href = data.redirect, 2000);
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            button.innerHTML = originalText;
            button.disabled = false;
            showToast('<?= $current_lang === 'en' ? 'An error occurred. Please try again.' : 'មានបញ្ហាក្នុងការដំណើរការ។ សូមព្យាយាមម្តងទៀត។' ?>', 'error');
        });
    }
    
    <?php if (isset($_SESSION['user_id']) && !$user_rated): ?>
    const stars = document.querySelectorAll('.rate-star');
    const submitBtn = document.getElementById('submitRatingBtn');
    const commentInput = document.getElementById('ratingComment');
    
    function updateSubmitButton() {
        submitBtn.disabled = selectedRatingValue === 0;
    }
    
    stars.forEach(star => {
        star.addEventListener('mouseenter', function() {
            const value = parseInt(this.getAttribute('data-value'));
            stars.forEach((s, index) => {
                if (index < value) {
                    s.className = 'fas fa-star rate-star';
                    s.style.color = '#fbbf24';
                } else {
                    s.className = 'far fa-star rate-star';
                    s.style.color = '#cbd5e1';
                }
            });
        });
        
        star.addEventListener('click', function() {
            selectedRatingValue = parseInt(this.getAttribute('data-value'));
            stars.forEach((s, index) => {
                if (index < selectedRatingValue) {
                    s.className = 'fas fa-star rate-star selected-rating';
                    s.style.color = '#fbbf24';
                } else {
                    s.className = 'far fa-star rate-star';
                    s.style.color = '#cbd5e1';
                }
            });
            updateSubmitButton();
        });
    });
    
    document.getElementById('rateStars').addEventListener('mouseleave', function() {
        stars.forEach((star, index) => {
            if (index < selectedRatingValue) {
                star.className = 'fas fa-star rate-star selected-rating';
                star.style.color = '#fbbf24';
            } else {
                star.className = 'far fa-star rate-star';
                star.style.color = '#cbd5e1';
            }
        });
    });
    
    submitBtn.addEventListener('click', function() {
        if (selectedRatingValue === 0) {
            showToast('<?= fdt('please_select_rating', $current_lang) ?>', 'warning');
            return;
        }
        
        const comment = commentInput.value.trim();
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> <?= fdt('sending', $current_lang) ?>';
        
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `action=submit_rating&food_id=<?= $food_id ?>&rating=${selectedRatingValue}&comment=${encodeURIComponent(comment)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                updateRatingDisplay(data);
                
                const reviewsList = document.getElementById('reviewsList');
                const emptyMessage = reviewsList.querySelector('p');
                if (emptyMessage && emptyMessage.textContent.includes('<?= $current_lang === 'en' ? 'No reviews yet' : 'មិនទាន់មានការវាយតម្លៃ' ?>')) {
                    reviewsList.innerHTML = data.review_html;
                } else {
                    reviewsList.insertAdjacentHTML('afterbegin', data.review_html);
                }
                
                const rateSection = document.getElementById('rateSection');
                rateSection.innerHTML = `
                    <div class="rate-title">
                        <i class="fas fa-star"></i> <?= fdt('rate_this_food', $current_lang) ?>
                    </div>
                    <div class="already-rated">
                        <i class="fas fa-check-circle"></i> <?= fdt('already_rated', $current_lang) ?> ${selectedRatingValue} <i class="fas fa-star"></i>
                        ${comment ? `<br><small>"${escapeHtml(comment)}"</small>` : ''}
                    </div>
                `;
            } else {
                showToast(data.message, 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> <?= fdt('submit_rating', $current_lang) ?>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('<?= $current_lang === 'en' ? 'An error occurred while rating. Please try again.' : 'មានបញ្ហាក្នុងការវាយតម្លៃ។ សូមព្យាយាមម្តងទៀត។' ?>', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> <?= fdt('submit_rating', $current_lang) ?>';
        });
    });
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    <?php endif; ?>
</script>

</body>
</html>