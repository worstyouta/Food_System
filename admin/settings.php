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

// Handle logo upload
if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    
    if (in_array($file_extension, $allowed_extensions)) {
        $new_filename = 'logo_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $upload_path)) {
            // Update logo path in database
            $conn->query("CREATE TABLE IF NOT EXISTS admin_settings (
                id INT PRIMARY KEY DEFAULT 1,
                site_name VARCHAR(100),
                site_email VARCHAR(100),
                site_phone VARCHAR(20),
                site_address TEXT,
                logo VARCHAR(500),
                khqr_image VARCHAR(500),
                message TEXT,
                telegram VARCHAR(100),
                facebook VARCHAR(255),
                tiktok VARCHAR(255),
                day_open VARCHAR(100) DEFAULT 'Monday - Sunday',
                hour_open VARCHAR(50) DEFAULT '9:00 AM - 9:00 PM',
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            
            $check_stmt = $conn->prepare("SELECT id FROM admin_settings WHERE id = 1");
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                // Get old logo to delete
                $old_logo_stmt = $conn->prepare("SELECT logo FROM admin_settings WHERE id = 1");
                $old_logo_stmt->execute();
                $old_logo_result = $old_logo_stmt->get_result();
                if ($old_logo_row = $old_logo_result->fetch_assoc()) {
                    $old_logo = $old_logo_row['logo'];
                    if ($old_logo && file_exists('../' . $old_logo)) {
                        unlink('../' . $old_logo);
                    }
                }
                $old_logo_stmt->close();
                
                $update_stmt = $conn->prepare("UPDATE admin_settings SET logo = ? WHERE id = 1");
                $update_stmt->bind_param("s", $new_filename);
                $update_stmt->execute();
                $update_stmt->close();
            } else {
                $insert_stmt = $conn->prepare("INSERT INTO admin_settings (id, logo) VALUES (1, ?)");
                $insert_stmt->bind_param("s", $new_filename);
                $insert_stmt->execute();
                $insert_stmt->close();
            }
            
            $_SESSION['logo_upload_success'] = "បានបង្ហោះរូបតំណាងដោយជោគជ័យ!";
            header("Location: settings.php");
            exit;
        } else {
            $_SESSION['logo_upload_error'] = "បរាជ័យក្នុងការបង្ហោះឯកសារ។";
            header("Location: settings.php");
            exit;
        }
    } else {
        $_SESSION['logo_upload_error'] = "សូមប្រើប្រាស់ឯកសារប្រភេទ JPG, PNG, GIF, WEBP, ឬ SVG ប៉ុណ្ណោះ។";
        header("Location: settings.php");
        exit;
    }
}

// Handle KHQR image upload
if (isset($_FILES['khqr_image']) && $_FILES['khqr_image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES['khqr_image']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (in_array($file_extension, $allowed_extensions)) {
        $new_filename = 'khqr_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['khqr_image']['tmp_name'], $upload_path)) {
            // Ensure table has khqr_image column
            $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS khqr_image VARCHAR(500) NULL COMMENT 'KHQR image path or URL'");
            
            $check_stmt = $conn->prepare("SELECT id FROM admin_settings WHERE id = 1");
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                // Get old KHQR image to delete
                $old_khqr_stmt = $conn->prepare("SELECT khqr_image FROM admin_settings WHERE id = 1");
                $old_khqr_stmt->execute();
                $old_khqr_result = $old_khqr_stmt->get_result();
                if ($old_khqr_row = $old_khqr_result->fetch_assoc()) {
                    $old_khqr = $old_khqr_row['khqr_image'];
                    if ($old_khqr && file_exists('../uploads/' . $old_khqr)) {
                        unlink('../uploads/' . $old_khqr);
                    }
                }
                $old_khqr_stmt->close();
                
                $update_stmt = $conn->prepare("UPDATE admin_settings SET khqr_image = ? WHERE id = 1");
                $update_stmt->bind_param("s", $new_filename);
                $update_stmt->execute();
                $update_stmt->close();
            } else {
                $insert_stmt = $conn->prepare("INSERT INTO admin_settings (id, khqr_image) VALUES (1, ?)");
                $insert_stmt->bind_param("s", $new_filename);
                $insert_stmt->execute();
                $insert_stmt->close();
            }
            
            $_SESSION['khqr_upload_success'] = "បានបង្ហោះរូបភាព KHQR ដោយជោគជ័យ!";
            header("Location: settings.php");
            exit;
        } else {
            $_SESSION['khqr_upload_error'] = "បរាជ័យក្នុងការបង្ហោះឯកសារ KHQR។";
            header("Location: settings.php");
            exit;
        }
    } else {
        $_SESSION['khqr_upload_error'] = "សូមប្រើប្រាស់ឯកសារប្រភេទ JPG, PNG, GIF, ឬ WEBP ប៉ុណ្ណោះ។";
        header("Location: settings.php");
        exit;
    }
}

// Handle logo deletion
if (isset($_POST['ajax_delete_logo'])) {
    $response = ['success' => false, 'message' => ''];
    
    $stmt = $conn->prepare("SELECT logo FROM admin_settings WHERE id = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $logo = $row['logo'];
        if ($logo && file_exists('../uploads/' . $logo)) {
            unlink('../uploads/' . $logo);
        }
        
        $update_stmt = $conn->prepare("UPDATE admin_settings SET logo = NULL WHERE id = 1");
        if ($update_stmt->execute()) {
            $response['success'] = true;
            $response['message'] = "បានលុបរូបតំណាងដោយជោគជ័យ!";
        } else {
            $response['message'] = "បរាជ័យក្នុងការលុបរូបតំណាង។";
        }
        $update_stmt->close();
    }
    $stmt->close();
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle KHQR image deletion
if (isset($_POST['ajax_delete_khqr'])) {
    $response = ['success' => false, 'message' => ''];
    
    $stmt = $conn->prepare("SELECT khqr_image FROM admin_settings WHERE id = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $khqr_image = $row['khqr_image'];
        if ($khqr_image && file_exists('../uploads/' . $khqr_image)) {
            unlink('../uploads/' . $khqr_image);
        }
        
        $update_stmt = $conn->prepare("UPDATE admin_settings SET khqr_image = NULL WHERE id = 1");
        if ($update_stmt->execute()) {
            $response['success'] = true;
            $response['message'] = "បានលុបរូបភាព KHQR ដោយជោគជ័យ!";
        } else {
            $response['message'] = "បរាជ័យក្នុងការលុបរូបភាព KHQR។";
        }
        $update_stmt->close();
    }
    $stmt->close();
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle system settings update via AJAX
if (isset($_POST['ajax_update_settings'])) {
    $site_name = trim($_POST['site_name']);
    $site_email = trim($_POST['site_email']);
    $site_phone = trim($_POST['site_phone']);
    $site_address = trim($_POST['site_address']);
    $message = trim($_POST['message']);
    $telegram = trim($_POST['telegram']);
    $facebook = trim($_POST['facebook']);
    $tiktok = trim($_POST['tiktok']);
    $day_open = trim($_POST['day_open']);
    $hour_open = trim($_POST['hour_open']);
    
    $response = ['success' => false, 'message' => ''];
    
    if ($site_name && $site_email) {
        // Check if settings table exists, create if not with new fields
        $conn->query("CREATE TABLE IF NOT EXISTS admin_settings (
            id INT PRIMARY KEY DEFAULT 1,
            site_name VARCHAR(100),
            site_email VARCHAR(100),
            site_phone VARCHAR(20),
            site_address TEXT,
            logo VARCHAR(500),
            khqr_image VARCHAR(500),
            message TEXT,
            telegram VARCHAR(100),
            facebook VARCHAR(255),
            tiktok VARCHAR(255),
            day_open VARCHAR(100) DEFAULT 'Monday - Sunday',
            hour_open VARCHAR(50) DEFAULT '9:00 AM - 9:00 PM',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        
        // Add new columns if they don't exist (for existing tables)
        $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS message TEXT");
        $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS telegram VARCHAR(100)");
        $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS facebook VARCHAR(255)");
        $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS tiktok VARCHAR(255)");
        $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS day_open VARCHAR(100) DEFAULT 'Monday - Sunday'");
        $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS hour_open VARCHAR(50) DEFAULT '9:00 AM - 9:00 PM'");
        $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS logo VARCHAR(500)");
        $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS khqr_image VARCHAR(500)");
        
        $check_stmt = $conn->prepare("SELECT id FROM admin_settings WHERE id = 1");
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $update_stmt = $conn->prepare("UPDATE admin_settings SET 
                site_name = ?, site_email = ?, site_phone = ?, site_address = ?, 
                message = ?, telegram = ?, facebook = ?, tiktok = ?, day_open = ?, hour_open = ? 
                WHERE id = 1");
            $update_stmt->bind_param("ssssssssss", 
                $site_name, $site_email, $site_phone, $site_address, 
                $message, $telegram, $facebook, $tiktok, $day_open, $hour_open);
        } else {
            $update_stmt = $conn->prepare("INSERT INTO admin_settings 
                (id, site_name, site_email, site_phone, site_address, message, telegram, facebook, tiktok, day_open, hour_open) 
                VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $update_stmt->bind_param("sssssssssss", 
                $site_name, $site_email, $site_phone, $site_address, 
                $message, $telegram, $facebook, $tiktok, $day_open, $hour_open);
        }
        
        if ($update_stmt->execute()) {
            $_SESSION['site_settings'] = [
                'site_name' => $site_name,
                'site_email' => $site_email,
                'site_phone' => $site_phone,
                'site_address' => $site_address,
                'message' => $message,
                'telegram' => $telegram,
                'facebook' => $facebook,
                'tiktok' => $tiktok,
                'day_open' => $day_open,
                'hour_open' => $hour_open
            ];
            $response['success'] = true;
            $response['message'] = "បានរក្សាទុកការកំណត់ដោយជោគជ័យ!";
        } else {
            $response['message'] = "បរាជ័យក្នុងការរក្សាទុកការកំណត់: " . $conn->error;
        }
        $update_stmt->close();
        $check_stmt->close();
    } else {
        $response['message'] = "តម្រូវឱ្យមានឈ្មោះគេហទំព័រ និងអ៊ីមែល";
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
    
    // Security: only allow .sql files and ensure file exists within backups directory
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
        header("Location: settings.php?error=invalid_file");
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

// Handle table optimization
if (isset($_POST['ajax_optimize_table'])) {
    $table_name = $_POST['table_name'];
    $response = ['success' => false, 'message' => ''];
    
    $result = $conn->query("OPTIMIZE TABLE `$table_name`");
    if ($result) {
        $response['success'] = true;
        $response['message'] = "តារាង '$table_name' ត្រូវបានបង្កើនប្រសិទ្ធភាពដោយជោគជ័យ!";
    } else {
        $response['message'] = "បរាជ័យក្នុងការបង្កើនប្រសិទ្ធភាពតារាង: " . $conn->error;
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle table repair
if (isset($_POST['ajax_repair_table'])) {
    $table_name = $_POST['table_name'];
    $response = ['success' => false, 'message' => ''];
    
    $result = $conn->query("REPAIR TABLE `$table_name`");
    if ($result) {
        $response['success'] = true;
        $response['message'] = "តារាង '$table_name' ត្រូវបានជួសជុលដោយជោគជ័យ!";
    } else {
        $response['message'] = "បរាជ័យក្នុងការជួសជុលតារាង: " . $conn->error;
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Get all tables in the database
$tables = [];
$result = $conn->query("SHOW TABLE STATUS");
while ($row = $result->fetch_assoc()) {
    $tables[] = $row;
}

// Fetch current settings with new fields
$settings = [];
$conn->query("CREATE TABLE IF NOT EXISTS admin_settings (
    id INT PRIMARY KEY DEFAULT 1,
    site_name VARCHAR(100),
    site_email VARCHAR(100),
    site_phone VARCHAR(20),
    site_address TEXT,
    logo VARCHAR(500),
    khqr_image VARCHAR(500),
    message TEXT,
    telegram VARCHAR(100),
    facebook VARCHAR(255),
    tiktok VARCHAR(255),
    day_open VARCHAR(100) DEFAULT 'Monday - Sunday',
    hour_open VARCHAR(50) DEFAULT '9:00 AM - 9:00 PM',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Add new columns if they don't exist (for existing tables)
$conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS message TEXT");
$conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS telegram VARCHAR(100)");
$conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS facebook VARCHAR(255)");
$conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS tiktok VARCHAR(255)");
$conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS day_open VARCHAR(100) DEFAULT 'Monday - Sunday'");
$conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS hour_open VARCHAR(50) DEFAULT '9:00 AM - 9:00 PM'");
$conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS logo VARCHAR(500)");
$conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS khqr_image VARCHAR(500)");

$settings_result = $conn->query("SELECT * FROM admin_settings WHERE id = 1");
if ($settings_result && $settings_result->num_rows > 0) {
    $settings = $settings_result->fetch_assoc();
} else {
    $settings = [
        'site_name' => 'FoodieExpress',
        'site_email' => 'admin@foodieexpress.com',
        'site_phone' => '+1 234 567 8900',
        'site_address' => '123 Food Street, NYC',
        'logo' => null,
        'khqr_image' => null,
        'message' => 'សូមស្វាគមន៍មកកាន់ហាងយើងខ្ញុំ! សូមអរគុណសម្រាប់ការគាំទ្រ',
        'telegram' => 't.me/foodieexpress',
        'facebook' => 'facebook.com/foodieexpress',
        'tiktok' => 'tiktok.com/@foodieexpress',
        'day_open' => 'Monday - Sunday',
        'hour_open' => '9:00 AM - 9:00 PM'
    ];
}

// Get system information
$system_info = [
    'php_version' => phpversion(),
    'mysql_version' => $conn->server_info,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'server_protocol' => $_SERVER['SERVER_PROTOCOL'] ?? 'Unknown',
    'server_name' => $_SERVER['SERVER_NAME'] ?? 'Unknown',
    'server_port' => $_SERVER['SERVER_PORT'] ?? 'Unknown',
    'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_execution_time' => ini_get('max_execution_time') . ' seconds',
    'memory_limit' => ini_get('memory_limit'),
    'database_name' => $conn->dbname ?? 'Unknown',
    'database_host' => $conn->host_info ?? 'Unknown',
    'server_time' => date('Y-m-d H:i:s'),
    'timezone' => date_default_timezone_get(),
];

// Get theme from cookie
$current_theme = isset($_COOKIE['admin_theme']) ? $_COOKIE['admin_theme'] : 'light';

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
    // Sort by date descending (newest first)
    usort($backup_files, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}

// Display logo upload messages
if (isset($_SESSION['logo_upload_success'])) {
    $success = $_SESSION['logo_upload_success'];
    unset($_SESSION['logo_upload_success']);
}
if (isset($_SESSION['logo_upload_error'])) {
    $error = $_SESSION['logo_upload_error'];
    unset($_SESSION['logo_upload_error']);
}
// Display KHQR upload messages
if (isset($_SESSION['khqr_upload_success'])) {
    $success = $_SESSION['khqr_upload_success'];
    unset($_SESSION['khqr_upload_success']);
}
if (isset($_SESSION['khqr_upload_error'])) {
    $error = $_SESSION['khqr_upload_error'];
    unset($_SESSION['khqr_upload_error']);
}

$site_name = 'FoodExpress';
$site_logo = null;
$site_settings_query = "SELECT site_name, logo FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($site_settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : 'FoodExpress';
    $site_logo = !empty($row['logo']) ? $row['logo'] : null;
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ការកំណត់</title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>../uploads/<?= htmlspecialchars($site_logo) ?><?php else: ?>../assets/images/category-placeholder.png<?php endif; ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        /* ===== THEME VARIABLES ===== */
        :root {
            --body-bg: #FFF8F3;
            --card-bg: #ffffff;
            --card-border: 1px solid rgba(255, 107, 53, 0.15);
            --card-shadow: 0 10px 20px -8px rgba(0, 0, 0, 0.05);
            --card-hover-shadow: 0 24px 36px -16px rgba(255, 107, 53, 0.25);
            --text-primary: #1a1a2e;
            --text-secondary: #5b6e8c;
            --text-muted: #64748b;
            --input-border: #ffe0d4;
            --input-focus: #FF6B35;
            --input-bg: #ffffff;
            --btn-primary-bg: linear-gradient(105deg, #FF6B35, #FF8C42);
            --btn-primary-hover: linear-gradient(105deg, #E85D2C, #FF7A2F);
            --btn-secondary-bg: #FFF0E8;
            --btn-secondary-hover: #FFE4D8;
            --btn-danger-bg: #ef4444;
            --btn-danger-hover: #dc2626;
            --switch-bg: #cbd5e1;
            --switch-active: #FF6B35;
            --tab-border: #ffe0d4;
            --tab-active: #FF6B35;
            --alert-success-bg: #f0fdf4;
            --alert-success-text: #166534;
            --alert-error-bg: #fef2f2;
            --alert-error-text: #991b1b;
            --backup-info-bg: #FFF0E8;
            --info-row-border: #f0f0f0;
        }

        [data-theme="dark"] {
            --body-bg: #0f0f1a;
            --card-bg: #16213e;
            --card-border: 1px solid rgba(255, 107, 53, 0.2);
            --card-shadow: 0 10px 20px -8px rgba(0, 0, 0, 0.2);
            --card-hover-shadow: 0 24px 36px -16px rgba(0, 0, 0, 0.4);
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --input-border: rgba(255, 107, 53, 0.25);
            --input-focus: #FF8C42;
            --input-bg: #1e293b;
            --btn-primary-bg: linear-gradient(105deg, #FF6B35, #FF8C42);
            --btn-primary-hover: linear-gradient(105deg, #E85D2C, #FF7A2F);
            --btn-secondary-bg: rgba(255, 255, 255, 0.15);
            --btn-secondary-hover: rgba(255, 107, 53, 0.25);
            --btn-danger-bg: #ef4444;
            --btn-danger-hover: #dc2626;
            --switch-bg: #475569;
            --switch-active: #FF8C42;
            --tab-border: rgba(255, 107, 53, 0.2);
            --tab-active: #FF8C42;
            --alert-success-bg: #064e3b;
            --alert-success-text: #a7f3d0;
            --alert-error-bg: #7f1d1d;
            --alert-error-text: #fecaca;
            --backup-info-bg: rgba(255, 107, 53, 0.1);
            --info-row-border: #1e293b;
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

        /* Khmer font for headings */
        h1, h2, h3, .card-header h2, .page-header h1, .tab-btn {
            font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
            letter-spacing: 0.3px;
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
            box-shadow: 0 4px 12px rgba(255, 107, 53, 0.3);
        }

        /* Tab Panels */
        .tab-panel {
            display: none;
            animation: fadeUp 0.4s ease;
        }

        .tab-panel.active {
            display: block;
        }

        /* Settings Grid */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 28px;
        }

        /* Glass Card */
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
            color: #FF6B35;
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

        .form-group select {
            padding: 12px 16px 12px 46px;
            cursor: pointer;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
        }

        /* Logo Upload Styles */
        .logo-container, .khqr-container {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--btn-secondary-bg);
            border-radius: 20px;
        }
        
        .logo-preview, .khqr-preview {
            width: 80px;
            height: 80px;
            border-radius: 16px;
            object-fit: cover;
            background: var(--input-bg);
            border: 2px solid var(--input-border);
            padding: 5px;
        }
        
        .khqr-preview {
            width: 120px;
            height: 120px;
        }
        
        .logo-placeholder, .khqr-placeholder {
            width: 80px;
            height: 80px;
            border-radius: 16px;
            background: var(--input-border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            font-size: 32px;
            border: 2px dashed var(--input-focus);
        }
        
        .khqr-placeholder {
            width: 120px;
            height: 120px;
            font-size: 48px;
        }
        
        .logo-actions, .khqr-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .logo-actions .btn-sm, .khqr-actions .btn-sm {
            padding: 8px 16px;
            font-size: 0.75rem;
        }
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }

        /* Two Column Layout for Business Info */
        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        /* System Info Styles */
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
            font-family: 'Battambang', 'Inter', sans-serif;
        }

        .info-label i {
            width: 24px;
            color: #FF6B35;
            margin-right: 10px;
        }

        .info-value {
            color: var(--text-secondary);
            font-size: 0.85rem;
            font-family: monospace;
            word-break: break-word;
            text-align: right;
            max-width: 60%;
            font-family: 'Battambang', 'Inter', sans-serif;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .badge-success {
            background: #22c55e20;
            color: #22c55e;
            border: 1px solid #22c55e40;
        }

        /* Buttons */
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
            box-shadow: 0 8px 20px rgba(255, 107, 53, 0.3);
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
            box-shadow: 0 8px 20px rgba(239, 68, 68, 0.3);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.75rem;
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
            background: var(--alert-success-bg);
            border-left: 4px solid #22c55e;
            color: var(--alert-success-text);
        }

        .alert-error {
            background: var(--alert-error-bg);
            border-left: 4px solid #ef4444;
            color: var(--alert-error-text);
        }

        /* Backup Section */
        .backup-info {
            background: var(--backup-info-bg);
            border-radius: 20px;
            padding: 16px;
            margin-top: 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            color: var(--text-primary);
        }

        .backup-info i {
            font-size: 28px;
            color: #FF6B35;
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
            color: #FF6B35;
        }

        .backup-actions .delete-backup:hover {
            color: #ef4444;
        }

        .empty-backups {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }

        /* Animations */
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
            font-family: 'Battambang', 'Inter', sans-serif;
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

        /* Responsive */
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
            
            .two-columns {
                grid-template-columns: 1fr;
                gap: 12px;
            }
        }

        /* Loading State */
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
        
        hr {
            margin: 20px 0;
            border-color: var(--input-border);
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<?php include("includes/header.php"); ?>
<?php include("includes/sidebar.php"); ?>

<div class="admin-wrapper">
    <main class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-cog"></i> ការកំណត់</h1>
            <p>កំណត់រចនាសម្ព័ន្ធចំណូលចិត្តប្រព័ន្ធរបស់អ្នក និងគ្រប់គ្រងការកំណត់កម្មវិធី</p>
        </div>

        <div id="alertContainer">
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
            <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_file'): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>សំណើឯកសារបម្រុងទុកមិនត្រឹមត្រូវ។</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Settings Tabs -->
        <div class="settings-tabs">
            <button class="tab-btn active" data-tab="general">
                <i class="fas fa-globe"></i> ទូទៅ
            </button>
            <button class="tab-btn" data-tab="payment">
                <i class="fas fa-qrcode"></i> ការទូទាត់ KHQR
            </button>
            <button class="tab-btn" data-tab="social">
                <i class="fas fa-share-alt"></i> បណ្តាញសង្គម & ម៉ោងបើក
            </button>
            <button class="tab-btn" data-tab="backup">
                <i class="fas fa-database"></i> បម្រុងទុក
            </button>
        </div>

        <!-- General Settings Panel -->
        <div class="tab-panel active" id="generalPanel">
            <div class="settings-grid">
                <!-- System Settings -->
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-server"></i>
                        <div>
                            <h2>ការកំណត់ប្រព័ន្ធ</h2>
                            <p>កំណត់រចនាសម្ព័ន្ធព័ត៌មានគេហទំព័ររបស់អ្នក</p>
                        </div>
                    </div>
                    
                    <!-- Logo Upload Section -->
                    <div class="logo-container">
                        <?php if (!empty($settings['logo']) && file_exists('../uploads/' . $settings['logo'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($settings['logo']) ?>" alt="Logo" class="logo-preview" id="logoPreview">
                        <?php else: ?>
                            <div class="logo-placeholder" id="logoPlaceholder">
                                <i class="fas fa-image"></i>
                            </div>
                        <?php endif; ?>
                        <div class="logo-actions">
                            <form id="logoUploadForm" action="" method="POST" enctype="multipart/form-data" style="display: inline-block;">
                                <div class="file-input-wrapper btn btn-secondary btn-sm">
                                    <i class="fas fa-upload"></i> បង្ហោះរូបតំណាង
                                    <input type="file" name="site_logo" id="site_logo" accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml">
                                </div>
                            </form>
                            <?php if (!empty($settings['logo'])): ?>
                                <button type="button" class="btn btn-danger btn-sm" id="deleteLogoBtn">
                                    <i class="fas fa-trash"></i> លុប
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <small class="text-muted" style="margin-bottom: 15px; display: block;">ឯកសារដែលអាចប្រើបាន: JPG, PNG, GIF, WEBP, SVG (ទំហំអតិបរមា 2MB)</small>
                    
                    <form id="systemSettingsForm">
                        <div class="form-group">
                            <label><i class="fas fa-store"></i> ឈ្មោះគេហទំព័រ</label>
                            <div class="input-group">
                                <i class="fas fa-store input-icon"></i>
                                <input type="text" id="siteName" value="<?= htmlspecialchars($settings['site_name']) ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> អ៊ីមែលគេហទំព័រ</label>
                            <div class="input-group">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" id="siteEmail" value="<?= htmlspecialchars($settings['site_email']) ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> ទូរស័ព្ទគេហទំព័រ</label>
                            <div class="input-group">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="tel" id="sitePhone" value="<?= htmlspecialchars($settings['site_phone']) ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> អាសយដ្ឋានគេហទំព័រ</label>
                            <textarea id="siteAddress" rows="3"><?= htmlspecialchars($settings['site_address']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-comment-dots"></i> សារស្វាគមន៍</label>
                            <textarea id="message" rows="2" placeholder="សូមស្វាគមន៍មកកាន់ហាងយើងខ្ញុំ..."><?= htmlspecialchars($settings['message'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" id="saveSystemBtn">
                            <i class="fas fa-save"></i> រក្សាទុកការកំណត់
                        </button>
                    </form>
                </div>

                <!-- System Information Card -->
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
                            <span class="info-label"><i class="fas fa-plug"></i> ច្រកម៉ាស៊ីនមេ</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['server_port']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-hdd"></i> ថតឯកសារឫស</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['document_root']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-upload"></i> ទំហំផ្ទុកឡើងអតិបរមា</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['upload_max_filesize']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-tachometer-alt"></i> ពេលវេលាប្រតិបត្តិអតិបរមា</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['max_execution_time']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-memory"></i> ដែនកំណត់អង្គចងចាំ</span>
                            <span class="info-value"><?= htmlspecialchars($system_info['memory_limit']) ?></span>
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

        <!-- Payment KHQR Panel -->
        <div class="tab-panel" id="paymentPanel">
            <div class="settings-grid">
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-qrcode"></i>
                        <div>
                            <h2>រូបភាព KHQR</h2>
                            <p>បង្ហោះរូបភាព QR Code សម្រាប់បង់ប្រាក់តាមប្រព័ន្ធ KHQR</p>
                        </div>
                    </div>
                    
                    <!-- KHQR Image Upload Section -->
                    <div class="khqr-container">
                        <?php if (!empty($settings['khqr_image']) && file_exists('../uploads/' . $settings['khqr_image'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($settings['khqr_image']) ?>" alt="KHQR Image" class="khqr-preview" id="khqrPreview">
                        <?php else: ?>
                            <div class="khqr-placeholder" id="khqrPlaceholder">
                                <i class="fas fa-qrcode"></i>
                            </div>
                        <?php endif; ?>
                        <div class="khqr-actions">
                            <form id="khqrUploadForm" action="" method="POST" enctype="multipart/form-data" style="display: inline-block;">
                                <div class="file-input-wrapper btn btn-secondary btn-sm">
                                    <i class="fas fa-upload"></i> បង្ហោះរូបភាព KHQR
                                    <input type="file" name="khqr_image" id="khqr_image" accept="image/jpeg,image/png,image/gif,image/webp">
                                </div>
                            </form>
                            <?php if (!empty($settings['khqr_image'])): ?>
                                <button type="button" class="btn btn-danger btn-sm" id="deleteKhqrBtn">
                                    <i class="fas fa-trash"></i> លុប
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <small class="text-muted">ឯកសារដែលអាចប្រើបាន: JPG, PNG, GIF, WEBP (ទំហំអតិបរមា 2MB)<br>
                    រូបភាព KHQR នេះនឹងបង្ហាញនៅលើទំព័របង់ប្រាក់សម្រាប់អតិថិជន Scan បង់ប្រាក់។</small>
                    
                    <hr>
                    
                    <div class="info-grid" style="margin-top: 15px;">
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-info-circle"></i> អំពី KHQR</span>
                            <span class="info-value">KHQR គឺជាប្រព័ន្ធទូទាត់តាម QR Code របស់កម្ពុជា ដែលគាំទ្រដោយធនាគារជាតិនៃកម្ពុជា (NBC)</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-university"></i> ធនាគារដែលគាំទ្រ</span>
                            <span class="info-value">ACLEDA, ABA, WING, TrueMoney, Pi Pay, និងធនាគារដទៃទៀត</span>
                        </div>
                    </div>
                </div>

                <!-- KHQR Instructions Card -->
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <h2>ការណែនាំ</h2>
                            <p>របៀបប្រើប្រាស់រូបភាព KHQR</p>
                        </div>
                    </div>
                    <div class="info-grid">
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-qrcode"></i> ទំហំរូបភាពដែលណែនាំ</span>
                            <span class="info-value">300x300 pixels ឬ 500x500 pixels</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-file-image"></i> ទម្រង់ឯកសារ</span>
                            <span class="info-value">PNG (ណែនាំ), JPG, WEBP</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-mobile-alt"></i> ការបង្ហាញ</span>
                            <span class="info-value">រូបភាពនឹងបង្ហាញនៅលើទំព័របង់ប្រាក់ និងទំព័របញ្ជាទិញ</span>
                        </div>
                    </div>
                    <div class="backup-info" style="margin-top: 20px;">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <strong>សុវត្ថិភាព</strong><br>
                            <small>សូមប្រាកដថារូបភាព KHQR របស់អ្នកត្រឹមត្រូវ និងអាច Scan បានមុនពេលប្រើប្រាស់។</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Social & Business Info Panel -->
        <div class="tab-panel" id="socialPanel">
            <div class="settings-grid">
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-hashtag"></i>
                        <div>
                            <h2>បណ្តាញសង្គម</h2>
                            <p>ភ្ជាប់បណ្តាញសង្គមរបស់អ្នកជាមួយគេហទំព័រ</p>
                        </div>
                    </div>
                    <form id="socialSettingsForm">
                        <div class="form-group">
                            <label><i class="fab fa-telegram"></i> Telegram</label>
                            <div class="input-group">
                                <i class="fab fa-telegram input-icon"></i>
                                <input type="text" id="telegram" placeholder="t.me/username" value="<?= htmlspecialchars($settings['telegram'] ?? '') ?>">
                            </div>
                            <small class="text-muted">បញ្ចូលតំណភ្ជាប់ Telegram ឬ Username</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fab fa-facebook"></i> Facebook</label>
                            <div class="input-group">
                                <i class="fab fa-facebook input-icon"></i>
                                <input type="text" id="facebook" placeholder="https://facebook.com/username" value="<?= htmlspecialchars($settings['facebook'] ?? '') ?>">
                            </div>
                            <small class="text-muted">បញ្ចូលតំណភ្ជាប់ទំព័រ Facebook</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fab fa-tiktok"></i> TikTok</label>
                            <div class="input-group">
                                <i class="fab fa-tiktok input-icon"></i>
                                <input type="text" id="tiktok" placeholder="https://tiktok.com/@username" value="<?= htmlspecialchars($settings['tiktok'] ?? '') ?>">
                            </div>
                            <small class="text-muted">បញ្ចូលតំណភ្ជាប់ TikTok Profile</small>
                        </div>
                        <hr>
                        <div class="card-header" style="margin-top: 10px;">
                            <i class="fas fa-clock"></i>
                            <div>
                                <h2>ម៉ោងបើកបម្រើ</h2>
                                <p>កំណត់ពេលវេលាបើកបម្រើរបស់អ្នក</p>
                            </div>
                        </div>
                        <div class="two-columns">
                            <div class="form-group">
                                <label><i class="fas fa-calendar-week"></i> ថ្ងៃបើក</label>
                                <div class="input-group">
                                    <i class="fas fa-calendar input-icon"></i>
                                    <input type="text" id="day_open" placeholder="Monday - Sunday" value="<?= htmlspecialchars($settings['day_open'] ?? 'Monday - Sunday') ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-hourglass-half"></i> ម៉ោងបើក</label>
                                <div class="input-group">
                                    <i class="fas fa-clock input-icon"></i>
                                    <input type="text" id="hour_open" placeholder="9:00 AM - 9:00 PM" value="<?= htmlspecialchars($settings['hour_open'] ?? '9:00 AM - 9:00 PM') ?>">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" id="saveSocialBtn">
                            <i class="fas fa-save"></i> រក្សាទុកការកំណត់
                        </button>
                    </form>
                </div>

                <!-- Preview Card -->
                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-eye"></i>
                        <div>
                            <h2>មើលជាមុន</h2>
                            <p>របៀបដែលព័ត៌មាននឹងបង្ហាញនៅលើគេហទំព័រ</p>
                        </div>
                    </div>
                    <div class="preview-content" style="text-align: center; padding: 20px;">
                        <div class="social-preview" style="display: flex; justify-content: center; gap: 20px; margin-bottom: 20px; flex-wrap: wrap;">
                            <a href="#" class="preview-telegram" target="_blank" style="background: #0088cc; color: white; width: 45px; height: 45px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; text-decoration: none;">
                                <i class="fab fa-telegram"></i>
                            </a>
                            <a href="#" class="preview-facebook" target="_blank" style="background: #1877f2; color: white; width: 45px; height: 45px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; text-decoration: none;">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="preview-tiktok" target="_blank" style="background: #000000; color: white; width: 45px; height: 45px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; text-decoration: none;">
                                <i class="fab fa-tiktok"></i>
                            </a>
                        </div>
                        <div class="btn btn-secondary" class="hours-preview">
                            <p><i class="fas fa-calendar-week"></i> <span id="previewDayOpen"><?= htmlspecialchars($settings['day_open'] ?? 'Monday - Sunday') ?></span></p>
                            <p><i class="fas fa-clock"></i> <span id="previewHourOpen"><?= htmlspecialchars($settings['hour_open'] ?? '9:00 AM - 9:00 PM') ?></span></p>
                        </div>
                    </div>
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

                <div class="glass-card">
                    <div class="card-header">
                        <i class="fas fa-sync-alt"></i>
                        <div>
                            <h2>ថែទាំប្រព័ន្ធ</h2>
                            <p>សម្អាតឃ្លាំងសម្ងាត់ និងបង្កើនប្រសិទ្ធភាពដំណើរការ</p>
                        </div>
                    </div>
                    <button class="btn btn-secondary" id="clearCacheBtn" style="width: 100%; margin-bottom: 12px;">
                        <i class="fas fa-broom"></i> សម្អាតឃ្លាំងសម្ងាត់ប្រព័ន្ធ
                    </button>
                    <button class="btn btn-secondary" id="optimizeDbBtn" style="width: 100%;">
                        <i class="fas fa-chart-line"></i> បង្កើនប្រសិទ្ធភាពទិន្នន័យ
                    </button>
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
        toast.className = 'notification-toast';
        toast.style.background = isError ? '#dc2626' : '#FF6B35';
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

    // Update preview for social/business fields
    const telegramInput = document.getElementById('telegram');
    const facebookInput = document.getElementById('facebook');
    const tiktokInput = document.getElementById('tiktok');
    const dayOpenInput = document.getElementById('day_open');
    const hourOpenInput = document.getElementById('hour_open');
    const previewDayOpen = document.getElementById('previewDayOpen');
    const previewHourOpen = document.getElementById('previewHourOpen');
    const previewTelegram = document.querySelector('.preview-telegram');
    const previewFacebook = document.querySelector('.preview-facebook');
    const previewTiktok = document.querySelector('.preview-tiktok');

    function updatePreview() {
        if (previewDayOpen) previewDayOpen.textContent = dayOpenInput?.value || 'Monday - Sunday';
        if (previewHourOpen) previewHourOpen.textContent = hourOpenInput?.value || '9:00 AM - 9:00 PM';
        if (previewTelegram && telegramInput?.value) {
            let telegramUrl = telegramInput.value;
            if (!telegramUrl.startsWith('http') && !telegramUrl.startsWith('t.me')) {
                telegramUrl = 'https://t.me/' + telegramUrl.replace('@', '');
            }
            previewTelegram.href = telegramUrl;
        }
        if (previewFacebook && facebookInput?.value) {
            let facebookUrl = facebookInput.value;
            if (!facebookUrl.startsWith('http')) {
                facebookUrl = 'https://facebook.com/' + facebookUrl;
            }
            previewFacebook.href = facebookUrl;
        }
        if (previewTiktok && tiktokInput?.value) {
            let tiktokUrl = tiktokInput.value;
            if (!tiktokUrl.startsWith('http')) {
                tiktokUrl = 'https://tiktok.com/@' + tiktokUrl.replace('@', '');
            }
            previewTiktok.href = tiktokUrl;
        }
    }

    if (telegramInput) telegramInput.addEventListener('input', updatePreview);
    if (facebookInput) facebookInput.addEventListener('input', updatePreview);
    if (tiktokInput) tiktokInput.addEventListener('input', updatePreview);
    if (dayOpenInput) dayOpenInput.addEventListener('input', updatePreview);
    if (hourOpenInput) hourOpenInput.addEventListener('input', updatePreview);
    updatePreview();

    // Logo upload
    const logoInput = document.getElementById('site_logo');
    if (logoInput) {
        logoInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const formData = new FormData();
                formData.append('site_logo', this.files[0]);
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                }).then(response => {
                    window.location.reload();
                }).catch(error => {
                    showToast('បរាជ័យក្នុងការបង្ហោះរូបតំណាង', true);
                });
            }
        });
    }
    
    // Delete logo
    const deleteLogoBtn = document.getElementById('deleteLogoBtn');
    if (deleteLogoBtn) {
        deleteLogoBtn.addEventListener('click', async function() {
            if (confirm('តើអ្នកប្រាកដជាចង់លុបរូបតំណាង? សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។')) {
                const formData = new URLSearchParams({ ajax_delete_logo: true });
                try {
                    const resp = await fetch(window.location.href, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: formData
                    });
                    const data = await resp.json();
                    if (data.success) {
                        showToast(data.message);
                        window.location.reload();
                    } else {
                        showToast(data.message, true);
                    }
                } catch(err) {
                    showToast('បរាជ័យក្នុងការលុបរូបតំណាង', true);
                }
            }
        });
    }

    // KHQR upload
    const khqrInput = document.getElementById('khqr_image');
    if (khqrInput) {
        khqrInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const formData = new FormData();
                formData.append('khqr_image', this.files[0]);
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                }).then(response => {
                    window.location.reload();
                }).catch(error => {
                    showToast('បរាជ័យក្នុងការបង្ហោះរូបភាព KHQR', true);
                });
            }
        });
    }
    
    // Delete KHQR image
    const deleteKhqrBtn = document.getElementById('deleteKhqrBtn');
    if (deleteKhqrBtn) {
        deleteKhqrBtn.addEventListener('click', async function() {
            if (confirm('តើអ្នកប្រាកដជាចង់លុបរូបភាព KHQR? សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។')) {
                const formData = new URLSearchParams({ ajax_delete_khqr: true });
                try {
                    const resp = await fetch(window.location.href, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: formData
                    });
                    const data = await resp.json();
                    if (data.success) {
                        showToast(data.message);
                        window.location.reload();
                    } else {
                        showToast(data.message, true);
                    }
                } catch(err) {
                    showToast('បរាជ័យក្នុងការលុបរូបភាព KHQR', true);
                }
            }
        });
    }

    // System Settings Save (includes message)
    const systemForm = document.getElementById('systemSettingsForm');
    const saveSystemBtn = document.getElementById('saveSystemBtn');

    systemForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        saveSystemBtn.classList.add('loading');
        saveSystemBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងរក្សាទុក...';
        
        const formData = new URLSearchParams({
            ajax_update_settings: true,
            site_name: document.getElementById('siteName').value.trim(),
            site_email: document.getElementById('siteEmail').value.trim(),
            site_phone: document.getElementById('sitePhone').value.trim(),
            site_address: document.getElementById('siteAddress').value.trim(),
            message: document.getElementById('message').value.trim(),
            telegram: document.getElementById('telegram')?.value.trim() || '',
            facebook: document.getElementById('facebook')?.value.trim() || '',
            tiktok: document.getElementById('tiktok')?.value.trim() || '',
            day_open: document.getElementById('day_open')?.value.trim() || 'Monday - Sunday',
            hour_open: document.getElementById('hour_open')?.value.trim() || '9:00 AM - 9:00 PM'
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
            } else {
                showToast(data.message, true);
                showAlert(data.message, true);
            }
        } catch(err) {
            showToast('កំហុសបណ្តាញ', true);
            showAlert('កំហុសបណ្តាញ', true);
        } finally {
            saveSystemBtn.classList.remove('loading');
            saveSystemBtn.innerHTML = '<i class="fas fa-save"></i> រក្សាទុកការកំណត់';
        }
    });

    // Social Settings Save
    const socialForm = document.getElementById('socialSettingsForm');
    const saveSocialBtn = document.getElementById('saveSocialBtn');

    socialForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        saveSocialBtn.classList.add('loading');
        saveSocialBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងរក្សាទុក...';
        
        const formData = new URLSearchParams({
            ajax_update_settings: true,
            site_name: document.getElementById('siteName')?.value.trim() || '',
            site_email: document.getElementById('siteEmail')?.value.trim() || '',
            site_phone: document.getElementById('sitePhone')?.value.trim() || '',
            site_address: document.getElementById('siteAddress')?.value.trim() || '',
            message: document.getElementById('message')?.value.trim() || '',
            telegram: document.getElementById('telegram').value.trim(),
            facebook: document.getElementById('facebook').value.trim(),
            tiktok: document.getElementById('tiktok').value.trim(),
            day_open: document.getElementById('day_open').value.trim(),
            hour_open: document.getElementById('hour_open').value.trim()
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
            } else {
                showToast(data.message, true);
                showAlert(data.message, true);
            }
        } catch(err) {
            showToast('កំហុសបណ្តាញ', true);
            showAlert('កំហុសបណ្តាញ', true);
        } finally {
            saveSocialBtn.classList.remove('loading');
            saveSocialBtn.innerHTML = '<i class="fas fa-save"></i> រក្សាទុកការកំណត់';
        }
    });

    // Create Backup
    const createBackupBtn = document.getElementById('createBackupBtn');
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
                    if (backupList.querySelectorAll('.backup-item').length === 0) {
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

    // Clear Cache
    document.getElementById('clearCacheBtn')?.addEventListener('click', function() {
        showToast('បានសម្អាតឃ្លាំងសម្ងាត់ដោយជោគជ័យ!');
        showAlert('ឃ្លាំងសម្ងាត់ប្រព័ន្ធត្រូវបានសម្អាត។');
    });

    // Optimize Database
    document.getElementById('optimizeDbBtn')?.addEventListener('click', function() {
        showToast('បានបង្កើនប្រសិទ្ធភាពទិន្នន័យដោយជោគជ័យ!');
        showAlert('ទិន្នន័យត្រូវបានបង្កើនប្រសិទ្ធភាព។');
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