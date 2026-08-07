<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../database/db.php");

// Redirect to login if not logged in as ADMIN
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

// Get admin ID from session
$admin_id = $_SESSION['admin_id'];
$success_message = '';
$error_message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        
        // Validation
        $errors = [];
        if (empty($full_name)) {
            $errors[] = "តម្រូវឱ្យមានឈ្មោះពេញ";
        }
        if (empty($email)) {
            $errors[] = "តម្រូវឱ្យមានអ៊ីមែល";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "ទម្រង់អ៊ីមែលមិនត្រឹមត្រូវ";
        }
        
        // Check if email already exists for another user
        $check_stmt = $conn->prepare("SELECT id FROM users_admin WHERE email = ? AND id != ?");
        $check_stmt->bind_param("si", $email, $admin_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if ($check_result->num_rows > 0) {
            $errors[] = "អ៊ីមែលមានរួចហើយសម្រាប់អ្នកប្រើប្រាស់ផ្សេងទៀត";
        }
        $check_stmt->close();
        
        if (empty($errors)) {
            $update_stmt = $conn->prepare("UPDATE users_admin SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
            $update_stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $admin_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['admin_name'] = $full_name;
                $_SESSION['admin_email'] = $email;
                $success_message = "បានកែប្រែប្រវត្តិរូបដោយជោគជ័យ!";
            } else {
                $error_message = "បរាជ័យក្នុងការកែប្រែប្រវត្តិរូប: " . $conn->error;
            }
            $update_stmt->close();
        } else {
            $error_message = implode(", ", $errors);
        }
    }
    
    // Handle profile image upload
    if (isset($_POST['upload_image'])) {
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/profiles/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (!in_array($file_extension, $allowed_extensions)) {
                $error_message = "សូមប្រើតែរូបភាពប្រភេទ JPG, JPEG, PNG, GIF ឬ WEBP";
            } else {
                $new_filename = "admin_" . $admin_id . "_" . time() . "." . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                $db_image_path = "uploads/profiles/" . $new_filename;
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                    // Get old image to delete
                    $old_img_stmt = $conn->prepare("SELECT profile_image FROM users_admin WHERE id = ?");
                    $old_img_stmt->bind_param("i", $admin_id);
                    $old_img_stmt->execute();
                    $old_img_result = $old_img_stmt->get_result();
                    $old_img_data = $old_img_result->fetch_assoc();
                    $old_img_stmt->close();
                    
                    // Delete old image file if exists
                    if (!empty($old_img_data['profile_image']) && file_exists('../' . $old_img_data['profile_image'])) {
                        unlink('../' . $old_img_data['profile_image']);
                    }
                    
                    // Update database with new image path
                    $update_img_stmt = $conn->prepare("UPDATE users_admin SET profile_image = ? WHERE id = ?");
                    $update_img_stmt->bind_param("si", $db_image_path, $admin_id);
                    
                    if ($update_img_stmt->execute()) {
                        $_SESSION['admin_profile_image'] = $db_image_path;
                        $success_message = "បានប្តូររូបភាពប្រវត្តិរូបដោយជោគជ័យ!";
                    } else {
                        $error_message = "បរាជ័យក្នុងការរក្សាទុករូបភាពក្នុងប្រព័ន្ធ";
                    }
                    $update_img_stmt->close();
                } else {
                    $error_message = "បរាជ័យក្នុងការផ្ទុករូបភាពឡើង";
                }
            }
        } else {
            $error_message = "សូមជ្រើសរើសរូបភាពដើម្បីផ្ទុកឡើង";
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errors = [];
        
        // Verify current password
        $pass_stmt = $conn->prepare("SELECT password FROM users_admin WHERE id = ?");
        $pass_stmt->bind_param("i", $admin_id);
        $pass_stmt->execute();
        $pass_result = $pass_stmt->get_result();
        $admin_data = $pass_result->fetch_assoc();
        $pass_stmt->close();
        
        if (!password_verify($current_password, $admin_data['password'])) {
            $errors[] = "ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវ";
        }
        
        if (empty($new_password)) {
            $errors[] = "តម្រូវឱ្យមានពាក្យសម្ងាត់ថ្មី";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "ពាក្យសម្ងាត់ថ្មីត្រូវតែមានយ៉ាងហោចណាស់ 6 តួអក្សរ";
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = "ពាក្យសម្ងាត់ថ្មី និងការបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នា";
        }
        
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_pass_stmt = $conn->prepare("UPDATE users_admin SET password = ? WHERE id = ?");
            $update_pass_stmt->bind_param("si", $hashed_password, $admin_id);
            
            if ($update_pass_stmt->execute()) {
                $success_message = "បានប្តូរពាក្យសម្ងាត់ដោយជោគជ័យ!";
            } else {
                $error_message = "បរាជ័យក្នុងការប្តូរពាក្យសម្ងាត់: " . $conn->error;
            }
            $update_pass_stmt->close();
        } else {
            $error_message = implode(", ", $errors);
        }
    }
}

// Fetch current admin data (including role and profile_image)
$stmt = $conn->prepare("SELECT full_name, email, phone, address, role, created_at, profile_image FROM users_admin WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

// Update session with latest role
if ($admin) {
    $_SESSION['admin_role'] = $admin['role'];
    $_SESSION['admin_profile_image'] = $admin['profile_image'] ?? null;
}

// Get role from database for display
$admin_role = $admin['role'] ?? $_SESSION['admin_role'] ?? 'admin';

// Role display configuration - ADMIN ORANGE THEME
if ($admin_role === 'admin') {
    $role_display = 'អ្នកគ្រប់គ្រងប្រព័ន្ធ';
    $role_icon = 'fa-shield-alt';
    $role_badge_class = 'admin-badge';
    $permission_level = 'ពេញសិទ្ធិ';
} else {
    $role_display = 'អ្នកគិតលុយ';
    $role_icon = 'fa-cash-register';
    $role_badge_class = 'cashier-badge';
    $permission_level = 'កំណត់សិទ្ធិ';
}

// Get theme from cookie or default
$current_theme = isset($_COOKIE['admin_theme']) ? $_COOKIE['admin_theme'] : 'light';

// Get profile image path
$profile_image = $admin['profile_image'] ?? null;
$avatar_text = strtoupper(substr($admin['full_name'] ?? 'A', 0, 1));
?>
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ប្រវត្តិរូបរបស់ខ្ញុំ</title>
    <!-- Google Fonts with Khmer support -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ========== RESET & BASE ========== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Battambang', 'Plus Jakarta Sans', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: background 0.25s ease, color 0.25s ease;
        }

        /* Khmer font for headings */
        h1, h2, .page-header h1, .card-header h2 {
            font-family: 'Battambang', 'Plus Jakarta Sans', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
            letter-spacing: 0.3px;
        }

        /* ========== ADMIN THEME - ORANGE GRADIENT ========== */
        :root {
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --bg-surface: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --border-light: #e2e8f0;
            --border-medium: #cbd5e1;
            --card-radius: 28px;
            --shadow-sm: 0 8px 20px rgba(0, 0, 0, 0.02), 0 2px 6px rgba(0, 0, 0, 0.03);
            --shadow-md: 0 20px 35px -12px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 24px 42px -16px rgba(249, 115, 22, 0.15);
            --gradient-primary: linear-gradient(135deg, #f97316 0%, #ea580c 50%, #fdba74 100%);
            --gradient-hover: linear-gradient(135deg, #ea580c 0%, #c2410c 100%);
            --accent-soft: rgba(249, 115, 22, 0.08);
            --accent-glow: rgba(249, 115, 22, 0.2);
            --input-bg: #ffffff;
            --btn-secondary-bg: #f1f5f9;
            --btn-secondary-hover: #e2e8f0;
            --success-bg: #ecfdf5;
            --success-border: #a7f3d0;
            --success-text: #065f46;
            --error-bg: #fef2f2;
            --error-border: #fee2e2;
            --error-text: #b91c1c;
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-surface: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --border-light: #334155;
            --border-medium: #475569;
            --shadow-sm: 0 8px 20px rgba(0, 0, 0, 0.4);
            --shadow-md: 0 20px 35px -12px rgba(0, 0, 0, 0.5);
            --shadow-hover: 0 24px 42px -16px rgba(0, 0, 0, 0.6);
            --accent-soft: rgba(249, 115, 22, 0.12);
            --input-bg: #334155;
            --btn-secondary-bg: #334155;
            --btn-secondary-hover: #475569;
            --success-bg: #064e3b;
            --success-border: #065f46;
            --success-text: #a7f3d0;
            --error-bg: #7f1d1d;
            --error-border: #991b1b;
            --error-text: #fecaca;
        }

        /* ========== SIDEBAR STYLES ========== */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: var(--bg-surface);
            border-right: 1px solid var(--border-light);
            padding: 28px 0 32px;
            overflow-y: auto;
            transition: all 0.3s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            z-index: 100;
        }

        .sidebar-logo {
            padding: 0 24px 28px;
            border-bottom: 1px solid var(--border-light);
            margin-bottom: 28px;
        }

        .sidebar-logo h2 {
            font-size: 26px;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.3px;
        }

        .sidebar-logo p {
            font-size: 11px;
            font-weight: 500;
            color: var(--text-muted);
            margin-top: 6px;
        }

        .nav-menu {
            list-style: none;
            padding: 0 16px;
        }

        .nav-item {
            margin-bottom: 6px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 18px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 18px;
            font-weight: 550;
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .nav-link i {
            width: 22px;
            font-size: 1.2rem;
        }

        .nav-link:hover {
            background: var(--accent-soft);
            color: #f97316;
        }

        .nav-link.active {
            background: var(--gradient-primary);
            color: white;
            box-shadow: 0 6px 14px rgba(249, 115, 22, 0.25);
        }

        /* ========== MAIN CONTENT ========== */
        .main-content {
            margin-left: 280px;
            padding: 32px 40px;
            min-height: 100vh;
        }

        .page-header {
            margin-bottom: 36px;
        }

        .page-header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.5px;
        }

        .page-header p {
            color: var(--text-muted);
            margin-top: 10px;
            font-size: 0.95rem;
            font-weight: 500;
        }

        /* Profile Grid */
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 28px;
        }

        /* Modern Cards */
        .card-modern {
            background: var(--bg-surface);
            border-radius: var(--card-radius);
            border: 1px solid var(--border-light);
            padding: 0;
            transition: transform 0.2s ease, box-shadow 0.25s ease;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .card-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .card-header {
            padding: 22px 28px 12px 28px;
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 1px solid var(--border-light);
            background: var(--bg-surface);
        }

        .card-header i {
            font-size: 28px;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .card-header h2 {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .card-body {
            padding: 24px 28px 32px;
        }

        /* Form Styles */
        .input-group {
            margin-bottom: 22px;
        }

        .input-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 8px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .input-group label i {
            color: #f97316;
            font-size: 0.9rem;
        }

        .input-group input,
        .input-group select,
        .input-group textarea {
            width: 100%;
            padding: 14px 18px;
            background: var(--input-bg);
            border: 1.5px solid var(--border-medium);
            border-radius: 20px;
            font-size: 0.95rem;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
            color: var(--text-primary);
            transition: all 0.2s;
        }

        .input-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .input-group input:focus,
        .input-group select:focus,
        .input-group textarea:focus {
            outline: none;
            border-color: #f97316;
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.15);
        }

        .input-group input::placeholder,
        .input-group textarea::placeholder {
            color: var(--text-muted);
        }

        .input-group small {
            display: block;
            margin-top: 6px;
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        /* Buttons */
        .btn {
            padding: 12px 26px;
            border: none;
            border-radius: 34px;
            font-weight: 700;
            font-size: 0.85rem;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
            cursor: pointer;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            box-shadow: 0 4px 10px rgba(249, 115, 22, 0.25);
        }

        .btn-primary:hover {
            background: var(--gradient-hover);
            transform: scale(1.02);
            box-shadow: 0 8px 18px rgba(249, 115, 22, 0.35);
        }

        .btn-secondary {
            background: var(--btn-secondary-bg);
            color: var(--text-primary);
            border: 1px solid var(--border-medium);
        }

        .btn-secondary:hover {
            background: var(--btn-secondary-hover);
            transform: translateY(-1px);
        }

        .btn-logout {
            background: linear-gradient(125deg, #e11d48, #be123c);
            color: white;
            border: none;
        }

        .btn-logout:hover {
            background: linear-gradient(125deg, #be123c, #9f1239);
            transform: translateY(-2px);
        }

        /* Role Badge Styles */
        .role-badge-container {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px;
            border-radius: 40px;
            font-weight: 700;
            font-size: 0.85rem;
        }

        .admin-badge {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.15), rgba(234, 88, 12, 0.08));
            color: #f97316;
            border: 1px solid rgba(249, 115, 22, 0.3);
        }

        .cashier-badge {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(16, 185, 129, 0.08));
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        /* Info Rows */
        .info-row {
            display: flex;
            padding: 14px 0;
            border-bottom: 1px solid var(--border-light);
        }

        .info-label {
            width: 140px;
            font-weight: 700;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .info-value {
            flex: 1;
            font-weight: 600;
            color: var(--text-primary);
        }

        .badge-status {
            background: rgba(249, 115, 22, 0.15);
            color: #f97316;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Permission Tags */
        .permission-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            background: rgba(249, 115, 22, 0.15);
            color: #f97316;
            margin-right: 6px;
            margin-bottom: 6px;
        }

        .permission-tag i {
            font-size: 0.65rem;
        }

        /* Alerts */
        .alert-modern {
            padding: 16px 22px;
            border-radius: 24px;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            gap: 14px;
            font-weight: 500;
            backdrop-filter: blur(2px);
            animation: slideDown 0.35s ease;
        }

        .alert-success {
            background: var(--success-bg);
            border-left: 5px solid #f97316;
            color: var(--success-text);
        }

        .alert-error {
            background: var(--error-bg);
            border-left: 5px solid #f43f5e;
            color: var(--error-text);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-18px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Quick Actions */
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .action-buttons .btn {
            width: 100%;
            justify-content: center;
        }

        /* Avatar Preview */
        .avatar-preview {
            text-align: center;
            margin-bottom: 20px;
            position: relative;
            cursor: pointer;
        }
        
        .avatar-circle {
            width: 100px;
            height: 100px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            font-size: 42px;
            font-weight: 700;
            color: white;
            box-shadow: 0 8px 20px rgba(249, 115, 22, 0.3);
            position: relative;
            overflow: hidden;
        }

        .avatar-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.6);
            color: white;
            font-size: 12px;
            padding: 4px;
            text-align: center;
            border-radius: 0 0 50% 50%;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .avatar-preview:hover .avatar-overlay {
            opacity: 1;
        }

        .upload-btn {
            margin-top: 12px;
            text-align: center;
        }

        .upload-btn .btn-sm {
            padding: 6px 16px;
            font-size: 0.75rem;
            background: var(--btn-secondary-bg);
            border: 1px solid var(--border-medium);
            border-radius: 20px;
            cursor: pointer;
            color: var(--text-primary);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .upload-btn .btn-sm:hover {
            background: var(--btn-secondary-hover);
        }

        /* Hide file input */
        #profile_image_input {
            display: none;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .profile-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }
            .main-content {
                margin-left: 260px;
                padding: 24px 28px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
            }
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-modern {
            animation: fadeInUp 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1) forwards;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: var(--border-light);
        }
        ::-webkit-scrollbar-thumb {
            background: #f97316;
            border-radius: 12px;
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">
    <!-- Include Admin Sidebar -->
    <?php include("includes/header.php"); ?>
    <?php include("includes/sidebar.php"); ?>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-user-shield" style="margin-right: 12px; color: #f97316;"></i> ប្រវត្តិរូបអ្នកគ្រប់គ្រង</h1>
            <p>កំណត់រចនាសម្ព័ន្ធព័ត៌មានសម្ងាត់ និងទិដ្ឋភាពទូទៅនៃគណនី</p>
        </div>

        <!-- Dynamic Messages -->
        <?php if ($success_message): ?>
            <div class="alert-modern alert-success">
                <i class="fas fa-check-circle fa-lg"></i>
                <span><?= htmlspecialchars($success_message) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert-modern alert-error">
                <i class="fas fa-exclamation-triangle fa-lg"></i>
                <span><?= htmlspecialchars($error_message) ?></span>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <!-- EDIT PROFILE CARD -->
            <div class="card-modern">
                <div class="card-header">
                    <i class="fas fa-user-pen"></i>
                    <h2>កែប្រែព័ត៌មាន</h2>
                </div>
                <div class="card-body">
                    <div class="avatar-preview" onclick="document.getElementById('profile_image_input').click()">
                        <div class="avatar-circle">
                            <?php if ($profile_image && file_exists('../' . $profile_image)): ?>
                                <img src="../<?= htmlspecialchars($profile_image) ?>" alt="Profile Image">
                            <?php else: ?>
                                <?= $avatar_text ?>
                            <?php endif; ?>
                            <div class="avatar-overlay">
                                <i class="fas fa-camera"></i> ប្តូររូប
                            </div>
                        </div>
                        <div class="upload-btn">
                            <span class="btn-sm"><i class="fas fa-upload"></i> ចុចដើម្បីប្តូររូបភាព</span>
                        </div>
                    </div>
                    
                    <!-- Hidden image upload form -->
                    <form id="image_upload_form" method="POST" action="" enctype="multipart/form-data">
                        <input type="file" name="profile_image" id="profile_image_input" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;" onchange="this.form.submit()">
                        <input type="hidden" name="upload_image" value="1">
                    </form>
                    
                    <form method="POST" action="">
                        <div class="input-group">
                            <label><i class="fas fa-user-tie"></i> ឈ្មោះពេញ</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($admin['full_name'] ?? '') ?>" required placeholder="បញ្ចូលឈ្មោះពេញរបស់អ្នក">
                        </div>
                        <div class="input-group">
                            <label><i class="fas fa-envelope"></i> អាសយដ្ឋានអ៊ីមែល</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required placeholder="admin@example.com">
                            <small>អ៊ីមែលប្រើសម្រាប់ចូលប្រព័ន្ធ</small>
                        </div>
                        <div class="input-group">
                            <label><i class="fas fa-phone-alt"></i> លេខទូរស័ព្ទ</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($admin['phone'] ?? '') ?>" placeholder="+855 XX XXX XXX">
                        </div>
                        <div class="input-group">
                            <label><i class="fas fa-map-marker-alt"></i> អាសយដ្ឋាន</label>
                            <textarea name="address" placeholder="បញ្ចូលអាសយដ្ឋានរបស់អ្នក"><?= htmlspecialchars($admin['address'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary"><i class="fas fa-save"></i> រក្សាទុកប្រវត្តិរូប</button>
                    </form>
                </div>
            </div>

            <!-- CHANGE PASSWORD CARD -->
            <div class="card-modern">
                <div class="card-header">
                    <i class="fas fa-shield-haltered"></i>
                    <h2>សន្តិសុខ</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="input-group">
                            <label><i class="fas fa-lock"></i> ពាក្យសម្ងាត់បច្ចុប្បន្ន</label>
                            <input type="password" name="current_password" required autocomplete="off">
                        </div>
                        <div class="input-group">
                            <label><i class="fas fa-key"></i> ពាក្យសម្ងាត់ថ្មី</label>
                            <input type="password" name="new_password" required>
                            <small>✔ យ៉ាងហោចណាស់ 6 តួអក្សរ</small>
                        </div>
                        <div class="input-group">
                            <label><i class="fas fa-check-double"></i> បញ្ជាក់ពាក្យសម្ងាត់</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary"><i class="fas fa-rotate-right"></i> ប្តូរពាក្យសម្ងាត់</button>
                    </form>
                </div>
            </div>

            <!-- ACCOUNT INFO CARD WITH ROLE -->
            <div class="card-modern">
                <div class="card-header">
                    <i class="fas fa-circle-info"></i>
                    <h2>ទិដ្ឋភាពទូទៅគណនី</h2>
                </div>
                <div class="card-body">
                    <div class="info-row">
                        <div class="info-label">លេខសម្គាល់</div>
                        <div class="info-value">#<?= str_pad($admin_id, 4, '0', STR_PAD_LEFT) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">តួនាទី</div>
                        <div class="info-value">
                            <div class="role-badge-container <?= $role_badge_class ?>">
                                <i class="fas <?= $role_icon ?>"></i>
                                <?= htmlspecialchars($role_display) ?>
                            </div>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">កម្រិតសិទ្ធិ</div>
                        <div class="info-value">
                            <span class="badge-status">
                                <i class="fas fa-<?= $admin_role === 'admin' ? 'crown' : 'user-check' ?>"></i>
                                <?= $permission_level ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">សមាជិកតាំងពី</div>
                        <div class="info-value"><?= date('d/m/Y', strtotime($admin['created_at'] ?? 'now')) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">ស្ថានភាព</div>
                        <div class="info-value"><span class="badge-status"><i class="fas fa-circle" style="font-size: 8px;"></i> សកម្ម</span></div>
                    </div>
                </div>
            </div>

            <!-- ROLE PERMISSIONS CARD -->
            <div class="card-modern">
                <div class="card-header">
                    <i class="fas fa-lock"></i>
                    <h2>សិទ្ធិចូលដំណើរការ</h2>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 16px;">
                        <strong style="color: var(--text-primary);">សិទ្ធិបច្ចុប្បន្នរបស់អ្នក៖</strong>
                    </div>
                    <?php if ($admin_role === 'admin'): ?>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> គ្រប់គ្រងអ្នកប្រើប្រាស់</div>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> គ្រប់គ្រងមុខម្ហូប</div>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> គ្រប់គ្រងការបញ្ជាទិញ</div>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> គ្រប់គ្រងការកំណត់</div>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> មើលរបាយការណ៍</div>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> កែប្រែការកំណត់ប្រព័ន្ធ</div>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> មើលស្ថិតិទាំងអស់</div>
                    <?php else: ?>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> មើលមុខម្ហូប</div>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> ដំណើរការការបញ្ជាទិញ</div>
                        <div class="permission-tag"><i class="fas fa-check-circle"></i> គ្រប់គ្រងអតិថិជន</div>
                        <div class="permission-tag"><i class="fas fa-times-circle" style="color: #ef4444;"></i> គ្រប់គ្រងអ្នកប្រើប្រាស់</div>
                        <div class="permission-tag"><i class="fas fa-times-circle" style="color: #ef4444;"></i> ការកំណត់ប្រព័ន្ធ</div>
                        <div class="permission-tag"><i class="fas fa-times-circle" style="color: #ef4444;"></i> មើលរបាយការណ៍កម្រិតខ្ពស់</div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-light);">
                        <small style="color: var(--text-muted);">
                            <i class="fas fa-info-circle"></i> 
                            <?php if ($admin_role === 'admin'): ?>
                                អ្នកមានសិទ្ធិពេញលេញក្នុងការគ្រប់គ្រងប្រព័ន្ធ
                            <?php else: ?>
                                សម្រាប់ព័ត៌មានបន្ថែមអំពីសិទ្ធិ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ
                            <?php endif; ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        (function() {
            // Initialize theme system - unified with settings page
            let currentTheme = localStorage.getItem('admin_theme_pref') || 'light';
            
            // Apply theme to body
            function updateTheme(theme) {
                document.body.setAttribute('data-theme', theme);
                localStorage.setItem('admin_theme_pref', theme);
                
                // Update cookie for consistency with other pages
                const expiryDate = new Date();
                expiryDate.setDate(expiryDate.getDate() + 30);
                document.cookie = `admin_theme=${theme}; expires=${expiryDate.toUTCString()}; path=/`;
                
                // Dispatch custom event for any other components listening
                window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
            }
            
            // Listen for theme changes from header toggle
            window.addEventListener('themeChanged', (e) => {
                if (e.detail && e.detail.theme) {
                    currentTheme = e.detail.theme;
                    updateTheme(currentTheme);
                }
            });
            
            // Check for theme changes from cookie (in case of cross-tab sync)
            const cookieMatch = document.cookie.match(/admin_theme=([^;]+)/);
            if (cookieMatch && cookieMatch[1]) {
                const cookieTheme = cookieMatch[1];
                if (cookieTheme !== currentTheme && (cookieTheme === 'light' || cookieTheme === 'dark')) {
                    updateTheme(cookieTheme);
                }
            }
            
            // Listen for system preference changes only if no saved preference
            const darkModeMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
            darkModeMediaQuery.addListener(function(e) {
                const savedPref = localStorage.getItem('admin_theme_pref');
                if (!savedPref) {
                    const newTheme = e.matches ? 'dark' : 'light';
                    updateTheme(newTheme);
                }
            });
        })();
    </script>
</body>
</html>