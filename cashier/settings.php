<?php
session_start();
include("../database/db.php");

date_default_timezone_set('Asia/Phnom_Penh');

// Redirect to login if not logged in
if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../cashier/login.php");
    exit;
}

$cashier_id = $_SESSION['cashier_id'];
$error = "";
$success = "";

// Handle cashier profile update via AJAX
if (isset($_POST['ajax_update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    $response = ['success' => false, 'message' => ''];
    
    if ($full_name === "") {
        $response['message'] = "សូមបញ្ចូលឈ្មោះពេញរបស់អ្នក។";
    } else {
        // First, verify current password if changing password
        if (!empty($new_password)) {
            if (empty($current_password)) {
                $response['message'] = "សូមបញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្នដើម្បីផ្លាស់ប្តូរពាក្យសម្ងាត់។";
                echo json_encode($response);
                exit;
            }
            
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM users_admin WHERE id = ?");
            $stmt->bind_param("i", $cashier_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if (!$user || !password_verify($current_password, $user['password'])) {
                $response['message'] = "ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវទេ។";
                echo json_encode($response);
                exit;
            }
            
            // Update with new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users_admin SET full_name = ?, phone = ?, address = ?, password = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $full_name, $phone, $address, $hashed_password, $cashier_id);
        } else {
            // Update without changing password
            $stmt = $conn->prepare("UPDATE users_admin SET full_name = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->bind_param("sssi", $full_name, $phone, $address, $cashier_id);
        }
        
        if ($stmt->execute()) {
            $_SESSION['cashier_name'] = $full_name;
            $response['success'] = true;
            $response['message'] = "បានរក្សាទុកព័ត៌មានប្រវត្តិរូបដោយជោគជ័យ!";
        } else {
            $response['message'] = "បរាជ័យក្នុងការរក្សាទុកព័ត៌មាន: " . $conn->error;
        }
        $stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle profile image upload
if (isset($_POST['ajax_upload_image'])) {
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
            $response['message'] = "សូមប្រើតែរូបភាពប្រភេទ JPG, JPEG, PNG, GIF ឬ WEBP";
        } else {
            $new_filename = "cashier_" . $cashier_id . "_" . time() . "." . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            $db_image_path = "uploads/profiles/" . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                // Get old image to delete
                $old_img_stmt = $conn->prepare("SELECT profile_image FROM users_admin WHERE id = ?");
                $old_img_stmt->bind_param("i", $cashier_id);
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
                $update_img_stmt->bind_param("si", $db_image_path, $cashier_id);
                
                if ($update_img_stmt->execute()) {
                    $_SESSION['cashier_profile_image'] = $db_image_path;
                    $response['success'] = true;
                    $response['message'] = "បានប្តូររូបភាពប្រវត្តិរូបដោយជោគជ័យ!";
                    $response['image_url'] = '../' . $db_image_path;
                } else {
                    $response['message'] = "បរាជ័យក្នុងការរក្សាទុករូបភាពក្នុងប្រព័ន្ធ";
                }
                $update_img_stmt->close();
            } else {
                $response['message'] = "បរាជ័យក្នុងការផ្ទុករូបភាពឡើង";
            }
        }
    } else {
        $response['message'] = "សូមជ្រើសរើសរូបភាពដើម្បីផ្ទុកឡើង";
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle backup database (create only)
if (isset($_POST['ajax_backup_database'])) {
    $response = ['success' => false, 'message' => ''];
    
    $backup_dir = '../backups/';
    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0777, true);
    }
    
    $filename = $backup_dir . 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    $tables = [];
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    $sql = "-- Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    
    foreach ($tables as $table) {
        $result = $conn->query("SELECT * FROM $table");
        $num_fields = $result->field_count;
        
        $sql .= "DROP TABLE IF EXISTS $table;\n";
        $row2 = $conn->query("SHOW CREATE TABLE $table")->fetch_row();
        $sql .= $row2[1] . ";\n\n";
        
        while ($row = $result->fetch_row()) {
            $sql .= "INSERT INTO $table VALUES(";
            for ($j = 0; $j < $num_fields; $j++) {
                $row[$j] = addslashes($row[$j]);
                $row[$j] = str_replace("\n", "\\n", $row[$j]);
                if (isset($row[$j])) {
                    $sql .= '"' . $row[$j] . '"';
                } else {
                    $sql .= 'NULL';
                }
                if ($j < ($num_fields - 1)) {
                    $sql .= ',';
                }
            }
            $sql .= ");\n";
        }
        $sql .= "\n";
    }
    
    if (file_put_contents($filename, $sql)) {
        $response['success'] = true;
        $response['message'] = "បានបង្កើតការបម្រុងទុកទិន្នន័យដោយជោគជ័យ!";
        $response['filename'] = basename($filename);
    } else {
        $response['message'] = "បរាជ័យក្នុងការបង្កើតការបម្រុងទុក";
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle download backup file
if (isset($_GET['download_backup'])) {
    $filename = basename($_GET['download_backup']);
    $backup_dir = '../backups/';
    $filepath = $backup_dir . $filename;
    
    if (file_exists($filepath) && pathinfo($filepath, PATHINFO_EXTENSION) === 'sql' && strpos(realpath($filepath), realpath($backup_dir)) === 0) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    } else {
        header("Location: cashier_settings.php?error=invalid_file");
        exit;
    }
}

// Handle delete backup file
if (isset($_POST['ajax_delete_backup'])) {
    $filename = basename($_POST['filename']);
    $backup_dir = '../backups/';
    $filepath = $backup_dir . $filename;
    $response = ['success' => false, 'message' => ''];
    
    if (file_exists($filepath) && pathinfo($filepath, PATHINFO_EXTENSION) === 'sql' && strpos(realpath($filepath), realpath($backup_dir)) === 0) {
        if (unlink($filepath)) {
            $response['success'] = true;
            $response['message'] = "បានលុបការបម្រុងទុកដោយជោគជ័យ!";
        } else {
            $response['message'] = "បរាជ័យក្នុងការលុបឯកសារបម្រុងទុក។";
        }
    } else {
        $response['message'] = "ឯកសារបម្រុងទុកមិនត្រឹមត្រូវ។";
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Get cashier information
$cashier_query = "SELECT full_name, email, phone, address, role, created_at, profile_image FROM users_admin WHERE id = ?";
$stmt = $conn->prepare($cashier_query);
$stmt->bind_param("i", $cashier_id);
$stmt->execute();
$cashier_result = $stmt->get_result();
$cashier_info = $cashier_result->fetch_assoc();

if ($cashier_info) {
    $_SESSION['cashier_name'] = $cashier_info['full_name'];
    $_SESSION['cashier_email'] = $cashier_info['email'];
    $_SESSION['cashier_role'] = $cashier_info['role'];
    $_SESSION['cashier_profile_image'] = $cashier_info['profile_image'] ?? null;
}

// Get site settings from database
$site_name = 'Foodie Express';
$site_settings_query = "SELECT site_name FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($site_settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : 'Foodie Express';
}

// Get theme from cookie
$current_theme = isset($_COOKIE['cashier_theme']) ? $_COOKIE['cashier_theme'] : 'light';

// Get list of backup files
$backup_files = [];
$backup_dir = '../backups/';
if (file_exists($backup_dir)) {
    $files = scandir($backup_dir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $backup_files[] = [
                'name' => $file,
                'size' => filesize($backup_dir . $file),
                'date' => date('Y-m-d H:i:s', filemtime($backup_dir . $file))
            ];
        }
    }
    usort($backup_files, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}

// Get system information
$system_info = [
    'php_version' => phpversion(),
    'mysql_version' => $conn->server_info,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'server_name' => $_SERVER['SERVER_NAME'] ?? 'Unknown',
    'server_time' => date('Y-m-d H:i:s'),
    'timezone' => date_default_timezone_get(),
];

// Get profile image
$profile_image = $_SESSION['cashier_profile_image'] ?? null;
$profile_image_url = null;
if ($profile_image && file_exists('../' . $profile_image)) {
    $profile_image_url = '../' . $profile_image;
}
$avatar_text = strtoupper(substr($cashier_info['full_name'] ?? 'C', 0, 1));
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ការកំណត់</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        /* ===== THEME VARIABLES - PINK CASHIER THEME ===== */
        :root {
            --body-bg: #fdf2f8;
            --card-bg: #ffffff;
            --card-border: 1px solid rgba(219, 39, 119, 0.15);
            --card-shadow: 0 10px 20px -8px rgba(0, 0, 0, 0.05);
            --card-hover-shadow: 0 24px 36px -16px rgba(219, 39, 119, 0.25);
            --text-primary: #831843;
            --text-secondary: #db2777;
            --text-muted: #9d6b7e;
            --input-border: #fce7f3;
            --input-focus: #ec4899;
            --input-bg: #ffffff;
            --btn-primary-bg: linear-gradient(105deg, #db2777, #ec4899);
            --btn-primary-hover: linear-gradient(105deg, #be185d, #db2777);
            --btn-secondary-bg: #fdf2f8;
            --btn-secondary-hover: #fce7f3;
            --btn-danger-bg: #ef4444;
            --btn-danger-hover: #dc2626;
            --tab-border: #fce7f3;
            --tab-active: #db2777;
            --alert-success-bg: #fdf2f8;
            --alert-success-text: #9d174d;
            --alert-error-bg: #fef2f2;
            --alert-error-text: #991b1b;
            --backup-info-bg: #fdf2f8;
            --info-row-border: #fce7f3;
            --accent-glow: rgba(219, 39, 119, 0.2);
        }

        [data-theme="dark"] {
            --body-bg: #1a0c17;
            --card-bg: #2d1b2c;
            --card-border: 1px solid rgba(236, 72, 153, 0.25);
            --card-shadow: 0 10px 20px -8px rgba(0, 0, 0, 0.2);
            --card-hover-shadow: 0 24px 36px -16px rgba(0, 0, 0, 0.4);
            --text-primary: #fdf2f8;
            --text-secondary: #f472b6;
            --text-muted: #9a6b82;
            --input-border: rgba(236, 72, 153, 0.3);
            --input-focus: #f472b6;
            --input-bg: #2d1b2c;
            --btn-primary-bg: linear-gradient(105deg, #db2777, #ec4899);
            --btn-primary-hover: linear-gradient(105deg, #be185d, #db2777);
            --btn-secondary-bg: rgba(236, 72, 153, 0.15);
            --btn-secondary-hover: rgba(236, 72, 153, 0.25);
            --btn-danger-bg: #ef4444;
            --btn-danger-hover: #dc2626;
            --tab-border: rgba(236, 72, 153, 0.25);
            --tab-active: #f472b6;
            --alert-success-bg: #4a1e3a;
            --alert-success-text: #fdf2f8;
            --alert-error-bg: #7f1d1d;
            --alert-error-text: #fecaca;
            --backup-info-bg: rgba(236, 72, 153, 0.1);
            --info-row-border: #3d2438;
            --accent-glow: rgba(236, 72, 153, 0.15);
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

        h1, h2, h3, .card-header h2, .page-header h1, .tab-btn {
            font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
            letter-spacing: 0.3px;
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
            margin-bottom: 32px;
        }

        .page-header h1 {
            font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, #db2777 0%, #ec4899 50%, #f472b6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }

        .page-header p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-top: 6px;
        }

        /* Settings Tabs */
        .settings-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 28px;
            border-bottom: 2px solid var(--tab-border);
            padding-bottom: 4px;
            flex-wrap: wrap;
        }

        .tab-btn {
            background: none;
            border: none;
            padding: 12px 24px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tab-btn i {
            font-size: 1rem;
        }

        .tab-btn:hover {
            color: var(--tab-active);
            background: var(--btn-secondary-bg);
        }

        .tab-btn.active {
            color: white;
            background: var(--btn-primary-bg);
            box-shadow: 0 4px 12px rgba(219, 39, 119, 0.3);
        }

        .tab-panel {
            display: none;
            animation: fadeUp 0.4s ease;
        }

        .tab-panel.active {
            display: block;
        }

        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 28px;
        }

        .glass-card {
            background: var(--card-bg);
            border-radius: 28px;
            padding: 28px;
            box-shadow: var(--card-shadow);
            border: var(--card-border);
            transition: all 0.3s ease;
        }

        .glass-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--card-hover-shadow);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--input-border);
        }

        .card-header i {
            font-size: 32px;
            color: #ec4899;
        }

        .card-header h2 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .card-header p {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 4px;
        }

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
            color: #ec4899;
        }

        .input-group {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 16px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px 12px 46px;
            border: 2px solid var(--input-border);
            border-radius: 20px;
            font-size: 0.9rem;
            font-family: 'Battambang', 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: var(--input-bg);
            color: var(--text-primary);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }

        .info-grid {
            display: flex;
            flex-direction: column;
            gap: 0;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--info-row-border);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.85rem;
        }

        .info-label i {
            width: 24px;
            color: #ec4899;
            margin-right: 10px;
        }

        .info-value {
            color: var(--text-secondary);
            font-size: 0.85rem;
            font-family: monospace;
            word-break: break-word;
            text-align: right;
            max-width: 60%;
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
            justify-content: center;
        }

        .btn-primary {
            background: var(--btn-primary-bg);
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            background: var(--btn-primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(219, 39, 119, 0.3);
        }

        .btn-secondary {
            background: var(--btn-secondary-bg);
            color: var(--text-primary);
        }

        .btn-secondary:hover {
            background: var(--btn-secondary-hover);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: var(--btn-danger-bg);
            color: white;
        }

        .btn-danger:hover {
            background: var(--btn-danger-hover);
            transform: translateY(-2px);
        }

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
            background: var(--alert-success-bg);
            border-left: 4px solid #ec4899;
            color: var(--alert-success-text);
        }

        .alert-error {
            background: var(--alert-error-bg);
            border-left: 4px solid #ef4444;
            color: var(--alert-error-text);
        }

        .backup-info {
            background: var(--backup-info-bg);
            border-radius: 20px;
            padding: 16px;
            margin-top: 20px;
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .backup-info i {
            font-size: 28px;
            color: #ec4899;
        }

        .backup-list {
            margin-top: 20px;
            max-height: 300px;
            overflow-y: auto;
        }

        .backup-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid var(--input-border);
        }

        .backup-item:last-child {
            border-bottom: none;
        }

        .backup-info-col {
            flex: 1;
        }

        .backup-name {
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-primary);
            font-family: monospace;
        }

        .backup-meta {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .backup-actions {
            display: flex;
            gap: 8px;
        }

        .backup-actions button,
        .backup-actions a {
            background: none;
            border: none;
            cursor: pointer;
            padding: 6px;
            border-radius: 8px;
            transition: all 0.2s;
            color: var(--text-secondary);
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .backup-actions button:hover,
        .backup-actions a:hover {
            background: var(--btn-secondary-bg);
            color: #ec4899;
        }

        .backup-actions .delete-backup:hover {
            color: #ef4444;
        }

        .empty-backups {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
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
            background: rgba(219, 39, 119, 0.95);
            display: flex;
            gap: 12px;
            align-items: center;
            animation: slideInRight 0.2s ease;
            font-family: 'Battambang', 'Inter', sans-serif;
        }

        .notification-toast.error {
            background: rgba(220, 38, 38, 0.95);
        }

        /* Profile Avatar Styles */
        .profile-avatar-section {
            text-align: center;
            margin-bottom: 24px;
            position: relative;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            margin: 0 auto;
            position: relative;
            cursor: pointer;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #ec4899;
            box-shadow: 0 8px 20px rgba(219, 39, 119, 0.3);
            transition: transform 0.3s ease;
        }

        .profile-avatar:hover img {
            transform: scale(1.05);
        }

        .avatar-overlay {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #ec4899;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            border: 2px solid var(--card-bg);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .avatar-overlay:hover {
            background: #be185d;
            transform: scale(1.1);
        }

        .avatar-overlay i {
            font-size: 14px;
        }

        .avatar-text {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #db2777, #ec4899);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            font-size: 42px;
            font-weight: 700;
            color: white;
            box-shadow: 0 8px 20px rgba(219, 39, 119, 0.3);
        }

        #profile_image_input {
            display: none;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes slideOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-10px); }
        }

        .btn.loading {
            pointer-events: none;
            opacity: 0.8;
        }

        .btn.loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .text-muted {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 4px;
            display: block;
        }

        .mt-3 {
            margin-top: 16px;
        }

        @media (max-width: 768px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
            
            .tab-btn {
                padding: 8px 16px;
                font-size: 0.8rem;
            }
            
            .info-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
            
            .info-value {
                text-align: left;
                max-width: 100%;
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
            <h1><i class="fas fa-cog"></i> ការកំណត់</h1>
            <p>កំណត់រចនាសម្ព័ន្ធចំណូលចិត្តប្រព័ន្ធរបស់អ្នក និងគ្រប់គ្រងការកំណត់កម្មវិធី</p>
        </div>

        <div id="alertContainer">
            <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_file'): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>សំណើឯកសារបម្រុងទុកមិនត្រឹមត្រូវ។</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Settings Tabs -->
        <div class="settings-tabs">
            <button class="tab-btn active" data-tab="profile">
                <i class="fas fa-user-circle"></i> ប្រវត្តិរូប
            </button>
            <button class="tab-btn" data-tab="backup">
                <i class="fas fa-database"></i> បម្រុងទុក
            </button>
            <button class="tab-btn" data-tab="system">
                <i class="fas fa-info-circle"></i> ព័ត៌មានប្រព័ន្ធ
            </button>
        </div>

        <!-- Profile Settings Panel -->
        <div class="tab-panel active" id="profilePanel">
            <div class="settings-grid">
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-user-edit"></i>
                        <div>
                            <h2>ព័ត៌មានប្រវត្តិរូប</h2>
                            <p>កែប្រែព័ត៌មានផ្ទាល់ខ្លួនរបស់អ្នក</p>
                        </div>
                    </div>
                    
                    <!-- Profile Avatar Section -->
                    <div class="profile-avatar-section">
                        <div class="profile-avatar" onclick="document.getElementById('profile_image_input').click()">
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
                        <form id="imageUploadForm" enctype="multipart/form-data">
                            <input type="file" name="profile_image" id="profile_image_input" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;">
                        </form>
                        <small class="text-muted"><i class="fas fa-info-circle"></i> ចុចលើរូបភាពដើម្បីប្តូរ</small>
                    </div>
                    
                    <form id="profileForm">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> ឈ្មោះពេញ</label>
                            <div class="input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" id="fullName" value="<?= htmlspecialchars($cashier_info['full_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> អ៊ីមែល</label>
                            <div class="input-group">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" id="email" value="<?= htmlspecialchars($cashier_info['email'] ?? '') ?>" disabled>
                            </div>
                            <small class="text-muted">អ៊ីមែលមិនអាចកែប្រែបានទេ។</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> លេខទូរស័ព្ទ</label>
                            <div class="input-group">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="tel" id="phone" value="<?= htmlspecialchars($cashier_info['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> អាសយដ្ឋាន</label>
                            <div class="input-group">
                                <textarea id="address" rows="3"><?= htmlspecialchars($cashier_info['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" id="saveProfileBtn">
                            <i class="fas fa-save"></i> រក្សាទុកការកំណត់
                        </button>
                    </form>
                </div>

                <!-- Change Password Card -->
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-lock"></i>
                        <div>
                            <h2>ផ្លាស់ប្តូរពាក្យសម្ងាត់</h2>
                            <p>ធ្វើបច្ចុប្បន្នភាពពាក្យសម្ងាត់គណនីរបស់អ្នក</p>
                        </div>
                    </div>
                    <form id="passwordForm">
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> ពាក្យសម្ងាត់បច្ចុប្បន្ន</label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="currentPassword" placeholder="បញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្ន">
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> ពាក្យសម្ងាត់ថ្មី</label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="newPassword" placeholder="បញ្ចូលពាក្យសម្ងាត់ថ្មី (យ៉ាងតិច 6 តួអក្សរ)">
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> បញ្ជាក់ពាក្យសម្ងាត់ថ្មី</label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="confirmPassword" placeholder="បញ្ចូលពាក្យសម្ងាត់ថ្មីម្តងទៀត">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" id="changePasswordBtn">
                            <i class="fas fa-sync-alt"></i> ផ្លាស់ប្តូរពាក្យសម្ងាត់
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Backup Panel -->
        <div class="tab-panel" id="backupPanel">
            <div class="settings-grid">
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-database"></i>
                        <div>
                            <h2>បម្រុងទុកទិន្នន័យ</h2>
                            <p>បង្កើត, ទាញយក, និងគ្រប់គ្រងការបម្រុងទុកទិន្នន័យ</p>
                        </div>
                    </div>
                    <button class="btn btn-primary" id="createBackupBtn" style="width: 100%; margin-bottom: 20px;">
                        <i class="fas fa-plus-circle"></i> បង្កើតការបម្រុងទុកថ្មី
                    </button>
                    
                    <div class="backup-info">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <strong>ព័ត៌មានបម្រុងទុក</strong><br>
                            <small>ការបម្រុងទុកត្រូវបានរក្សាទុកក្នុងថត /backups/។ ការបម្រុងទុកជាប្រចាំត្រូវបានណែនាំសម្រាប់សុវត្ថិភាពទិន្នន័យ។</small>
                        </div>
                    </div>
                    
                    <div class="backup-list" id="backupList">
                        <?php if (empty($backup_files)): ?>
                            <div class="empty-backups">
                                <i class="fas fa-database" style="font-size: 48px; opacity: 0.5; margin-bottom: 12px; display: block;"></i>
                                <p>មិនទាន់មានការបម្រុងទុកទេ។ ចុច "បង្កើតការបម្រុងទុកថ្មី" ដើម្បីចាប់ផ្តើម។</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($backup_files as $backup): ?>
                                <div class="backup-item" data-filename="<?= htmlspecialchars($backup['name']) ?>">
                                    <div class="backup-info-col">
                                        <div class="backup-name">
                                            <i class="fas fa-file-archive"></i> <?= htmlspecialchars($backup['name']) ?>
                                        </div>
                                        <div class="backup-meta">
                                            <?= date('d/m/Y H:i:s', strtotime($backup['date'])) ?> • 
                                            <?= number_format($backup['size'] / 1024, 2) ?> KB
                                        </div>
                                    </div>
                                    <div class="backup-actions">
                                        <a href="?download_backup=<?= urlencode($backup['name']) ?>" class="download-backup" title="ទាញយក">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <button type="button" class="delete-backup" data-filename="<?= htmlspecialchars($backup['name']) ?>" title="លុប">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Info Panel -->
        <div class="tab-panel" id="systemPanel">
            <div class="settings-grid">
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <h2>ព័ត៌មានប្រព័ន្ធ</h2>
                            <p>ព័ត៌មានលម្អិតម៉ាស៊ីនមេ និងបរិស្ថាន</p>
                        </div>
                    </div>
                    <div class="info-grid">
                        <div class="info-row">
                            <span class="info-label"><i class="fab fa-php"></i> កំណែ PHP</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['php_version']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-database"></i> កំណែ MySQL</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['mysql_version']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-server"></i> កម្មវិធីម៉ាស៊ីនមេ</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['server_software']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-globe"></i> ឈ្មោះម៉ាស៊ីនមេ</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['server_name']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-clock"></i> ម៉ោងម៉ាស៊ីនមេ</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['server_time']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-globe"></i> តំបន់ពេលវេលា</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['timezone']) ?></span>
                        </div>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted"><i class="fas fa-shield-alt"></i> ព័ត៌មានប្រព័ន្ធជួយក្នុងការដោះស្រាយបញ្ហា និងពិនិត្យភាពឆបគ្នា។</small>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    // Theme sync
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast' + (isError ? ' error' : '');
        toast.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    function showAlert(message, isError = false) {
        const container = document.getElementById('alertContainer');
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert ${isError ? 'alert-error' : 'alert-success'}`;
        alertDiv.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i><span>${message}</span>`;
        container.innerHTML = '';
        container.appendChild(alertDiv);
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => alertDiv.remove(), 300);
            }
        }, 5000);
    }

    // Tab switching
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tabName = btn.getAttribute('data-tab');
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById(`${tabName}Panel`).classList.add('active');
        });
    });

    // Profile Image Upload
    const imageInput = document.getElementById('profile_image_input');
    if (imageInput) {
        imageInput.addEventListener('change', async function(e) {
            if (this.files && this.files[0]) {
                const formData = new FormData();
                formData.append('ajax_upload_image', true);
                formData.append('profile_image', this.files[0]);
                
                const loadingToast = showToast('កំពុងផ្ទុករូបភាព...', false);
                
                try {
                    const resp = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    const data = await resp.json();
                    if (data.success) {
                        // Update image preview
                        const previewContainer = document.getElementById('profileImagePreview');
                        if (data.image_url) {
                            if (previewContainer.tagName === 'IMG') {
                                previewContainer.src = data.image_url + '?t=' + Date.now();
                            } else {
                                // Replace text avatar with image
                                const newImg = document.createElement('img');
                                newImg.id = 'profileImagePreview';
                                newImg.src = data.image_url + '?t=' + Date.now();
                                newImg.alt = 'Profile Image';
                                previewContainer.parentNode.replaceChild(newImg, previewContainer);
                            }
                        }
                        showToast(data.message);
                        showAlert(data.message);
                    } else {
                        showToast(data.message, true);
                        showAlert(data.message, true);
                    }
                } catch(err) {
                    showToast('កំហុសបណ្តាញ', true);
                }
            }
        });
    }

    // Profile Save
    const profileForm = document.getElementById('profileForm');
    const saveProfileBtn = document.getElementById('saveProfileBtn');

    profileForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        saveProfileBtn.classList.add('loading');
        saveProfileBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងរក្សាទុក...';
        
        const formData = new URLSearchParams({
            ajax_update_profile: true,
            full_name: document.getElementById('fullName').value.trim(),
            phone: document.getElementById('phone').value.trim(),
            address: document.getElementById('address').value.trim(),
            current_password: '',
            new_password: ''
        });
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const data = await resp.json();
            if (data.success) {
                showToast(data.message);
                showAlert(data.message);
                // Update avatar text if no image
                const previewContainer = document.getElementById('profileImagePreview');
                if (previewContainer && previewContainer.classList && previewContainer.classList.contains('avatar-text')) {
                    const firstChar = document.getElementById('fullName').value.trim().charAt(0).toUpperCase();
                    previewContainer.textContent = firstChar || 'C';
                }
            } else {
                showToast(data.message, true);
                showAlert(data.message, true);
            }
        } catch(err) {
            showToast('កំហុសបណ្តាញ', true);
            showAlert('កំហុសបណ្តាញ', true);
        } finally {
            saveProfileBtn.classList.remove('loading');
            saveProfileBtn.innerHTML = '<i class="fas fa-save"></i> រក្សាទុកការកំណត់';
        }
    });

    // Password Change
    const passwordForm = document.getElementById('passwordForm');
    const changePasswordBtn = document.getElementById('changePasswordBtn');

    passwordForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        
        if (!currentPassword) {
            showToast('សូមបញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្ន', true);
            return;
        }
        
        if (!newPassword) {
            showToast('សូមបញ្ចូលពាក្យសម្ងាត់ថ្មី', true);
            return;
        }
        
        if (newPassword.length < 6) {
            showToast('ពាក្យសម្ងាត់ថ្មីត្រូវតែមានយ៉ាងហោចណាស់ 6 តួអក្សរ', true);
            return;
        }
        
        if (newPassword !== confirmPassword) {
            showToast('ពាក្យសម្ងាត់ថ្មីមិនត្រូវគ្នា', true);
            return;
        }
        
        changePasswordBtn.classList.add('loading');
        changePasswordBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងផ្លាស់ប្តូរ...';
        
        const formData = new URLSearchParams({
            ajax_update_profile: true,
            full_name: document.getElementById('fullName').value.trim(),
            phone: document.getElementById('phone').value.trim(),
            address: document.getElementById('address').value.trim(),
            current_password: currentPassword,
            new_password: newPassword
        });
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const data = await resp.json();
            if (data.success) {
                showToast(data.message);
                showAlert(data.message);
                document.getElementById('currentPassword').value = '';
                document.getElementById('newPassword').value = '';
                document.getElementById('confirmPassword').value = '';
            } else {
                showToast(data.message, true);
                showAlert(data.message, true);
            }
        } catch(err) {
            showToast('កំហុសបណ្តាញ', true);
        } finally {
            changePasswordBtn.classList.remove('loading');
            changePasswordBtn.innerHTML = '<i class="fas fa-sync-alt"></i> ផ្លាស់ប្តូរពាក្យសម្ងាត់';
        }
    });

    // Create Backup
    const createBackupBtn = document.getElementById('createBackupBtn');
    if (createBackupBtn) {
        createBackupBtn.addEventListener('click', async function() {
            createBackupBtn.classList.add('loading');
            createBackupBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងបង្កើត...';
            
            const formData = new URLSearchParams({ ajax_backup_database: true });
            
            try {
                const resp = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                });
                const data = await resp.json();
                if (data.success) {
                    showToast(data.message);
                    showAlert(data.message);
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    showToast(data.message, true);
                }
            } catch(err) {
                showToast('បរាជ័យក្នុងការបង្កើតការបម្រុងទុក', true);
            } finally {
                createBackupBtn.classList.remove('loading');
                createBackupBtn.innerHTML = '<i class="fas fa-plus-circle"></i> បង្កើតការបម្រុងទុកថ្មី';
            }
        });
    }

    // Delete Backup
    document.querySelectorAll('.delete-backup').forEach(btn => {
        btn.addEventListener('click', async function() {
            const filename = this.getAttribute('data-filename');
            if (!confirm(`តើអ្នកប្រាកដជាចង់លុបការបម្រុងទុក "${filename}"? សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។`)) {
                return;
            }
            
            const deleteBtn = this;
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            const formData = new URLSearchParams({
                ajax_delete_backup: true,
                filename: filename
            });
            
            try {
                const resp = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                });
                const data = await resp.json();
                if (data.success) {
                    showToast(data.message);
                    showAlert(data.message);
                    const backupItem = deleteBtn.closest('.backup-item');
                    backupItem.remove();
                    const backupList = document.getElementById('backupList');
                    if (backupList && backupList.querySelectorAll('.backup-item').length === 0) {
                        backupList.innerHTML = '<div class="empty-backups"><i class="fas fa-database" style="font-size: 48px; opacity: 0.5; margin-bottom: 12px; display: block;"></i><p>មិនទាន់មានការបម្រុងទុកទេ។ ចុច "បង្កើតការបម្រុងទុកថ្មី" ដើម្បីចាប់ផ្តើម។</p></div>';
                    }
                } else {
                    showToast(data.message, true);
                    showAlert(data.message, true);
                }
            } catch(err) {
                showToast('បរាជ័យក្នុងការលុបការបម្រុងទុក', true);
            } finally {
                deleteBtn.disabled = false;
                deleteBtn.innerHTML = '<i class="fas fa-trash-alt"></i>';
            }
        });
    });

    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-10px); }
        }
    `;
    document.head.appendChild(style);
</script>

</body>
</html>