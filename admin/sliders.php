<?php
session_start();
include("../database/db.php");

date_default_timezone_set('Asia/Phnom_Penh');

// Redirect to login if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];
$error = "";
$success = "";

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['admin_theme']) ? $_COOKIE['admin_theme'] : 'light';

// Handle theme toggle via AJAX
if (isset($_POST['toggle_theme'])) {
    $theme = $_POST['theme'];
    setcookie('admin_theme', $theme, time() + (86400 * 30), "/");
    echo json_encode(['success' => true, 'theme' => $theme]);
    exit;
}

// Handle image upload via AJAX
if (isset($_POST['upload_slider_image'])) {
    $response = ['success' => false, 'message' => '', 'image_url' => ''];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'slider_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $upload_path = '../uploads/sliders/' . $new_filename;
            
            // Create directory if not exists
            if (!file_exists('../uploads/sliders/')) {
                mkdir('../uploads/sliders/', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $response['success'] = true;
                $response['message'] = "បានផ្ទុករូបភាពដោយជោគជ័យ!";
                $response['image_url'] = 'uploads/sliders/' . $new_filename;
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

// Handle Add/Edit Slider
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        // Add New Slider
        if ($_POST['action'] == 'add') {
            $title = trim($_POST['title']);
            $subtitle = trim($_POST['subtitle']);
            $button_text = trim($_POST['button_text']);
            $sort_order = intval($_POST['sort_order']);
            $status = isset($_POST['status']) ? 1 : 0;
            $image_url = trim($_POST['image_url']);
            
            // Remove ../ prefix if present (for URL inputs)
            if (strpos($image_url, '../') === 0) {
                $image_url = substr($image_url, 3);
            }
            
            if (empty($error)) {
                if (empty($image_url)) {
                    $error = "សូមបញ្ចូលរូបភាព";
                } else {
                    $stmt = $conn->prepare("INSERT INTO sliders (title, subtitle, image_url, button_text, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssii", $title, $subtitle, $image_url, $button_text, $sort_order, $status);
                    
                    if ($stmt->execute()) {
                        $success = "បានបន្ថែមរូបភាពស្លាយដោយជោគជ័យ!";
                        header("Location: sliders.php?success=1");
                        exit;
                    } else {
                        $error = "បរាជ័យក្នុងការបន្ថែម: " . $conn->error;
                    }
                    $stmt->close();
                }
            }
        }
        
        // Edit Slider
        elseif ($_POST['action'] == 'edit') {
            $id = intval($_POST['id']);
            $title = trim($_POST['title']);
            $subtitle = trim($_POST['subtitle']);
            $button_text = trim($_POST['button_text']);
            $sort_order = intval($_POST['sort_order']);
            $status = isset($_POST['status']) ? 1 : 0;
            $image_url = trim($_POST['image_url']);
            
            // Remove ../ prefix if present (for URL inputs)
            if (strpos($image_url, '../') === 0) {
                $image_url = substr($image_url, 3);
            }
            
            if (empty($error)) {
                $stmt = $conn->prepare("UPDATE sliders SET title = ?, subtitle = ?, image_url = ?, button_text = ?, sort_order = ?, status = ? WHERE id = ?");
                $stmt->bind_param("ssssiii", $title, $subtitle, $image_url, $button_text, $sort_order, $status, $id);
                
                if ($stmt->execute()) {
                    $success = "បានកែប្រែរូបភាពស្លាយដោយជោគជ័យ!";
                    header("Location: sliders.php?success=1");
                    exit;
                } else {
                    $error = "បរាជ័យក្នុងការកែប្រែ: " . $conn->error;
                }
                $stmt->close();
            }
        }
        
        // Delete Slider
        elseif ($_POST['action'] == 'delete') {
            $id = intval($_POST['id']);
            
            // Get image path
            $stmt = $conn->prepare("SELECT image_url FROM sliders WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $slider = $result->fetch_assoc();
            $stmt->close();
            
            // Delete image file only if it's a local file
            if (!empty($slider['image_url']) && 
                strpos($slider['image_url'], 'uploads/') === 0 && 
                file_exists('../' . $slider['image_url'])) {
                unlink('../' . $slider['image_url']);
            }
            
            // Delete from database
            $stmt = $conn->prepare("DELETE FROM sliders WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $success = "បានលុបរូបភាពស្លាយដោយជោគជ័យ!";
                header("Location: sliders.php?success=1");
                exit;
            } else {
                $error = "បរាជ័យក្នុងការលុប: " . $conn->error;
            }
            $stmt->close();
        }
        
        // Update Status (AJAX)
        elseif ($_POST['action'] == 'update_status') {
            $id = intval($_POST['id']);
            $status = intval($_POST['status']);
            
            $stmt = $conn->prepare("UPDATE sliders SET status = ? WHERE id = ?");
            $stmt->bind_param("ii", $status, $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'បានផ្លាស់ប្តូរស្ថានភាពដោយជោគជ័យ']);
            } else {
                echo json_encode(['success' => false, 'message' => 'បរាជ័យក្នុងការផ្លាស់ប្តូរស្ថានភាព']);
            }
            exit;
        }
        
        // Update Sort Order (AJAX)
        elseif ($_POST['action'] == 'update_order') {
            $orders = json_decode($_POST['orders'], true);
            $success_count = 0;
            
            foreach ($orders as $item) {
                $stmt = $conn->prepare("UPDATE sliders SET sort_order = ? WHERE id = ?");
                $stmt->bind_param("ii", $item['order'], $item['id']);
                if ($stmt->execute()) {
                    $success_count++;
                }
                $stmt->close();
            }
            
            echo json_encode(['success' => true, 'message' => "បានធ្វើបច្ចុប្បន្នភាព $success_count រូបភាព"]);
            exit;
        }
    }
}

// Get success/error from URL
if (isset($_GET['success'])) {
    $success = "ប្រតិបត្តិការបានជោគជ័យ!";
}

// Get all sliders
$sliders = [];
$result = $conn->query("SELECT * FROM sliders ORDER BY sort_order ASC, id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $sliders[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>គ្រប់គ្រងរូបភាពស្លាយ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        /* ===== THEME VARIABLES ===== */
        :root {
            /* Light Theme (Default) */
            --body-bg: #f8fafc;
            --card-bg: #ffffff;
            --card-border: 1px solid #e2e8f0;
            --card-hover-shadow: 0 20px 30px -12px rgba(0, 0, 0, 0.15);
            --text-primary: #1e293b;
            --text-secondary: #5b6e8c;
            --text-muted: #64748b;
            --header-bg: #ffffff;
            --input-border: #e2e8f0;
            --input-focus: #FF6B35;
            --btn-secondary-bg: #f1f5f9;
            --btn-secondary-hover: #e2e8f0;
            --btn-secondary-color: #1e293b;
            --modal-bg: #ffffff;
            --modal-border: #e2e8f0;
            --status-active-bg: #22c55e;
            --status-inactive-bg: #64748b;
            --empty-state-bg: #ffffff;
            --empty-state-icon: #cbd5e1;
            --slider-order-bg: rgba(0,0,0,0.7);
            --image-placeholder-bg: #f1f5f9;
        }

        /* Dark Theme */
        [data-theme="dark"] {
            --body-bg: #0f0f1a;
            --card-bg: #16213e;
            --card-border: 1px solid rgba(255, 107, 53, 0.2);
            --card-hover-shadow: 0 20px 30px -12px rgba(0, 0, 0, 0.4);
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --header-bg: #16213e;
            --input-border: rgba(255, 107, 53, 0.25);
            --input-focus: #FF8C42;
            --btn-secondary-bg: rgba(255, 255, 255, 0.15);
            --btn-secondary-hover: rgba(255, 107, 53, 0.25);
            --btn-secondary-color: #e2e8f0;
            --modal-bg: #1e293b;
            --modal-border: rgba(255, 107, 53, 0.2);
            --status-active-bg: #22c55e;
            --status-inactive-bg: #64748b;
            --empty-state-bg: #16213e;
            --empty-state-icon: #475569;
            --slider-order-bg: rgba(0,0,0,0.8);
            --image-placeholder-bg: #1e293b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Battambang', 'Inter', sans-serif;
            background: var(--body-bg);
            overflow-x: hidden;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .admin-wrapper {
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

        /* Page Header */
        .page-header {
            margin-bottom: 32px;
        }

        .page-header h1 {
            font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, #FF6B35 0%, #FF8C42 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }

        .page-header p {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        /* Alert Messages */
        .alert {
            padding: 14px 20px;
            border-radius: 20px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
            color: #166534;
        }

        .alert-error {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            color: #991b1b;
        }

        [data-theme="dark"] .alert-success {
            background: #064e3b;
            color: #a7f3d0;
        }

        [data-theme="dark"] .alert-error {
            background: #7f1d1d;
            color: #fecaca;
        }

        /* Action Bar */
        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Battambang', 'Inter', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(105deg, #FF6B35, #FF8C42);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 107, 53, 0.3);
        }

        .btn-secondary {
            background: var(--btn-secondary-bg);
            color: var(--btn-secondary-color);
        }

        .btn-secondary:hover {
            background: var(--btn-secondary-hover);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.75rem;
        }

        /* Sliders Grid */
        .sliders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 28px;
        }

        .slider-card {
            background: var(--card-bg);
            border-radius: 24px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            border: var(--card-border);
            position: relative;
        }

        .slider-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--card-hover-shadow);
        }

        .slider-card.disabled {
            opacity: 0.6;
        }

        .slider-image {
            position: relative;
            height: 200px;
            overflow: hidden;
            background: var(--image-placeholder-bg);
        }

        .slider-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .slider-card:hover .slider-image img {
            transform: scale(1.05);
        }

        .slider-status {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
            z-index: 5;
        }

        .status-active {
            background: var(--status-active-bg);
            color: white;
        }

        .status-inactive {
            background: var(--status-inactive-bg);
            color: white;
        }

        .slider-order {
            position: absolute;
            top: 12px;
            left: 12px;
            background: var(--slider-order-bg);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            z-index: 5;
        }

        .slider-info {
            padding: 20px;
        }

        .slider-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            transition: color 0.3s ease;
        }

        .slider-subtitle {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 12px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .slider-meta {
            display: flex;
            gap: 16px;
            margin-bottom: 16px;
            font-size: 12px;
            color: #94a3b8;
        }

        .slider-meta i {
            width: 16px;
            color: #FF6B35;
        }

        .slider-actions {
            display: flex;
            gap: 10px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--card-border);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--modal-bg);
            border-radius: 28px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalFadeIn 0.3s ease;
        }

        .modal-header {
            padding: 24px 28px;
            border-bottom: 1px solid var(--modal-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--text-muted);
            transition: color 0.3s;
        }

        .modal-close:hover {
            color: #ef4444;
        }

        .modal-body {
            padding: 28px;
        }

        .modal-footer {
            padding: 20px 28px;
            border-top: 1px solid var(--modal-border);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.85rem;
        }

        .form-group label i {
            margin-right: 8px;
            color: #FF6B35;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--input-border);
            border-radius: 16px;
            font-size: 0.9rem;
            font-family: 'Battambang', 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: var(--card-bg);
            color: var(--text-primary);
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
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
            background: var(--btn-secondary-bg);
            border: 2px solid var(--input-border);
            border-radius: 16px;
            cursor: pointer;
            transition: all 0.2s;
            color: #FF6B35;
            font-weight: 500;
            font-size: 0.85rem;
            text-align: center;
            width: 100%;
        }
        
        .file-upload-label:hover {
            background: var(--btn-secondary-hover);
            transform: translateY(-1px);
        }
        
        .file-upload-label i {
            font-size: 1rem;
        }

        .image-preview {
            margin-top: 12px;
            text-align: center;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 16px;
            border: 2px solid var(--input-border);
        }

        .current-image {
            background: var(--btn-secondary-bg);
            padding: 12px;
            border-radius: 16px;
            margin-bottom: 12px;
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

        [data-theme="dark"] .remove-image-btn {
            background: rgba(220, 38, 38, 0.2);
            color: #f87171;
        }

        [data-theme="dark"] .remove-image-btn:hover {
            background: #dc2626;
            color: white;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
            margin: 0;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--empty-state-bg);
            border-radius: 24px;
            grid-column: 1 / -1;
        }

        .empty-state i {
            font-size: 64px;
            color: var(--empty-state-icon);
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 20px;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--text-muted);
        }

        /* Sort Handle */
        .sort-handle {
            cursor: move;
            color: rgba(255,255,255,0.8);
            transition: color 0.3s;
        }

        .sort-handle:hover {
            color: #FF6B35;
        }

        .slider-card.sortable-drag {
            opacity: 0.5;
        }

        /* Animations */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Notification Toast */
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
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .text-muted {
            color: var(--text-muted);
        }

        @media (max-width: 768px) {
            .sliders-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                width: 95%;
            }
            
            .action-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn {
                justify-content: center;
            }
            
            .image-upload-container {
                flex-direction: column;
            }
            
            .theme-toggle {
                bottom: 20px;
                right: 20px;
                width: 45px;
                height: 45px;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">
<?php include("includes/header.php"); ?>
<?php include("includes/sidebar.php"); ?>

<div class="admin-wrapper">
    <main class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-images"></i> គ្រប់គ្រងរូបភាពស្លាយ</h1>
            <p>គ្រប់គ្រងរូបភាពស្លាយដែលបង្ហាញនៅលើទំព័រដើម</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="action-bar">
            <button class="btn btn-primary" id="addNewBtn">
                <i class="fas fa-plus-circle"></i> បន្ថែមរូបភាពស្លាយថ្មី
            </button>
            <button class="btn btn-secondary" id="saveOrderBtn" style="display: none;">
                <i class="fas fa-save"></i> រក្សាទុកលំដាប់
            </button>
            <span class="text-muted" style="font-size: 13px;">
                <i class="fas fa-arrows-alt"></i> អូសរូបភាពដើម្បីរៀបចំលំដាប់
            </span>
        </div>

        <div class="sliders-grid" id="slidersGrid">
            <?php if (empty($sliders)): ?>
                <div class="empty-state">
                    <i class="fas fa-images"></i>
                    <h3>មិនទាន់មានរូបភាពស្លាយ</h3>
                    <p>ចុច "បន្ថែមរូបភាពស្លាយថ្មី" ដើម្បីចាប់ផ្តើម</p>
                </div>
            <?php else: ?>
                <?php foreach ($sliders as $slider): ?>
                    <?php 
                    // Fix image URL path - handle both local and external URLs
                    $image_url = $slider['image_url'];
                    if (!empty($image_url)) {
                        // If it's an external URL (starts with http:// or https://), use as is
                        if (strpos($image_url, 'http://') === 0 || strpos($image_url, 'https://') === 0) {
                            $display_url = $image_url;
                        } 
                        // If it's a local path starting with uploads/ (relative path from database)
                        elseif (strpos($image_url, 'uploads/') === 0) {
                            $display_url = '../' . $image_url;
                        }
                        // If it already has ../ prefix
                        elseif (strpos($image_url, '../') === 0) {
                            $display_url = $image_url;
                        }
                        // Default fallback
                        else {
                            $display_url = '../' . $image_url;
                        }
                    } else {
                        $display_url = 'https://placehold.co/600x400?text=No+Image';
                    }
                    ?>
                    <div class="slider-card <?= $slider['status'] == 0 ? 'disabled' : '' ?>" data-id="<?= $slider['id'] ?>" data-order="<?= $slider['sort_order'] ?>">
                        <div class="slider-image">
                            <img src="<?= htmlspecialchars($display_url) ?>" alt="<?= htmlspecialchars($slider['title']) ?>" onerror="this.src='https://placehold.co/600x400?text=No+Image'">
                            <div class="slider-status <?= $slider['status'] == 1 ? 'status-active' : 'status-inactive' ?>">
                                <?= $slider['status'] == 1 ? 'បង្ហាញ' : 'លាក់' ?>
                            </div>
                            <div class="slider-order">
                                <i class="fas fa-sort sort-handle"></i> លំដាប់: <?= $slider['sort_order'] ?>
                            </div>
                        </div>
                        <div class="slider-info">
                            <h3 class="slider-title"><?= htmlspecialchars($slider['title']) ?></h3>
                            <p class="slider-subtitle"><?= htmlspecialchars($slider['subtitle']) ?></p>
                            <div class="slider-meta">
                                <span><i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($slider['created_at'])) ?></span>
                            </div>
                            <div class="slider-actions">
                                <button class="btn btn-secondary btn-sm edit-slider" data-id="<?= $slider['id'] ?>" data-title="<?= htmlspecialchars($slider['title']) ?>" data-subtitle="<?= htmlspecialchars($slider['subtitle']) ?>" data-button-text="<?= htmlspecialchars($slider['button_text']) ?>" data-sort-order="<?= $slider['sort_order'] ?>" data-status="<?= $slider['status'] ?>" data-image="<?= htmlspecialchars($slider['image_url']) ?>">
                                    <i class="fas fa-edit"></i> កែប្រែ
                                </button>
                                <button class="btn btn-danger btn-sm delete-slider" data-id="<?= $slider['id'] ?>" data-title="<?= htmlspecialchars($slider['title']) ?>">
                                    <i class="fas fa-trash-alt"></i> លុប
                                </button>
                                <button class="btn <?= $slider['status'] == 1 ? 'btn-secondary' : 'btn-primary' ?> btn-sm toggle-status" data-id="<?= $slider['id'] ?>" data-status="<?= $slider['status'] ?>">
                                    <i class="fas <?= $slider['status'] == 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                    <?= $slider['status'] == 1 ? 'លាក់' : 'បង្ហាញ' ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
<!-- Add/Edit Modal -->
<div class="modal" id="sliderModal">
    <div class="modal-content">
        <form id="sliderForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="sliderId" value="">
            <input type="hidden" name="image_url" id="imageUrlHidden" value="">
            
            <div class="modal-header">
                <h2 id="modalTitle">បន្ថែមរូបភាពស្លាយថ្មី</h2>
                <button type="button" class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> ចំណងជើង</label>
                    <input type="text" name="title" id="title" required placeholder="បញ្ចូលចំណងជើង">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> អត្ថបទរង</label>
                    <textarea name="subtitle" id="subtitle" placeholder="បញ្ចូលអត្ថបទរង"></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> រូបភាព</label>
                    <div class="image-upload-container">
                        <div class="image-url-input">
                            <input type="text" id="imageUrl" placeholder="https://example.com/slider-image.jpg">
                        </div>
                        <div class="image-file-upload">
                            <label class="file-upload-label" for="imageFileInput">
                                <i class="fas fa-upload"></i> ផ្ទុកឡើង
                            </label>
                            <input type="file" id="imageFileInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;">
                        </div>
                    </div>
                    <div id="imagePreview" class="image-preview" style="display: none;">
                        <img id="modalImagePreview" alt="preview">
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
                
                <div class="form-group">
                    <label><i class="fas fa-font"></i> អត្ថបទប៊ូតុង</label>
                    <input type="text" name="button_text" id="buttonText" value="ស្វែងយល់បន្ថែម" placeholder="ស្វែងយល់បន្ថែម">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-sort-numeric-down"></i> លំដាប់</label>
                    <input type="number" name="sort_order" id="sortOrder" value="0" placeholder="0">
                </div>
                
                <div class="form-group">
                    <label class="checkbox-group">
                        <input type="checkbox" name="status" id="status" value="1" checked>
                        <span><i class="fas fa-eye"></i> បង្ហាញស្លាយ</span>
                    </label>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">បោះបង់</button>
                <button type="submit" class="btn btn-primary" id="saveSliderBtn">
                    <i class="fas fa-save"></i> រក្សាទុក
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-trash-alt"></i> បញ្ជាក់ការលុប</h2>
            <button type="button" class="modal-close" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>តើអ្នកប្រាកដជាចង់លុបរូបភាពស្លាយ <strong id="deleteTitle"></strong> មែនទេ?</p>
            <p style="color: #ef4444; margin-top: 12px;"><i class="fas fa-exclamation-triangle"></i> សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ!</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">បោះបង់</button>
            <form id="deleteForm" method="POST" style="display: inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteId" value="">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash-alt"></i> លុប
                </button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
<script>
    let sortableInstance = null;
    let sortOrderChanged = false;
    
    // Theme Toggle Functionality
    const themeToggle = document.getElementById('themeToggle');
    const currentTheme = document.body.getAttribute('data-theme') || 'light';
    
    async function toggleTheme() {
        const newTheme = document.body.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        
        try {
            const formData = new URLSearchParams();
            formData.append('toggle_theme', true);
            formData.append('theme', newTheme);
            
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const data = await resp.json();
            
            if (data.success) {
                document.body.setAttribute('data-theme', newTheme);
                const icon = themeToggle.querySelector('i');
                icon.className = newTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
                
                // Dispatch theme changed event for other components
                window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: newTheme } }));
            }
        } catch(err) {
            console.error('Theme toggle error:', err);
        }
    }
    
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }
    
    // Image upload functionality
    const imageFileInput = document.getElementById('imageFileInput');
    const imageUrlInput = document.getElementById('imageUrl');
    const imageUrlHidden = document.getElementById('imageUrlHidden');
    const imagePreview = document.getElementById('imagePreview');
    const modalImagePreview = document.getElementById('modalImagePreview');
    const removeImageBtn = document.getElementById('removeImageBtn');
    
    async function uploadImage(file) {
        const formData = new FormData();
        formData.append('upload_slider_image', true);
        formData.append('image', file);
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();
            
            if (data.success) {
                showToast(data.message);
                const relativePath = data.image_url;
                imageUrlHidden.value = relativePath;
                const displayPath = '../' + relativePath;
                imageUrlInput.value = displayPath;
                showImagePreview(displayPath);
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
                modalImagePreview.src = 'https://placehold.co/600x400?text=Invalid+URL';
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
            let url = this.value.trim();
            if (url && (url.startsWith('http://') || url.startsWith('https://'))) {
                imageUrlHidden.value = url;
                showImagePreview(url);
            } else if (url && url.startsWith('../uploads/')) {
                const relativePath = url.substring(3);
                imageUrlHidden.value = relativePath;
                showImagePreview(url);
            } else if (url && url.startsWith('uploads/')) {
                imageUrlHidden.value = url;
                showImagePreview('../' + url);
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
    
    // Initialize Sortable for drag-and-drop ordering
    const grid = document.getElementById('slidersGrid');
    if (grid && grid.children.length > 1) {
        sortableInstance = new Sortable(grid, {
            animation: 300,
            handle: '.sort-handle',
            ghostClass: 'sortable-drag',
            onEnd: function() {
                sortOrderChanged = true;
                document.getElementById('saveOrderBtn').style.display = 'inline-flex';
            }
        });
    }
    
    // Save order button
    document.getElementById('saveOrderBtn')?.addEventListener('click', async function() {
        const items = document.querySelectorAll('.slider-card');
        const orders = [];
        
        items.forEach((item, index) => {
            orders.push({
                id: parseInt(item.getAttribute('data-id')),
                order: index + 1
            });
        });
        
        const formData = new URLSearchParams();
        formData.append('action', 'update_order');
        formData.append('orders', JSON.stringify(orders));
        
        const saveBtn = this;
        saveBtn.classList.add('loading');
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងរក្សាទុក...';
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const data = await resp.json();
            
            if (data.success) {
                showToast(data.message);
                items.forEach((item, index) => {
                    item.setAttribute('data-order', index + 1);
                    const orderBadge = item.querySelector('.slider-order');
                    if (orderBadge) {
                        orderBadge.innerHTML = `<i class="fas fa-sort sort-handle"></i> លំដាប់: ${index + 1}`;
                    }
                });
                sortOrderChanged = false;
                saveBtn.style.display = 'none';
            } else {
                showToast(data.message, true);
            }
        } catch(err) {
            showToast('បរាជ័យក្នុងការរក្សាទុកលំដាប់', true);
        } finally {
            saveBtn.classList.remove('loading');
            saveBtn.innerHTML = '<i class="fas fa-save"></i> រក្សាទុកលំដាប់';
        }
    });
    
    // Show Add Modal
    document.getElementById('addNewBtn').addEventListener('click', function() {
        document.getElementById('formAction').value = 'add';
        document.getElementById('modalTitle').textContent = 'បន្ថែមរូបភាពស្លាយថ្មី';
        document.getElementById('sliderForm').reset();
        document.getElementById('sliderId').value = '';
        document.getElementById('title').value = '';
        document.getElementById('subtitle').value = '';
        document.getElementById('buttonText').value = 'ស្វែងយល់បន្ថែម';
        document.getElementById('sortOrder').value = '0';
        document.getElementById('status').checked = true;
        document.getElementById('currentImageDisplay').style.display = 'none';
        clearImagePreview();
        document.getElementById('sliderModal').classList.add('active');
    });
    
    // Edit Slider
    document.querySelectorAll('.edit-slider').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const title = this.getAttribute('data-title');
            const subtitle = this.getAttribute('data-subtitle');
            const buttonText = this.getAttribute('data-button-text');
            const sortOrder = this.getAttribute('data-sort-order');
            const status = this.getAttribute('data-status');
            const imageUrl = this.getAttribute('data-image');
            
            document.getElementById('formAction').value = 'edit';
            document.getElementById('modalTitle').textContent = 'កែប្រែរូបភាពស្លាយ';
            document.getElementById('sliderId').value = id;
            document.getElementById('title').value = title;
            document.getElementById('subtitle').value = subtitle || '';
            document.getElementById('buttonText').value = buttonText || 'ស្វែងយល់បន្ថែម';
            document.getElementById('sortOrder').value = sortOrder || 0;
            document.getElementById('status').checked = status == 1;
            
            if (imageUrl) {
                let displayUrl = imageUrl;
                if (imageUrl.startsWith('uploads/')) {
                    displayUrl = '../' + imageUrl;
                }
                document.getElementById('currentImageDisplay').style.display = 'block';
                document.getElementById('currentImagePreview').innerHTML = `<img src="${displayUrl}" style="max-width: 100%; max-height: 150px; border-radius: 12px; margin-top: 10px;" onerror="this.src='https://placehold.co/600x400?text=No+Image'">`;
                document.getElementById('imageUrl').value = displayUrl;
                document.getElementById('imageUrlHidden').value = imageUrl;
                showImagePreview(displayUrl);
            } else {
                document.getElementById('currentImageDisplay').style.display = 'none';
                clearImagePreview();
            }
            
            document.getElementById('sliderModal').classList.add('active');
        });
    });
    
    // Form submission
    const sliderForm = document.getElementById('sliderForm');
    const saveSliderBtn = document.getElementById('saveSliderBtn');
    
    sliderForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        let imageUrl = imageUrlHidden.value;
        if (!imageUrl) {
            showToast('សូមបញ្ចូលរូបភាព (URL ឬផ្ទុកឡើងឯកសារ)', true);
            return;
        }
        
        saveSliderBtn.classList.add('loading');
        saveSliderBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងរក្សាទុក...';
        saveSliderBtn.disabled = true;
        
        const formData = new URLSearchParams();
        formData.append('action', document.getElementById('formAction').value);
        formData.append('id', document.getElementById('sliderId').value);
        formData.append('title', document.getElementById('title').value);
        formData.append('subtitle', document.getElementById('subtitle').value);
        formData.append('button_text', document.getElementById('buttonText').value);
        formData.append('sort_order', document.getElementById('sortOrder').value);
        formData.append('status', document.getElementById('status').checked ? '1' : '0');
        formData.append('image_url', imageUrl);
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            
            if (resp.redirected) {
                window.location.href = resp.url;
                return;
            }
            
            const text = await resp.text();
            showToast('មានបញ្ហាក្នុងការរក្សាទុក', true);
        } catch(err) {
            showToast('កំហុសក្នុងការរក្សាទុក', true);
        } finally {
            saveSliderBtn.classList.remove('loading');
            saveSliderBtn.innerHTML = '<i class="fas fa-save"></i> រក្សាទុក';
            saveSliderBtn.disabled = false;
        }
    });
    
    // Delete Slider
    document.querySelectorAll('.delete-slider').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const title = this.getAttribute('data-title');
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteTitle').textContent = title;
            document.getElementById('deleteModal').classList.add('active');
        });
    });
    
    // Toggle Status
    document.querySelectorAll('.toggle-status').forEach(btn => {
        btn.addEventListener('click', async function() {
            const id = this.getAttribute('data-id');
            const currentStatus = this.getAttribute('data-status');
            const newStatus = currentStatus == '1' ? 0 : 1;
            
            const formData = new URLSearchParams();
            formData.append('action', 'update_status');
            formData.append('id', id);
            formData.append('status', newStatus);
            
            const originalHTML = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            this.disabled = true;
            
            try {
                const resp = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                });
                const data = await resp.json();
                
                if (data.success) {
                    showToast(data.message);
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    showToast(data.message, true);
                    this.innerHTML = originalHTML;
                    this.disabled = false;
                }
            } catch(err) {
                showToast('បរាជ័យក្នុងការផ្លាស់ប្តូរស្ថានភាព', true);
                this.innerHTML = originalHTML;
                this.disabled = false;
            }
        });
    });
    
    // Modal functions
    function closeModal() {
        document.getElementById('sliderModal').classList.remove('active');
    }
    
    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.remove('active');
    }
    
    // Close modals when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('sliderModal');
        const deleteModal = document.getElementById('deleteModal');
        if (event.target === modal) closeModal();
        if (event.target === deleteModal) closeDeleteModal();
    }
    
    // Toast notification
    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.style.background = isError ? '#dc2626' : '#FF6B35';
        toast.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }
</script>

</body>
</html>