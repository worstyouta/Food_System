<?php

ob_start();
// Include the client header which handles session, database connection, and user data
include_once 'includes/header.php';

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Profile page translations
$profile_translations = [
    'km' => [
        'page_title' => 'ប្រវត្តិរូបរបស់ខ្ញុំ',
        'hero_title' => 'ប្រវត្តិរូបរបស់ខ្ញុំ',
        'hero_subtitle' => 'គ្រប់គ្រងព័ត៌មានផ្ទាល់ខ្លួន និងការកំណត់គណនី',
        'member_since' => 'សមាជិកតាំងពី',
        'total_orders' => 'ការបញ្ជាទិញ',
        'total_spent' => 'បានចំណាយ',
        'pending_orders' => 'កំពុងរងចាំ',
        'profile_info' => 'ព័ត៌មានផ្ទាល់ខ្លួន',
        'change_password' => 'ផ្លាស់ប្តូរពាក្យសម្ងាត់',
        'full_name' => 'ឈ្មោះពេញ',
        'email' => 'អាសយដ្ឋានអ៊ីមែល',
        'email_readonly' => 'អ៊ីមែលមិនអាចកែប្រែបានទេ',
        'phone' => 'លេខទូរស័ព្ទ',
        'phone_placeholder' => 'បញ្ចូលលេខទូរស័ព្ទ',
        'register_date' => 'ថ្ងៃចុះឈ្មោះ',
        'address' => 'អាសយដ្ឋាន',
        'address_placeholder' => 'បញ្ចូលអាសយដ្ឋានរបស់អ្នក',
        'save_changes' => 'រក្សាទុកការផ្លាស់ប្តូរ',
        'current_password' => 'ពាក្យសម្ងាត់បច្ចុប្បន្ន',
        'new_password' => 'ពាក្យសម្ងាត់ថ្មី',
        'confirm_password' => 'បញ្ជាក់ពាក្យសម្ងាត់ថ្មី',
        'change_password_btn' => 'ផ្លាស់ប្តូរពាក្យសម្ងាត់',
        'password_length_req' => 'យ៉ាងហោចណាស់ 6 តួអក្សរ',
        'password_letter_req' => 'មានអក្សរ A-z',
        'password_number_req' => 'មានលេខ 0-9',
        'password_mismatch' => 'ពាក្យសម្ងាត់មិនត្រូវគ្នា',
        'upload_image_error_type' => 'សូមប្រើតែរូបភាពប្រភេទ JPG, JPEG, PNG, GIF ឬ WEBP',
        'upload_image_error_move' => 'បរាជ័យក្នុងការផ្ទុករូបភាពឡើង',
        'upload_image_error_db' => 'បរាជ័យក្នុងការរក្សាទុករូបភាពក្នុងប្រព័ន្ធ',
        'upload_image_no_file' => 'សូមជ្រើសរើសរូបភាពដើម្បីផ្ទុកឡើង',
        'upload_image_success' => 'បានប្តូររូបភាពប្រវត្តិរូបដោយជោគជ័យ!',
        'update_profile_success' => 'បានធ្វើបច្ចុប្បន្នភាពប្រវត្តិរូបដោយជោគជ័យ',
        'update_profile_error' => 'មានបញ្ហាក្នុងការធ្វើបច្ចុប្បន្នភាពទិន្នន័យ',
        'current_password_incorrect' => 'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវ',
        'password_too_short' => 'ពាក្យសម្ងាត់ថ្មីត្រូវតែមានយ៉ាងហោចណាស់ 6 តួអក្សរ',
        'password_mismatch_error' => 'ពាក្យសម្ងាត់ថ្មី និងការបញ្ជាក់មិនត្រូវគ្នា',
        'change_password_success' => 'បានផ្លាស់ប្តូរពាក្យសម្ងាត់ដោយជោគជ័យ',
        'change_password_error' => 'មានបញ្ហាក្នុងការផ្លាស់ប្តូរពាក្យសម្ងាត់',
        'name_required' => 'សូមបញ្ចូលឈ្មោះរបស់អ្នក',
        'close' => 'បិទ',
        'update_image' => 'ប្តូររូបភាព',
    ],
    'en' => [
        'page_title' => 'My Profile',
        'hero_title' => 'My Profile',
        'hero_subtitle' => 'Manage personal information and account settings',
        'member_since' => 'Member since',
        'total_orders' => 'Orders',
        'total_spent' => 'Spent',
        'pending_orders' => 'Pending',
        'profile_info' => 'Profile Information',
        'change_password' => 'Change Password',
        'full_name' => 'Full Name',
        'email' => 'Email Address',
        'email_readonly' => 'Email cannot be changed',
        'phone' => 'Phone Number',
        'phone_placeholder' => 'Enter phone number',
        'register_date' => 'Register Date',
        'address' => 'Address',
        'address_placeholder' => 'Enter your address',
        'save_changes' => 'Save Changes',
        'current_password' => 'Current Password',
        'new_password' => 'New Password',
        'confirm_password' => 'Confirm New Password',
        'change_password_btn' => 'Change Password',
        'password_length_req' => 'At least 6 characters',
        'password_letter_req' => 'Contains letters A-z',
        'password_number_req' => 'Contains numbers 0-9',
        'password_mismatch' => 'Passwords do not match',
        'upload_image_error_type' => 'Please use JPG, JPEG, PNG, GIF or WEBP image format only',
        'upload_image_error_move' => 'Failed to upload image',
        'upload_image_error_db' => 'Failed to save image in system',
        'upload_image_no_file' => 'Please select an image to upload',
        'upload_image_success' => 'Profile image changed successfully!',
        'update_profile_success' => 'Profile updated successfully',
        'update_profile_error' => 'Failed to update profile data',
        'current_password_incorrect' => 'Current password is incorrect',
        'password_too_short' => 'New password must be at least 6 characters',
        'password_mismatch_error' => 'New password and confirmation do not match',
        'change_password_success' => 'Password changed successfully',
        'change_password_error' => 'Failed to change password',
        'name_required' => 'Please enter your name',
        'close' => 'Close',
        'update_image' => 'Update Image',
    ]
];

// Helper function for profile translation
function pt($key, $lang) {
    global $profile_translations;
    return isset($profile_translations[$lang][$key]) ? $profile_translations[$lang][$key] : $profile_translations['km'][$key];
}

// Get user information
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $_SESSION['user_id']);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Handle profile image upload
if (isset($_POST['upload_image'])) {
    $response = ['success' => false, 'message' => ''];
    
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/profiles/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $response['message'] = pt('upload_image_error_type', $current_lang);
        } else {
            $new_filename = "user_" . $_SESSION['user_id'] . "_" . time() . "." . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            $db_image_path = "uploads/profiles/" . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                // Get old image to delete
                $old_img_stmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
                $old_img_stmt->bind_param("i", $_SESSION['user_id']);
                $old_img_stmt->execute();
                $old_img_result = $old_img_stmt->get_result();
                $old_img_data = $old_img_result->fetch_assoc();
                $old_img_stmt->close();
                
                // Delete old image file if exists
                if (!empty($old_img_data['profile_image']) && file_exists('../' . $old_img_data['profile_image'])) {
                    unlink('../' . $old_img_data['profile_image']);
                }
                
                // Update database with new image path
                $update_img_stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $update_img_stmt->bind_param("si", $db_image_path, $_SESSION['user_id']);
                
                if ($update_img_stmt->execute()) {
                    $_SESSION['user_profile_image'] = $db_image_path;
                    $_SESSION['success_message'] = pt('upload_image_success', $current_lang);
                    header("Location: profile.php");
                    exit;
                } else {
                    $response['message'] = pt('upload_image_error_db', $current_lang);
                }
                $update_img_stmt->close();
            } else {
                $response['message'] = pt('upload_image_error_move', $current_lang);
            }
        }
    } else {
        $response['message'] = pt('upload_image_no_file', $current_lang);
    }
    
    if ($response['message']) {
        $_SESSION['error_message'] = $response['message'];
        header("Location: profile.php");
        exit;
    }
}

// Handle profile update
if (isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $errors = [];
    
    if (empty($name)) {
        $errors[] = pt('name_required', $current_lang);
    }
    
    if (empty($errors)) {
        $update_stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?");
        $update_stmt->bind_param("sssi", $name, $phone, $address, $_SESSION['user_id']);
        
        if ($update_stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $_SESSION['success_message'] = pt('update_profile_success', $current_lang);
            header("Location: profile.php");
            exit;
        } else {
            $errors[] = pt('update_profile_error', $current_lang);
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        $errors[] = pt('current_password_incorrect', $current_lang);
    }
    
    if (strlen($new_password) < 6) {
        $errors[] = pt('password_too_short', $current_lang);
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = pt('password_mismatch_error', $current_lang);
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_pass = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update_pass->bind_param("si", $hashed_password, $_SESSION['user_id']);
        
        if ($update_pass->execute()) {
            $_SESSION['success_message'] = pt('change_password_success', $current_lang);
            header("Location: profile.php");
            exit;
        } else {
            $errors[] = pt('change_password_error', $current_lang);
        }
    }
}

// Get order statistics
$total_orders = 0;
$total_spent = 0;
$pending_orders = 0;

$stats_query = "SELECT COUNT(*) as total, SUM(final_total) as spent FROM orders WHERE user_id = ? AND status != 'Cancelled'";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $_SESSION['user_id']);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
if ($stats_result && $row = $stats_result->fetch_assoc()) {
    $total_orders = $row['total'] ?? 0;
    $total_spent = $row['spent'] ?? 0;
}

$pending_query = "SELECT COUNT(*) as pending FROM orders WHERE user_id = ? AND status = 'Pending'";
$pending_stmt = $conn->prepare($pending_query);
$pending_stmt->bind_param("i", $_SESSION['user_id']);
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();
if ($pending_result && $row = $pending_result->fetch_assoc()) {
    $pending_orders = $row['pending'] ?? 0;
}

// Get member since date
$member_since = date('d/m/Y', strtotime($user['created_at']));

// Get profile image
$profile_image = $user['profile_image'] ?? null;
$profile_image_url = null;
if ($profile_image && file_exists('../' . $profile_image)) {
    $profile_image_url = '../' . $profile_image;
}
$avatar_text = strtoupper(substr($user['name'] ?? 'U', 0, 1));

// Get current theme from cookie (set by header)
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= pt('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?></title>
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
            --sidebar-bg: #ffffff;
            --input-bg: #ffffff;
            --hero-bg-mid: #121826;
            --input-border: #e2e8f0;
            --input-disabled-bg: #f1f5f9;
            --stat-bg: #e6fffa;
            --alert-success-bg: #d1fae5;
            --alert-success-text: #059669;
            --alert-error-bg: #fee2e2;
            --alert-error-text: #dc2626;
            --btn-gradient-start: #0f2c2a;
            --btn-gradient-end: #0f544d;
            --btn-hover-start: #0a2522;
            --btn-hover-end: #0b4640;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.05);
            --modal-overlay: rgba(0, 0, 0, 0.85);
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
            --sidebar-bg: #1e293b;
            --hero-bg-mid: #0f172a;
            --input-bg: #334155;
            --input-border: #475569;
            --input-disabled-bg: #1e293b;
            --stat-bg: #0f172a;
            --alert-success-bg: #064e3b;
            --alert-success-text: #34d399;
            --alert-error-bg: #7f1d1d;
            --alert-error-text: #f87171;
            --btn-gradient-start: #0a2522;
            --btn-gradient-end: #0b4640;
            --btn-hover-start: #051715;
            --btn-hover-end: #083a35;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.2);
            --modal-overlay: rgba(0, 0, 0, 0.92);
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .profile-name,
        html[lang="en"] .section-title,
        html[lang="en"] .stat-label,
        html[lang="en"] .sidebar-menu a {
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

        /* Main content area - grows to push footer down */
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
            background: linear-gradient(135deg, #ffffff, #a5f3fc, #5ee7df);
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

        /* Profile Layout */
        .profile-wrapper {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        /* Profile Sidebar */
        .profile-sidebar {
            background: var(--sidebar-bg);
            border-radius: 24px;
            padding: 24px;
            text-align: center;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 100px;
            border: 1px solid var(--card-border);
        }

        .profile-avatar-large {
            width: 120px;
            height: 120px;
            margin: 0 auto 16px;
            position: relative;
            cursor: pointer;
        }

        .profile-avatar-large img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #14b8a6;
            box-shadow: 0 8px 20px rgba(13, 148, 136, 0.3);
            transition: transform 0.3s ease;
        }

        .profile-avatar-large:hover img {
            transform: scale(1.05);
        }

        .avatar-overlay {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #14b8a6;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            border: 2px solid white;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .avatar-overlay:hover {
            background: #0d9488;
            transform: scale(1.1);
        }

        .avatar-overlay i {
            font-size: 14px;
        }

        .avatar-text {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            font-size: 48px;
            font-weight: 700;
            color: white;
            border: 4px solid #14b8a6;
            box-shadow: 0 8px 20px rgba(13, 148, 136, 0.3);
        }

        .avatar-action-btn {
            background: var(--input-bg);
            border: 1px solid var(--card-border);
            border-radius: 30px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .avatar-action-btn:hover {
            background: #14b8a6;
            color: white;
            border-color: #14b8a6;
        }

        [data-theme="dark"] .avatar-action-btn:hover {
            background: #0d9488;
            color: white;
        }

        #profile_image_input {
            display: none;
        }

        .profile-name {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--text-primary);
        }

        .profile-email {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 16px;
            word-break: break-all;
        }

        .profile-member-since {
            font-size: 12px;
            color: #14b8a6;
            background: var(--stat-bg);
            padding: 6px 12px;
            border-radius: 40px;
            display: inline-block;
        }

        .profile-stats {
            display: flex;
            justify-content: space-around;
            margin: 24px 0;
            padding: 16px 0;
            border-top: 1px solid var(--card-border);
            border-bottom: 1px solid var(--card-border);
        }

        .stat {
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #0d9488;
        }

        .stat-label {
            font-size: 11px;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        .sidebar-menu {
            text-align: left;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            margin-bottom: 8px;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #e6fffa;
            color: #14b8a6;
        }

        [data-theme="dark"] .sidebar-menu a:hover,
        [data-theme="dark"] .sidebar-menu a.active {
            background: #0f172a;
            color: #5eead4;
        }

        .sidebar-menu a i {
            width: 20px;
        }

        /* Profile Content */
        .profile-content {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 32px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .section-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 24px;
            color: var(--text-primary);
            padding-bottom: 16px;
            border-bottom: 2px solid var(--card-border);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--input-border);
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
            background: var(--input-bg);
            color: var(--text-primary);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #14b8a6;
            box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input:disabled,
        .form-group input[readonly] {
            background: var(--input-disabled-bg);
            cursor: not-allowed;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* Button Style */
        .btn-submit {
            background: linear-gradient(115deg, var(--btn-gradient-start) 0%, var(--btn-gradient-end) 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 0.4px;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            box-shadow: 0 5px 12px rgba(0, 32, 28, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn-submit i {
            font-size: 1rem;
            transition: transform 0.2s;
        }

        .btn-submit:hover {
            background: linear-gradient(115deg, var(--btn-hover-start) 0%, var(--btn-hover-end) 100%);
            transform: translateY(-2px);
            box-shadow: 0 12px 20px rgba(3, 46, 41, 0.28);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .btn-submit:active {
            transform: translateY(1px);
            box-shadow: 0 4px 8px rgba(0, 32, 28, 0.2);
        }

        /* Alert Styles */
        .alert {
            padding: 16px 20px;
            border-radius: 24px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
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

        .error-list {
            margin-top: 8px;
            padding-left: 20px;
        }

        .error-list li {
            color: var(--alert-error-text);
            font-size: 13px;
            margin-bottom: 4px;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Password Requirements */
        .password-requirements {
            margin-top: 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: var(--text-secondary);
        }

        .requirement.valid {
            color: #10b981;
        }

        small {
            color: var(--text-secondary);
        }

        /* ===== MODAL STYLES ===== */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: var(--modal-overlay);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .image-modal.active {
            display: flex;
            animation: modalFadeIn 0.25s ease;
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

        .modal-content {
            max-width: 90vw;
            max-height: 90vh;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            background: var(--card-bg);
            padding: 8px;
            cursor: default;
            position: relative;
        }

        .modal-content img {
            max-width: 100%;
            max-height: 80vh;
            border-radius: 20px;
            object-fit: contain;
            display: block;
        }

        .modal-close {
            position: absolute;
            top: -40px;
            right: 0;
            background: rgba(0, 0, 0, 0.6);
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.2s ease;
            backdrop-filter: blur(4px);
        }

        .modal-close:hover {
            background: #14b8a6;
            transform: scale(1.1);
        }

        .modal-footer {
            display: flex;
            justify-content: center;
            gap: 16px;
            padding: 16px 20px 20px;
            border-top: 1px solid var(--card-border);
            margin-top: 8px;
        }

        .modal-btn {
            padding: 8px 24px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
        }

        .modal-btn-primary {
            background: linear-gradient(115deg, var(--btn-gradient-start) 0%, var(--btn-gradient-end) 100%);
            color: white;
        }

        .modal-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(13, 148, 136, 0.3);
        }

        .modal-btn-secondary {
            background: var(--input-bg);
            color: var(--text-primary);
            border: 1px solid var(--card-border);
        }

        .modal-btn-secondary:hover {
            background: var(--card-border);
        }

        @media (max-width: 768px) {
            .modal-footer {
                padding: 12px 16px;
            }
            .modal-btn {
                padding: 6px 18px;
                font-size: 12px;
            }
            .modal-close {
                top: -35px;
                width: 32px;
                height: 32px;
                font-size: 18px;
            }
        }

        /* Responsive */
        @media (max-width: 900px) {
            .profile-wrapper {
                grid-template-columns: 1fr;
            }
            
            .profile-sidebar {
                position: static;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .page-hero h1 {
                font-size: 28px;
            }

            .profile-content {
                padding: 24px;
            }
            
            .container {
                padding: 24px 16px;
            }
            
            .btn-submit {
                padding: 12px 24px;
                width: 100%;
                justify-content: center;
                border-radius: 32px;
            }
            
            .avatar-action-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <!-- Page Hero -->
    <section class="page-hero">
        <h1><i class="fas fa-user-circle"></i> <?= pt('hero_title', $current_lang) ?></h1>
        <p><?= pt('hero_subtitle', $current_lang) ?></p>
    </section>

    <div class="container">
        <!-- Dynamic Alert Messages (handled via PHP session) -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($_SESSION['success_message']) ?></span>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($_SESSION['error_message']) ?></span>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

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

        <div class="profile-wrapper">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar-large" id="avatarClickArea">
                    <?php if ($profile_image_url): ?>
                        <img src="<?= htmlspecialchars($profile_image_url) ?>" alt="Profile Image" id="profileImagePreview">
                    <?php else: ?>
                        <div class="avatar-text" id="profileImagePreview">
                            <?= $avatar_text ?>
                        </div>
                    <?php endif; ?>
                    <div class="avatar-overlay">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                <!-- Hidden image upload form -->
                <form id="imageUploadForm" method="POST" action="" enctype="multipart/form-data">
                    <input type="file" name="profile_image" id="profile_image_input" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;">
                    <input type="hidden" name="upload_image" value="1">
                </form>
                
                <h2 class="profile-name"><?= htmlspecialchars($user['name']) ?></h2>
                <p class="profile-email"><?= htmlspecialchars($user['email']) ?></p>
                <span class="profile-member-since"><i class="fas fa-calendar-alt"></i> <?= pt('member_since', $current_lang) ?> <?= $member_since ?></span>
                
                <div class="profile-stats">
                    <div class="stat">
                        <div class="stat-value"><?= $total_orders ?></div>
                        <div class="stat-label"><?= pt('total_orders', $current_lang) ?></div>
                    </div>
                    <div class="stat">
                        <div class="stat-value">$<?= number_format($total_spent, 2) ?></div>
                        <div class="stat-label"><?= pt('total_spent', $current_lang) ?></div>
                    </div>
                    <div class="stat">
                        <div class="stat-value"><?= $pending_orders ?></div>
                        <div class="stat-label"><?= pt('pending_orders', $current_lang) ?></div>
                    </div>
                </div>
                
                <div class="sidebar-menu">
                    <a href="#" onclick="showSection('profile', event)" class="active" id="profileTab">
                        <i class="fas fa-user-edit"></i> <?= pt('profile_info', $current_lang) ?>
                    </a>
                    <a href="#" onclick="showSection('password', event)" id="passwordTab">
                        <i class="fas fa-key"></i> <?= pt('change_password', $current_lang) ?>
                    </a>
                </div>
            </div>

            <!-- Content Area -->
            <div class="profile-content">
                <!-- Profile Information Section -->
                <div id="profileSection" class="content-section active">
                    <h2 class="section-title"><i class="fas fa-user-edit"></i> <?= pt('profile_info', $current_lang) ?></h2>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> <?= pt('full_name', $current_lang) ?></label>
                            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> <?= pt('email', $current_lang) ?></label>
                            <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled readonly>
                            <small style="color: var(--text-secondary); font-size: 11px;"><?= pt('email_readonly', $current_lang) ?></small>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-phone"></i> <?= pt('phone', $current_lang) ?></label>
                                <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="<?= pt('phone_placeholder', $current_lang) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-calendar-alt"></i> <?= pt('register_date', $current_lang) ?></label>
                                <input type="text" value="<?= $member_since ?>" disabled readonly>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> <?= pt('address', $current_lang) ?></label>
                            <textarea name="address" placeholder="<?= pt('address_placeholder', $current_lang) ?>"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn-submit">
                            <i class="fas fa-save"></i> <?= pt('save_changes', $current_lang) ?>
                        </button>
                    </form>
                </div>

                <!-- Change Password Section -->
                <div id="passwordSection" class="content-section">
                    <h2 class="section-title"><i class="fas fa-key"></i> <?= pt('change_password', $current_lang) ?></h2>
                    
                    <form method="POST" action="" onsubmit="return validatePassword()">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> <?= pt('current_password', $current_lang) ?></label>
                            <input type="password" name="current_password" id="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> <?= pt('new_password', $current_lang) ?></label>
                            <input type="password" name="new_password" id="new_password" required onkeyup="checkPasswordStrength()">
                        </div>
                        
                        <div class="password-requirements" id="passwordReqs">
                            <span class="requirement" id="lengthReq"><i class="fas fa-circle"></i> <?= pt('password_length_req', $current_lang) ?></span>
                            <span class="requirement" id="letterReq"><i class="fas fa-circle"></i> <?= pt('password_letter_req', $current_lang) ?></span>
                            <span class="requirement" id="numberReq"><i class="fas fa-circle"></i> <?= pt('password_number_req', $current_lang) ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> <?= pt('confirm_password', $current_lang) ?></label>
                            <input type="password" name="confirm_password" id="confirm_password" required>
                            <small id="passwordMatch" style="color: #dc2626; font-size: 12px; display: none;"><?= pt('password_mismatch', $current_lang) ?></small>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn-submit">
                            <i class="fas fa-sync-alt"></i> <?= pt('change_password_btn', $current_lang) ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Image Modal for viewing profile picture -->
<div id="imageModal" class="image-modal" onclick="closeModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-close" onclick="closeModal()">
            <i class="fas fa-times"></i>
        </div>
        <img id="modalImage" src="" alt="Profile Image">
        <div class="modal-footer">
            <button class="modal-btn modal-btn-secondary" onclick="closeModal()">
                <i class="fas fa-times"></i> <?= pt('close', $current_lang) ?>
            </button>
            <button class="modal-btn modal-btn-primary" id="modalUpdateBtn">
                <i class="fas fa-camera"></i> <?= pt('update_image', $current_lang) ?>
            </button>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

<script>
    // ===== THEME SYNC WITH HEADER =====
    // Listen for theme changes from header and update body attribute
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    // ===== IMAGE MODAL FUNCTIONALITY =====
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    const viewImageBtn = document.getElementById('viewImageBtn');
    const updateImageBtn = document.getElementById('updateImageBtn');
    const modalUpdateBtn = document.getElementById('modalUpdateBtn');
    const avatarClickArea = document.getElementById('avatarClickArea');
    const fileInput = document.getElementById('profile_image_input');
    const imageUploadForm = document.getElementById('imageUploadForm');
    
    // Function to get current profile image source
    function getCurrentImageSrc() {
        const preview = document.getElementById('profileImagePreview');
        if (preview && preview.tagName === 'IMG') {
            return preview.src;
        } else if (preview && preview.classList.contains('avatar-text')) {
            // If it's text avatar, return null (no image)
            return null;
        }
        return null;
    }
    
    // Open modal with current image
    function openModal() {
        const imgSrc = getCurrentImageSrc();
        if (imgSrc) {
            modalImage.src = imgSrc;
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        } else {
            // If no image, show a message or just don't open modal
            // Could show a temporary alert, but better to just not open
            alert('<?= pt('upload_image_no_file', $current_lang) ?>');
        }
    }
    
    // Close modal
    function closeModal() {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    // Trigger file input for update
    function triggerFileUpload() {
        fileInput.click();
    }
    
    // Event listeners for image viewing/updating
    if (viewImageBtn) {
        viewImageBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const imgSrc = getCurrentImageSrc();
            if (imgSrc) {
                openModal();
            } else {
                // If no profile image, trigger upload directly
                triggerFileUpload();
            }
        });
    }
    
    if (avatarClickArea) {
        avatarClickArea.addEventListener('click', function(e) {
            // Don't trigger if clicking on the overlay button area
            if (e.target.closest('.avatar-overlay')) {
                triggerFileUpload();
            } else {
                const imgSrc = getCurrentImageSrc();
                if (imgSrc) {
                    openModal();
                } else {
                    triggerFileUpload();
                }
            }
        });
    }
    
    if (updateImageBtn) {
        updateImageBtn.addEventListener('click', function(e) {
            e.preventDefault();
            triggerFileUpload();
        });
    }
    
    if (modalUpdateBtn) {
        modalUpdateBtn.addEventListener('click', function() {
            closeModal();
            triggerFileUpload();
        });
    }
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) {
            closeModal();
        }
    });
    
    // Auto-submit when file is selected
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            if (this.files && this.files.length > 0) {
                // Show a loading indicator if desired
                imageUploadForm.submit();
            }
        });
    }
    
    // Image upload preview (immediate feedback before submit)
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const previewContainer = document.getElementById('profileImagePreview');
                    if (previewContainer && previewContainer.tagName === 'IMG') {
                        previewContainer.src = event.target.result;
                    } else if (previewContainer) {
                        const newImg = document.createElement('img');
                        newImg.id = 'profileImagePreview';
                        newImg.src = event.target.result;
                        newImg.alt = 'Profile Image';
                        previewContainer.parentNode.replaceChild(newImg, previewContainer);
                    }
                    // Also update modal image if modal is open
                    if (modal.classList.contains('active')) {
                        modalImage.src = event.target.result;
                    }
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }

    // Section switching
    function showSection(section, event) {
        event.preventDefault();
        
        // Hide all sections
        document.getElementById('profileSection').classList.remove('active');
        document.getElementById('passwordSection').classList.remove('active');
        
        // Show selected section
        document.getElementById(section + 'Section').classList.add('active');
        
        // Update active tab
        document.getElementById('profileTab').classList.remove('active');
        document.getElementById('passwordTab').classList.remove('active');
        document.getElementById(section + 'Tab').classList.add('active');
    }
    
    // Password strength checker
    function checkPasswordStrength() {
        const password = document.getElementById('new_password').value;
        const lengthReq = document.getElementById('lengthReq');
        const letterReq = document.getElementById('letterReq');
        const numberReq = document.getElementById('numberReq');
        
        if (password.length >= 6) {
            lengthReq.classList.add('valid');
            lengthReq.innerHTML = '<i class="fas fa-check-circle"></i> <?= pt('password_length_req', $current_lang) ?>';
        } else {
            lengthReq.classList.remove('valid');
            lengthReq.innerHTML = '<i class="fas fa-circle"></i> <?= pt('password_length_req', $current_lang) ?>';
        }
        
        if (/[a-zA-Z]/.test(password)) {
            letterReq.classList.add('valid');
            letterReq.innerHTML = '<i class="fas fa-check-circle"></i> <?= pt('password_letter_req', $current_lang) ?>';
        } else {
            letterReq.classList.remove('valid');
            letterReq.innerHTML = '<i class="fas fa-circle"></i> <?= pt('password_letter_req', $current_lang) ?>';
        }
        
        if (/[0-9]/.test(password)) {
            numberReq.classList.add('valid');
            numberReq.innerHTML = '<i class="fas fa-check-circle"></i> <?= pt('password_number_req', $current_lang) ?>';
        } else {
            numberReq.classList.remove('valid');
            numberReq.innerHTML = '<i class="fas fa-circle"></i> <?= pt('password_number_req', $current_lang) ?>';
        }
    }
    
    // Password match validation
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const passwordMatch = document.getElementById('passwordMatch');
    
    function validatePassword() {
        if (newPassword.value !== confirmPassword.value) {
            passwordMatch.style.display = 'block';
            return false;
        }
        passwordMatch.style.display = 'none';
        return true;
    }
    
    if (confirmPassword) {
        confirmPassword.addEventListener('keyup', validatePassword);
        newPassword.addEventListener('keyup', validatePassword);
    }
    
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            alert.style.transition = 'all 0.3s ease';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
</script>

</body>
</html>