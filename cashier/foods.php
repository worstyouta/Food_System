<?php
include("../database/db.php");
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../cashier/login.php");
    exit;
}

// Default image constant
define('DEFAULT_FOOD_IMAGE', '../assets/images/food-placeholder.png');

// Handle image upload via AJAX
if (isset($_POST['upload_food_image'])) {
    $response = ['success' => false, 'message' => '', 'image_url' => ''];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'food_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $upload_path = '../uploads/foods/' . $new_filename;
            
            // Create directory if not exists
            if (!file_exists('../uploads/foods/')) {
                mkdir('../uploads/foods/', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $response['success'] = true;
                $response['message'] = "បានផ្ទុករូបភាពដោយជោគជ័យ!";
                $response['image_url'] = '../uploads/foods/' . $new_filename;
            } else {
                $response['message'] = "បរាជ័យក្នុងការផ្ទុករូបភាព";
            }
        } else {
            $response['message'] = "សូមជ្រើសរើសឯកសារប្រភេទ JPG, PNG, GIF ឬ WEBP";
        }
    } else {
        $response['message'] = "សូមជ្រើសរើសរូបភាព";
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Add Food via AJAX
if (isset($_POST['ajax_add_food'])) {
    $name = trim($_POST['name']);
    $price = trim($_POST['price']);
    $cat = (int)$_POST['category'];
    $image = trim($_POST['image']);
    $desc = trim($_POST['description']);
    $rating = trim($_POST['rating']) === "" ? 0.0 : (float)$_POST['rating'];
    $discount = trim($_POST['discount']) === "" ? 0.0 : (float)$_POST['discount'];
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $has_size_options = isset($_POST['has_size_options']) ? (int)$_POST['has_size_options'] : 0;
    $has_sugar_options = isset($_POST['has_sugar_options']) ? (int)$_POST['has_sugar_options'] : 0;
    
    $response = ['success' => false, 'message' => ''];
    
    if ($name === "" || $price === "" || $cat === 0) {
        $response['message'] = "សូមបំពេញគ្រប់វាលដែលត្រូវការ។";
    } elseif (!is_numeric($price) || $price < 0) {
        $response['message'] = "តម្លៃត្រូវតែជាលេខវិជ្ជមាន។";
    } elseif ($rating < 0 || $rating > 5) {
        $response['message'] = "ពិន្ទុវាយតម្លៃត្រូវតែនៅចន្លោះ 0 និង 5។";
    } elseif ($discount < 0 || $discount > 100) {
        $response['message'] = "បញ្ចុះតម្លៃត្រូវតែនៅចន្លោះ 0 និង 100។";
    } else {
        $imageToStore = empty($image) ? '' : $image;
        
        $stmt = $conn->prepare("INSERT INTO foods (category_id, name, description, price, image, rating, discount, status, has_size_options, has_sugar_options) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issddssdii", $cat, $name, $desc, $price, $imageToStore, $rating, $discount, $status, $has_size_options, $has_sugar_options);
        
        if ($stmt->execute()) {
            $food_id = $stmt->insert_id;
            
            // Handle size options
            if ($has_size_options == 1 && isset($_POST['sizes']) && !empty($_POST['sizes'])) {
                $sizes = json_decode($_POST['sizes'], true);
                if (is_array($sizes)) {
                    foreach ($sizes as $index => $size) {
                        if (!empty($size['name'])) {
                            $size_stmt = $conn->prepare("INSERT INTO size (food_id, name, price_adjustment, sort_order) VALUES (?, ?, ?, ?)");
                            $size_stmt->bind_param("isdi", $food_id, $size['name'], $size['price_adjustment'], $index);
                            $size_stmt->execute();
                            $size_stmt->close();
                        }
                    }
                }
            }
            
            // Handle sugar options
            if ($has_sugar_options == 1 && isset($_POST['sugars']) && !empty($_POST['sugars'])) {
                $sugars = json_decode($_POST['sugars'], true);
                if (is_array($sugars)) {
                    foreach ($sugars as $index => $sugar) {
                        if (!empty($sugar['name'])) {
                            $sugar_stmt = $conn->prepare("INSERT INTO sugar_levels (food_id, name, sort_order) VALUES (?, ?, ?)");
                            $sugar_stmt->bind_param("isi", $food_id, $sugar['name'], $index);
                            $sugar_stmt->execute();
                            $sugar_stmt->close();
                        }
                    }
                }
            }
            
            $response['success'] = true;
            $response['message'] = "បានបន្ថែមមុខម្ហូបដោយជោគជ័យ!";
            $response['id'] = $food_id;
        } else {
            $response['message'] = "បរាជ័យក្នុងការបន្ថែមមុខម្ហូប: " . $stmt->error;
        }
        $stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Update Food via AJAX
if (isset($_POST['ajax_update_food'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $price = trim($_POST['price']);
    $cat = (int)$_POST['category'];
    $image = trim($_POST['image']);
    $desc = trim($_POST['description']);
    $rating = trim($_POST['rating']) === "" ? 0.0 : (float)$_POST['rating'];
    $discount = trim($_POST['discount']) === "" ? 0.0 : (float)$_POST['discount'];
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $has_size_options = isset($_POST['has_size_options']) ? (int)$_POST['has_size_options'] : 0;
    $has_sugar_options = isset($_POST['has_sugar_options']) ? (int)$_POST['has_sugar_options'] : 0;
    
    $response = ['success' => false, 'message' => ''];
    
    if ($name === "" || $price === "" || $cat === 0) {
        $response['message'] = "សូមបំពេញគ្រប់វាលដែលត្រូវការ។";
    } elseif (!is_numeric($price) || $price < 0) {
        $response['message'] = "តម្លៃត្រូវតែជាលេខវិជ្ជមាន។";
    } elseif ($rating < 0 || $rating > 5) {
        $response['message'] = "ពិន្ទុវាយតម្លៃត្រូវតែនៅចន្លោះ 0 និង 5។";
    } elseif ($discount < 0 || $discount > 100) {
        $response['message'] = "បញ្ចុះតម្លៃត្រូវតែនៅចន្លោះ 0 និង 100។";
    } else {
        $imageToStore = empty($image) ? '' : $image;
        
        $stmt = $conn->prepare("UPDATE foods SET name=?, description=?, price=?, category_id=?, image=?, rating=?, discount=?, status=?, has_size_options=?, has_sugar_options=? WHERE id=?");
        $stmt->bind_param("ssddssdiiii", $name, $desc, $price, $cat, $imageToStore, $rating, $discount, $status, $has_size_options, $has_sugar_options, $id);
        
        if ($stmt->execute()) {
            // Delete existing options
            $del_size = $conn->prepare("DELETE FROM size WHERE food_id = ?");
            $del_size->bind_param("i", $id);
            $del_size->execute();
            $del_size->close();
            
            $del_sugar = $conn->prepare("DELETE FROM sugar_levels WHERE food_id = ?");
            $del_sugar->bind_param("i", $id);
            $del_sugar->execute();
            $del_sugar->close();
            
            // Handle size options
            if ($has_size_options == 1 && isset($_POST['sizes']) && !empty($_POST['sizes'])) {
                $sizes = json_decode($_POST['sizes'], true);
                if (is_array($sizes)) {
                    foreach ($sizes as $index => $size) {
                        if (!empty($size['name'])) {
                            $size_stmt = $conn->prepare("INSERT INTO size (food_id, name, price_adjustment, sort_order) VALUES (?, ?, ?, ?)");
                            $size_stmt->bind_param("isdi", $id, $size['name'], $size['price_adjustment'], $index);
                            $size_stmt->execute();
                            $size_stmt->close();
                        }
                    }
                }
            }
            
            // Handle sugar options
            if ($has_sugar_options == 1 && isset($_POST['sugars']) && !empty($_POST['sugars'])) {
                $sugars = json_decode($_POST['sugars'], true);
                if (is_array($sugars)) {
                    foreach ($sugars as $index => $sugar) {
                        if (!empty($sugar['name'])) {
                            $sugar_stmt = $conn->prepare("INSERT INTO sugar_levels (food_id, name, sort_order) VALUES (?, ?, ?)");
                            $sugar_stmt->bind_param("isi", $id, $sugar['name'], $index);
                            $sugar_stmt->execute();
                            $sugar_stmt->close();
                        }
                    }
                }
            }
            
            $response['success'] = true;
            $response['message'] = "បានកែប្រែមុខម្ហូបដោយជោគជ័យ!";
        } else {
            $response['message'] = "បរាជ័យក្នុងការកែប្រែមុខម្ហូប: " . $stmt->error;
        }
        $stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Fetch Food Details for Edit
if (isset($_POST['ajax_fetch_food_details'])) {
    $id = (int)$_POST['id'];
    $response = ['success' => false, 'message' => '', 'food' => null, 'sizes' => [], 'sugars' => []];
    
    $stmt = $conn->prepare("SELECT f.*, c.name as category_name FROM foods f LEFT JOIN categories c ON f.category_id = c.id WHERE f.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $food = $result->fetch_assoc();
    $stmt->close();
    
    if ($food) {
        $response['success'] = true;
        $response['food'] = $food;
        
        // Get size options
        $size_stmt = $conn->prepare("SELECT * FROM size WHERE food_id = ? ORDER BY sort_order");
        $size_stmt->bind_param("i", $id);
        $size_stmt->execute();
        $size_result = $size_stmt->get_result();
        while ($size = $size_result->fetch_assoc()) {
            $response['sizes'][] = $size;
        }
        $size_stmt->close();
        
        // Get sugar options
        $sugar_stmt = $conn->prepare("SELECT * FROM sugar_levels WHERE food_id = ? ORDER BY sort_order");
        $sugar_stmt->bind_param("i", $id);
        $sugar_stmt->execute();
        $sugar_result = $sugar_stmt->get_result();
        while ($sugar = $sugar_result->fetch_assoc()) {
            $response['sugars'][] = $sugar;
        }
        $sugar_stmt->close();
    } else {
        $response['message'] = "រកមិនឃើញមុខម្ហូប";
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Toggle Status via AJAX
if (isset($_POST['ajax_toggle_status'])) {
    $id = (int)$_POST['id'];
    $response = ['success' => false, 'message' => ''];
    
    $stmt = $conn->prepare("SELECT status, name FROM foods WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $food = $result->fetch_assoc();
    $stmt->close();
    
    if ($food) {
        $newStatus = $food['status'] == 1 ? 0 : 1;
        $updateStmt = $conn->prepare("UPDATE foods SET status = ? WHERE id = ?");
        $updateStmt->bind_param("ii", $newStatus, $id);
        if ($updateStmt->execute()) {
            $response['success'] = true;
            $response['message'] = $newStatus == 1 ? "បានដំណើរការមុខម្ហូបដោយជោគជ័យ!" : "បានបិទដំណើរការមុខម្ហូបដោយជោគជ័យ!";
            $response['new_status'] = $newStatus;
            $response['food_name'] = $food['name'];
        } else {
            $response['message'] = "បរាជ័យក្នុងការប្តូរស្ថានភាព: " . $updateStmt->error;
        }
        $updateStmt->close();
    } else {
        $response['message'] = "រកមិនឃើញមុខម្ហូប។";
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Delete Food via AJAX
if (isset($_POST['ajax_delete_food'])) {
    $id = (int)$_POST['id'];
    $response = ['success' => false, 'message' => ''];
    
    // Delete associated options first
    $del_size = $conn->prepare("DELETE FROM size WHERE food_id = ?");
    $del_size->bind_param("i", $id);
    $del_size->execute();
    $del_size->close();
    
    $del_sugar = $conn->prepare("DELETE FROM sugar_levels WHERE food_id = ?");
    $del_sugar->bind_param("i", $id);
    $del_sugar->execute();
    $del_sugar->close();
    
    $stmt = $conn->prepare("DELETE FROM foods WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = "បានលុបមុខម្ហូបដោយជោគជ័យ!";
    } else {
        $response['message'] = "បរាជ័យក្នុងការលុបមុខម្ហូប: " . $stmt->error;
    }
    $stmt->close();
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Fetch Foods via AJAX with search, filter, and sort
if (isset($_POST['ajax_fetch_foods'])) {
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    $categoryFilter = isset($_POST['category']) ? (int)$_POST['category'] : 0;
    $statusFilter = isset($_POST['status']) ? (int)$_POST['status'] : -1;
    $sortBy = isset($_POST['sort']) ? $_POST['sort'] : 'newest';
    
    $sql = "SELECT f.*, c.name AS category_name 
            FROM foods f 
            LEFT JOIN categories c ON f.category_id = c.id 
            WHERE 1=1";
    $params = [];
    $types = "";
    
    // Search filter
    if (!empty($search)) {
        $sql .= " AND (f.name LIKE ? OR f.description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= "ss";
    }
    
    // Category filter
    if ($categoryFilter > 0) {
        $sql .= " AND f.category_id = ?";
        $params[] = $categoryFilter;
        $types .= "i";
    }
    
    // Status filter
    if ($statusFilter >= 0) {
        $sql .= " AND f.status = ?";
        $params[] = $statusFilter;
        $types .= "i";
    }
    
    // Sorting
    switch ($sortBy) {
        case 'price_low':
            $sql .= " ORDER BY f.price ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY f.price DESC";
            break;
        case 'rating':
            $sql .= " ORDER BY f.rating DESC";
            break;
        case 'discount':
            $sql .= " ORDER BY f.discount DESC";
            break;
        case 'name_asc':
            $sql .= " ORDER BY f.name ASC";
            break;
        case 'name_desc':
            $sql .= " ORDER BY f.name DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY f.id DESC";
            break;
    }
    
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $foods = $stmt->get_result();
    
    $html = '';
    if ($foods && $foods->num_rows > 0) {
        while ($row = $foods->fetch_assoc()) {
            $imageSrc = !empty($row['image']) ? htmlspecialchars($row['image']) : DEFAULT_FOOD_IMAGE;
            $statusClass = $row['status'] == 0 ? 'inactive' : '';
            
            if ($row['discount'] > 0) {
                $discountedPrice = $row['price'] * (1 - $row['discount'] / 100);
                $priceDisplay = '<span class="original-price">$' . number_format($row['price'], 2) . '</span>
                                <span class="discounted-price">$' . number_format($discountedPrice, 2) . '</span>';
                $discountBadge = '<span class="discount-badge">-' . $row['discount'] . '%</span>';
            } else {
                $priceDisplay = '<span class="normal-price">$' . number_format($row['price'], 2) . '</span>';
                $discountBadge = '';
            }
            
            $rating = (float)$row['rating'];
            $stars = '';
            for ($i = 1; $i <= 5; $i++) {
                if ($i <= $rating) {
                    $stars .= '<i class="fas fa-star"></i>';
                } elseif ($i - 0.5 <= $rating) {
                    $stars .= '<i class="fas fa-star-half-alt"></i>';
                } else {
                    $stars .= '<i class="far fa-star"></i>';
                }
            }
            
            $statusBadge = $row['status'] == 1 ? 
                '<span class="status-badge active"><i class="fas fa-check-circle"></i> កំពុងដំណើរការ</span>' : 
                '<span class="status-badge inactive"><i class="fas fa-ban"></i> បិទដំណើរការ</span>';
            
            $description = htmlspecialchars($row['description']);
            $shortDesc = strlen($description) > 80 ? substr($description, 0, 80) . '...' : ($description ?: 'គ្មានការពណ៌នា');
            
            // Get option badges
            $optionBadges = '';
            if ($row['has_size_options'] == 1) {
                $optionBadges .= '<span class="option-badge"><i class="fas fa-expand-alt"></i> មានទំហំ</span>';
            }
            if ($row['has_sugar_options'] == 1) {
                $optionBadges .= '<span class="option-badge"><i class="fas fa-cube"></i> មានកម្រិតស្ករ</span>';
            }
            
            $html .= '<div class="food-card ' . $statusClass . '" data-id="' . $row['id'] . '">
                        <div class="card-image">
                            <img src="' . $imageSrc . '" 
                                 alt="' . htmlspecialchars($row['name']) . '"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src=\'' . DEFAULT_FOOD_IMAGE . '\'; this.classList.add(\'error-img\');"
                                 onclick="openFullImage(this.src)">
                            <div class="image-overlay">
                                <button class="overlay-btn view-btn" onclick="viewFood(' . $row['id'] . ')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            ' . $discountBadge . '
                        </div>
                        <div class="card-content">
                            <div class="food-header">
                                <h3 class="food-title">' . htmlspecialchars($row['name']) . '</h3>
                                <div class="food-rating">
                                    ' . $stars . '
                                    <span>(' . number_format($rating, 1) . ')</span>
                                </div>
                            </div>
                            <div class="food-category">
                                <i class="fas fa-folder-open"></i>
                                <span>' . htmlspecialchars($row['category_name'] ?? 'គ្មានប្រភេទ') . '</span>
                            </div>
                            <div class="food-options">
                                ' . $optionBadges . '
                            </div>
                            <div class="food-description-preview">
                                <i class="fas fa-align-left"></i>
                                <p>' . $shortDesc . '</p>
                            </div>
                            <div class="food-price">
                                ' . $priceDisplay . '
                            </div>
                            <div class="food-status">
                                ' . $statusBadge . '
                            </div>
                            <div class="card-actions">
                                <button class="action-icon edit" onclick="editFood(' . $row['id'] . ')" title="កែប្រែមុខម្ហូប">
                                    <i class="fas fa-edit"></i>
                                    <span>កែប្រែ</span>
                                </button>
                                <button class="action-icon status" onclick="openStatusModal(' . $row['id'] . ', ' . $row['status'] . ', \'' . addslashes($row['name']) . '\')" title="' . ($row['status'] == 1 ? 'បិទដំណើរការ' : 'ដំណើរការ') . '">
                                    <i class="fas ' . ($row['status'] == 1 ? 'fa-ban' : 'fa-check-circle') . '"></i>
                                    <span>' . ($row['status'] == 1 ? 'បិទដំណើរការ' : 'ដំណើរការ') . '</span>
                                </button>
                                <button class="action-icon delete" onclick="deleteFood(' . $row['id'] . ', \'' . addslashes($row['name']) . '\')" title="លុបមុខម្ហូប">
                                    <i class="fas fa-trash-alt"></i>
                                    <span>លុប</span>
                                </button>
                            </div>
                        </div>
                    </div>';
        }
    } else {
        $html = '<div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3>រកមិនឃើញមុខម្ហូប</h3>
                    <p>សូមកែប្រែលក្ខខណ្ឌស្វែងរក ឬតម្រងរបស់អ្នក</p>
                    <button class="btn-primary" onclick="resetFilters()">
                        <i class="fas fa-undo-alt"></i> កំណត់តម្រងឡើងវិញ
                    </button>
                </div>';
    }
    
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

/* Fetch foods for initial load with default sorting */
$foods = $conn->query("
    SELECT f.*, c.name AS category_name
    FROM foods f
    LEFT JOIN categories c ON f.category_id = c.id
    ORDER BY f.id DESC
");

// Fetch categories for modals and filter dropdown
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['cashier_theme']) ? $_COOKIE['cashier_theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>គ្រប់គ្រងមុខម្ហូប</title>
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
        --search-bar-bg: #ffffff;
        --search-bar-border: 1px solid #fce7f3;
        --filter-select-bg: #ffffff;
        --btn-clear-bg: #fdf2f8;
        --btn-clear-hover: #fce7f3;
        --results-count-bg: #fdf2f8;
        --filter-tag-bg: #fdf2f8;
        --card-image-bg-start: #fdf2f8;
        --card-image-bg-end: #fce7f3;
        --overlay-bg: rgba(131, 24, 67, 0.7);
        --overlay-btn-bg: #ffffff;
        --overlay-btn-hover: #ec4899;
        --status-active-bg: #fdf2f8;
        --status-active-text: #db2777;
        --status-inactive-bg: #fee2e2;
        --status-inactive-text: #dc2626;
        --action-bg: #fdf2f8;
        --action-hover-edit: #ec4899;
        --action-hover-status: #f59e0b;
        --action-hover-delete: #ef4444;
        --modal-bg: #ffffff;
        --modal-header-start: #db2777;
        --modal-header-end: #ec4899;
        --modal-footer-bg: #fefefe;
        --modal-border: #fce7f3;
        --form-tip-bg: #fdf2f8;
        --info-box-bg: #fdf2f8;
        --warning-box-bg: #fff5f5;
        --warning-box-border: #ef4444;
    }

    /* Dark Theme */
    [data-theme="dark"] {
        --body-bg: #1a0c17;
        --card-bg: #2d1b2c;
        --card-border: 1px solid rgba(236, 72, 153, 0.25);
        --card-shadow: 0 10px 20px -8px rgba(0, 0, 0, 0.3);
        --card-hover-shadow: 0 24px 36px -16px rgba(0, 0, 0, 0.5);
        --text-primary: #fdf2f8;
        --text-secondary: #f472b6;
        --text-muted: #9a6b82;
        --input-border: rgba(236, 72, 153, 0.3);
        --input-focus: #f472b6;
        --search-bar-bg: #2d1b2c;
        --search-bar-border: 1px solid rgba(236, 72, 153, 0.25);
        --filter-select-bg: #2d1b2c;
        --btn-clear-bg: rgba(236, 72, 153, 0.15);
        --btn-clear-hover: rgba(236, 72, 153, 0.25);
        --results-count-bg: rgba(236, 72, 153, 0.15);
        --filter-tag-bg: rgba(236, 72, 153, 0.15);
        --card-image-bg-start: #2d1b2c;
        --card-image-bg-end: #1a0c17;
        --overlay-bg: rgba(0, 0, 0, 0.7);
        --overlay-btn-bg: #1e293b;
        --overlay-btn-hover: #ec4899;
        --status-active-bg: rgba(236, 72, 153, 0.15);
        --status-active-text: #f472b6;
        --status-inactive-bg: rgba(220, 38, 38, 0.15);
        --status-inactive-text: #f87171;
        --action-bg: rgba(236, 72, 153, 0.1);
        --action-hover-edit: #ec4899;
        --action-hover-status: #f59e0b;
        --action-hover-delete: #ef4444;
        --modal-bg: #2d1b2c;
        --modal-header-start: #db2777;
        --modal-header-end: #ec4899;
        --modal-footer-bg: #1a0c17;
        --modal-border: rgba(236, 72, 153, 0.25);
        --form-tip-bg: rgba(236, 72, 153, 0.1);
        --info-box-bg: rgba(236, 72, 153, 0.1);
        --warning-box-bg: rgba(220, 38, 38, 0.1);
        --warning-box-border: #ef4444;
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
        padding: 32px 36px;
        transition: all 0.25s ease;
    }

    @media (max-width: 992px) {
        .main-content {
            margin-left: 0;
            padding: 24px 20px;
        }
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 36px;
    }

    .header-title h1 {
        font-size: 32px;
        font-weight: 700;
        background: linear-gradient(135deg, #db2777 0%, #ec4899 50%, #f472b6 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 8px;
    }

    .header-title p {
        color: var(--text-secondary);
        font-size: 0.9rem;
        margin-top: 6px;
        font-weight: 450;
        transition: color 0.3s ease;
    }

    .search-filter-bar {
        background: var(--search-bar-bg);
        border-radius: 24px;
        padding: 20px 24px;
        margin-bottom: 32px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        border: var(--search-bar-border);
        transition: all 0.3s ease;
    }

    .search-container {
        display: flex;
        gap: 12px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }

    .search-box {
        flex: 1;
        position: relative;
    }

    .search-box i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #ec4899;
    }

    .search-box input {
        width: 100%;
        padding: 12px 16px 12px 44px;
        border: 2px solid var(--input-border);
        border-radius: 40px;
        font-family: 'Battambang', 'Inter', sans-serif;
        font-size: 0.9rem;
        transition: all 0.2s;
        background: var(--filter-select-bg);
        color: var(--text-primary);
    }

    .search-box input:focus {
        border-color: var(--input-focus);
        outline: none;
        box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.1);
    }

    .filter-group {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
    }

    .filter-select {
        padding: 10px 16px;
        border: 2px solid var(--input-border);
        border-radius: 40px;
        font-family: 'Battambang', 'Inter', sans-serif;
        font-size: 0.85rem;
        background: var(--filter-select-bg);
        color: var(--text-primary);
        cursor: pointer;
        transition: all 0.2s;
    }

    .filter-select:focus {
        border-color: var(--input-focus);
        outline: none;
    }

    .btn-clear-filters {
        background: var(--btn-clear-bg);
        border: none;
        padding: 10px 20px;
        border-radius: 40px;
        font-weight: 500;
        font-size: 0.85rem;
        font-family: 'Battambang', 'Inter', sans-serif;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #db2777;
    }

    .btn-clear-filters:hover {
        background: var(--btn-clear-hover);
        transform: translateY(-1px);
    }

    .results-info {
        margin-top: 12px;
        font-size: 0.8rem;
        color: var(--text-muted);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .results-count {
        background: var(--results-count-bg);
        padding: 4px 12px;
        border-radius: 20px;
        color: #db2777;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .active-filters {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .filter-tag {
        background: var(--filter-tag-bg);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #db2777;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .filter-tag button {
        background: none;
        border: none;
        cursor: pointer;
        color: #ef4444;
        font-weight: bold;
        font-size: 14px;
    }

    .btn-add-food {
        background: linear-gradient(105deg, #db2777, #ec4899, #f472b6);
        border: none;
        padding: 12px 28px;
        border-radius: 60px;
        font-weight: 600;
        font-size: 0.9rem;
        font-family: 'Battambang', 'Inter', sans-serif;
        color: white;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        transition: all 0.25s ease;
        box-shadow: 0 8px 18px rgba(219, 39, 119, 0.25);
    }

    .btn-add-food:hover {
        transform: translateY(-2px);
        box-shadow: 0 15px 28px rgba(219, 39, 119, 0.35);
    }

    .foods-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
        gap: 28px;
        animation: fadeUp 0.45s ease;
    }

    .food-card {
        background: var(--card-bg);
        border-radius: 28px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: var(--card-shadow);
        border: var(--card-border);
    }

    .food-card.inactive {
        opacity: 0.7;
    }

    .food-card:hover {
        transform: translateY(-6px);
        box-shadow: var(--card-hover-shadow);
    }

    .card-image {
        position: relative;
        height: 200px;
        background: linear-gradient(135deg, var(--card-image-bg-start) 0%, var(--card-image-bg-end) 100%);
        overflow: hidden;
        cursor: pointer;
    }

    .card-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .food-card:hover .card-image img:not(.error-img) {
        transform: scale(1.05);
    }

    .image-overlay {
        position: absolute;
        inset: 0;
        background: var(--overlay-bg);
        backdrop-filter: blur(3px);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.25s;
    }

    .food-card:hover .image-overlay {
        opacity: 1;
    }

    .overlay-btn {
        background: var(--overlay-btn-bg);
        border: none;
        width: 44px;
        height: 44px;
        border-radius: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        color: #1e293b;
        cursor: pointer;
        transition: 0.2s;
        box-shadow: 0 6px 14px rgba(0,0,0,0.1);
    }

    .overlay-btn:hover {
        background: var(--overlay-btn-hover);
        color: white;
        transform: scale(1.08);
    }

    .discount-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        padding: 4px 12px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 700;
        z-index: 2;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .card-content {
        padding: 20px 22px;
    }

    .food-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 12px;
    }

    .food-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--text-primary);
        margin: 0;
        transition: color 0.3s ease;
    }

    .food-rating {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        color: #fbbf24;
    }

    .food-rating span {
        color: var(--text-muted);
        margin-left: 2px;
    }

    .food-category {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #db2777;
        background: var(--status-active-bg);
        padding: 4px 12px;
        border-radius: 20px;
        margin-bottom: 12px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .food-category i {
        color: #ec4899;
        font-size: 11px;
    }

    .food-options {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }
    
    .option-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        background: var(--btn-clear-bg);
        border-radius: 20px;
        font-size: 10px;
        font-weight: 500;
        color: #db2777;
        font-family: 'Battambang', 'Inter', sans-serif;
    }
    
    .option-badge i {
        font-size: 9px;
    }

    .food-description-preview {
        display: flex;
        gap: 8px;
        font-size: 12px;
        color: var(--text-secondary);
        margin-bottom: 12px;
        line-height: 1.4;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .food-description-preview i {
        color: #ec4899;
        font-size: 11px;
        margin-top: 2px;
    }

    .food-description-preview p {
        flex: 1;
    }

    .food-price {
        margin-bottom: 12px;
    }

    .original-price {
        text-decoration: line-through;
        color: var(--text-muted);
        font-size: 13px;
        margin-right: 8px;
    }

    .discounted-price {
        color: #db2777;
        font-size: 20px;
        font-weight: 700;
    }

    .normal-price {
        font-size: 20px;
        font-weight: 700;
        color: #db2777;
    }

    .food-status {
        margin-bottom: 16px;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .status-badge.active {
        background: var(--status-active-bg);
        color: var(--status-active-text);
    }

    .status-badge.inactive {
        background: var(--status-inactive-bg);
        color: var(--status-inactive-text);
    }

    .card-actions {
        display: flex;
        gap: 12px;
        border-top: 1px solid var(--input-border);
        padding-top: 16px;
    }

    .action-icon {
        flex: 1;
        background: var(--action-bg);
        border: none;
        padding: 8px 0;
        border-radius: 40px;
        font-weight: 500;
        font-size: 0.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s;
        cursor: pointer;
        color: var(--text-primary);
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .action-icon i {
        font-size: 0.8rem;
    }

    .action-icon.edit:hover {
        background: var(--action-hover-edit);
        color: white;
    }

    .action-icon.status:hover {
        background: var(--action-hover-status);
        color: white;
    }

    .action-icon.delete:hover {
        background: var(--action-hover-delete);
        color: white;
    }

    .empty-state {
        grid-column: 1 / -1;
        text-align: center;
        background: var(--card-bg);
        border-radius: 48px;
        padding: 70px 32px;
        border: var(--card-border);
    }

    .empty-icon {
        width: 110px;
        height: 110px;
        background: linear-gradient(145deg, var(--card-image-bg-start), var(--card-image-bg-end));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
    }

    .empty-icon i {
        font-size: 3.2rem;
        color: #ec4899;
    }

    .empty-state h3 {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 8px;
        color: var(--text-primary);
    }

    .empty-state p {
        color: var(--text-secondary);
        margin-bottom: 20px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .btn-primary {
        background: linear-gradient(135deg, #db2777, #ec4899);
        border: none;
        padding: 10px 28px;
        border-radius: 40px;
        font-weight: 600;
        font-family: 'Battambang', 'Inter', sans-serif;
        color: white;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(219, 39, 119, 0.3);
    }

    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(8px);
        z-index: 20000;
        display: none;
        align-items: center;
        justify-content: center;
    }

    .modal-container {
        background: var(--modal-bg);
        border-radius: 32px;
        width: 90%;
        max-width: 800px;
        max-height: 90vh;
        overflow-y: auto;
        animation: slideUpModal 0.3s;
        box-shadow: 0 40px 70px rgba(0, 0, 0, 0.3);
    }

    .modal-header {
        padding: 24px 28px 20px;
        text-align: center;
        background: linear-gradient(120deg, var(--modal-header-start), var(--modal-header-end));
        color: white;
        position: relative;
    }

    .modal-icon {
        width: 56px;
        height: 56px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
    }

    .modal-icon i {
        font-size: 24px;
    }

    .modal-header h3 {
        font-size: 1.4rem;
        font-weight: 700;
    }

    .modal-close-btn {
        position: absolute;
        top: 18px;
        right: 22px;
        background: transparent;
        border: none;
        font-size: 26px;
        color: white;
        cursor: pointer;
        opacity: 0.8;
    }

    .modal-close-btn:hover {
        opacity: 1;
    }

    .modal-body {
        padding: 24px 28px 20px;
        max-height: 60vh;
        overflow-y: auto;
        color: var(--text-primary);
    }

    .form-field {
        margin-bottom: 20px;
    }

    .form-field label {
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        color: var(--text-primary);
        font-size: 0.85rem;
        transition: color 0.3s ease;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .form-field label i {
        color: #ec4899;
    }

    .form-field input,
    .form-field select,
    .form-field textarea {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid var(--input-border);
        border-radius: 20px;
        font-family: 'Battambang', 'Inter', sans-serif;
        transition: 0.2s;
        font-size: 0.9rem;
        background: var(--filter-select-bg);
        color: var(--text-primary);
    }

    .form-field input:focus,
    .form-field select:focus,
    .form-field textarea:focus {
        border-color: var(--input-focus);
        outline: none;
        box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.1);
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    /* Options Section */
    .options-section {
        margin-top: 20px;
        padding: 16px;
        background: var(--btn-clear-bg);
        border-radius: 20px;
    }
    
    .options-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
        flex-wrap: wrap;
        gap: 12px;
    }
    
    .options-header label {
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
    }
    
    .options-header input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
    }
    
    .btn-add-option {
        background: #db2777;
        color: white;
        border: none;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12px;
        cursor: pointer;
        font-family: 'Battambang', 'Inter', sans-serif;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    .btn-add-option:hover {
        background: #be185d;
    }
    
    .options-list {
        margin-top: 12px;
    }
    
    .option-item {
        display: flex;
        gap: 10px;
        margin-bottom: 10px;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .option-item input {
        flex: 1;
        padding: 8px 12px;
        border: 2px solid var(--input-border);
        border-radius: 12px;
        background: var(--filter-select-bg);
        color: var(--text-primary);
        font-family: 'Battambang', 'Inter', sans-serif;
    }
    
    .option-item input.price-input {
        width: 120px;
        flex: none;
        font-family: 'Battambang', 'Inter', sans-serif;
    }
    
    .remove-option {
        background: #ef4444;
        color: white;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    
    .remove-option:hover {
        background: #dc2626;
    }

    .image-upload-container {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        margin-bottom: 15px;
    }
    
    .image-url-input {
        flex: 2;
    }
    
    .image-file-upload {
        flex: 1;
        position: relative;
    }
    
    .file-upload-label {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 16px;
        background: var(--btn-clear-bg);
        border: 2px solid var(--input-border);
        border-radius: 16px;
        cursor: pointer;
        transition: all 0.2s;
        color: #db2777;
        font-weight: 500;
        font-size: 0.85rem;
        text-align: center;
        width: 100%;
    }
    
    .file-upload-label:hover {
        background: var(--btn-clear-hover);
        transform: translateY(-1px);
    }

    .image-preview {
        margin-top: 12px;
        text-align: center;
    }

    .preview-img {
        max-width: 100%;
        max-height: 120px;
        border-radius: 16px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        object-fit: cover;
    }

    .remove-image-btn {
        margin-top: 8px;
        padding: 6px 12px;
        background: #fef2f2;
        border: 1px solid #ef4444;
        border-radius: 20px;
        color: #dc2626;
        cursor: pointer;
        font-size: 12px;
        font-family: 'Battambang', 'Inter', sans-serif;
        transition: all 0.2s;
    }

    .remove-image-btn:hover {
        background: #ef4444;
        color: white;
    }

    .form-tip {
        background: var(--form-tip-bg);
        border-radius: 20px;
        padding: 10px 14px;
        font-size: 0.7rem;
        display: flex;
        gap: 10px;
        align-items: center;
        color: #db2777;
        margin-top: 16px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .modal-footer {
        padding: 16px 28px 24px;
        display: flex;
        gap: 12px;
        background: var(--modal-footer-bg);
        border-top: 1px solid var(--modal-border);
    }

    .btn-secondary {
        flex: 1;
        padding: 10px;
        border-radius: 40px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        background: var(--btn-clear-bg);
        color: #db2777;
        transition: all 0.2s;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .btn-secondary:hover {
        background: var(--btn-clear-hover);
    }

    .btn-primary-modal {
        flex: 1;
        padding: 10px;
        border-radius: 40px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        background: linear-gradient(135deg, #db2777, #ec4899);
        color: white;
        transition: all 0.2s;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .btn-primary-modal:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(219, 39, 119, 0.3);
    }

    .btn-danger {
        flex: 1;
        padding: 10px;
        border-radius: 40px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        background: #ef4444;
        color: white;
        transition: all 0.2s;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .btn-danger:hover {
        background: #dc2626;
    }

    .view-image {
        width: 150px;
        height: 150px;
        margin: 0 auto 20px;
        border-radius: 28px;
        overflow: hidden;
        box-shadow: 0 12px 24px rgba(0,0,0,0.1);
    }

    .view-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .view-name {
        font-size: 1.6rem;
        font-weight: 800;
        text-align: center;
        margin-bottom: 12px;
        color: var(--text-primary);
    }

    .view-description {
        text-align: left;
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid var(--input-border);
        color: var(--text-secondary);
        font-size: 0.9rem;
        line-height: 1.5;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .warning-box {
        background: var(--warning-box-bg);
        border-left: 4px solid var(--warning-box-border);
        padding: 12px;
        border-radius: 14px;
        margin-top: 16px;
        display: flex;
        gap: 10px;
        align-items: center;
        font-size: 0.8rem;
        color: #dc2626;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .info-box {
        background: var(--info-box-bg);
        border-left: 4px solid #ec4899;
        padding: 12px;
        border-radius: 14px;
        margin-top: 16px;
        display: flex;
        gap: 10px;
        align-items: center;
        font-size: 0.8rem;
        color: #db2777;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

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
        background: rgba(0,0,0,0.85);
        display: flex;
        gap: 12px;
        align-items: center;
        animation: slideInRight 0.2s ease;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(20px);}
        to { opacity: 1; transform: translateY(0);}
    }

    @keyframes slideUpModal {
        from { opacity: 0; transform: scale(0.96) translateY(20px);}
        to { opacity: 1; transform: scale(1) translateY(0);}
    }

    @keyframes slideInRight {
        from { opacity: 0; transform: translateX(50px);}
        to { opacity: 1; transform: translateX(0);}
    }

    @media (max-width: 768px) {
        .foods-grid {
            grid-template-columns: 1fr;
        }
        
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .card-actions {
            flex-direction: column;
        }
        
        .action-icon {
            width: 100%;
        }
        
        .modal-footer {
            flex-direction: column;
        }
        
        .search-container {
            flex-direction: column;
        }
        
        .filter-group {
            width: 100%;
        }
        
        .filter-select {
            flex: 1;
        }
        
        .image-upload-container {
            flex-direction: column;
        }
        
        .option-item {
            flex-direction: column;
        }
        
        .option-item input.price-input {
            width: 100%;
        }
    }
</style>
</head>

<body data-theme="<?= $current_theme ?>">
<?php include("includes/header.php"); ?>
<?php include("includes/sidebar.php"); ?>

<div class="cashier-wrapper">
    <main class="main-content">
        <div class="page-header">
            <div class="header-title">
                <h1>🍽️ មុខម្ហូប</h1>
                <p>គ្រប់គ្រងមុខម្ហូបឆ្ងាញ់ៗរបស់អ្នក និងរៀបចំម៉ឺនុយរបស់អ្នក</p>
            </div>
            <button class="btn-add-food" id="openAddFoodBtn">
                <i class="fas fa-plus-circle"></i> បន្ថែមមុខម្ហូបថ្មី
            </button>
        </div>

        <!-- Search and Filter Bar -->
        <div class="search-filter-bar">
            <div class="search-container">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="ស្វែងរកតាមឈ្មោះមុខម្ហូប ឬការពណ៌នា..." autocomplete="off">
                </div>
                <div class="filter-group">
                    <select id="categoryFilter" class="filter-select">
                        <option value="0">ប្រភេទទាំងអស់</option>
                        <?php if ($categories && $categories->num_rows > 0): ?>
                            <?php $categories->data_seek(0); while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                    
                    <select id="statusFilter" class="filter-select">
                        <option value="-1">ស្ថានភាពទាំងអស់</option>
                        <option value="1">កំពុងដំណើរការ</option>
                        <option value="0">បិទដំណើរការ</option>
                    </select>
                    
                    <select id="sortBy" class="filter-select">
                        <option value="newest">ថ្មីជាងគេ</option>
                        <option value="name_asc">ឈ្មោះ (ក-អ)</option>
                        <option value="name_desc">ឈ្មោះ (អ-ក)</option>
                        <option value="price_low">តម្លៃ (ថោកទៅថ្លៃ)</option>
                        <option value="price_high">តម្លៃ (ថ្លៃទៅថោក)</option>
                        <option value="rating">ពិន្ទុខ្ពស់ជាងគេ</option>
                        <option value="discount">បញ្ចុះតម្លៃច្រើនជាងគេ</option>
                    </select>
                    
                    <button class="btn-clear-filters" onclick="resetFilters()">
                        <i class="fas fa-undo-alt"></i> ធ្វើឲ្យស្រស់
                    </button>
                </div>
            </div>
            <div class="results-info">
                <div class="results-count" id="resultsCount">កំពុងផ្ទុក...</div>
                <div class="active-filters" id="activeFilters"></div>
            </div>
        </div>

        <div id="foodsContainer" class="foods-grid">
            <?php if ($foods && $foods->num_rows > 0): ?>
                <?php while ($row = $foods->fetch_assoc()): ?>
                <?php 
                $imageSrc = !empty($row['image']) ? htmlspecialchars($row['image']) : DEFAULT_FOOD_IMAGE;
                $statusClass = $row['status'] == 0 ? 'inactive' : '';
                $discountedPrice = $row['discount'] > 0 ? $row['price'] * (1 - $row['discount'] / 100) : $row['price'];
                $description = htmlspecialchars($row['description']);
                $shortDesc = strlen($description) > 80 ? substr($description, 0, 80) . '...' : ($description ?: 'គ្មានការពណ៌នា');
                
                $optionBadges = '';
                if ($row['has_size_options'] == 1) {
                    $optionBadges .= '<span class="option-badge"><i class="fas fa-expand-alt"></i> មានទំហំ</span>';
                }
                if ($row['has_sugar_options'] == 1) {
                    $optionBadges .= '<span class="option-badge"><i class="fas fa-cube"></i> មានកម្រិតស្ករ</span>';
                }
                ?>
                <div class="food-card <?= $statusClass ?>" data-id="<?= $row['id'] ?>">
                    <div class="card-image">
                        <img src="<?= $imageSrc ?>" 
                             alt="<?= htmlspecialchars($row['name']) ?>"
                             loading="lazy"
                             onerror="this.onerror=null; this.src='<?= DEFAULT_FOOD_IMAGE ?>'; this.classList.add('error-img');"
                             onclick="openFullImage(this.src)">
                        <div class="image-overlay">
                            <button class="overlay-btn view-btn" onclick="viewFood(<?= $row['id'] ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <?php if ($row['discount'] > 0): ?>
                            <span class="discount-badge">-<?= $row['discount'] ?>%</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-content">
                        <div class="food-header">
                            <h3 class="food-title"><?= htmlspecialchars($row['name']) ?></h3>
                            <div class="food-rating">
                                <?php
                                $rating = (float)$row['rating'];
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $rating) {
                                        echo '<i class="fas fa-star"></i>';
                                    } elseif ($i - 0.5 <= $rating) {
                                        echo '<i class="fas fa-star-half-alt"></i>';
                                    } else {
                                        echo '<i class="far fa-star"></i>';
                                    }
                                }
                                ?>
                                <span>(<?= number_format($rating, 1) ?>)</span>
                            </div>
                        </div>
                        <div class="food-category">
                            <i class="fas fa-folder-open"></i>
                            <span><?= htmlspecialchars($row['category_name'] ?? 'គ្មានប្រភេទ') ?></span>
                        </div>
                        <?php if ($optionBadges): ?>
                        <div class="food-options">
                            <?= $optionBadges ?>
                        </div>
                        <?php endif; ?>
                        <div class="food-description-preview">
                            <i class="fas fa-align-left"></i>
                            <p><?= $shortDesc ?></p>
                        </div>
                        <div class="food-price">
                            <?php if ($row['discount'] > 0): ?>
                                <span class="original-price">$<?= number_format($row['price'], 2) ?></span>
                                <span class="discounted-price">$<?= number_format($discountedPrice, 2) ?></span>
                            <?php else: ?>
                                <span class="normal-price">$<?= number_format($row['price'], 2) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="food-status">
                            <span class="status-badge <?= $row['status'] == 1 ? 'active' : 'inactive' ?>">
                                <i class="fas <?= $row['status'] == 1 ? 'fa-check-circle' : 'fa-ban' ?>"></i>
                                <?= $row['status'] == 1 ? 'កំពុងដំណើរការ' : 'បិទដំណើរការ' ?>
                            </span>
                        </div>
                        <div class="card-actions">
                            <button class="action-icon edit" onclick="editFood(<?= $row['id'] ?>)" title="កែប្រែមុខម្ហូប">
                                <i class="fas fa-edit"></i>
                                <span>កែប្រែ</span>
                            </button>
                            <button class="action-icon status" onclick="openStatusModal(<?= $row['id'] ?>, <?= $row['status'] ?>, '<?= addslashes($row['name']) ?>')" title="<?= $row['status'] == 1 ? 'បិទដំណើរការ' : 'ដំណើរការ' ?>">
                                <i class="fas <?= $row['status'] == 1 ? 'fa-ban' : 'fa-check-circle' ?>"></i>
                                <span><?= $row['status'] == 1 ? 'បិទដំណើរការ' : 'ដំណើរការ' ?></span>
                            </button>
                            <button class="action-icon delete" onclick="deleteFood(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>')" title="លុបមុខម្ហូប">
                                <i class="fas fa-trash-alt"></i>
                                <span>លុប</span>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <h3>មិនទាន់មានមុខម្ហូប</h3>
                    <p>ចាប់ផ្តើមដោយបន្ថែមមុខម្ហូបដំបូងរបស់អ្នក</p>
                    <button class="btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus-circle"></i> បន្ថែមមុខម្ហូបដំបូង
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Add/Edit Food Modal -->
<div id="foodModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header" id="dynamicModalHeader">
            <h3 id="modalTitle">បន្ថែមមុខម្ហូបថ្មី</h3>
            <button class="modal-close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="foodForm" onsubmit="return false;">
                <input type="hidden" id="foodId" value="">
                <input type="hidden" id="imageUrlHidden" value="">
                
                <div class="form-field">
                    <label><i class="fas fa-utensils"></i> ឈ្មោះមុខម្ហូប *</label>
                    <input type="text" id="foodName" placeholder="ឧទាហរណ៍៖ ភីហ្សាម៉ាហ្គារីតា" required>
                </div>
                
                <div class="form-field">
                    <label><i class="fas fa-folder-open"></i> ប្រភេទ *</label>
                    <select id="foodCategory" required>
                        <option value="">ជ្រើសរើសប្រភេទ</option>
                        <?php if ($categories && $categories->num_rows > 0): ?>
                            <?php $categories->data_seek(0); while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-field">
                        <label><i class="fas fa-dollar-sign"></i> តម្លៃ ($) *</label>
                        <input type="number" step="0.01" id="foodPrice" placeholder="0.00" required>
                    </div>
                    <div class="form-field">
                        <label><i class="fas fa-percent"></i> បញ្ចុះតម្លៃ (%)</label>
                        <input type="number" step="1" id="foodDiscount" placeholder="0" min="0" max="100" value="0">
                    </div>
                </div>
                
                <div class="form-field">
                    <label><i class="fas fa-image"></i> រូបភាព</label>
                    <div class="image-upload-container">
                        <div class="image-url-input">
                            <input type="text" id="foodImage" placeholder="https://example.com/food-image.jpg">
                        </div>
                        <div class="image-file-upload">
                            <label class="file-upload-label" for="imageFileInput">
                                <i class="fas fa-upload"></i> ផ្ទុកឡើង
                            </label>
                            <input type="file" id="imageFileInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;">
                        </div>
                    </div>
                    <div id="imagePreview" class="image-preview" style="display: none;">
                        <img id="modalImagePreview" class="preview-img" alt="preview">
                        <div>
                            <button type="button" id="removeImageBtn" class="remove-image-btn">
                                <i class="fas fa-trash-alt"></i> លុបរូបភាព
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="form-field">
                    <label><i class="fas fa-align-left"></i> ការពណ៌នា</label>
                    <textarea id="foodDescription" rows="3" placeholder="ពណ៌នាអំពីមុខម្ហូប..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-field">
                        <label><i class="fas fa-star"></i> ពិន្ទុវាយតម្លៃ (0-5)</label>
                        <input type="number" step="0.1" id="foodRating" placeholder="0.0" min="0" max="5" value="0">
                    </div>
                    <div class="form-field">
                        <label><i class="fas fa-toggle-on"></i> ស្ថានភាព</label>
                        <select id="foodStatus">
                            <option value="1">កំពុងដំណើរការ</option>
                            <option value="0">បិទដំណើរការ</option>
                        </select>
                    </div>
                </div>
                
                <!-- Size Options Section -->
                <div class="options-section">
                    <div class="options-header">
                        <label>
                            <input type="checkbox" id="hasSizeOptions">
                            <i class="fas fa-expand-alt"></i> មានជម្រើសទំហំ
                        </label>
                        <button type="button" class="btn-add-option" id="addSizeBtn" style="display: none;">
                            <i class="fas fa-plus"></i> បន្ថែមទំហំ
                        </button>
                    </div>
                    <div id="sizesContainer" class="options-list"></div>
                </div>
                
                <!-- Sugar Options Section -->
                <div class="options-section">
                    <div class="options-header">
                        <label>
                            <input type="checkbox" id="hasSugarOptions">
                            <i class="fas fa-cube"></i> មានជម្រើសកម្រិតស្ករ
                        </label>
                        <button type="button" class="btn-add-option" id="addSugarBtn" style="display: none;">
                            <i class="fas fa-plus"></i> បន្ថែមកម្រិតស្ករ
                        </button>
                    </div>
                    <div id="sugarsContainer" class="options-list"></div>
                </div>
                
                <div class="form-tip">
                    <i class="fas fa-lightbulb"></i>
                    <span>អ្នកអាចបញ្ចូល URL រូបភាពឬផ្ទុកឡើងរូបភាពពីកុំព្យូទ័ររបស់អ្នក។ អ្នកក៏អាចបន្ថែមជម្រើសទំហំ និងកម្រិតស្ករសម្រាប់មុខម្ហូបនេះផងដែរ។</span>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeModal()">បោះបង់</button>
            <button class="btn-primary-modal" id="saveFoodBtn">រក្សាទុក</button>
        </div>
    </div>
</div>

<!-- View Food Modal -->
<div id="viewModal" class="modal-overlay">
    <div class="modal-container" style="max-width: 500px;">
        <div class="modal-header" style="background: linear-gradient(120deg, #db2777, #ec4899);">
            <h3>✨ ព័ត៌មានលម្អិតមុខម្ហូប</h3>
            <button class="modal-close-btn" onclick="closeViewModal()">&times;</button>
        </div>
        <div class="modal-body view-body" id="viewModalBody"></div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeViewModal()">បិទ</button>
            <button class="btn-primary-modal" id="editFromViewBtn">កែប្រែមុខម្ហូប</button>
        </div>
    </div>
</div>

<!-- Status Change Modal -->
<div id="statusModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header" style="background: linear-gradient(120deg, #db2777, #ec4899);">
            <div class="modal-icon"><i class="fas fa-exchange-alt"></i></div>
            <h3 id="statusModalTitle">ប្តូរស្ថានភាព</h3>
            <button class="modal-close-btn" onclick="closeStatusModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p id="statusMessage">តើអ្នកចង់ប្តូរស្ថានភាពនៃមុខម្ហូបនេះ?</p>
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <span>ការប្តូរស្ថានភាពនឹងប៉ះពាល់ដល់ការបង្ហាញមុខម្ហូបនេះនៅលើម៉ឺនុយអតិថិជន។</span>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeStatusModal()">បោះបង់</button>
            <button class="btn-primary-modal" id="confirmStatusBtn">បាទ/ចាស, ប្តូរស្ថានភាព</button>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header" style="background: linear-gradient(120deg, #ef4444, #dc2626);">
            <div class="modal-icon"><i class="fas fa-trash-alt"></i></div>
            <h3>លុបមុខម្ហូប</h3>
            <button class="modal-close-btn" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p id="deleteMessage">តើអ្នកចង់លុបមុខម្ហូបនេះ?</p>
            <div class="warning-box">
                <i class="fas fa-exclamation-triangle"></i>
                <span>សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ!</span>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeDeleteModal()">ទេ រក្សាវា</button>
            <button class="btn-danger" id="confirmDeleteBtn">បាទ/ចាស, លុប</button>
        </div>
    </div>
</div>

<!-- Full Image Modal -->
<div id="fullImageModal" class="modal-overlay" style="background: rgba(0,0,0,0.9);">
    <div style="position:relative; max-width:90vw; max-height:90vh;">
        <img id="fullImageView" style="max-width:90vw; max-height:90vh; border-radius: 28px; object-fit: contain;">
        <button onclick="closeFullImage()" style="position:absolute; top:-40px; right:0; background:none; border:none; color:white; font-size:32px; cursor:pointer;">&times;</button>
    </div>
</div>

<script>
    const DEFAULT_IMG = '../assets/images/food-placeholder.png';
    let currentDeleteId = null;
    let currentStatusId = null;
    let searchDebounceTimer = null;
    
    // Size and sugar arrays
    let sizes = [];
    let sugars = [];

    // Theme sync
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.style.background = isError ? '#dc2626' : '#db2777';
        toast.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    async function refreshGrid() {
        const container = document.getElementById('foodsContainer');
        const search = document.getElementById('searchInput').value;
        const category = document.getElementById('categoryFilter').value;
        const status = document.getElementById('statusFilter').value;
        const sort = document.getElementById('sortBy').value;
        
        container.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:60px;"><i class="fas fa-spinner fa-pulse fa-2x" style="color:#ec4899"></i></div>';
        
        try {
            const formData = new URLSearchParams({
                ajax_fetch_foods: true,
                search: search,
                category: category,
                status: status,
                sort: sort
            });
            
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const html = await resp.text();
            container.innerHTML = html;
            
            const cards = container.querySelectorAll('.food-card');
            const count = cards.length;
            const resultsCountDiv = document.getElementById('resultsCount');
            if (resultsCountDiv) {
                resultsCountDiv.innerHTML = `<i class="fas fa-utensils"></i> រកឃើញ ${count} មុខម្ហូប`;
            }
            
            updateActiveFilters();
        } catch(e) {
            console.error('Refresh error:', e);
            container.innerHTML = '<div class="empty-state"><h3>⚠️ កំហុសបណ្តាញ</h3><button class="btn-primary" onclick="refreshGrid()">សាកល្បងម្តងទៀត</button></div>';
            showToast('មិនអាចផ្ទុកមុខម្ហូបបានទេ', true);
        }
    }
    
    function updateActiveFilters() {
        const search = document.getElementById('searchInput').value;
        const category = document.getElementById('categoryFilter');
        const categoryText = category.options[category.selectedIndex]?.text;
        const status = document.getElementById('statusFilter');
        const statusText = status.options[status.selectedIndex]?.text;
        const sort = document.getElementById('sortBy');
        const sortText = sort.options[sort.selectedIndex]?.text;
        
        const activeFiltersDiv = document.getElementById('activeFilters');
        let filters = [];
        
        if (search) {
            filters.push(`<span class="filter-tag">🔍 "${escapeHtml(search)}" <button onclick="removeFilter('search')">&times;</button></span>`);
        }
        
        if (category.value != '0') {
            filters.push(`<span class="filter-tag">📁 ${escapeHtml(categoryText)} <button onclick="removeFilter('category')">&times;</button></span>`);
        }
        
        if (status.value != '-1') {
            filters.push(`<span class="filter-tag">⚡ ${escapeHtml(statusText)} <button onclick="removeFilter('status')">&times;</button></span>`);
        }
        
        if (sort.value != 'newest') {
            filters.push(`<span class="filter-tag">📊 ${escapeHtml(sortText)}</span>`);
        }
        
        if (filters.length > 0) {
            activeFiltersDiv.innerHTML = filters.join('');
        } else {
            activeFiltersDiv.innerHTML = '<span style="color: var(--text-muted);">គ្មានតម្រងសកម្ម</span>';
        }
    }
    
    function removeFilter(filterType) {
        switch(filterType) {
            case 'search':
                document.getElementById('searchInput').value = '';
                break;
            case 'category':
                document.getElementById('categoryFilter').value = '0';
                break;
            case 'status':
                document.getElementById('statusFilter').value = '-1';
                break;
        }
        refreshGrid();
    }
    
    function resetFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('categoryFilter').value = '0';
        document.getElementById('statusFilter').value = '-1';
        document.getElementById('sortBy').value = 'newest';
        refreshGrid();
    }
    
    function openFullImage(src) {
        const modal = document.getElementById('fullImageModal');
        const imgView = document.getElementById('fullImageView');
        imgView.src = src;
        modal.style.display = 'flex';
    }

    function closeFullImage() {
        document.getElementById('fullImageModal').style.display = 'none';
    }

    // Size Options Management
    function renderSizes() {
        const container = document.getElementById('sizesContainer');
        if (!container) return;
        
        if (sizes.length === 0) {
            container.innerHTML = '<div class="info-box" style="margin-top: 0;"><i class="fas fa-info-circle"></i> គ្មានជម្រើសទំហំ។ ចុចបន្ថែមដើម្បីបង្កើតទំហំ។</div>';
            return;
        }
        
        let html = '';
        sizes.forEach((size, index) => {
            html += `
                <div class="option-item">
                    <input type="text" placeholder="ទំហំ (ឧ: Small, Medium, Large)" value="${escapeHtml(size.name)}" onchange="updateSize(${index}, 'name', this.value)">
                    <input type="number" step="0.01" placeholder="តម្លៃបន្ថែម" value="${size.price_adjustment}" class="price-input" onchange="updateSize(${index}, 'price_adjustment', parseFloat(this.value) || 0)">
                    <button type="button" class="remove-option" onclick="removeSize(${index})"><i class="fas fa-trash"></i></button>
                </div>
            `;
        });
        container.innerHTML = html;
    }
    
    function renderSugars() {
        const container = document.getElementById('sugarsContainer');
        if (!container) return;
        
        if (sugars.length === 0) {
            container.innerHTML = '<div class="info-box" style="margin-top: 0;"><i class="fas fa-info-circle"></i> គ្មានជម្រើសកម្រិតស្ករ។ ចុចបន្ថែមដើម្បីបង្កើតកម្រិតស្ករ។</div>';
            return;
        }
        
        let html = '';
        sugars.forEach((sugar, index) => {
            html += `
                <div class="option-item">
                    <input type="text" placeholder="កម្រិតស្ករ (ឧ: 0%, 25%, 50%, 75%, 100%)" value="${escapeHtml(sugar.name)}" onchange="updateSugar(${index}, 'name', this.value)">
                    <button type="button" class="remove-option" onclick="removeSugar(${index})"><i class="fas fa-trash"></i></button>
                </div>
            `;
        });
        container.innerHTML = html;
    }
    
    function updateSize(index, field, value) {
        if (sizes[index]) {
            sizes[index][field] = value;
        }
    }
    
    function updateSugar(index, field, value) {
        if (sugars[index]) {
            sugars[index][field] = value;
        }
    }
    
    function addSize() {
        sizes.push({ name: '', price_adjustment: 0, sort_order: sizes.length });
        renderSizes();
    }
    
    function removeSize(index) {
        sizes.splice(index, 1);
        sizes.forEach((size, idx) => { size.sort_order = idx; });
        renderSizes();
    }
    
    function addSugar() {
        sugars.push({ name: '', sort_order: sugars.length });
        renderSugars();
    }
    
    function removeSugar(index) {
        sugars.splice(index, 1);
        sugars.forEach((sugar, idx) => { sugar.sort_order = idx; });
        renderSugars();
    }

    // Image upload functionality
    const imageFileInput = document.getElementById('imageFileInput');
    const imageUrlInput = document.getElementById('foodImage');
    const imageUrlHidden = document.getElementById('imageUrlHidden');
    const imagePreview = document.getElementById('imagePreview');
    const modalImagePreview = document.getElementById('modalImagePreview');
    const removeImageBtn = document.getElementById('removeImageBtn');

    async function uploadImage(file) {
        const formData = new FormData();
        formData.append('upload_food_image', true);
        formData.append('image', file);
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();
            
            if (data.success) {
                showToast(data.message);
                imageUrlInput.value = data.image_url;
                imageUrlHidden.value = data.image_url;
                showImagePreview(data.image_url);
                return true;
            } else {
                showToast(data.message, true);
                return false;
            }
        } catch(err) {
            console.error('Upload error:', err);
            showToast('កំហុសក្នុងការផ្ទុករូបភាព', true);
            return false;
        }
    }

    function showImagePreview(url) {
        if (url && url.trim() !== '') {
            modalImagePreview.src = url;
            imagePreview.style.display = 'block';
            modalImagePreview.onerror = () => {
                modalImagePreview.src = DEFAULT_IMG;
            };
        } else {
            imagePreview.style.display = 'none';
        }
    }

    function clearImagePreview() {
        imageUrlInput.value = '';
        imageUrlHidden.value = '';
        imagePreview.style.display = 'none';
        modalImagePreview.src = '';
        if (imageFileInput) imageFileInput.value = '';
    }

    if (imageFileInput) {
        imageFileInput.addEventListener('change', async function(e) {
            if (this.files && this.files[0]) {
                await uploadImage(this.files[0]);
                this.value = '';
            }
        });
    }

    if (imageUrlInput) {
        imageUrlInput.addEventListener('input', function() {
            const url = this.value.trim();
            if (url && (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('../uploads/'))) {
                imageUrlHidden.value = url;
                showImagePreview(url);
            } else if (!url) {
                imagePreview.style.display = 'none';
                imageUrlHidden.value = '';
            }
        });
    }

    if (removeImageBtn) {
        removeImageBtn.addEventListener('click', function() {
            clearImagePreview();
        });
    }

    // Toggle option buttons visibility
    document.getElementById('hasSizeOptions')?.addEventListener('change', function(e) {
        const addBtn = document.getElementById('addSizeBtn');
        if (addBtn) {
            addBtn.style.display = e.target.checked ? 'inline-flex' : 'none';
        }
        if (!e.target.checked) {
            sizes = [];
            renderSizes();
        }
    });
    
    document.getElementById('hasSugarOptions')?.addEventListener('change', function(e) {
        const addBtn = document.getElementById('addSugarBtn');
        if (addBtn) {
            addBtn.style.display = e.target.checked ? 'inline-flex' : 'none';
        }
        if (!e.target.checked) {
            sugars = [];
            renderSugars();
        }
    });
    
    document.getElementById('addSizeBtn')?.addEventListener('click', addSize);
    document.getElementById('addSugarBtn')?.addEventListener('click', addSugar);

    function openAddModal() {
        document.getElementById('foodId').value = '';
        document.getElementById('foodName').value = '';
        document.getElementById('foodPrice').value = '';
        document.getElementById('foodDiscount').value = '0';
        document.getElementById('foodRating').value = '0';
        document.getElementById('foodImage').value = '';
        document.getElementById('foodDescription').value = '';
        document.getElementById('foodCategory').value = '';
        document.getElementById('foodStatus').value = '1';
        document.getElementById('hasSizeOptions').checked = false;
        document.getElementById('hasSugarOptions').checked = false;
        document.getElementById('addSizeBtn').style.display = 'none';
        document.getElementById('addSugarBtn').style.display = 'none';
        sizes = [];
        sugars = [];
        renderSizes();
        renderSugars();
        document.getElementById('modalTitle').innerText = 'បន្ថែមមុខម្ហូបថ្មី';
        document.getElementById('dynamicModalHeader').style.background = 'linear-gradient(120deg, #db2777, #ec4899)';
        clearImagePreview();
        document.getElementById('foodModal').style.display = 'flex';
    }

    async function editFood(id) {
        try {
            const formData = new URLSearchParams({
                ajax_fetch_food_details: true,
                id: id
            });
            
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const data = await resp.json();
            
            if (data.success && data.food) {
                const food = data.food;
                
                document.getElementById('foodId').value = food.id;
                document.getElementById('foodName').value = food.name;
                document.getElementById('foodPrice').value = food.price;
                document.getElementById('foodDiscount').value = food.discount;
                document.getElementById('foodRating').value = food.rating;
                document.getElementById('foodImage').value = food.image || '';
                document.getElementById('foodDescription').value = food.description || '';
                document.getElementById('foodCategory').value = food.category_id;
                document.getElementById('foodStatus').value = food.status;
                document.getElementById('hasSizeOptions').checked = food.has_size_options == 1;
                document.getElementById('hasSugarOptions').checked = food.has_sugar_options == 1;
                
                document.getElementById('addSizeBtn').style.display = food.has_size_options == 1 ? 'inline-flex' : 'none';
                document.getElementById('addSugarBtn').style.display = food.has_sugar_options == 1 ? 'inline-flex' : 'none';
                
                sizes = data.sizes || [];
                sugars = data.sugars || [];
                renderSizes();
                renderSugars();
                
                if (food.image) {
                    imageUrlInput.value = food.image;
                    imageUrlHidden.value = food.image;
                    showImagePreview(food.image);
                } else {
                    clearImagePreview();
                }
                
                document.getElementById('modalTitle').innerText = 'កែប្រែមុខម្ហូប';
                document.getElementById('dynamicModalHeader').style.background = 'linear-gradient(120deg, #db2777, #ec4899)';
                document.getElementById('foodModal').style.display = 'flex';
            } else {
                showToast(data.message || 'មិនអាចផ្ទុកទិន្នន័យមុខម្ហូបបានទេ', true);
            }
        } catch(err) {
            console.error('Edit error:', err);
            showToast('កំហុសក្នុងការផ្ទុកទិន្នន័យ', true);
        }
    }

    async function saveFood() {
        const id = document.getElementById('foodId').value;
        const hasSizeOptions = document.getElementById('hasSizeOptions').checked ? 1 : 0;
        const hasSugarOptions = document.getElementById('hasSugarOptions').checked ? 1 : 0;
        const image = imageUrlHidden.value || document.getElementById('foodImage').value.trim();
        
        const formData = {
            name: document.getElementById('foodName').value.trim(),
            category: document.getElementById('foodCategory').value,
            price: document.getElementById('foodPrice').value,
            discount: document.getElementById('foodDiscount').value,
            rating: document.getElementById('foodRating').value,
            image: image,
            description: document.getElementById('foodDescription').value,
            status: document.getElementById('foodStatus').value,
            has_size_options: hasSizeOptions,
            has_sugar_options: hasSugarOptions
        };
        
        // Add sizes as JSON if enabled and has items
        if (hasSizeOptions && sizes.length > 0) {
            formData.sizes = JSON.stringify(sizes);
        }
        
        // Add sugars as JSON if enabled and has items
        if (hasSugarOptions && sugars.length > 0) {
            formData.sugars = JSON.stringify(sugars);
        }
        
        if(!formData.name) { showToast('សូមបញ្ចូលឈ្មោះមុខម្ហូប', true); return; }
        if(!formData.category) { showToast('សូមជ្រើសរើសប្រភេទ', true); return; }
        if(!formData.price || formData.price <= 0) { showToast('សូមបញ្ចូលតម្លៃត្រឹមត្រូវ', true); return; }
        
        const isEdit = id !== '';
        const action = isEdit ? 'ajax_update_food' : 'ajax_add_food';
        formData[action] = true;
        if(isEdit) formData.id = id;
        
        const btn = document.getElementById('saveFoodBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងរក្សាទុក...';
        btn.disabled = true;
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams(formData)
            });
            const data = await resp.json();
            
            if(data.success) {
                showToast(data.message);
                refreshGrid();
                closeModal();
            } else {
                showToast(data.message || 'ប្រតិបត្តិការបរាជ័យ', true);
            }
        } catch(err) {
            console.error('Save error:', err);
            showToast('កំហុសម៉ាស៊ីនមេ', true);
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }

    function openStatusModal(id, currentStatus, name) {
        currentStatusId = id;
        const newStatus = currentStatus == 1 ? 'បិទដំណើរការ' : 'ដំណើរការ';
        document.getElementById('statusModalTitle').innerHTML = newStatus + ' មុខម្ហូប';
        document.getElementById('statusMessage').innerHTML = `តើអ្នកចង់ <strong>${newStatus.toLowerCase()}</strong> "<strong>${escapeHtml(name)}</strong>"?`;
        document.getElementById('statusModal').style.display = 'flex';
        
        const confirmBtn = document.getElementById('confirmStatusBtn');
        confirmBtn.onclick = () => confirmStatusChange();
    }

    async function confirmStatusChange() {
        const confirmBtn = document.getElementById('confirmStatusBtn');
        const originalText = confirmBtn.innerHTML;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងដំណើរការ...';
        confirmBtn.disabled = true;
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ ajax_toggle_status: true, id: currentStatusId })
            });
            const data = await resp.json();
            
            if(data.success) {
                showToast(data.message);
                refreshGrid();
                closeStatusModal();
            } else {
                showToast(data.message || 'ការប្តូរស្ថានភាពបរាជ័យ', true);
            }
        } catch(err) {
            console.error('Status error:', err);
            showToast('កំហុសក្នុងការប្តូរស្ថានភាព', true);
        } finally {
            confirmBtn.innerHTML = originalText;
            confirmBtn.disabled = false;
        }
    }

    function closeStatusModal() {
        document.getElementById('statusModal').style.display = 'none';
        currentStatusId = null;
    }

    function deleteFood(id, name) {
        currentDeleteId = id;
        document.getElementById('deleteMessage').innerHTML = `តើអ្នកចង់លុប "<strong>${escapeHtml(name)}</strong>"?`;
        document.getElementById('deleteModal').style.display = 'flex';
        
        const confirmBtn = document.getElementById('confirmDeleteBtn');
        confirmBtn.onclick = () => confirmDelete();
    }

    async function confirmDelete() {
        const confirmBtn = document.getElementById('confirmDeleteBtn');
        const originalText = confirmBtn.innerHTML;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងលុប...';
        confirmBtn.disabled = true;
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ ajax_delete_food: true, id: currentDeleteId })
            });
            const data = await resp.json();
            
            if(data.success) {
                showToast(data.message);
                refreshGrid();
                closeDeleteModal();
            } else {
                showToast(data.message || 'ការលុបបរាជ័យ', true);
            }
        } catch(err) {
            console.error('Delete error:', err);
            showToast('កំហុសក្នុងការលុបមុខម្ហូប', true);
        } finally {
            confirmBtn.innerHTML = originalText;
            confirmBtn.disabled = false;
            currentDeleteId = null;
        }
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        currentDeleteId = null;
    }

    async function viewFood(id) {
        try {
            const formData = new URLSearchParams({
                ajax_fetch_food_details: true,
                id: id
            });
            
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const data = await resp.json();
            
            if (data.success && data.food) {
                const food = data.food;
                const discountedPrice = food.discount > 0 ? food.price * (1 - food.discount / 100) : food.price;
                
                let stars = '';
                const rating = parseFloat(food.rating);
                for (let i = 1; i <= 5; i++) {
                    if (i <= rating) {
                        stars += '<i class="fas fa-star"></i>';
                    } else if (i - 0.5 <= rating) {
                        stars += '<i class="fas fa-star-half-alt"></i>';
                    } else {
                        stars += '<i class="far fa-star"></i>';
                    }
                }
                
                let optionsHtml = '';
                if (data.sizes && data.sizes.length > 0) {
                    optionsHtml += '<div style="margin: 12px 0;"><strong><i class="fas fa-expand-alt"></i> ទំហំ:</strong><br>';
                    data.sizes.forEach(size => {
                        const priceText = size.price_adjustment != 0 ? (size.price_adjustment > 0 ? '+' : '') + '$' + parseFloat(size.price_adjustment).toFixed(2) : '';
                        optionsHtml += `<span style="display: inline-block; background: var(--btn-clear-bg); padding: 4px 12px; border-radius: 20px; margin: 4px;">${escapeHtml(size.name)} ${priceText}</span>`;
                    });
                    optionsHtml += '</div>';
                }
                
                if (data.sugars && data.sugars.length > 0) {
                    optionsHtml += '<div style="margin: 12px 0;"><strong><i class="fas fa-cube"></i> កម្រិតស្ករ:</strong><br>';
                    data.sugars.forEach(sugar => {
                        optionsHtml += `<span style="display: inline-block; background: var(--btn-clear-bg); padding: 4px 12px; border-radius: 20px; margin: 4px;">${escapeHtml(sugar.name)}</span>`;
                    });
                    optionsHtml += '</div>';
                }
                
                const modalBody = document.getElementById('viewModalBody');
                modalBody.innerHTML = `
                    <div class="view-image">
                        <img src="${escapeHtml(food.image) || DEFAULT_IMG}" onerror="this.src='${DEFAULT_IMG}'" alt="${escapeHtml(food.name)}">
                    </div>
                    <div class="view-name">${escapeHtml(food.name)}</div>
                    <div style="text-align:center; margin:12px 0;">
                        ${food.discount > 0 ? `
                            <span style="text-decoration: line-through; color: var(--text-muted);">$${parseFloat(food.price).toFixed(2)}</span>
                            <span style="color: #db2777; font-size: 24px; font-weight: bold; margin-left: 8px;">$${discountedPrice.toFixed(2)}</span>
                            <span style="background: #ef4444; color: white; padding: 2px 8px; border-radius: 20px; font-size: 11px; margin-left: 8px;">-${food.discount}%</span>
                        ` : `
                            <span style="font-size: 24px; font-weight: bold; color: #db2777;">$${parseFloat(food.price).toFixed(2)}</span>
                        `}
                    </div>
                    <div style="text-align:center; margin: 8px 0; color: #fbbf24;">
                        ${stars}
                        <span style="color: var(--text-muted);">(${parseFloat(rating).toFixed(1)})</span>
                    </div>
                    <div style="text-align:center; margin: 12px 0;">
                        <span style="background: var(--status-active-bg); padding: 4px 12px; border-radius: 20px; font-size: 12px; color: #db2777;">
                            <i class="fas fa-folder-open"></i> ${escapeHtml(data.food.category_name || 'គ្មានប្រភេទ')}
                        </span>
                    </div>
                    ${optionsHtml}
                    <div style="margin: 12px 0;">
                        <span class="status-badge ${food.status == 1 ? 'active' : 'inactive'}">
                            <i class="fas ${food.status == 1 ? 'fa-check-circle' : 'fa-ban'}"></i>
                            ${food.status == 1 ? 'កំពុងដំណើរការ' : 'បិទដំណើរការ'}
                        </span>
                    </div>
                    <div class="view-description">
                        <i class="fas fa-align-left" style="color: #db2777;"></i>
                        <p style="margin-top: 8px;">${escapeHtml(food.description) || 'គ្មានការពណ៌នា'}</p>
                    </div>
                `;
                
                document.getElementById('viewModal').style.display = 'flex';
                
                const editBtn = document.getElementById('editFromViewBtn');
                editBtn.onclick = () => {
                    closeViewModal();
                    editFood(id);
                };
            } else {
                showToast(data.message || 'មិនអាចផ្ទុកទិន្នន័យមុខម្ហូបបានទេ', true);
            }
        } catch(err) {
            console.error('View error:', err);
            showToast('កំហុសក្នុងការផ្ទុកទិន្នន័យ', true);
        }
    }

    function closeModal() {
        document.getElementById('foodModal').style.display = 'none';
    }

    function closeViewModal() {
        document.getElementById('viewModal').style.display = 'none';
    }

    function escapeHtml(str) {
        if(!str) return '';
        return String(str).replace(/[&<>]/g, function(m) {
            if(m === '&') return '&amp;';
            if(m === '<') return '&lt;';
            if(m === '>') return '&gt;';
            return m;
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('searchInput');
        const categoryFilter = document.getElementById('categoryFilter');
        const statusFilter = document.getElementById('statusFilter');
        const sortBy = document.getElementById('sortBy');
        
        if(searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchDebounceTimer);
                searchDebounceTimer = setTimeout(() => {
                    refreshGrid();
                }, 500);
            });
        }
        
        if(categoryFilter) {
            categoryFilter.addEventListener('change', refreshGrid);
        }
        
        if(statusFilter) {
            statusFilter.addEventListener('change', refreshGrid);
        }
        
        if(sortBy) {
            sortBy.addEventListener('change', refreshGrid);
        }
        
        document.getElementById('openAddFoodBtn')?.addEventListener('click', openAddModal);
        document.getElementById('saveFoodBtn')?.addEventListener('click', saveFood);
        
        window.addEventListener('keydown', (e) => {
            if(e.key === 'Escape') {
                closeModal();
                closeViewModal();
                closeDeleteModal();
                closeStatusModal();
                closeFullImage();
            }
        });
        
        const initialCount = document.querySelectorAll('.food-card').length;
        const resultsCountDiv = document.getElementById('resultsCount');
        if (resultsCountDiv && initialCount > 0) {
            resultsCountDiv.innerHTML = `<i class="fas fa-utensils"></i> រកឃើញ ${initialCount} មុខម្ហូប`;
        }
    });
</script>

</body>
</html>