<?php
include("../database/db.php");
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

// Check if current user is admin (not cashier)
$current_admin_id = $_SESSION['admin_id'];
$check_role = $conn->prepare("SELECT role FROM users_admin WHERE id = ?");
$check_role->bind_param("i", $current_admin_id);
$check_role->execute();
$current_admin = $check_role->get_result()->fetch_assoc();
$is_admin = ($current_admin && $current_admin['role'] === 'admin');

// Cashiers cannot access this page
if (!$is_admin) {
    header("Location: dashboard.php");
    exit;
}

// Handle Add User via AJAX
if (isset($_POST['ajax_add_user'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = trim($_POST['role']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $response = ['success' => false, 'message' => ''];
    
    if ($full_name === "" || $email === "" || $_POST['password'] === "" || $role === "") {
        $response['message'] = "សូមបំពេញគ្រប់វាលដែលត្រូវការ។";
    } else {
        $check_stmt = $conn->prepare("SELECT id FROM users_admin WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $response['message'] = "អ៊ីមែលត្រូវបានចុះឈ្មោះរួចហើយ។ សូមប្រើអ៊ីមែលផ្សេងទៀត។";
        } else {
            $stmt = $conn->prepare("INSERT INTO users_admin (full_name, email, password, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $full_name, $email, $password, $role, $phone, $address);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = "បានបន្ថែមអ្នកប្រើប្រាស់ដោយជោគជ័យ!";
                $response['id'] = $stmt->insert_id;
            } else {
                $response['message'] = "បរាជ័យក្នុងការបន្ថែមអ្នកប្រើប្រាស់: " . $stmt->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Update User via AJAX
if (isset($_POST['ajax_update_user'])) {
    $id = (int)$_POST['id'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = trim($_POST['role']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = isset($_POST['password']) && !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
    
    $response = ['success' => false, 'message' => ''];
    
    if ($full_name === "" || $email === "" || $role === "") {
        $response['message'] = "សូមបំពេញគ្រប់វាលដែលត្រូវការ។";
    } else {
        // Prevent changing own role from admin
        if ($id == $current_admin_id && $role !== 'admin') {
            $response['message'] = "អ្នកមិនអាចផ្លាស់ប្តូរតួនាទីអ្នកគ្រប់គ្រងរបស់អ្នកបានទេ។";
            echo json_encode($response);
            exit;
        }
        
        $check_stmt = $conn->prepare("SELECT id FROM users_admin WHERE email = ? AND id != ?");
        $check_stmt->bind_param("si", $email, $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $response['message'] = "អ៊ីមែលត្រូវបានចុះឈ្មោះសម្រាប់អ្នកប្រើប្រាស់ផ្សេងទៀត។";
        } else {
            if ($password) {
                $stmt = $conn->prepare("UPDATE users_admin SET full_name=?, email=?, password=?, role=?, phone=?, address=? WHERE id=?");
                $stmt->bind_param("ssssssi", $full_name, $email, $password, $role, $phone, $address, $id);
            } else {
                $stmt = $conn->prepare("UPDATE users_admin SET full_name=?, email=?, role=?, phone=?, address=? WHERE id=?");
                $stmt->bind_param("sssssi", $full_name, $email, $role, $phone, $address, $id);
            }
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = "បានកែប្រែអ្នកប្រើប្រាស់ដោយជោគជ័យ!";
            } else {
                $response['message'] = "បរាជ័យក្នុងការកែប្រែអ្នកប្រើប្រាស់: " . $stmt->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Delete User via AJAX
if (isset($_POST['ajax_delete_user'])) {
    $id = (int)$_POST['id'];
    $response = ['success' => false, 'message' => ''];
    
    // Prevent deleting yourself
    if ($id == $current_admin_id) {
        $response['message'] = "អ្នកមិនអាចលុបគណនីផ្ទាល់ខ្លួនរបស់អ្នកបានទេ។";
        echo json_encode($response);
        exit;
    }
    
    // Get profile image to delete
    $img_stmt = $conn->prepare("SELECT profile_image FROM users_admin WHERE id = ?");
    $img_stmt->bind_param("i", $id);
    $img_stmt->execute();
    $img_result = $img_stmt->get_result();
    $user_img = $img_result->fetch_assoc();
    
    // Delete profile image file if exists
    if ($user_img && !empty($user_img['profile_image']) && file_exists('../' . $user_img['profile_image'])) {
        unlink('../' . $user_img['profile_image']);
    }
    $img_stmt->close();
    
    // Prevent deleting the last admin
    $admin_count = $conn->query("SELECT COUNT(*) as count FROM users_admin WHERE role = 'admin'")->fetch_assoc()['count'];
    $target_role = $conn->prepare("SELECT role FROM users_admin WHERE id = ?");
    $target_role->bind_param("i", $id);
    $target_role->execute();
    $target = $target_role->get_result()->fetch_assoc();
    
    if ($target && $target['role'] === 'admin' && $admin_count <= 1) {
        $response['message'] = "មិនអាចលុបគណនីអ្នកគ្រប់គ្រងចុងក្រោយបានទេ។";
        echo json_encode($response);
        exit;
    }
    
    $stmt = $conn->prepare("DELETE FROM users_admin WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = "បានលុបអ្នកប្រើប្រាស់ដោយជោគជ័យ!";
    } else {
        $response['message'] = "បរាជ័យក្នុងការលុបអ្នកប្រើប្រាស់: " . $stmt->error;
    }
    $stmt->close();
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle Fetch Single User via AJAX
if (isset($_POST['ajax_get_user'])) {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("SELECT id, full_name, email, role, phone, address, profile_image FROM users_admin WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    echo json_encode($user);
    exit;
}

// Handle Fetch Users via AJAX
if (isset($_POST['ajax_fetch_users'])) {
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    
    if ($search) {
        $sql = "SELECT id, full_name, email, role, phone, address, profile_image, created_at FROM users_admin WHERE full_name LIKE ? OR email LIKE ? ORDER BY id DESC";
        $stmt = $conn->prepare($sql);
        $search_param = "%$search%";
        $stmt->bind_param("ss", $search_param, $search_param);
        $stmt->execute();
        $users = $stmt->get_result();
    } else {
        $users = $conn->query("SELECT id, full_name, email, role, phone, address, profile_image, created_at FROM users_admin ORDER BY id DESC");
    }
    
    $html = '';
    if ($users && $users->num_rows > 0) {
        while ($row = $users->fetch_assoc()) {
            $name_parts = explode(' ', $row['full_name']);
            $initials = '';
            foreach($name_parts as $part) {
                $initials .= strtoupper(substr($part, 0, 1));
            }
            $initials = substr($initials, 0, 2);
            
            $role_class = $row['role'] === 'admin' ? 'role-admin' : 'role-cashier';
            $role_icon = $row['role'] === 'admin' ? 'fa-user-shield' : 'fa-cash-register';
            $role_name = $row['role'] === 'admin' ? 'អ្នកគ្រប់គ្រង' : 'អ្នកគិតលុយ';
            
            // Check if profile image exists
            $profile_image = $row['profile_image'] ?? null;
            $has_image = ($profile_image && file_exists('../' . $profile_image));
            
            $html .= '<div class="user-card" data-id="' . $row['id'] . '">
                        <div class="card-header-minimal">
                            <div class="user-avatar-minimal">';
            
            if ($has_image) {
                $html .= '<img src="../' . htmlspecialchars($profile_image) . '" alt="' . htmlspecialchars($row['full_name']) . '" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">';
            } else {
                $html .= '<span>' . htmlspecialchars($initials) . '</span>';
            }
            
            $html .= '        </div>
                            <div class="user-badge ' . $role_class . '">
                                <i class="fas ' . $role_icon . '"></i>
                                <span>' . $role_name . '</span>
                            </div>
                        </div>
                        <div class="card-body-minimal">
                            <h3 class="user-name-minimal">' . htmlspecialchars($row['full_name']) . '</h3>
                            <div class="user-details-minimal">
                                <div class="detail-row">
                                    <i class="fas fa-envelope"></i>
                                    <span>' . htmlspecialchars($row['email']) . '</span>
                                </div>
                                <div class="detail-row">
                                    <i class="fas fa-phone"></i>
                                    <span>' . ($row['phone'] ? htmlspecialchars($row['phone']) : 'មិនមាន') . '</span>
                                </div>
                                <div class="detail-row">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span>' . ($row['address'] ? (strlen($row['address']) > 45 ? substr($row['address'], 0, 45) . '...' : htmlspecialchars($row['address'])) : 'មិនមាន') . '</span>
                                </div>
                                <div class="detail-row">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span>ចូលរួម ' . date("d/m/Y", strtotime($row['created_at'])) . '</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer-minimal">
                            <button class="btn-outline edit" onclick="editUser(' . $row['id'] . ')">
                                <i class="fas fa-edit"></i> កែប្រែ
                            </button>';
            
            // Only show delete for non-current user
            if ($row['id'] != $current_admin_id) {
                $html .= '<button class="btn-outline delete" onclick="deleteUser(' . $row['id'] . ', \'' . addslashes($row['full_name']) . '\')">
                                <i class="fas fa-trash-alt"></i> លុប
                            </button>';
            } else {
                $html .= '<button class="btn-outline disabled" disabled style="opacity:0.5; cursor:not-allowed;">
                                <i class="fas fa-user"></i> បច្ចុប្បន្ន
                            </button>';
            }
            
            $html .= '</div>
                    </div>';
        }
    } else {
        $search_term = $search ? 'រកមិនឃើញអ្នកប្រើប្រាស់ដែលត្រូវនឹង "' . htmlspecialchars($search) . '".' : 'ចាប់ផ្តើមដោយបន្ថែមអ្នកប្រើប្រាស់ដំបូងរបស់អ្នក។';
        $html .= '<div class="empty-state-minimal">
                    <div class="empty-icon-minimal">
                        <i class="fas fa-users-gear"></i>
                    </div>
                    <h3>រកមិនឃើញអ្នកប្រើប្រាស់</h3>
                    <p>' . $search_term . '</p>';
        if($search) {
            $html .= '<button class="btn-primary-minimal" onclick="clearSearch()">
                          <i class="fas fa-arrow-left"></i> សម្អាតការស្វែងរក
                      </button>';
        } else {
            $html .= '<button class="btn-primary-minimal" onclick="openAddModal()">
                          <i class="fas fa-plus"></i> បន្ថែមអ្នកប្រើប្រាស់
                      </button>';
        }
        $html .= '</div>';
    }
    
    echo $html;
    exit;
}

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as total FROM users_admin")->fetch_assoc()['total'];
$total_admins = $conn->query("SELECT COUNT(*) as total FROM users_admin WHERE role = 'admin'")->fetch_assoc()['total'];
$total_cashiers = $conn->query("SELECT COUNT(*) as total FROM users_admin WHERE role = 'cashier'")->fetch_assoc()['total'];
$new_this_month = $conn->query("SELECT COUNT(*) as total FROM users_admin WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetch_assoc()['total'];

// Get search parameter for initial load
$search = $_GET['search'] ?? '';

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['admin_theme']) ? $_COOKIE['admin_theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>គ្រប់គ្រងអ្នកប្រើប្រាស់</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">

<style>
    /* ===== THEME VARIABLES ===== */
    :root {
        --bg-primary: #FFF8F3;
        --bg-secondary: #ffffff;
        --text-primary: #1a1a2e;
        --text-secondary: #5b6e8c;
        --border-color: #ffe0d4;
        --card-border: #ffe0d4;
        --card-shadow: 0 12px 28px rgba(255, 107, 53, 0.08);
        --gradient-start: #FF6B35;
        --gradient-end: #FF8C42;
        --stat-bg: #ffffff;
        --input-bg: #ffffff;
        --input-border: #ffe0d4;
        --placeholder-color: #94a3b8;
        --modal-bg: #ffffff;
        --btn-outline-bg: #ffffff;
        --btn-outline-hover: #FF6B35;
        --btn-secondary-bg: #ffffff;
        --btn-secondary-hover: #FFF0E8;
        --warning-bg: #FEF2F2;
        --warning-border: #ef4444;
        --empty-icon-bg: linear-gradient(145deg, #FFF0E8, #FFE4D8);
        --role-admin-bg: linear-gradient(135deg, #4A90E2, #357ABD);
        --role-cashier-bg: linear-gradient(135deg, #28A745, #1e7e34);
    }

    /* Dark Theme */
    [data-theme="dark"] {
        --bg-primary: #0f172a;
        --bg-secondary: #1e293b;
        --text-primary: #f1f5f9;
        --text-secondary: #94a3b8;
        --border-color: #334155;
        --card-border: #334155;
        --card-shadow: 0 12px 28px rgba(0, 0, 0, 0.3);
        --gradient-start: #FF6B35;
        --gradient-end: #FF8C42;
        --stat-bg: #1e293b;
        --input-bg: #1e293b;
        --input-border: #334155;
        --placeholder-color: #64748b;
        --modal-bg: #1e293b;
        --btn-outline-bg: #1e293b;
        --btn-outline-hover: #FF6B35;
        --btn-secondary-bg: #1e293b;
        --btn-secondary-hover: #334155;
        --warning-bg: #2d1a1a;
        --warning-border: #ef4444;
        --empty-icon-bg: linear-gradient(145deg, #1e293b, #334155);
        --role-admin-bg: linear-gradient(135deg, #2c5f8a, #1e3a5f);
        --role-cashier-bg: linear-gradient(135deg, #1a5a2a, #0f3a1a);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        background: var(--bg-primary);
        overflow-x: hidden;
        transition: background 0.3s ease, color 0.3s ease;
    }

    /* Khmer font for headings */
    h1, h2, h3, .user-name-minimal, .modal-header-minimal h3, .stat-info-minimal h3, .page-header-minimal h1 {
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
        padding: 32px 40px;
        transition: all 0.3s ease;
    }

    @media (max-width: 992px) {
        .main-content {
            margin-left: 0;
            padding: 24px 20px;
        }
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

    /* Header Styles */
    .page-header-minimal {
        margin-bottom: 32px;
    }

    .page-header-minimal h1 {
        font-size: 32px;
        font-weight: 700;
        background: linear-gradient(135deg, #FF6B35 0%, #FF8C42 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 8px;
    }

    .page-header-minimal p {
        color: var(--text-secondary);
        font-size: 14px;
    }

    /* Stats Grid */
    .stats-grid-minimal {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 32px;
    }

    .stat-card-minimal {
        background: var(--stat-bg);
        border-radius: 20px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        transition: all 0.2s;
        border: 1px solid var(--border-color);
        animation: fadeUp 0.45s ease;
    }

    .stat-card-minimal:hover {
        border-color: var(--gradient-start);
        box-shadow: var(--card-shadow);
        transform: translateY(-2px);
    }

    .stat-icon-minimal {
        width: 52px;
        height: 52px;
        background: linear-gradient(135deg, rgba(255, 107, 53, 0.1), rgba(255, 140, 66, 0.1));
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--gradient-start);
        font-size: 1.5rem;
    }

    .stat-info-minimal h3 {
        font-size: 28px;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 4px;
    }

    .stat-info-minimal p {
        font-size: 13px;
        color: var(--gradient-end);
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
        animation: fadeUp 0.45s ease;
    }

    .search-box-minimal {
        position: relative;
        flex: 1;
        max-width: 320px;
    }

    .search-box-minimal i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--gradient-end);
        font-size: 14px;
    }

    .search-box-minimal input {
        width: 100%;
        padding: 12px 16px 12px 40px;
        border: 2px solid var(--input-border);
        border-radius: 40px;
        font-size: 14px;
        font-family: 'Battambang', 'Inter', sans-serif;
        transition: all 0.2s;
        background: var(--input-bg);
        color: var(--text-primary);
    }

    .search-box-minimal input::placeholder {
        color: var(--placeholder-color);
    }

    .search-box-minimal input:focus {
        border-color: var(--gradient-start);
        outline: none;
        box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
    }

    .btn-primary-minimal {
        background: linear-gradient(105deg, var(--gradient-start), var(--gradient-end));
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
        box-shadow: 0 4px 12px rgba(255, 107, 53, 0.2);
        animation: fadeUp 0.45s ease;
    }

    .btn-primary-minimal:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(255, 107, 53, 0.3);
    }

    /* User Cards Grid */
    .users-grid-minimal {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
        gap: 24px;
        animation: fadeUp 0.45s ease;
    }

    .user-card {
        background: var(--bg-secondary);
        border-radius: 24px;
        overflow: hidden;
        transition: all 0.3s ease;
        border: 1px solid var(--card-border);
    }

    .user-card:hover {
        border-color: var(--gradient-start);
        box-shadow: var(--card-shadow);
        transform: translateY(-4px);
    }

    .card-header-minimal {
        padding: 20px 24px;
        background: var(--bg-primary);
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .user-avatar-minimal {
        width: 52px;
        height: 52px;
        background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(255, 107, 53, 0.2);
        overflow: hidden;
    }

    .user-avatar-minimal img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .user-avatar-minimal span {
        font-size: 20px;
        font-weight: 700;
        color: white;
        font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
    }

    .user-badge {
        padding: 6px 12px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: white;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .user-badge i {
        font-size: 11px;
    }

    .role-admin {
        background: var(--role-admin-bg);
    }

    .role-cashier {
        background: var(--role-cashier-bg);
    }

    .card-body-minimal {
        padding: 20px 24px;
    }

    .user-name-minimal {
        font-size: 18px;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 16px;
    }

    .user-details-minimal {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 20px;
    }

    .detail-row {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 13px;
        color: var(--text-secondary);
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .detail-row i {
        width: 18px;
        color: var(--gradient-end);
        font-size: 13px;
    }

    .detail-row span {
        flex: 1;
    }

    .card-footer-minimal {
        padding: 16px 24px 24px;
        border-top: 1px solid var(--border-color);
        display: flex;
        gap: 12px;
    }

    .btn-outline {
        flex: 1;
        padding: 10px;
        border-radius: 40px;
        font-weight: 500;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s;
        cursor: pointer;
        border: 1px solid var(--border-color);
        background: var(--btn-outline-bg);
        color: var(--text-primary);
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .btn-outline.edit:hover {
        background: linear-gradient(105deg, var(--gradient-start), var(--gradient-end));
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

    .btn-outline.disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Empty State */
    .empty-state-minimal {
        grid-column: 1 / -1;
        text-align: center;
        padding: 60px 32px;
        background: var(--bg-secondary);
        border-radius: 24px;
        border: 1px solid var(--border-color);
    }

    .empty-icon-minimal {
        width: 90px;
        height: 90px;
        background: var(--empty-icon-bg);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
    }

    .empty-icon-minimal i {
        font-size: 36px;
        color: var(--gradient-end);
    }

    .empty-state-minimal h3 {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 8px;
    }

    .empty-state-minimal p {
        color: var(--text-secondary);
        margin-bottom: 24px;
        font-size: 14px;
        font-family: 'Battambang', 'Inter', sans-serif;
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
        background: linear-gradient(120deg, var(--gradient-start), var(--gradient-end));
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
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .form-group-minimal label .required {
        color: var(--gradient-start);
    }

    .form-group-minimal input,
    .form-group-minimal textarea,
    .form-group-minimal select {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid var(--input-border);
        border-radius: 16px;
        font-family: 'Battambang', 'Inter', sans-serif;
        font-size: 14px;
        transition: all 0.2s;
        background: var(--input-bg);
        color: var(--text-primary);
    }

    .form-group-minimal input::placeholder,
    .form-group-minimal textarea::placeholder {
        color: var(--placeholder-color);
    }

    .form-group-minimal input:focus,
    .form-group-minimal textarea:focus,
    .form-group-minimal select:focus {
        border-color: var(--gradient-start);
        outline: none;
        box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
    }

    .form-group-minimal textarea {
        resize: vertical;
        min-height: 80px;
    }

    .form-tip-minimal {
        background: rgba(255, 107, 53, 0.1);
        border-radius: 14px;
        padding: 10px 12px;
        font-size: 12px;
        color: var(--gradient-start);
        display: flex;
        gap: 8px;
        align-items: center;
        margin-top: 8px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .modal-footer-minimal {
        padding: 20px 24px 24px;
        border-top: 1px solid var(--border-color);
        display: flex;
        gap: 12px;
    }

    .btn-secondary-minimal {
        flex: 1;
        padding: 12px;
        border-radius: 40px;
        font-weight: 600;
        border: 1px solid var(--border-color);
        background: var(--btn-secondary-bg);
        color: var(--gradient-start);
        cursor: pointer;
        transition: all 0.2s;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .btn-secondary-minimal:hover {
        background: var(--btn-secondary-hover);
    }

    .btn-primary-minimal-modal {
        flex: 1;
        padding: 12px;
        border-radius: 40px;
        font-weight: 600;
        border: none;
        background: linear-gradient(105deg, var(--gradient-start), var(--gradient-end));
        color: white;
        cursor: pointer;
        transition: all 0.2s;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .btn-primary-minimal-modal:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(255, 107, 53, 0.3);
    }

    .btn-danger-minimal {
        flex: 1;
        padding: 12px;
        border-radius: 40px;
        font-weight: 600;
        border: none;
        background: #ef4444;
        color: white;
        cursor: pointer;
        transition: all 0.2s;
        font-family: 'Battambang', 'Inter', sans-serif;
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
        color: var(--warning-border);
        margin-top: 16px;
        border-left: 3px solid #ef4444;
        font-family: 'Battambang', 'Inter', sans-serif;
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

    /* Theme Toggle in Page */
    .theme-toggle-page {
        position: fixed;
        bottom: 24px;
        left: 24px;
        z-index: 1000;
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: 50px;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: var(--card-shadow);
    }

    .theme-toggle-page:hover {
        transform: translateY(-2px);
        border-color: var(--gradient-start);
    }

    .theme-toggle-page i {
        font-size: 18px;
        color: var(--gradient-start);
    }

    .theme-toggle-page span {
        font-size: 13px;
        font-weight: 500;
        color: var(--text-primary);
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 20px 16px;
        }
        
        .users-grid-minimal {
            grid-template-columns: 1fr;
        }
        
        .action-bar-minimal {
            flex-direction: column;
        }
        
        .search-box-minimal {
            max-width: 100%;
            width: 100%;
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
        
        .theme-toggle-page {
            bottom: 16px;
            left: 16px;
            padding: 8px 12px;
        }
        
        .theme-toggle-page span {
            display: none;
        }
    }
</style>
</head>
<body data-theme="<?= $current_theme ?>">
    <?php include("includes/header.php"); ?>
<div class="admin-wrapper">
    <?php include("includes/sidebar.php"); ?>
    <main class="main-content">
        <!-- Header -->
        <div class="page-header-minimal">
            <h1><i class="fas fa-users-gear"></i> គ្រប់គ្រងអ្នកប្រើប្រាស់</h1>
            <p>គ្រប់គ្រងអ្នកប្រើប្រាស់ក្នុងប្រព័ន្ធ (អ្នកគ្រប់គ្រង និង អ្នកគិតលុយ)</p>
        </div>

        <!-- Stats -->
        <div class="stats-grid-minimal">
            <div class="stat-card-minimal">
                <div class="stat-icon-minimal">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info-minimal">
                    <h3><?= number_format($total_users) ?></h3>
                    <p>អ្នកប្រើប្រាស់សរុប</p>
                </div>
            </div>
            <div class="stat-card-minimal">
                <div class="stat-icon-minimal">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-info-minimal">
                    <h3><?= number_format($total_admins) ?></h3>
                    <p>អ្នកគ្រប់គ្រង</p>
                </div>
            </div>
            <div class="stat-card-minimal">
                <div class="stat-icon-minimal">
                    <i class="fas fa-cash-register"></i>
                </div>
                <div class="stat-info-minimal">
                    <h3><?= number_format($total_cashiers) ?></h3>
                    <p>អ្នកគិតលុយ</p>
                </div>
            </div>
            <div class="stat-card-minimal">
                <div class="stat-icon-minimal">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-info-minimal">
                    <h3><?= number_format($new_this_month) ?></h3>
                    <p>ថ្មីក្នុងខែនេះ</p>
                </div>
            </div>
        </div>

        <!-- Action Bar -->
        <div class="action-bar-minimal">
            <div class="search-box-minimal">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="ស្វែងរកតាមឈ្មោះ ឬអ៊ីមែល..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <button class="btn-primary-minimal" onclick="openAddModal()">
                <i class="fas fa-plus"></i> បន្ថែមអ្នកប្រើប្រាស់ថ្មី
            </button>
        </div>

        <!-- Users Grid -->
        <div id="usersContainer" class="users-grid-minimal">
            <?php
            // Initial load of users
            $initial_query = $search ? "SELECT id, full_name, email, role, phone, address, profile_image, created_at FROM users_admin WHERE full_name LIKE ? OR email LIKE ? ORDER BY id DESC" : "SELECT id, full_name, email, role, phone, address, profile_image, created_at FROM users_admin ORDER BY id DESC";
            $initial_stmt = $conn->prepare($initial_query);
            if ($search) {
                $search_param = "%$search%";
                $initial_stmt->bind_param("ss", $search_param, $search_param);
            }
            $initial_stmt->execute();
            $initial_users = $initial_stmt->get_result();
            
            if ($initial_users && $initial_users->num_rows > 0):
                while ($row = $initial_users->fetch_assoc()):
                    $name_parts = explode(' ', $row['full_name']);
                    $initials = '';
                    foreach($name_parts as $part) {
                        $initials .= strtoupper(substr($part, 0, 1));
                    }
                    $initials = substr($initials, 0, 2);
                    
                    $role_class = $row['role'] === 'admin' ? 'role-admin' : 'role-cashier';
                    $role_icon = $row['role'] === 'admin' ? 'fa-user-shield' : 'fa-cash-register';
                    $role_name = $row['role'] === 'admin' ? 'អ្នកគ្រប់គ្រង' : 'អ្នកគិតលុយ';
                    
                    // Check if profile image exists
                    $profile_image = $row['profile_image'] ?? null;
                    $has_image = ($profile_image && file_exists('../' . $profile_image));
            ?>
            <div class="user-card" data-id="<?= $row['id'] ?>">
                <div class="card-header-minimal">
                    <div class="user-avatar-minimal">
                        <?php if ($has_image): ?>
                            <img src="../<?= htmlspecialchars($profile_image) ?>" alt="<?= htmlspecialchars($row['full_name']) ?>">
                        <?php else: ?>
                            <span><?= htmlspecialchars($initials) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="user-badge <?= $role_class ?>">
                        <i class="fas <?= $role_icon ?>"></i>
                        <span><?= $role_name ?></span>
                    </div>
                </div>
                <div class="card-body-minimal">
                    <h3 class="user-name-minimal"><?= htmlspecialchars($row['full_name']) ?></h3>
                    <div class="user-details-minimal">
                        <div class="detail-row">
                            <i class="fas fa-envelope"></i>
                            <span><?= htmlspecialchars($row['email']) ?></span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-phone"></i>
                            <span><?= $row['phone'] ? htmlspecialchars($row['phone']) : 'មិនមាន' ?></span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?= $row['address'] ? (strlen($row['address']) > 45 ? substr($row['address'], 0, 45) . '...' : htmlspecialchars($row['address'])) : 'មិនមាន' ?></span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-calendar-alt"></i>
                            <span>ចូលរួម <?= date("d/m/Y", strtotime($row['created_at'])) ?></span>
                        </div>
                    </div>
                </div>
                <div class="card-footer-minimal">
                    <button class="btn-outline edit" onclick="editUser(<?= $row['id'] ?>)">
                        <i class="fas fa-edit"></i> កែប្រែ
                    </button>
                    <?php if ($row['id'] != $current_admin_id): ?>
                    <button class="btn-outline delete" onclick="deleteUser(<?= $row['id'] ?>, '<?= addslashes($row['full_name']) ?>')">
                        <i class="fas fa-trash-alt"></i> លុប
                    </button>
                    <?php else: ?>
                    <button class="btn-outline disabled" disabled style="opacity:0.5; cursor:not-allowed;">
                        <i class="fas fa-user"></i> បច្ចុប្បន្ន
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php 
                endwhile;
            else: 
            ?>
            <div class="empty-state-minimal">
                <div class="empty-icon-minimal">
                    <i class="fas fa-users-gear"></i>
                </div>
                <h3>រកមិនឃើញអ្នកប្រើប្រាស់</h3>
                <p><?= $search ? "រកមិនឃើញអ្នកប្រើប្រាស់ដែលត្រូវនឹងលក្ខខណ្ឌស្វែងរករបស់អ្នក។" : "ចាប់ផ្តើមដោយបន្ថែមអ្នកប្រើប្រាស់ដំបូងរបស់អ្នក។" ?></p>
                <?php if($search): ?>
                    <button class="btn-primary-minimal" onclick="clearSearch()">
                        <i class="fas fa-arrow-left"></i> សម្អាតការស្វែងរក
                    </button>
                <?php else: ?>
                    <button class="btn-primary-minimal" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> បន្ថែមអ្នកប្រើប្រាស់
                    </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- User Modal -->
<div id="userModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header-minimal">
            <h3 id="modalTitle">បន្ថែមអ្នកប្រើប្រាស់ថ្មី</h3>
            <button class="modal-close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body-minimal">
            <form id="userForm" onsubmit="return false;">
                <input type="hidden" id="userId" value="">
                <div class="form-group-minimal">
                    <label>ឈ្មោះពេញ <span class="required">*</span></label>
                    <input type="text" id="userFullName" placeholder="បញ្ចូលឈ្មោះពេញ" required>
                </div>
                <div class="form-group-minimal">
                    <label>អាសយដ្ឋានអ៊ីមែល <span class="required">*</span></label>
                    <input type="email" id="userEmail" placeholder="បញ្ចូលអាសយដ្ឋានអ៊ីមែល" required>
                </div>
                <div class="form-group-minimal">
                    <label>ពាក្យសម្ងាត់ <span class="required" id="passwordRequired">*</span></label>
                    <input type="password" id="userPassword" placeholder="បញ្ចូលពាក្យសម្ងាត់">
                    <div class="form-tip-minimal" id="passwordTip">
                        <i class="fas fa-info-circle"></i>
                        <span id="passwordTipText">តម្រូវឱ្យមានពាក្យសម្ងាត់សម្រាប់អ្នកប្រើប្រាស់ថ្មី</span>
                    </div>
                </div>
                <div class="form-group-minimal">
                    <label>តួនាទី <span class="required">*</span></label>
                    <select id="userRole" required>
                        <option value="admin">អ្នកគ្រប់គ្រង</option>
                        <option value="cashier">អ្នកគិតលុយ</option>
                    </select>
                </div>
                <div class="form-group-minimal">
                    <label>លេខទូរស័ព្ទ</label>
                    <input type="tel" id="userPhone" placeholder="បញ្ចូលលេខទូរស័ព្ទ">
                </div>
                <div class="form-group-minimal">
                    <label>អាសយដ្ឋាន</label>
                    <textarea id="userAddress" placeholder="បញ្ចូលអាសយដ្ឋានពេញលេញ"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer-minimal">
            <button class="btn-secondary-minimal" onclick="closeModal()">បោះបង់</button>
            <button class="btn-primary-minimal-modal" id="saveUserBtn">រក្សាទុក</button>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header-minimal">
            <h3>លុបអ្នកប្រើប្រាស់</h3>
            <button class="modal-close-btn" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body-minimal">
            <p id="deleteMessageText" style="margin-bottom: 16px;">តើអ្នកចង់លុបអ្នកប្រើប្រាស់នេះ?</p>
            <div class="warning-box-minimal">
                <i class="fas fa-exclamation-triangle"></i>
                <span>សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។ ទិន្នន័យអ្នកប្រើប្រាស់ទាំងអស់នឹងត្រូវដកចេញជាអចិន្ត្រៃយ៍។</span>
            </div>
        </div>
        <div class="modal-footer-minimal">
            <button class="btn-secondary-minimal" onclick="closeDeleteModal()">បោះបង់</button>
            <button class="btn-danger-minimal" id="confirmDeleteBtn">លុបជាអចិន្ត្រៃយ៍</button>
        </div>
    </div>
</div>

<script>
    let currentDeleteId = null;
    let searchTimeout;

    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.style.background = isError ? '#ef4444' : 'var(--gradient-start)';
        toast.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100px)';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    async function refreshTable() {
        const searchValue = document.getElementById('searchInput').value;
        const formData = new URLSearchParams();
        formData.append('ajax_fetch_users', true);
        if (searchValue) formData.append('search', searchValue);
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const html = await resp.text();
            document.getElementById('usersContainer').innerHTML = html;
        } catch(e) {
            showToast('មិនអាចផ្ទុកទិន្នន័យឡើងវិញបានទេ', true);
        }
    }

    function openAddModal() {
        document.getElementById('userId').value = '';
        document.getElementById('userFullName').value = '';
        document.getElementById('userEmail').value = '';
        document.getElementById('userPassword').value = '';
        document.getElementById('userPhone').value = '';
        document.getElementById('userAddress').value = '';
        document.getElementById('userRole').value = 'cashier';
        document.getElementById('modalTitle').innerText = 'បន្ថែមអ្នកប្រើប្រាស់ថ្មី';
        document.getElementById('passwordRequired').style.display = 'inline';
        document.getElementById('passwordTipText').innerHTML = 'តម្រូវឱ្យមានពាក្យសម្ងាត់សម្រាប់អ្នកប្រើប្រាស់ថ្មី';
        document.getElementById('userPassword').required = true;
        document.getElementById('userPassword').placeholder = 'បញ្ចូលពាក្យសម្ងាត់';
        document.getElementById('userModal').style.display = 'flex';
        
        setTimeout(() => {
            document.getElementById('userFullName').focus();
        }, 100);
    }

    async function editUser(id) {
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ ajax_get_user: true, id: id })
            });
            const user = await resp.json();
            
            if (user) {
                document.getElementById('userId').value = user.id;
                document.getElementById('userFullName').value = user.full_name;
                document.getElementById('userEmail').value = user.email;
                document.getElementById('userPassword').value = '';
                document.getElementById('userPhone').value = user.phone || '';
                document.getElementById('userAddress').value = user.address || '';
                document.getElementById('userRole').value = user.role;
                document.getElementById('modalTitle').innerText = 'កែប្រែអ្នកប្រើប្រាស់';
                document.getElementById('passwordRequired').style.display = 'none';
                document.getElementById('passwordTipText').innerHTML = 'ទុកចន្លោះទទេដើម្បីរក្សាពាក្យសម្ងាត់បច្ចុប្បន្ន';
                document.getElementById('userPassword').required = false;
                document.getElementById('userPassword').placeholder = 'ទុកចន្លោះទទេដើម្បីរក្សាបច្ចុប្បន្ន';
                document.getElementById('userModal').style.display = 'flex';
            }
        } catch(e) {
            showToast('មិនអាចផ្ទុកទិន្នន័យអ្នកប្រើប្រាស់បានទេ', true);
        }
    }

    async function saveUser() {
        const id = document.getElementById('userId').value;
        const full_name = document.getElementById('userFullName').value.trim();
        const email = document.getElementById('userEmail').value.trim();
        const password = document.getElementById('userPassword').value;
        const role = document.getElementById('userRole').value;
        const phone = document.getElementById('userPhone').value.trim();
        const address = document.getElementById('userAddress').value.trim();
        
        if (!full_name || !email || !role) {
            showToast('សូមបំពេញឈ្មោះ អ៊ីមែល និងតួនាទី', true);
            return;
        }
        
        if (!id && !password) {
            showToast('សូមបញ្ចូលពាក្យសម្ងាត់សម្រាប់អ្នកប្រើប្រាស់ថ្មី', true);
            document.getElementById('userPassword').focus();
            return;
        }
        
        const action = id ? 'ajax_update_user' : 'ajax_add_user';
        const payload = { [action]: true, full_name: full_name, email: email, role: role, phone: phone, address: address };
        if (id) payload.id = id;
        if (password) payload.password = password;
        
        const btn = document.getElementById('saveUserBtn');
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
            
            if (data.success) {
                showToast(data.message);
                refreshTable();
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

    function deleteUser(id, name) {
        currentDeleteId = id;
        const msgElem = document.getElementById('deleteMessageText');
        msgElem.innerHTML = `តើអ្នកពិតជាចង់លុបអ្នកប្រើប្រាស់ "<strong>${escapeHtml(name)}</strong>" មែនទេ?`;
        document.getElementById('deleteModal').style.display = 'flex';
    }

    async function confirmDeleteAction() {
        if (!currentDeleteId) return;
        
        const btn = document.getElementById('confirmDeleteBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> កំពុងលុប...';
        btn.disabled = true;
        
        try {
            const resp = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ ajax_delete_user: true, id: currentDeleteId })
            });
            const data = await resp.json();
            
            if (data.success) {
                showToast(data.message);
                refreshTable();
                closeDeleteModal();
            } else {
                showToast(data.message || 'មិនអាចលុបអ្នកប្រើប្រាស់បានទេ', true);
            }
        } catch(e) {
            showToast('កំហុសពេលលុប។ សូមព្យាយាមម្តងទៀត។', true);
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
            currentDeleteId = null;
        }
    }

    function clearSearch() {
        document.getElementById('searchInput').value = '';
        refreshTable();
        const url = new URL(window.location.href);
        url.searchParams.delete('search');
        window.history.pushState({}, '', url);
    }

    function closeModal() {
        document.getElementById('userModal').style.display = 'none';
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        currentDeleteId = null;
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // Theme toggle functionality
    function initThemeToggle() {
        const themeToggle = document.getElementById('themeTogglePage');
        const body = document.body;
        
        let currentTheme = body.getAttribute('data-theme') || 'light';
        
        function updateTheme(theme) {
            body.setAttribute('data-theme', theme);
            
            const icon = themeToggle.querySelector('i');
            const text = themeToggle.querySelector('span');
            
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
                text.textContent = 'ភ្លឺ';
            } else {
                icon.className = 'fas fa-moon';
                text.textContent = 'ងងឹត';
            }
            
            const expiryDate = new Date();
            expiryDate.setDate(expiryDate.getDate() + 30);
            document.cookie = `admin_theme=${theme}; expires=${expiryDate.toUTCString()}; path=/`;
            
            window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
        }
        
        themeToggle.addEventListener('click', function() {
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            currentTheme = newTheme;
            updateTheme(newTheme);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    refreshTable();
                }, 500);
            });
        }
        
        document.getElementById('saveUserBtn')?.addEventListener('click', saveUser);
        document.getElementById('confirmDeleteBtn')?.addEventListener('click', confirmDeleteAction);
        
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeModal();
                closeDeleteModal();
            }
        });
        
        const modals = ['userModal', 'deleteModal'];
        modals.forEach(modalId => {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        if (modalId === 'userModal') closeModal();
                        if (modalId === 'deleteModal') closeDeleteModal();
                    }
                });
            }
        });
        
        initThemeToggle();
    });
</script>
</body>
</html>