<?php
include("../database/db.php");
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../cashier/login.php");
    exit;
}

// Default image constant
define('DEFAULT_CATEGORY_IMAGE', '../assets/images/category-placeholder.png');

// Handle image upload via AJAX
if (isset($_POST['upload_category_image'])) {
    $response = ['success' => false, 'message' => '', 'image_url' => ''];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'category_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $upload_path = '../uploads/categories/' . $new_filename;
            
            // Create directory if not exists
            if (!file_exists('../uploads/categories/')) {
                mkdir('../uploads/categories/', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $response['success'] = true;
                $response['message'] = "បានផ្ទុករូបភាពដោយជោគជ័យ!";
                $response['image_url'] = '../uploads/categories/' . $new_filename;
            } else {
                $response['message'] = "បរាជ័យក្នុងការផ្ទុករូបភាព";
            }
        } else {
            $response['message'] = "សូមជ្រើសរើសឯកសារប្រភេទ JPG, PNG, GIF, WEBP ឬ SVG";
        }
    } else {
        $response['message'] = "សូមជ្រើសរើសរូបភាព";
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Add Category via AJAX
if (isset($_POST['ajax_add_category'])) {
    $name = trim($_POST['name']);
    $image = trim($_POST['image']);
    
    $response = ['success' => false, 'message' => ''];
    
    if ($name === "") {
        $response['message'] = "សូមបញ្ចូលឈ្មោះប្រភេទមុខម្ហូប";
    } else {
        $imageToStore = ($image === DEFAULT_CATEGORY_IMAGE || empty($image)) ? '' : $image;
        
        $stmt = $conn->prepare("INSERT INTO categories (name, image) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $imageToStore);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = "បានបន្ថែមប្រភេទមុខម្ហូបដោយជោគជ័យ!";
            $response['id'] = $stmt->insert_id;
        } else {
            $response['message'] = "បរាជ័យក្នុងការបន្ថែមប្រភេទ: " . $stmt->error;
        }
        $stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Update Category via AJAX
if (isset($_POST['ajax_update_category'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $image = trim($_POST['image']);
    
    $response = ['success' => false, 'message' => ''];
    
    if ($name === "") {
        $response['message'] = "សូមបញ្ចូលឈ្មោះប្រភេទមុខម្ហូប";
    } else {
        $imageToStore = ($image === DEFAULT_CATEGORY_IMAGE || empty($image)) ? '' : $image;
        
        $stmt = $conn->prepare("UPDATE categories SET name=?, image=? WHERE id=?");
        $stmt->bind_param("ssi", $name, $imageToStore, $id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = "បានកែប្រែប្រភេទមុខម្ហូបដោយជោគជ័យ!";
        } else {
            $response['message'] = "បរាជ័យក្នុងការកែប្រែប្រភេទ: " . $stmt->error;
        }
        $stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Delete Category via AJAX
if (isset($_POST['ajax_delete_category'])) {
    $id = (int)$_POST['id'];
    $response = ['success' => false, 'message' => ''];
    
    // Check if category has foods
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM foods WHERE category_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $food_count = $result->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($food_count > 0) {
        $response['message'] = "មិនអាចលុបប្រភេទដែលមានមុខម្ហូប $food_count មុខបានទេ។ សូមលុប ឬប្តូរប្រភេទមុខម្ហូបជាមុនសិន។";
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = "បានលុបប្រភេទមុខម្ហូបដោយជោគជ័យ!";
        } else {
            $response['message'] = "បរាជ័យក្នុងការលុបប្រភេទ: " . $stmt->error;
        }
        $stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Fetch Categories via AJAX
if (isset($_POST['ajax_fetch_categories'])) {
    $categories = $conn->query("SELECT * FROM categories ORDER BY id DESC");
    
    $html = '';
    if ($categories && $categories->num_rows > 0) {
        while ($row = $categories->fetch_assoc()) {
            $imageSrc = !empty($row['image']) ? htmlspecialchars($row['image']) : DEFAULT_CATEGORY_IMAGE;
            $itemCount = getFoodCountByCategory($conn, $row['id']);
            
            $html .= '<div class="category-card" data-id="' . $row['id'] . '" 
                        data-name="' . htmlspecialchars($row['name']) . '" 
                        data-image="' . htmlspecialchars($row['image']) . '">
                        <div class="card-header-minimal">
                            <div class="category-avatar-minimal">
                                <i class="fas fa-folder"></i>
                            </div>
                            <div class="category-id">#' . $row['id'] . '</div>
                        </div>
                        <div class="card-body-minimal">
                            <div class="category-image-minimal">
                                <img src="' . $imageSrc . '" 
                                     alt="' . htmlspecialchars($row['name']) . '"
                                     loading="lazy"
                                     onerror="this.onerror=null; this.src=\'' . DEFAULT_CATEGORY_IMAGE . '\'"
                                     onclick="openFullImage(this.src)">
                            </div>
                            <h3 class="category-name-minimal">' . htmlspecialchars($row['name']) . '</h3>
                            <div class="category-details-minimal">
                                <div class="detail-row">
                                    <i class="fas fa-utensils"></i>
                                    <span>' . $itemCount . ' មុខម្ហូប</span>
                                </div>
                                <div class="detail-row">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span>បង្កើត ' . date("d/m/Y", strtotime($row['created_at'])) . '</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer-minimal">
                            <button class="btn-outline edit" onclick="editCategory(' . $row['id'] . ')">
                                <i class="fas fa-edit"></i> កែប្រែ
                            </button>
                            <button class="btn-outline delete" onclick="deleteCategory(' . $row['id'] . ', \'' . addslashes($row['name']) . '\')">
                                <i class="fas fa-trash-alt"></i> លុប
                            </button>
                        </div>
                    </div>';
        }
    } else {
        $html = '<div class="empty-state-minimal">
                    <div class="empty-icon-minimal">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h3>មិនទាន់មានប្រភេទមុខម្ហូប</h3>
                    <p>ចាប់ផ្តើមដោយបង្កើតប្រភេទដំបូងរបស់អ្នក</p>
                    <button class="btn-primary-minimal" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> បង្កើតប្រភេទ
                    </button>
                </div>';
    }
    
    echo $html;
    exit;
}

// Helper function to get food count by category
function getFoodCountByCategory($conn, $category_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM foods WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return $count;
}

// Get total categories count
$total_categories = $conn->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc()['total'];
$total_foods = $conn->query("SELECT COUNT(*) as total FROM foods")->fetch_assoc()['total'];

/* Fetch categories for initial load */
$categories = $conn->query("SELECT * FROM categories ORDER BY id DESC");

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['cashier_theme']) ? $_COOKIE['cashier_theme'] : 'light';
$site_name = 'Foodie Express';
?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>គ្រប់គ្រងប្រភេទមុខម្ហូប</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- Google Fonts with Khmer support -->
<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">
<style>
    /* ===== THEME VARIABLES - PINK CASHIER THEME ===== */
    :root {
        /* Light Theme (Default) - Pink Accent */
        --body-bg: #fdf2f8;
        --card-bg: #ffffff;
        --card-border: 1px solid #fce7f3;
        --card-hover-border: #ec4899;
        --card-hover-shadow: 0 12px 28px rgba(236, 72, 153, 0.12);
        --text-primary: #831843;
        --text-secondary: #db2777;
        --text-muted: #9d6b7e;
        --stat-card-bg: #ffffff;
        --stat-icon-bg-start: #fdf2f8;
        --stat-icon-bg-end: #fce7f3;
        --stat-info-color: #831843;
        --header-bg-start: #fdf2f8;
        --header-border: #fce7f3;
        --btn-outline-bg: #ffffff;
        --btn-outline-border: #fce7f3;
        --btn-outline-color: #831843;
        --modal-bg: #ffffff;
        --modal-border: #fce7f3;
        --modal-footer-bg: #ffffff;
        --input-border: #fce7f3;
        --input-focus: #ec4899;
        --form-tip-bg: #fdf2f8;
        --warning-bg: #fef2f2;
        --warning-border: #ef4444;
        --warning-text: #dc2626;
        --empty-icon-bg-start: #fdf2f8;
        --empty-icon-bg-end: #fce7f3;
        --accent-start: #db2777;
        --accent-end: #ec4899;
        --accent-glow: rgba(236, 72, 153, 0.2);
    }

    /* Dark Theme */
    [data-theme="dark"] {
        --body-bg: #1a0c17;
        --card-bg: #2d1b2c;
        --card-border: 1px solid rgba(236, 72, 153, 0.25);
        --card-hover-border: #ec4899;
        --card-hover-shadow: 0 12px 28px rgba(0, 0, 0, 0.3);
        --text-primary: #fdf2f8;
        --text-secondary: #f472b6;
        --text-muted: #9a6b82;
        --stat-card-bg: #2d1b2c;
        --stat-icon-bg-start: rgba(236, 72, 153, 0.15);
        --stat-icon-bg-end: rgba(236, 72, 153, 0.05);
        --stat-info-color: #fdf2f8;
        --header-bg-start: #2d1b2c;
        --header-border: rgba(236, 72, 153, 0.2);
        --btn-outline-bg: transparent;
        --btn-outline-border: rgba(236, 72, 153, 0.3);
        --btn-outline-color: #fdf2f8;
        --modal-bg: #2d1b2c;
        --modal-border: rgba(236, 72, 153, 0.25);
        --modal-footer-bg: #1a0c17;
        --input-border: rgba(236, 72, 153, 0.3);
        --input-focus: #f472b6;
        --form-tip-bg: rgba(236, 72, 153, 0.1);
        --warning-bg: rgba(220, 38, 38, 0.1);
        --warning-border: #ef4444;
        --warning-text: #f87171;
        --empty-icon-bg-start: rgba(236, 72, 153, 0.15);
        --empty-icon-bg-end: rgba(236, 72, 153, 0.05);
        --accent-start: #db2777;
        --accent-end: #ec4899;
        --accent-glow: rgba(236, 72, 153, 0.2);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Battambang', 'Inter', system-ui, -apple-system, 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        background: var(--body-bg);
        overflow-x: hidden;
        transition: background 0.3s ease;
    }

    /* Khmer font specific adjustments */
    h1, h2, h3, p, .category-name-minimal, .stat-info-minimal h3, .modal-header-minimal h3 {
        font-family: 'Battambang', 'Inter', system-ui, -apple-system, 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        letter-spacing: 0.5px;
    }

    .cashier-wrapper {
        display: flex;
        min-height: 100vh;
    }

    .main-content {
        flex: 1;
        margin-left: 280px;
        padding: 32px 40px;
        transition: all 0.3s ease;
    }

    @media (max-width: 992px) {
        .main-content {
            margin-left: 0;
            padding: 24px 20px;
        }
    }

    /* Header Styles */
    .page-header-minimal {
        margin-bottom: 32px;
    }

    .page-header-minimal h1 {
        font-size: 32px;
        font-weight: 700;
        background: linear-gradient(135deg, #db2777 0%, #ec4899 50%, #f472b6 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 8px;
    }

    .page-header-minimal p {
        color: var(--text-secondary);
        font-size: 14px;
        transition: color 0.3s ease;
    }

    /* Stats Grid */
    .stats-grid-minimal {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 32px;
    }

    .stat-card-minimal {
        background: var(--stat-card-bg);
        border-radius: 20px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        transition: all 0.2s;
        border: var(--card-border);
        animation: fadeUp 0.45s ease;
    }

    .stat-card-minimal:hover {
        border-color: var(--card-hover-border);
        box-shadow: var(--card-hover-shadow);
        transform: translateY(-2px);
    }

    .stat-icon-minimal {
        width: 52px;
        height: 52px;
        background: linear-gradient(135deg, var(--stat-icon-bg-start), var(--stat-icon-bg-end));
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ec4899;
        font-size: 1.5rem;
    }

    .stat-info-minimal h3 {
        font-size: 28px;
        font-weight: 700;
        color: var(--stat-info-color);
        margin-bottom: 4px;
        transition: color 0.3s ease;
    }

    .stat-info-minimal p {
        font-size: 13px;
        color: #db2777;
        font-weight: 500;
    }

    /* Action Bar */
    .action-bar-minimal {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 28px;
    }

    .btn-primary-minimal {
        background: linear-gradient(105deg, #db2777, #ec4899);
        border: none;
        padding: 10px 24px;
        border-radius: 40px;
        font-weight: 600;
        font-size: 14px;
        font-family: 'Battambang', 'Inter', sans-serif;
        color: white;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.25s ease;
        box-shadow: 0 4px 12px rgba(219, 39, 119, 0.2);
        animation: fadeUp 0.45s ease;
    }

    .btn-primary-minimal:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(219, 39, 119, 0.3);
    }

    /* Categories Grid */
    .categories-grid-minimal {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 12px;
        animation: fadeUp 0.45s ease;
    }

    .category-card {
        background: var(--card-bg);
        border-radius: 24px;
        overflow: hidden;
        transition: all 0.3s ease;
        border: var(--card-border);
    }

    .category-card:hover {
        border-color: var(--card-hover-border);
        box-shadow: var(--card-hover-shadow);
        transform: translateY(-4px);
    }

    .card-header-minimal {
        padding: 16px 20px;
        background: var(--header-bg-start);
        border-bottom: var(--card-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: background 0.3s ease;
    }

    .category-avatar-minimal {
        width: 42px;
        height: 42px;
        background: linear-gradient(135deg, #db2777, #ec4899);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
        box-shadow: 0 4px 10px rgba(219, 39, 119, 0.2);
    }

    .category-id {
        font-size: 12px;
        color: #db2777;
        background: rgba(219, 39, 119, 0.1);
        padding: 4px 12px;
        border-radius: 30px;
        font-weight: 500;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .card-body-minimal {
        padding: 20px;
    }

    .category-image-minimal {
        width: 100%;
        height: 180px;
        border-radius: 16px;
        overflow: hidden;
        margin-bottom: 16px;
        background: linear-gradient(135deg, var(--stat-icon-bg-start), var(--stat-icon-bg-end));
        cursor: pointer;
    }

    .category-image-minimal img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .category-image-minimal img:hover {
        transform: scale(1.05);
    }

    .category-name-minimal {
        font-size: 18px;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 12px;
        transition: color 0.3s ease;
    }

    .category-details-minimal {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .detail-row {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 13px;
        color: var(--text-muted);
        transition: color 0.3s ease;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .detail-row i {
        width: 18px;
        color: #ec4899;
        font-size: 12px;
    }

    .card-footer-minimal {
        padding: 16px 20px 20px;
        border-top: var(--card-border);
        display: flex;
        gap: 12px;
    }

    .btn-outline {
        flex: 1;
        padding: 8px;
        border-radius: 40px;
        font-weight: 500;
        font-size: 13px;
        font-family: 'Battambang', 'Inter', sans-serif;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s;
        cursor: pointer;
        border: 1px solid var(--btn-outline-border);
        background: var(--btn-outline-bg);
        color: var(--btn-outline-color);
    }

    .btn-outline.edit:hover {
        background: linear-gradient(105deg, #db2777, #ec4899);
        border-color: transparent;
        color: white;
        transform: translateY(-1px);
    }

    .btn-outline.delete:hover {
        background: #ef4444;
        border-color: #ef4444;
        color: white;
        transform: translateY(-1px);
    }

    /* Empty State */
    .empty-state-minimal {
        grid-column: 1 / -1;
        text-align: center;
        padding: 60px 32px;
        background: var(--card-bg);
        border-radius: 24px;
        border: var(--card-border);
    }

    .empty-icon-minimal {
        width: 90px;
        height: 90px;
        background: linear-gradient(145deg, var(--empty-icon-bg-start), var(--empty-icon-bg-end));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
    }

    .empty-icon-minimal i {
        font-size: 36px;
        color: #ec4899;
    }

    .empty-state-minimal h3 {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 8px;
        transition: color 0.3s ease;
    }

    .empty-state-minimal p {
        color: var(--text-secondary);
        margin-bottom: 24px;
        font-size: 14px;
        transition: color 0.3s ease;
    }

    /* Modal Styles */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(8px);
        z-index: 20000;
        display: none;
        align-items: center;
        justify-content: center;
    }

    .modal-container {
        background: var(--modal-bg);
        border-radius: 28px;
        width: 90%;
        max-width: 520px;
        overflow: hidden;
        animation: modalSlideIn 0.3s ease;
        box-shadow: 0 30px 50px rgba(0, 0, 0, 0.2);
    }

    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .modal-header-minimal {
        padding: 24px;
        background: linear-gradient(120deg, #db2777, #ec4899);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header-minimal h3 {
        font-size: 20px;
        font-weight: 700;
        color: white;
    }

    .modal-close-btn {
        background: rgba(255,255,255,0.2);
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        font-size: 20px;
        cursor: pointer;
        color: white;
        transition: all 0.2s;
    }

    .modal-close-btn:hover {
        background: rgba(255,255,255,0.3);
        transform: rotate(90deg);
    }

    .modal-body-minimal {
        padding: 24px;
        max-height: 60vh;
        overflow-y: auto;
        color: var(--text-primary);
    }

    .form-group-minimal {
        margin-bottom: 20px;
    }

    .form-group-minimal label {
        display: block;
        font-weight: 600;
        font-size: 13px;
        color: var(--text-primary);
        margin-bottom: 8px;
        transition: color 0.3s ease;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .form-group-minimal label i {
        color: #ec4899;
        margin-right: 6px;
    }

    .form-group-minimal input {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid var(--input-border);
        border-radius: 16px;
        font-family: 'Battambang', 'Inter', sans-serif;
        font-size: 14px;
        transition: all 0.2s;
        background: var(--card-bg);
        color: var(--text-primary);
    }

    .form-group-minimal input:focus {
        border-color: var(--input-focus);
        outline: none;
        box-shadow: 0 0 0 3px rgba(219, 39, 119, 0.1);
    }

    .form-group-minimal input::placeholder {
        color: var(--text-muted);
    }

    /* Image Upload Styles */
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
        background: var(--form-tip-bg);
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
        background: var(--btn-outline-hover);
        transform: translateY(-1px);
    }
    
    .file-upload-label i {
        font-size: 1rem;
    }

    .image-preview-minimal {
        margin-top: 12px;
        text-align: center;
    }

    .preview-img-minimal {
        max-width: 100%;
        max-height: 160px;
        border-radius: 16px;
        border: 2px solid var(--input-border);
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    .remove-image-btn {
        margin-top: 8px;
        padding: 6px 12px;
        background: var(--warning-bg);
        border: 1px solid var(--warning-border);
        border-radius: 20px;
        color: var(--warning-text);
        cursor: pointer;
        font-size: 12px;
        font-family: 'Battambang', 'Inter', sans-serif;
        transition: all 0.2s;
    }

    .remove-image-btn:hover {
        background: var(--warning-border);
        color: white;
    }

    [data-theme="dark"] .remove-image-btn:hover {
        background: #dc2626;
    }

    .current-image {
        background: var(--form-tip-bg);
        padding: 12px;
        border-radius: 16px;
        margin-bottom: 12px;
    }

    .form-tip-minimal {
        background: var(--form-tip-bg);
        border-radius: 14px;
        padding: 12px;
        font-size: 12px;
        color: #db2777;
        display: flex;
        gap: 10px;
        align-items: center;
        margin-top: 8px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .modal-footer-minimal {
        padding: 20px 24px 24px;
        border-top: 1px solid var(--modal-border);
        display: flex;
        gap: 12px;
        background: var(--modal-footer-bg);
    }

    .btn-secondary-minimal {
        flex: 1;
        padding: 12px;
        border-radius: 40px;
        font-weight: 600;
        font-family: 'Battambang', 'Inter', sans-serif;
        border: 1px solid var(--input-border);
        background: var(--btn-outline-bg);
        color: #db2777;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-secondary-minimal:hover {
        background: var(--form-tip-bg);
    }

    .btn-primary-minimal-modal {
        flex: 1;
        padding: 12px;
        border-radius: 40px;
        font-weight: 600;
        font-family: 'Battambang', 'Inter', sans-serif;
        border: none;
        background: linear-gradient(105deg, #db2777, #ec4899);
        color: white;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-primary-minimal-modal:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(219, 39, 119, 0.3);
    }

    .btn-danger-minimal {
        flex: 1;
        padding: 12px;
        border-radius: 40px;
        font-weight: 600;
        font-family: 'Battambang', 'Inter', sans-serif;
        border: none;
        background: #ef4444;
        color: white;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-danger-minimal:hover {
        background: #dc2626;
        transform: translateY(-1px);
    }

    .warning-box-minimal {
        background: var(--warning-bg);
        border-radius: 14px;
        padding: 14px;
        display: flex;
        gap: 12px;
        align-items: center;
        font-size: 13px;
        color: var(--warning-text);
        margin-top: 16px;
        border-left: 3px solid var(--warning-border);
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .view-image-minimal {
        width: 160px;
        height: 160px;
        margin: 0 auto 20px;
        border-radius: 20px;
        overflow: hidden;
        border: 2px solid var(--input-border);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }

    .view-image-minimal img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .view-name-minimal {
        font-size: 22px;
        font-weight: 700;
        text-align: center;
        margin-bottom: 12px;
        color: var(--text-primary);
        transition: color 0.3s ease;
    }

    /* Toast Notification */
    .notification-toast {
        position: fixed;
        bottom: 24px;
        right: 24px;
        padding: 12px 24px;
        border-radius: 60px;
        font-weight: 500;
        z-index: 21000;
        display: flex;
        gap: 10px;
        align-items: center;
        animation: toastSlideIn 0.3s ease;
        font-size: 14px;
        font-family: 'Battambang', 'Inter', sans-serif;
        color: white;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
    }
    
    @keyframes fadeUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes toastSlideIn {
        from {
            opacity: 0;
            transform: translateX(100px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 20px 16px;
        }
        
        .categories-grid-minimal {
            grid-template-columns: 1fr;
        }
        
        .action-bar-minimal {
            flex-direction: column;
        }
        
        .btn-primary-minimal {
            width: 100%;
            justify-content: center;
        }
        
        .stats-grid-minimal {
            grid-template-columns: 1fr;
        }
        
        .modal-footer-minimal {
            flex-direction: column;
        }
        
        .image-upload-container {
            flex-direction: column;
        }
    }
</style>
</head>
<body data-theme="<?= $current_theme ?>">
<?php include("includes/header.php"); ?>
<?php include("includes/sidebar.php"); ?>

<div class="cashier-wrapper">
    <main class="main-content">
        <!-- Header -->
        <div class="page-header-minimal">
            <h1><i class="fas fa-tags"></i> គ្រប់គ្រងប្រភេទមុខម្ហូប</h1>
            <p>រៀបចំបណ្តុំមុខម្ហូបរបស់អ្នក និងគ្រប់គ្រងធាតុប្រភេទ</p>
        </div>

        <!-- Stats -->
        <div class="stats-grid-minimal">
            <div class="stat-card-minimal">
                <div class="stat-icon-minimal">
                    <i class="fas fa-tags"></i>
                </div>
                <div class="stat-info-minimal">
                    <h3><?= number_format($total_categories) ?></h3>
                    <p>ចំនួនប្រភេទសរុប</p>
                </div>
            </div>
            <div class="stat-card-minimal">
                <div class="stat-icon-minimal">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="stat-info-minimal">
                    <h3><?= number_format($total_foods) ?></h3>
                    <p>ចំនួនមុខម្ហូបសរុប</p>
                </div>
            </div>
        </div>

        <!-- Action Bar -->
        <div class="action-bar-minimal">
            <div></div>
            <button class="btn-primary-minimal" id="openAddCategoryBtn">
                <i class="fas fa-plus"></i> បង្កើតប្រភេទថ្មី
            </button>
        </div>

        <!-- Categories Grid -->
        <div id="categoriesContainer" class="categories-grid-minimal">
            <?php if ($categories && $categories->num_rows > 0): ?>
                <?php while ($row = $categories->fetch_assoc()): ?>
                <?php 
                $imageSrc = !empty($row['image']) ? htmlspecialchars($row['image']) : '../assets/images/category-placeholder.png';
                $itemCount = getFoodCountByCategory($conn, $row['id']);
                ?>
                <div class="category-card" data-id="<?= $row['id'] ?>" 
                     data-name="<?= htmlspecialchars($row['name']) ?>" 
                     data-image="<?= htmlspecialchars($row['image']) ?>">
                    <div class="card-header-minimal">
                        <div class="category-avatar-minimal">
                            <i class="fas fa-folder"></i>
                        </div>
                        <div class="category-id">#<?= $row['id'] ?></div>
                    </div>
                    <div class="card-body-minimal">
                        <div class="category-image-minimal">
                            <img src="<?= $imageSrc ?>" 
                                 alt="<?= htmlspecialchars($row['name']) ?>"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='../assets/images/category-placeholder.png'"
                                 onclick="openFullImage(this.src)">
                        </div>
                        <h3 class="category-name-minimal"><?= htmlspecialchars($row['name']) ?></h3>
                        <div class="category-details-minimal">
                            <div class="detail-row">
                                <i class="fas fa-utensils"></i>
                                <span><?= $itemCount ?> មុខម្ហូប</span>
                            </div>
                            <div class="detail-row">
                                <i class="fas fa-calendar-alt"></i>
                                <span>បង្កើត <?= date("d/m/Y", strtotime($row['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer-minimal">
                        <button class="btn-outline edit" onclick="editCategory(<?= $row['id'] ?>)">
                            <i class="fas fa-edit"></i> កែប្រែ
                        </button>
                        <button class="btn-outline delete" onclick="deleteCategory(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>')">
                            <i class="fas fa-trash-alt"></i> លុប
                        </button>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state-minimal">
                    <div class="empty-icon-minimal">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h3>មិនទាន់មានប្រភេទមុខម្ហូប</h3>
                    <p>ចាប់ផ្តើមដោយបង្កើតប្រភេទដំបូងរបស់អ្នក</p>
                    <button class="btn-primary-minimal" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> បង្កើតប្រភេទ
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Category Modal -->
<div class="modal-overlay" id="categoryModal">
    <div class="modal-container">
        <div class="modal-header-minimal">
            <h3 id="modalTitle">បន្ថែមប្រភេទថ្មី</h3>
            <button class="modal-close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body-minimal">
            <form id="categoryForm" onsubmit="return false;">
                <input type="hidden" id="categoryId" value="">
                <input type="hidden" id="imageUrlHidden" value="">
                
                <div class="form-group-minimal">
                    <label><i class="fas fa-tag"></i> ឈ្មោះប្រភេទ *</label>
                    <input type="text" id="categoryName" placeholder="ឧទាហរណ៍៖ ម្ហូបខ្មែរ, អាហាររហ័ស, បង្អែម" required autocomplete="off">
                </div>
                
                <div class="form-group-minimal">
                    <label><i class="fas fa-image"></i> រូបភាព</label>
                    <div class="image-upload-container">
                        <div class="image-url-input">
                            <input type="text" id="categoryImage" placeholder="https://example.com/category-image.jpg">
                        </div>
                        <div class="image-file-upload">
                            <label class="file-upload-label" for="imageFileInput">
                                <i class="fas fa-upload"></i> ផ្ទុកឡើង
                            </label>
                            <input type="file" id="imageFileInput" accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml" style="display: none;">
                        </div>
                    </div>
                    <div id="imagePreview" class="image-preview-minimal" style="display: none;">
                        <img id="modalImagePreview" class="preview-img-minimal" alt="preview">
                        <div>
                            <button type="button" id="removeImageBtn" class="remove-image-btn">
                                <i class="fas fa-trash-alt"></i> លុបរូបភាព
                            </button>
                        </div>
                    </div>
                    <div id="currentImageDisplay" class="current-image" style="display: none;">
                        <small><i class="fas fa-image"></i> រូបភាពបច្ចុប្បន្ន:</small>
                        <div id="currentImagePreview"></div>
                    </div>
                </div>
                
                <div class="form-tip-minimal">
                    <i class="fas fa-lightbulb"></i> 
                    អ្នកអាចបញ្ចូល URL រូបភាពឬផ្ទុកឡើងរូបភាពពីកុំព្យូទ័ររបស់អ្នក។ ទុកចន្លោះទទេដើម្បីប្រើរូបភាពលំនាំដើម។
                </div>
            </form>
        </div>
        <div class="modal-footer-minimal">
            <button class="btn-secondary-minimal" onclick="closeModal()">បោះបង់</button>
            <button class="btn-primary-minimal-modal" id="saveCategoryBtn">រក្សាទុក</button>
        </div>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header-minimal">
            <h3>ព័ត៌មានលម្អិតប្រភេទ</h3>
            <button class="modal-close-btn" onclick="closeViewModal()">&times;</button>
        </div>
        <div class="modal-body-minimal view-body" id="viewModalBody"></div>
        <div class="modal-footer-minimal">
            <button class="btn-secondary-minimal" onclick="closeViewModal()">បិទ</button>
            <button class="btn-primary-minimal-modal" id="editFromViewBtn">កែប្រែប្រភេទ</button>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header-minimal">
            <h3>លុបប្រភេទ</h3>
            <button class="modal-close-btn" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body-minimal">
            <p id="deleteMessageText" style="margin-bottom: 16px;">តើអ្នកចង់លុបប្រភេទនេះ?</p>
            <div class="warning-box-minimal">
                <i class="fas fa-exclamation-triangle"></i>
                <span>សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។ សូមប្រាកដថាគ្មានមុខម្ហូបណាមួយភ្ជាប់ជាមួយប្រភេទនេះមុនពេលបន្ត។</span>
            </div>
        </div>
        <div class="modal-footer-minimal">
            <button class="btn-secondary-minimal" onclick="closeDeleteModal()">ទេ រក្សាវា</button>
            <button class="btn-danger-minimal" id="confirmDeleteBtn">លុបជាអចិន្ត្រៃយ៍</button>
        </div>
    </div>
</div>

<!-- Full Image Modal -->
<div id="fullImageModal" class="modal-overlay" style="background: rgba(0,0,0,0.9);">
    <div style="position:relative; max-width:90vw; max-height:90vh;">
        <img id="fullImageView" style="max-width:90vw; max-height:90vh; border-radius: 16px; object-fit: contain;">
        <button onclick="closeFullImage()" style="position:absolute; top:-40px; right:-10px; background:rgba(219,39,119,0.8); border:none; color:white; font-size:24px; cursor:pointer; width:36px; height:36px; border-radius:50%;">&times;</button>
    </div>
</div>

<script>
    const DEFAULT_IMG = '../assets/images/category-placeholder.png';
    let currentDeleteId = null;

    // Theme sync - listen for theme changes from header
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.style.background = isError ? '#ef4444' : '#db2777';
        toast.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100px)';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    async function refreshGrid() {
        const container = document.getElementById('categoriesContainer');
        container.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:80px;"><i class="fas fa-spinner fa-pulse fa-2x" style="color:#ec4899"></i><p style="margin-top:16px; color:var(--text-muted);">កំពុងផ្ទុកប្រភេទ...</p></div>';
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ ajax_fetch_categories: true })
            });
            const html = await resp.text();
            container.innerHTML = html;
        } catch(e) {
            container.innerHTML = '<div class="empty-state-minimal"><h3>⚠️ បញ្ហាបណ្តាញ</h3><p>មិនអាចផ្ទុកប្រភេទបានទេ។</p><button class="btn-primary-minimal" onclick="refreshGrid()">ព្យាយាមម្តងទៀត</button></div>';
            showToast('មិនអាចផ្ទុកប្រភេទបានទេ', true);
        }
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

    // Image upload functionality
    const imageFileInput = document.getElementById('imageFileInput');
    const imageUrlInput = document.getElementById('categoryImage');
    const imageUrlHidden = document.getElementById('imageUrlHidden');
    const imagePreview = document.getElementById('imagePreview');
    const modalImagePreview = document.getElementById('modalImagePreview');
    const removeImageBtn = document.getElementById('removeImageBtn');
    const currentImageDisplay = document.getElementById('currentImageDisplay');
    const currentImagePreview = document.getElementById('currentImagePreview');

    async function uploadImage(file) {
        const formData = new FormData();
        formData.append('upload_category_image', true);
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
                showToast('URL រូបភាពមិនត្រឹមត្រូវ', true);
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

    function openAddModal() {
        document.getElementById('categoryId').value = '';
        document.getElementById('categoryName').value = '';
        document.getElementById('categoryImage').value = '';
        document.getElementById('modalTitle').innerText = 'បន្ថែមប្រភេទថ្មី';
        currentImageDisplay.style.display = 'none';
        clearImagePreview();
        document.getElementById('categoryModal').style.display = 'flex';
        
        setTimeout(() => {
            document.getElementById('categoryName').focus();
        }, 100);
    }

    function editCategory(id) {
        const card = document.querySelector(`.category-card[data-id="${id}"]`);
        if(!card) return;
        
        const name = card.getAttribute('data-name');
        const image = card.getAttribute('data-image');
        
        document.getElementById('categoryId').value = id;
        document.getElementById('categoryName').value = name;
        document.getElementById('modalTitle').innerText = 'កែប្រែប្រភេទ';
        
        if(image && image.trim() !== '') {
            currentImageDisplay.style.display = 'block';
            currentImagePreview.innerHTML = `<img src="${image}" style="max-width: 100%; max-height: 150px; border-radius: 12px; margin-top: 10px;" onerror="this.src='${DEFAULT_IMG}'">`;
            imageUrlInput.value = image;
            imageUrlHidden.value = image;
            showImagePreview(image);
        } else {
            currentImageDisplay.style.display = 'none';
            clearImagePreview();
        }
        
        document.getElementById('categoryModal').style.display = 'flex';
    }

    async function saveCategory() {
        const id = document.getElementById('categoryId').value;
        const name = document.getElementById('categoryName').value.trim();
        let image = imageUrlHidden.value || document.getElementById('categoryImage').value.trim();
        
        if(!name) {
            showToast('សូមបញ្ចូលឈ្មោះប្រភេទ', true);
            document.getElementById('categoryName').focus();
            return;
        }
        
        const action = id ? 'ajax_update_category' : 'ajax_add_category';
        const payload = { [action]: true, name: name, image: image };
        if(id) payload.id = id;
        
        const btn = document.getElementById('saveCategoryBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងរក្សាទុក...';
        btn.disabled = true;
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams(payload)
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
            showToast('កំហុសម៉ាស៊ីនមេ។ សូមព្យាយាមម្តងទៀត។', true);
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }

    function deleteCategory(id, name) {
        currentDeleteId = id;
        const msgElem = document.getElementById('deleteMessageText');
        msgElem.innerHTML = `តើអ្នកពិតជាចង់លុបប្រភេទ "<strong>${escapeHtml(name)}</strong>" មែនទេ?`;
        document.getElementById('deleteModal').style.display = 'flex';
    }

    async function confirmDeleteAction() {
        if(!currentDeleteId) return;
        
        const btn = document.getElementById('confirmDeleteBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងលុប...';
        btn.disabled = true;
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ ajax_delete_category: true, id: currentDeleteId })
            });
            const data = await resp.json();
            
            if(data.success) {
                showToast(data.message);
                refreshGrid();
                closeDeleteModal();
            } else {
                showToast(data.message || 'មិនអាចលុបប្រភេទបានទេ (អាចមានមុខម្ហូបភ្ជាប់)', true);
            }
        } catch(e) {
            showToast('កំហុសពេលលុប។ សូមព្យាយាមម្តងទៀត។', true);
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
            currentDeleteId = null;
        }
    }

    function viewCategory(id) {
        const card = document.querySelector(`.category-card[data-id="${id}"]`);
        if(!card) return;
        
        const name = card.getAttribute('data-name');
        let image = card.getAttribute('data-image');
        if(!image || image === '') image = DEFAULT_IMG;
        
        const dateText = card.querySelector('.detail-row:last-child span')?.innerText || 'ទើបបន្ថែមថ្មី';
        
        const modalBody = document.getElementById('viewModalBody');
        modalBody.innerHTML = `
            <div class="view-image-minimal">
                <img src="${escapeHtml(image)}" onerror="this.src='${DEFAULT_IMG}'" alt="category">
            </div>
            <div class="view-name-minimal">${escapeHtml(name)}</div>
            <div style="text-align:center; margin-top:8px; color:var(--text-muted); font-size:13px;">
                ${dateText}
            </div>
        `;
        
        document.getElementById('viewModal').style.display = 'flex';
        
        const editViewBtn = document.getElementById('editFromViewBtn');
        editViewBtn.onclick = () => {
            closeViewModal();
            editCategory(id);
        };
    }

    function closeModal() {
        document.getElementById('categoryModal').style.display = 'none';
    }

    function closeViewModal() {
        document.getElementById('viewModal').style.display = 'none';
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        currentDeleteId = null;
    }

    function escapeHtml(str) {
        if(!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('openAddCategoryBtn')?.addEventListener('click', openAddModal);
        document.getElementById('saveCategoryBtn')?.addEventListener('click', saveCategory);
        document.getElementById('confirmDeleteBtn')?.addEventListener('click', confirmDeleteAction);
        
        window.addEventListener('keydown', (e) => {
            if(e.key === 'Escape') {
                closeModal();
                closeViewModal();
                closeDeleteModal();
                closeFullImage();
            }
        });
        
        const modals = ['categoryModal', 'viewModal', 'deleteModal', 'fullImageModal'];
        modals.forEach(modalId => {
            const modal = document.getElementById(modalId);
            if(modal) {
                modal.addEventListener('click', (e) => {
                    if(e.target === modal) {
                        if(modalId === 'categoryModal') closeModal();
                        if(modalId === 'viewModal') closeViewModal();
                        if(modalId === 'deleteModal') closeDeleteModal();
                        if(modalId === 'fullImageModal') closeFullImage();
                    }
                });
            }
        });
    });
</script>

</body>
</html>