<?php
include("../database/db.php");
session_start();

// Redirect to login if not logged in as CASHIER
if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../cashier/login.php");
    exit;
}

// Fetch Site Settings for Receipt (including logo)
$site_settings = [];
$settings_query = "SELECT site_name, site_phone, site_address, logo FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
if ($settings_result && $settings_result->num_rows > 0) {
    $site_settings = $settings_result->fetch_assoc();
} else {
    // Fallback defaults if settings table is empty
    $site_settings = [
        'site_name' => 'Foodie Express',
        'site_phone' => '096 244 0903',
        'site_address' => 'Phnom Penh, Cambodia',
        'logo' => null
    ];
}

// Also fetch from admin_settings for logo path consistency
$admin_settings_query = "SELECT site_name, logo FROM admin_settings WHERE id = 1";
$admin_result = $conn->query($admin_settings_query);
if ($admin_result && $admin_result->num_rows > 0) {
    $admin_row = $admin_result->fetch_assoc();
    if (!empty($admin_row['logo'])) {
        $site_settings['logo'] = $admin_row['logo'];
    }
    if (!empty($admin_row['site_name'])) {
        $site_settings['site_name'] = $admin_row['site_name'];
    }
}

/* ===== FILTERS ===== */
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

/* ===== HANDLE STATUS UPDATE ===== */
$update_message = '';
$update_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $order_id = intval($_POST['order_id'] ?? 0);
        $new_status = $_POST['status'] ?? '';
        $allowed_statuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];
        
        if ($order_id > 0 && in_array($new_status, $allowed_statuses)) {
            $update_sql = "UPDATE orders SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            if ($stmt) {
                $stmt->bind_param("si", $new_status, $order_id);
                if ($stmt->execute()) {
                    $update_message = "បានកែប្រែស្ថានភាពការបញ្ជាទិញដោយជោគជ័យ!";
                } else {
                    $update_error = "កំហុសទិន្នន័យ: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $update_error = "ការរៀបចំបរាជ័យ: " . $conn->error;
            }
        } else {
            $update_error = "លេខសម្គាល់ការបញ្ជាទិញ ឬស្ថានភាពមិនត្រឹមត្រូវ។";
        }
    }
    
    /* ===== HANDLE DELETE ORDER ===== */
    if ($_POST['action'] === 'delete_order') {
        $order_id = intval($_POST['order_id'] ?? 0);
        
        if ($order_id > 0) {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // First delete order items
                $delete_items_sql = "DELETE FROM order_items WHERE order_id = ?";
                $stmt_items = $conn->prepare($delete_items_sql);
                if (!$stmt_items) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $stmt_items->bind_param("i", $order_id);
                if (!$stmt_items->execute()) {
                    throw new Exception("Failed to delete order items: " . $stmt_items->error);
                }
                $stmt_items->close();
                
                // Then delete the order
                $delete_order_sql = "DELETE FROM orders WHERE id = ?";
                $stmt_order = $conn->prepare($delete_order_sql);
                if (!$stmt_order) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $stmt_order->bind_param("i", $order_id);
                if (!$stmt_order->execute()) {
                    throw new Exception("Failed to delete order: " . $stmt_order->error);
                }
                $stmt_order->close();
                
                // Commit transaction
                $conn->commit();
                $update_message = "បានលុបការបញ្ជាទិញដោយជោគជ័យ!";
                
            } catch (Exception $e) {
                $conn->rollback();
                $update_error = "កំហុសក្នុងការលុប: " . $e->getMessage();
            }
        } else {
            $update_error = "លេខសម្គាល់ការបញ្ជាទិញមិនត្រឹមត្រូវ។";
        }
    }
}

/* ===== GET ORDER DETAILS (AJAX-like via POST) ===== */
$order_details = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_details') {
    $order_id = intval($_POST['order_id'] ?? 0);
    
    if ($order_id > 0) {
        $order_sql = "
            SELECT 
                o.*,
                u.name as customer_name,
                u.email as customer_email,
                u.phone as customer_phone,
                u.address as customer_address
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.id = ?
        ";
        
        $stmt = $conn->prepare($order_sql);
        if ($stmt) {
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $order_result = $stmt->get_result();
            
            if ($order_result && $order_result->num_rows > 0) {
                $order_details = $order_result->fetch_assoc();
                
                $items_sql = "
                    SELECT 
                        oi.*,
                        f.name as food_name,
                        f.image
                    FROM order_items oi
                    LEFT JOIN foods f ON oi.food_id = f.id
                    WHERE oi.order_id = ?
                ";
                
                $stmt2 = $conn->prepare($items_sql);
                if ($stmt2) {
                    $stmt2->bind_param("i", $order_id);
                    $stmt2->execute();
                    $items_result = $stmt2->get_result();
                    
                    $items = [];
                    if ($items_result) {
                        while ($item = $items_result->fetch_assoc()) {
                            // Calculate total if not stored
                            if (!isset($item['total']) || $item['total'] == 0) {
                                $item['total'] = $item['price'] * $item['quantity'];
                            }
                            $items[] = $item;
                        }
                    }
                    $order_details['items'] = $items;
                    $stmt2->close();
                }
                
                // Use final_total if available, otherwise calculate
                $order_details['final_total'] = floatval($order_details['final_total'] ?? 0);
                if ($order_details['final_total'] == 0) {
                    $order_details['final_total'] = floatval($order_details['total'] ?? 0) + floatval($order_details['delivery_fee'] ?? 0);
                }
            }
            $stmt->close();
        }
    }
    
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        if ($order_details) {
            echo json_encode(['success' => true, 'order' => $order_details]);
        } else {
            echo json_encode(['success' => false, 'message' => 'រកមិនឃើញការបញ្ជាទិញ']);
        }
        exit;
    }
}

/* ===== BUILD ORDER LIST QUERY ===== */
$sql = "
    SELECT 
        o.id as order_id,
        o.user_id,
        o.total,
        o.delivery_fee,
        o.final_total,
        o.status,
        o.payment_method,
        o.address,
        o.notes,
        o.transaction_image,
        o.created_at as order_date,
        u.name as user_name,
        u.email as user_email,
        u.phone,
        COUNT(oi.id) as item_count,
        SUM(oi.quantity) as total_items
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE 1=1
";

$params = [];
$types = "";

if (!empty($status_filter)) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR o.id LIKE ? OR u.phone LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

if (!empty($date_from)) {
    $sql .= " AND DATE(o.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $sql .= " AND DATE(o.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$sql .= " GROUP BY o.id ORDER BY o.created_at DESC";

$orders = null;
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $orders = $stmt->get_result();
        $stmt->close();
    } else {
        $orders = $conn->query($sql);
    }
} else {
    $orders = $conn->query($sql);
}

/* ===== GET STATISTICS ===== */
$stats_sql = "
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_orders,
        SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END) as processing_orders,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_orders,
        SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
        SUM(final_total) as total_revenue,
        AVG(final_total) as avg_order_value
    FROM orders
    WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result ? $stats_result->fetch_assoc() : [
    'total_orders' => 0, 
    'pending_orders' => 0, 
    'processing_orders' => 0, 
    'completed_orders' => 0, 
    'cancelled_orders' => 0, 
    'total_revenue' => 0, 
    'avg_order_value' => 0
];

// Get theme from cookie or set default
$current_theme = isset($_COOKIE['cashier_theme']) ? $_COOKIE['cashier_theme'] : 'light';
$site_name = 'Foodie Express';

// Status translations for Khmer
$status_khmer = [
    'Pending' => 'កំពុងរង់ចាំ',
    'Processing' => 'កំពុងដំណើរការ',
    'Completed' => 'បានបញ្ចប់',
    'Cancelled' => 'បានបោះបង់'
];
?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>គ្រប់គ្រងការបញ្ជាទិញ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Moul&family=Battambang:wght@300;400;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    /* ===== THEME VARIABLES - CASHIER PINK THEME ===== */
    :root {
        --body-bg-start: #fdf2f8;
        --body-bg-end: #fce7f3;
        --card-bg: #ffffff;
        --card-border: 1px solid rgba(219, 39, 119, 0.15);
        --card-hover-shadow: 0 8px 30px rgba(219, 39, 119, 0.1);
        --card-hover-border: rgba(219, 39, 119, 0.3);
        --text-primary: #831843;
        --text-secondary: #db2777;
        --text-muted: #9d6b7e;
        
        --primary: #db2777;
        --primary-light: #ec4899;
        --primary-dark: #be185d;
        --secondary: #f472b6;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --info: #3b82f6;
        
        --bg-primary: #fdf2f8;
        --bg-secondary: #ffffff;
        --border-color: #fce7f3;
        --stat-bg: #ffffff;
        --input-bg: #ffffff;
        --input-border: #fce7f3;
        --modal-bg: #ffffff;
        --table-header-bg: #fdf2f8;
        --table-row-hover: #fdf2f8;
        --table-border: #fce7f3;
        --btn-secondary-bg: #fdf2f8;
        --btn-secondary-hover: #fce7f3;
        --chart-grid-color: #fce7f3;
        
        --status-pending-bg: #fef3c7;
        --status-pending-text: #d97706;
        --status-processing-bg: #fce7f3;
        --status-processing-text: #db2777;
        --status-completed-bg: #d1fae5;
        --status-completed-text: #059669;
        --status-cancelled-bg: #fee2e2;
        --status-cancelled-text: #dc2626;
        
        --scrollbar-track: #fce7f3;
        --scrollbar-thumb: #db2777;
        --scrollbar-thumb-hover: #ec4899;
    }

    /* Dark Theme - Cashier Dark */
    [data-theme="dark"] {
        --body-bg-start: #1a0c17;
        --body-bg-end: #2d1b2c;
        --card-bg: #2d1b2c;
        --card-border: 1px solid rgba(236, 72, 153, 0.25);
        --card-hover-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        --card-hover-border: rgba(236, 72, 153, 0.4);
        --text-primary: #fdf2f8;
        --text-secondary: #f472b6;
        --text-muted: #9a6b82;
        
        --primary: #ec4899;
        --primary-light: #f472b6;
        --primary-dark: #db2777;
        
        --bg-primary: #1a0c17;
        --bg-secondary: #2d1b2c;
        --border-color: rgba(236, 72, 153, 0.2);
        --stat-bg: #2d1b2c;
        --input-bg: #2d1b2c;
        --input-border: rgba(236, 72, 153, 0.3);
        --modal-bg: #2d1b2c;
        --table-header-bg: rgba(236, 72, 153, 0.15);
        --table-row-hover: rgba(236, 72, 153, 0.08);
        --table-border: rgba(236, 72, 153, 0.15);
        --btn-secondary-bg: #3d2438;
        --btn-secondary-hover: #4a2c42;
        --chart-grid-color: rgba(236, 72, 153, 0.2);
        
        --status-pending-bg: rgba(245, 158, 11, 0.2);
        --status-pending-text: #fbbf24;
        --status-processing-bg: rgba(236, 72, 153, 0.2);
        --status-processing-text: #f472b6;
        --status-completed-bg: rgba(16, 185, 129, 0.2);
        --status-completed-text: #34d399;
        --status-cancelled-bg: rgba(239, 68, 68, 0.2);
        --status-cancelled-text: #f87171;
        
        --scrollbar-track: #3d2438;
        --scrollbar-thumb: #db2777;
        --scrollbar-thumb-hover: #ec4899;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Battambang', 'Inter', 'Khmer OS', 'Khmer UI', 'Moul', sans-serif;
        background: linear-gradient(135deg, var(--body-bg-start) 0%, var(--body-bg-end) 100%);
        transition: background 0.3s ease;
        color: var(--text-primary);
        overflow-x: hidden;
    }

    /* Khmer font for headings */
    h1, h2, h3, .stat-label, .table-title, .modal-header h3, .customer-name {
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
        transition: all 0.3s ease;
    }

    @media (max-width: 992px) {
        .main-content {
            margin-left: 0;
            padding: 24px 20px;
        }
    }

    /* ===== HEADER SECTION ===== */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 32px;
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
        font-size: 14px;
        font-weight: 500;
        transition: color 0.3s ease;
    }

    /* ===== STATS CARDS ===== */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 32px;
    }

    .stat-card {
        background: var(--stat-bg);
        border-radius: 20px;
        padding: 24px;
        border: var(--card-border);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        position: relative;
        overflow: hidden;
        animation: fadeInUp 0.5s ease backwards;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, #db2777, #ec4899, #f472b6);
        transform: scaleX(0);
        transition: transform 0.4s ease;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--card-hover-shadow);
        border-color: var(--card-hover-border);
    }

    .stat-card:hover::before {
        transform: scaleX(1);
    }

    .stat-card:nth-child(1) { animation-delay: 0.05s; }
    .stat-card:nth-child(2) { animation-delay: 0.1s; }
    .stat-card:nth-child(3) { animation-delay: 0.15s; }
    .stat-card:nth-child(4) { animation-delay: 0.2s; }
    .stat-card:nth-child(5) { animation-delay: 0.25s; }
    .stat-card:nth-child(6) { animation-delay: 0.3s; }

    .stat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
    }

    .stat-icon {
        width: 52px;
        height: 52px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);
        color: #db2777;
    }

    [data-theme="dark"] .stat-icon {
        background: linear-gradient(135deg, rgba(236, 72, 153, 0.15) 0%, rgba(244, 114, 182, 0.1) 100%);
    }

    .stat-value {
        font-size: 34px;
        font-weight: 800;
        color: var(--text-primary);
        line-height: 1.2;
    }

    .stat-label {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: var(--text-muted);
    }

    /* ===== FILTERS SECTION ===== */
    .filters-card {
        background: var(--bg-secondary);
        border-radius: 28px;
        padding: 24px;
        margin-bottom: 24px;
        border: var(--card-border);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        transition: all 0.3s ease;
        animation: fadeInUp 0.5s ease 0.35s backwards;
    }

    .filters-card:hover {
        box-shadow: var(--card-hover-shadow);
        border-color: var(--card-hover-border);
    }

    .filters-form {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        align-items: flex-end;
    }

    .filter-group {
        flex: 1;
        min-width: 180px;
    }

    .filter-group label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-secondary);
        margin-bottom: 8px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .filter-input {
        position: relative;
    }

    .filter-input i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #db2777;
        font-size: 1rem;
    }

    .filter-input input,
    .filter-input select {
        width: 100%;
        padding: 12px 16px 12px 42px;
        border: 2px solid var(--input-border);
        border-radius: 14px;
        font-size: 0.95rem;
        font-family: 'Battambang', 'Inter', sans-serif;
        background: var(--input-bg);
        color: var(--text-primary);
        transition: all 0.2s;
    }

    .filter-input input:focus,
    .filter-input select:focus {
        outline: none;
        border-color: #db2777;
        box-shadow: 0 0 0 3px rgba(219, 39, 119, 0.1);
    }

    .filter-actions {
        display: flex;
        gap: 12px;
    }

    /* ===== BUTTONS ===== */
    .btn {
        padding: 12px 24px;
        border-radius: 14px;
        font-weight: 600;
        font-size: 0.95rem;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    .btn-primary {
        background: linear-gradient(135deg, #db2777, #ec4899);
        color: white;
        box-shadow: 0 4px 12px rgba(219, 39, 119, 0.2);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(219, 39, 119, 0.3);
    }

    .btn-secondary {
        background: var(--btn-secondary-bg);
        color: var(--text-primary);
    }

    .btn-secondary:hover {
        background: var(--btn-secondary-hover);
    }

    .btn-outline {
        background: transparent;
        border: 2px solid var(--border-color);
        color: var(--text-secondary);
    }

    .btn-outline:hover {
        border-color: #db2777;
        color: #db2777;
    }
    
    .btn-danger {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
    }
    
    .btn-danger:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3);
    }

    /* ===== TABLE CARD ===== */
    .table-card {
        background: var(--bg-secondary);
        border-radius: 28px;
        border: var(--card-border);
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        transition: all 0.3s ease;
        animation: fadeInUp 0.5s ease 0.45s backwards;
    }

    .table-card:hover {
        box-shadow: var(--card-hover-shadow);
        border-color: var(--card-hover-border);
    }

    .table-header {
        padding: 20px 24px;
        border-bottom: 1px solid var(--table-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .table-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .table-title i {
        color: #db2777;
    }

    .table-actions {
        display: flex;
        gap: 12px;
    }

    .table-container {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        background: var(--table-header-bg);
        padding: 14px 20px;
        text-align: left;
        font-weight: 600;
        font-size: 12px;
        color: #db2777;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--table-border);
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    td {
        padding: 16px 20px;
        border-bottom: 1px solid var(--table-border);
        color: var(--text-primary);
        font-size: 14px;
        font-family: 'Battambang', 'Inter', sans-serif;
    }

    tbody tr {
        transition: all 0.2s ease;
        cursor: pointer;
    }

    tbody tr:hover {
        background: var(--table-row-hover);
    }
    
    /* Transaction Image Styles */
    .transaction-image-preview {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        object-fit: cover;
        cursor: pointer;
        border: 1px solid var(--border-color);
        transition: transform 0.2s;
    }
    
    .transaction-image-preview:hover {
        transform: scale(1.1);
    }
    
    .transaction-image-detail {
        max-width: 200px;
        max-height: 200px;
        border-radius: 12px;
        cursor: pointer;
        border: 1px solid var(--border-color);
        transition: transform 0.2s;
    }
    
    .transaction-image-detail:hover {
        transform: scale(1.02);
    }
    
    /* Action buttons in table row */
    .row-actions {
        display: flex;
        gap: 8px;
    }
    
    .row-action-btn {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }
    
    .row-action-btn.delete-btn {
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
    }
    
    .row-action-btn.delete-btn:hover {
        background: #ef4444;
        color: white;
        transform: scale(1.05);
    }
    
    .row-action-btn.view-btn {
        background: rgba(219, 39, 119, 0.1);
        color: #db2777;
    }
    
    .row-action-btn.view-btn:hover {
        background: #db2777;
        color: white;
        transform: scale(1.05);
    }
    
    .row-action-btn.edit-btn {
        background: rgba(219, 39, 119, 0.1);
        color: #db2777;
    }
    
    .row-action-btn.edit-btn:hover {
        background: #db2777;
        color: white;
        transform: scale(1.05);
    }

    /* ===== STATUS BADGES ===== */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        text-transform: capitalize;
    }

    .status-pending {
        background: var(--status-pending-bg);
        color: var(--status-pending-text);
    }

    .status-processing {
        background: var(--status-processing-bg);
        color: var(--status-processing-text);
    }

    .status-completed {
        background: var(--status-completed-bg);
        color: var(--status-completed-text);
    }

    .status-cancelled {
        background: var(--status-cancelled-bg);
        color: var(--status-cancelled-text);
    }

    /* ===== MODAL STYLES WITH STICKY FOOTER ===== */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(8px);
        z-index: 10000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .modal-container {
        background: var(--modal-bg);
        border-radius: 28px;
        width: 100%;
        max-width: 800px;
        height: 90vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: slideUp 0.3s ease;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        border: var(--card-border);
    }

    .modal-header {
        padding: 24px;
        background: linear-gradient(135deg, #db2777, #ec4899);
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-shrink: 0;
    }

    .modal-header h3 {
        font-size: 1.25rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .modal-close {
        width: 32px;
        height: 32px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        font-size: 20px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }

    .modal-close:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: rotate(90deg);
    }

    .modal-body {
        padding: 24px;
        flex: 1;
        overflow-y: auto;
        min-height: 0;
    }

    .modal-footer {
        padding: 20px 24px;
        background: var(--bg-primary);
        border-top: 1px solid var(--border-color);
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        flex-shrink: 0;
        position: sticky;
        bottom: 0;
        z-index: 10;
    }

    /* Full Image Modal - different sizing */
    .full-image-modal {
        max-width: 600px;
        height: auto;
        max-height: 90vh;
    }
    
    .full-image-modal .modal-body {
        text-align: center;
        padding: 20px;
    }
    
    .full-image {
        max-width: 100%;
        max-height: 500px;
        border-radius: 12px;
    }

    /* Status Update Modal - smaller */
    #statusUpdateModal .modal-container {
        max-width: 450px;
        height: auto;
        max-height: 90vh;
    }

    /* ===== ORDER DETAILS ===== */
    .order-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .info-item {
        display: flex;
        gap: 12px;
        align-items: flex-start;
    }

    .info-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #db2777;
        flex-shrink: 0;
    }

    [data-theme="dark"] .info-icon {
        background: linear-gradient(135deg, rgba(236, 72, 153, 0.15) 0%, rgba(244, 114, 182, 0.1) 100%);
    }

    .info-content {
        flex: 1;
    }

    .info-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-muted);
        margin-bottom: 4px;
    }

    .info-value {
        font-weight: 600;
        color: var(--text-primary);
        word-break: break-word;
        font-size: 14px;
    }
    
    .badge-option {
        display: inline-block;
        background: rgba(219, 39, 119, 0.1);
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 11px;
        margin-right: 6px;
        margin-top: 4px;
    }
    
    .item-options {
        margin-top: 6px;
    }

    .order-items {
        margin-top: 24px;
    }

    .order-items h4 {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .order-items h4 i {
        color: #db2777;
    }

    .order-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px;
        background: var(--bg-primary);
        border-radius: 16px;
        margin-bottom: 12px;
        border: 1px solid var(--border-color);
    }

    .item-image {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        object-fit: cover;
        background: var(--bg-secondary);
    }

    .item-details {
        flex: 1;
    }

    .item-name {
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 4px;
    }

    .item-meta {
        font-size: 13px;
        color: var(--text-muted);
    }

    .item-price {
        font-weight: 700;
        color: #db2777;
        font-size: 1rem;
        min-width: 80px;
        text-align: right;
    }

    .order-total {
        margin-top: 24px;
        padding-top: 16px;
        border-top: 1px solid var(--border-color);
    }

    .total-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        color: var(--text-secondary);
        font-size: 14px;
    }

    .total-row.final {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
    }

    .total-row.final span:last-child {
        color: #db2777;
    }

    /* ===== EMPTY STATE ===== */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-icon {
        width: 100px;
        height: 100px;
        margin: 0 auto 24px;
        background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);
        border-radius: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: #db2777;
    }

    .empty-state h3 {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 8px;
    }

    .empty-state p {
        color: var(--text-muted);
        margin-bottom: 20px;
    }

    /* ===== TOAST MESSAGES ===== */
    .toast {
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

    .toast-success {
        background: linear-gradient(135deg, #db2777, #ec4899);
    }

    .toast-error {
        background: linear-gradient(135deg, #ef4444, #dc2626);
    }

    /* ===== LOADING SPINNER ===== */
    .spinner {
        width: 48px;
        height: 48px;
        border: 3px solid rgba(219, 39, 119, 0.1);
        border-radius: 50%;
        border-top-color: #db2777;
        animation: spin 0.8s linear infinite;
        margin: 0 auto;
    }

    /* ===== ANIMATIONS ===== */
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

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(100%);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }

        .filters-form {
            flex-direction: column;
        }

        .filter-group {
            width: 100%;
        }

        .filter-actions {
            width: 100%;
        }

        .filter-actions .btn {
            flex: 1;
            justify-content: center;
        }

        .table-header {
            flex-direction: column;
            align-items: stretch;
        }

        .table-actions {
            flex-direction: column;
        }

        .table-actions .btn {
            justify-content: center;
        }

        th, td {
            padding: 12px;
            font-size: 13px;
        }

        .modal-container {
            max-width: 100%;
            margin: 20px;
            height: 85vh;
        }
        
        .row-actions {
            flex-direction: column;
            gap: 5px;
        }
        
        .modal-footer {
            padding: 16px 20px;
            flex-wrap: wrap;
        }
        
        .modal-footer .btn {
            flex: 1;
            justify-content: center;
        }
        
        .order-info-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
        
        .order-item {
            flex-wrap: wrap;
        }
        
        .item-price {
            width: 100%;
            text-align: left;
            margin-top: 8px;
        }
    }

    /* Print Styles for Receipt */
    @media print {
        body * {
            visibility: hidden;
        }
        #receiptPrintArea, #receiptPrintArea * {
            visibility: visible;
        }
        #receiptPrintArea {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            background: white;
            padding: 20px;
            font-family: monospace;
            color: black;
        }
        .no-print {
            display: none;
        }
        .modal-overlay,
        .modal-footer,
        .modal-close,
        .print-hide {
            display: none !important;
        }
    }

    /* Receipt specific styles */
    .receipt-container {
        font-family: 'Courier New', 'SF Mono', monospace;
        padding: 20px;
        max-width: 400px;
        margin: 0 auto;
        background: white;
        color: black;
    }
    .receipt-header {
        text-align: center;
        border-bottom: 1px dashed #ccc;
        padding-bottom: 10px;
        margin-bottom: 15px;
    }
    .receipt-logo {
        max-width: 80px;
        max-height: 80px;
        margin-bottom: 8px;
        border-radius: 12px;
    }
    .receipt-header h2 {
        margin: 0;
        font-size: 18px;
    }
    .receipt-header p {
        margin: 5px 0;
        font-size: 11px;
    }
    .receipt-info {
        margin-bottom: 15px;
        font-size: 11px;
    }
    .receipt-info p {
        margin: 3px 0;
    }
    .receipt-items {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
        margin-bottom: 15px;
    }
    .receipt-items th,
    .receipt-items td {
        text-align: left;
        padding: 4px 0;
        border-bottom: 1px dotted #ccc;
    }
    .receipt-items th {
        border-bottom: 1px solid #000;
    }
    .receipt-items td:last-child,
    .receipt-items th:last-child {
        text-align: right;
    }
    .receipt-total {
        text-align: right;
        border-top: 1px dashed #ccc;
        padding-top: 10px;
        margin-top: 10px;
        font-size: 13px;
        font-weight: bold;
    }
    .receipt-footer {
        text-align: center;
        font-size: 9px;
        margin-top: 15px;
        padding-top: 8px;
        border-top: 1px dashed #ccc;
    }

    /* ===== UTILITY CLASSES ===== */
    .customer-info {
        display: flex;
        flex-direction: column;
    }

    .customer-name {
        font-weight: 600;
        color: var(--text-primary);
    }

    .customer-contact {
        font-size: 13px;
        color: var(--text-muted);
    }

    .order-id {
        font-weight: 700;
        color: #db2777;
    }

    .amount {
        font-weight: 700;
        color: var(--text-primary);
    }

    .flex { display: flex; }
    .items-center { align-items: center; }
    .gap-2 { gap: 8px; }

    /* ===== CUSTOM SCROLLBAR ===== */
    ::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    ::-webkit-scrollbar-track {
        background: var(--scrollbar-track);
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
        background: var(--scrollbar-thumb);
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: var(--scrollbar-thumb-hover);
    }
</style>
</head>
<body data-theme="<?= $current_theme ?>">
<?php include("includes/header.php"); ?>
<div class="admin-wrapper">
    <?php include("includes/sidebar.php"); ?>
    
    <main class="main-content">
        <!-- Toast Messages -->
        <?php if ($update_message): ?>
        <div class="toast toast-success" id="successToast">
            <i class="fas fa-check-circle"></i>
            <span><?= htmlspecialchars($update_message) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($update_error): ?>
        <div class="toast toast-error" id="errorToast">
            <i class="fas fa-exclamation-circle"></i>
            <span><?= htmlspecialchars($update_error) ?></span>
        </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="page-header">
            <div class="header-title">
                <h1><i class="fas fa-bag-shopping"></i> គ្រប់គ្រងការបញ្ជាទិញ</h1>
                <p>តាមដាន និងគ្រប់គ្រងការបញ្ជាទិញរបស់អតិថិជនប្រកបដោយប្រសិទ្ធភាព</p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" onclick="filterByStatus('')">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($stats['total_orders'] ?? 0) ?></div>
                <div class="stat-label">ការបញ្ជាទិញសរុប</div>
            </div>

            <div class="stat-card pending" onclick="filterByStatus('Pending')">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($stats['pending_orders'] ?? 0) ?></div>
                <div class="stat-label">កំពុងរង់ចាំ</div>
            </div>

            <div class="stat-card processing" onclick="filterByStatus('Processing')">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-spinner"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($stats['processing_orders'] ?? 0) ?></div>
                <div class="stat-label">កំពុងដំណើរការ</div>
            </div>

            <div class="stat-card completed" onclick="filterByStatus('Completed')">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($stats['completed_orders'] ?? 0) ?></div>
                <div class="stat-label">បានបញ្ចប់</div>
            </div>

            <div class="stat-card cancelled" onclick="filterByStatus('Cancelled')">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($stats['cancelled_orders'] ?? 0) ?></div>
                <div class="stat-label">បានបោះបង់</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
                <div class="stat-value">$<?= number_format($stats['total_revenue'] ?? 0, 2) ?></div>
                <div class="stat-label">ចំណូលសរុប</div>
            </div>
        </div>

        <!-- Filters Card -->
        <div class="filters-card">
            <form method="GET" id="filterForm" class="filters-form">
                <div class="filter-group">
                    <label>ស្វែងរក</label>
                    <div class="filter-input">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" id="searchInput" placeholder="លេខសម្គាល់, អតិថិជន..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <div class="filter-group">
                    <label>ស្ថានភាព</label>
                    <div class="filter-input">
                        <i class="fas fa-filter"></i>
                        <select name="status" id="statusFilter">
                            <option value="">ទាំងអស់</option>
                            <option value="Pending" <?= $status_filter == 'Pending' ? 'selected' : '' ?>>កំពុងរង់ចាំ</option>
                            <option value="Processing" <?= $status_filter == 'Processing' ? 'selected' : '' ?>>កំពុងដំណើរការ</option>
                            <option value="Completed" <?= $status_filter == 'Completed' ? 'selected' : '' ?>>បានបញ្ចប់</option>
                            <option value="Cancelled" <?= $status_filter == 'Cancelled' ? 'selected' : '' ?>>បានបោះបង់</option>
                        </select>
                    </div>
                </div>

                <div class="filter-group">
                    <label>ចាប់ពីថ្ងៃ</label>
                    <div class="filter-input">
                        <i class="fas fa-calendar"></i>
                        <input type="date" name="date_from" id="dateFromInput" value="<?= htmlspecialchars($date_from) ?>">
                    </div>
                </div>

                <div class="filter-group">
                    <label>ដល់ថ្ងៃ</label>
                    <div class="filter-input">
                        <i class="fas fa-calendar"></i>
                        <input type="date" name="date_to" id="dateToInput" value="<?= htmlspecialchars($date_to) ?>">
                    </div>
                </div>

                <div class="filter-actions">
                    <button type="button" class="btn btn-outline" id="refreshBtn" onclick="refreshOrders()">
                        <i class="fas fa-sync-alt"></i>
                        ផ្ទុកឡើងវិញ
                    </button>
                    <?php if($search || $status_filter || $date_from || $date_to): ?>
                        <button type="button" class="btn btn-outline" onclick="clearFilters()">
                            <i class="fas fa-times"></i>
                            សម្អាត
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="table-card">
            <div class="table-header">
                <h3 class="table-title">
                    <i class="fas fa-list"></i>
                    បញ្ជីការបញ្ជាទិញ
                </h3>
                <div class="table-actions">
                    <button class="btn btn-outline" onclick="window.print()">
                        <i class="fas fa-print"></i>
                        បោះពុម្ព
                    </button>
                    <button class="btn btn-outline" onclick="exportOrders()">
                        <i class="fas fa-download"></i>
                        នាំចេញ CSV
                    </button>
                </div>
            </div>

            <div class="table-container">
                <table id="ordersTable">
                    <thead>
                        <tr>
                            <th>លេខសម្គាល់</th>
                            <th>អតិថិជន</th>
                            <th>ទំនាក់ទំនង</th>
                            <th>មុខម្ហូប</th>
                            <th>សរុប</th>
                            <th>ស្ថានភាព</th>
                            <th>កាលបរិច្ឆេទ</th>
                            <th>ការទូទាត់</th>
                            <th>បង្កាន់ដៃ</th>
                            <th>សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($orders && $orders->num_rows > 0): ?>
                            <?php while($row = $orders->fetch_assoc()): ?>
                                <?php
                                $status_class = match($row['status'] ?? 'Pending') {
                                    'Pending' => 'status-pending',
                                    'Processing' => 'status-processing',
                                    'Completed' => 'status-completed',
                                    'Cancelled' => 'status-cancelled',
                                    default => 'status-pending'
                                };
                                
                                $status_icon = match($row['status'] ?? 'Pending') {
                                    'Pending' => 'fa-clock',
                                    'Processing' => 'fa-spinner',
                                    'Completed' => 'fa-check-circle',
                                    'Cancelled' => 'fa-times-circle',
                                    default => 'fa-clock'
                                };
                                
                                $customer_name = $row['user_name'] ?? 'ភ្ញៀវ';
                                $customer_contact = $row['phone'] ?? $row['user_email'] ?? 'N/A';
                                $status_khmer_text = $status_khmer[$row['status'] ?? 'Pending'] ?? $row['status'];
                                $has_transaction_image = !empty($row['transaction_image']);
                                $display_total = $row['final_total'] ?? $row['total'] ?? 0;
                                ?>
                                <tr>
                                    <td>
                                        <span class="order-id">#<?= $row['order_id'] ?></span>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <span class="customer-name"><?= htmlspecialchars($customer_name) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="customer-contact"><?= htmlspecialchars($customer_contact) ?></span>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-box" style="color: #db2777;"></i>
                                            <span><?= $row['total_items'] ?? 0 ?> មុខ</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="amount">$<?= number_format($display_total, 2) ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $status_class ?>">
                                            <i class="fas <?= $status_icon ?>"></i>
                                            <?= $status_khmer_text ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div><?= date("d/m/Y", strtotime($row['order_date'])) ?></div>
                                        <small style="color: var(--text-muted);"><?= date("h:i A", strtotime($row['order_date'])) ?></small>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <i class="fas <?= ($row['payment_method'] ?? 'សាច់ប្រាក់') == 'សាច់ប្រាក់' ? 'fa-money-bill' : 'fa-credit-card' ?>"></i>
                                            <span><?= htmlspecialchars($row['payment_method'] ?? 'សាច់ប្រាក់') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($has_transaction_image): ?>
                                            <img src="../uploads/transactions/<?= htmlspecialchars($row['transaction_image']) ?>" 
                                                 class="transaction-image-preview" 
                                                 onclick="event.stopPropagation(); viewFullImage('../uploads/transactions/<?= htmlspecialchars($row['transaction_image']) ?>')"
                                                 alt="Transaction Receipt"
                                                 onerror="this.style.display='none'">
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 12px;">គ្មានរូបភាព</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <button class="row-action-btn view-btn" onclick="event.stopPropagation(); viewOrderDetails(<?= $row['order_id'] ?>)" title="មើលព័ត៌មានលម្អិត">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="row-action-btn edit-btn" onclick="event.stopPropagation(); openStatusUpdateModal(<?= $row['order_id'] ?>)" title="កែប្រែស្ថានភាព">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="row-action-btn delete-btn" onclick="event.stopPropagation(); confirmDeleteOrder(<?= $row['order_id'] ?>)" title="លុបការបញ្ជាទិញ">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10">
                                    <div class="empty-state">
                                        <div class="empty-icon">
                                            <i class="fas fa-inbox"></i>
                                        </div>
                                        <h3>រកមិនឃើញការបញ្ជាទិញ</h3>
                                        <p><?= ($search || $status_filter || $date_from || $date_to) ? "រកមិនឃើញការបញ្ជាទិញដែលត្រូវនឹងលក្ខខណ្ឌស្វែងរករបស់អ្នក។" : "មិនទាន់មានការបញ្ជាទិញនៅឡើយទេ។" ?></p>
                                        <?php if($search || $status_filter || $date_from || $date_to): ?>
                                            <a href="orders.php" class="btn btn-primary">
                                                <i class="fas fa-times"></i>
                                                សម្អាតតម្រង
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                 </div>
                                 </td>
                             </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Order Details Modal with Sticky Footer -->
<div id="orderModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h3><i class="fas fa-receipt"></i> ព័ត៌មានលម្អិតការបញ្ជាទិញ</h3>
            <button class="modal-close" onclick="closeOrderModal()">&times;</button>
        </div>
        <div class="modal-body" id="orderModalBody">
            <div style="text-align: center; padding: 40px;">
                <div class="spinner"></div>
                <p style="margin-top: 16px; color: var(--text-muted);">កំពុងផ្ទុកព័ត៌មានលម្អិត...</p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="printReceipt()">
                <i class="fas fa-print"></i> បោះពុម្ពវិក្កយបត្រ
            </button>
            <button class="btn btn-secondary" onclick="closeOrderModal()">
                <i class="fas fa-times"></i>
                បិទ
            </button>
        </div>
    </div>
</div>

<!-- Full Image Modal -->
<div id="fullImageModal" class="modal-overlay">
    <div class="modal-container full-image-modal">
        <div class="modal-header">
            <h3><i class="fas fa-image"></i> រូបភាពបង្កាន់ដៃ</h3>
            <button class="modal-close" onclick="closeFullImageModal()">&times;</button>
        </div>
        <div class="modal-body">
            <img id="fullImageView" src="" alt="Transaction Receipt" class="full-image">
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeFullImageModal()">
                <i class="fas fa-times"></i> បិទ
            </button>
            <button class="btn btn-primary" onclick="downloadCurrentImage()">
                <i class="fas fa-download"></i> ទាញយក
            </button>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusUpdateModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h3><i class="fas fa-exchange-alt"></i> កែប្រែស្ថានភាព</h3>
            <button class="modal-close" onclick="closeStatusUpdateModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="statusUpdateForm" method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="updateOrderId">
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--text-primary);">
                        ជ្រើសរើសស្ថានភាពថ្មី:
                    </label>
                    <select name="status" id="newOrderStatus" style="
                        width: 100%;
                        padding: 14px 16px;
                        border: 2px solid var(--border-color);
                        border-radius: 14px;
                        background: var(--input-bg);
                        color: var(--text-primary);
                        font-size: 1rem;
                        font-family: 'Battambang', 'Inter', sans-serif;
                    ">
                        <option value="Pending">កំពុងរង់ចាំ</option>
                        <option value="Processing">កំពុងដំណើរការ</option>
                        <option value="Completed">បានបញ្ចប់</option>
                        <option value="Cancelled">បានបោះបង់</option>
                    </select>
                </div>
                
                <div style="
                    background: linear-gradient(135deg, rgba(219, 39, 119, 0.1), rgba(236, 72, 153, 0.05));
                    padding: 16px;
                    border-radius: 14px;
                    display: flex;
                    gap: 12px;
                ">
                    <i class="fas fa-info-circle" style="color: #db2777; font-size: 1.25rem;"></i>
                    <span style="font-size: 0.9rem; color: var(--text-secondary);">
                        ការប្តូរស្ថានភាពការបញ្ជាទិញនឹងជូនដំណឹងដល់អតិថិជន និងធ្វើបច្ចុប្បន្នភាពព័ត៌មានតាមដាន។
                    </span>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeStatusUpdateModal()">
                <i class="fas fa-times"></i>
                បោះបង់
            </button>
            <button class="btn btn-primary" onclick="confirmStatusUpdate()">
                <i class="fas fa-check"></i>
                កែប្រែស្ថានភាព
            </button>
        </div>
    </div>
</div>

<!-- Delete Order Form (Hidden) -->
<form id="deleteOrderForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete_order">
    <input type="hidden" name="order_id" id="deleteOrderId">
</form>

<script>
// Global variables
let currentOrderId = null;
let currentOrderData = null;
let searchTimeout;
let isLoading = false;
let currentImageUrl = '';

// Site settings from PHP (for receipt)
const siteSettings = {
    name: <?= json_encode($site_settings['site_name']) ?>,
    phone: <?= json_encode($site_settings['site_phone']) ?>,
    address: <?= json_encode($site_settings['site_address']) ?>,
    logo: <?= json_encode($site_settings['logo']) ?>
};

// Khmer status mapping for display
const statusKhmer = {
    'Pending': 'កំពុងរង់ចាំ',
    'Processing': 'កំពុងដំណើរការ',
    'Completed': 'បានបញ្ចប់',
    'Cancelled': 'បានបោះបង់'
};

// Helper function to get logo URL
function getLogoUrl() {
    if (siteSettings.logo) {
        return '../uploads/' + siteSettings.logo;
    }
    return null;
}

// View full image in modal
function viewFullImage(imageUrl) {
    currentImageUrl = imageUrl;
    const modal = document.getElementById('fullImageModal');
    const image = document.getElementById('fullImageView');
    image.src = imageUrl;
    modal.style.display = 'flex';
}

function closeFullImageModal() {
    document.getElementById('fullImageModal').style.display = 'none';
    currentImageUrl = '';
}

function downloadCurrentImage() {
    if (currentImageUrl) {
        const link = document.createElement('a');
        link.href = currentImageUrl;
        link.download = currentImageUrl.split('/').pop();
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

// ===== AUTO-FILTER =====
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filterForm');
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const dateFromInput = document.getElementById('dateFromInput');
    const dateToInput = document.getElementById('dateToInput');
    
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            return false;
        });
    }
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                loadOrders();
            }, 400);
        });
    }
    
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            loadOrders();
        });
    }
    
    if (dateFromInput) {
        dateFromInput.addEventListener('change', function() {
            loadOrders();
        });
    }
    
    if (dateToInput) {
        dateToInput.addEventListener('change', function() {
            loadOrders();
        });
    }
    
    window.addEventListener('popstate', function() {
        const urlParams = new URLSearchParams(window.location.search);
        
        if (statusFilter) statusFilter.value = urlParams.get('status') || '';
        if (searchInput) searchInput.value = urlParams.get('search') || '';
        if (dateFromInput) dateFromInput.value = urlParams.get('date_from') || '';
        if (dateToInput) dateToInput.value = urlParams.get('date_to') || '';
        
        loadOrders();
    });
});

function refreshOrders() {
    const refreshBtn = document.getElementById('refreshBtn');
    
    if (refreshBtn) {
        const icon = refreshBtn.querySelector('i');
        if (icon) {
            icon.classList.add('fa-spin');
        }
        refreshBtn.disabled = true;
    }
    
    loadOrders().finally(() => {
        if (refreshBtn) {
            const icon = refreshBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-spin');
            }
            refreshBtn.disabled = false;
        }
    });
}

async function loadOrders() {
    if (isLoading) return;
    isLoading = true;
    
    const tbody = document.querySelector('#ordersTable tbody');
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const dateFromInput = document.getElementById('dateFromInput');
    const dateToInput = document.getElementById('dateToInput');
    
    tbody.innerHTML = `
        <tr>
            <td colspan="10">
                <div style="text-align: center; padding: 40px;">
                    <div class="spinner"></div>
                    <p style="margin-top: 16px; color: var(--text-muted);">កំពុងផ្ទុកការបញ្ជាទិញ...</p>
                </div>
             </div>
             </td>
         </tr>
    `;
    
    try {
        const params = new URLSearchParams();
        
        if (searchInput && searchInput.value) {
            params.append('search', searchInput.value);
        }
        if (statusFilter && statusFilter.value) {
            params.append('status', statusFilter.value);
        }
        if (dateFromInput && dateFromInput.value) {
            params.append('date_from', dateFromInput.value);
        }
        if (dateToInput && dateToInput.value) {
            params.append('date_to', dateToInput.value);
        }
        
        params.append('ajax', '1');
        
        const response = await fetch(window.location.pathname + '?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        
        const html = await response.text();
        
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newTbody = doc.querySelector('#ordersTable tbody');
        
        if (newTbody) {
            tbody.innerHTML = newTbody.innerHTML;
        }
        
        const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
        window.history.pushState({}, '', newUrl);
        
        updateClearButtonVisibility();
        
    } catch (error) {
        console.error('Error loading orders:', error);
        tbody.innerHTML = `
            <tr>
                <td colspan="10">
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h3>កំហុសក្នុងការផ្ទុក</h3>
                        <p>សូមព្យាយាមម្តងទៀត ឬផ្ទុកទំព័រឡើងវិញ។</p>
                        <button class="btn btn-primary" onclick="refreshOrders()">
                            <i class="fas fa-sync-alt"></i>
                            សាកល្បងម្តងទៀត
                        </button>
                    </div>
                 </div>
                 </td>
             </table>
        `;
    } finally {
        isLoading = false;
    }
}

function updateClearButtonVisibility() {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const dateFromInput = document.getElementById('dateFromInput');
    const dateToInput = document.getElementById('dateToInput');
    const filterActions = document.querySelector('.filter-actions');
    
    const hasActiveFilters = 
        (searchInput && searchInput.value) || 
        (statusFilter && statusFilter.value) || 
        (dateFromInput && dateFromInput.value) || 
        (dateToInput && dateToInput.value);
    
    let clearBtn = document.getElementById('clearFiltersBtn');
    
    if (hasActiveFilters) {
        if (!clearBtn) {
            clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.id = 'clearFiltersBtn';
            clearBtn.className = 'btn btn-outline';
            clearBtn.onclick = clearFilters;
            clearBtn.innerHTML = '<i class="fas fa-times"></i> សម្អាត';
            
            if (filterActions) {
                filterActions.appendChild(clearBtn);
            }
        }
    } else {
        if (clearBtn) {
            clearBtn.remove();
        }
    }
}

function filterByStatus(status) {
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        statusFilter.value = status;
        loadOrders();
    }
}

function clearFilters() {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const dateFromInput = document.getElementById('dateFromInput');
    const dateToInput = document.getElementById('dateToInput');
    
    if (searchInput) searchInput.value = '';
    if (statusFilter) statusFilter.value = '';
    if (dateFromInput) dateFromInput.value = '';
    if (dateToInput) dateToInput.value = '';
    
    loadOrders();
    
    window.history.pushState({}, '', window.location.pathname);
}

// Auto-hide toast messages
setTimeout(() => {
    document.querySelectorAll('.toast').forEach(toast => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    });
}, 3000);

async function viewOrderDetails(orderId) {
    currentOrderId = orderId;
    const modal = document.getElementById('orderModal');
    const modalBody = document.getElementById('orderModalBody');
    
    modal.style.display = 'flex';
    modalBody.innerHTML = `
        <div style="text-align: center; padding: 40px;">
            <div class="spinner"></div>
            <p style="margin-top: 16px; color: var(--text-muted);">កំពុងផ្ទុកព័ត៌មានលម្អិត...</p>
        </div>
    `;
    
    try {
        const formData = new URLSearchParams();
        formData.append('action', 'get_details');
        formData.append('order_id', orderId);
        
        const response = await fetch(window.location.href, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentOrderData = data.order;
            displayOrderDetails(currentOrderData);
        } else {
            currentOrderData = null;
            modalBody.innerHTML = `
                <div style="text-align: center; padding: 40px; color: var(--danger);">
                    <i class="fas fa-exclamation-circle fa-3x"></i>
                    <p style="margin-top: 16px;">${data.message}</p>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error:', error);
        currentOrderData = null;
        modalBody.innerHTML = `
            <div style="text-align: center; padding: 40px; color: var(--danger);">
                <i class="fas fa-exclamation-circle fa-3x"></i>
                <p style="margin-top: 16px;">មិនអាចផ្ទុកព័ត៌មានលម្អិតបានទេ។ សូមព្យាយាមម្តងទៀត។</p>
            </div>
        `;
    }
}

function displayOrderDetails(order) {
    const modalBody = document.getElementById('orderModalBody');
    
    let itemsHtml = '';
    if (order.items && order.items.length > 0) {
        order.items.forEach(item => {
            const qty = item.quantity || 1;
            const price = parseFloat(item.price) || 0;
            const itemTotal = parseFloat(item.total) || (price * qty);
            
            // Build options text for size and sugar
            let optionsText = '';
            if (item.size_name) {
                optionsText += `<span class="badge-option">ទំហំ: ${escapeHtml(item.size_name)}</span>`;
            }
            if (item.sugar_name) {
                optionsText += `<span class="badge-option">ជាតិស្ករ: ${escapeHtml(item.sugar_name)}</span>`;
            }
            if (parseFloat(item.discount) > 0) {
                optionsText += `<span class="badge-option">បញ្ចុះតម្លៃ: %${parseFloat(item.discount).toFixed(2)}</span>`;
            }
            
            itemsHtml += `
                <div class="order-item">
                    <img src="${item.image || '../assets/images/food-placeholder.png'}" 
                         class="item-image" 
                         onerror="this.src='../assets/images/food-placeholder.png'">
                    <div class="item-details">
                        <div class="item-name">${escapeHtml(item.food_name || 'មុខម្ហូប')}</div>
                        <div class="item-meta">
                            បរិមាណ: ${qty} × $${price.toFixed(2)}
                            ${optionsText ? `<br><div class="item-options">${optionsText}</div>` : ''}
                        </div>
                    </div>
                    <div class="item-price">$${itemTotal.toFixed(2)}</div>
                </div>
            `;
        });
    } else {
        itemsHtml = '<div style="text-align: center; padding: 20px; color: var(--text-muted);">រកមិនឃើញមុខម្ហូបសម្រាប់ការបញ្ជាទិញនេះ។</div>';
    }
    
    // Build transaction image HTML for details view
    let transactionImageHtml = '';
    if (order.transaction_image && order.transaction_image.trim() !== '') {
        transactionImageHtml = `
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-image"></i></div>
                <div class="info-content">
                    <div class="info-label">រូបភាពបង្កាន់ដៃ</div>
                    <div class="info-value">
                        <img src="../uploads/transactions/${escapeHtml(order.transaction_image)}" 
                             class="transaction-image-detail" 
                             onclick="viewFullImage('../uploads/transactions/${escapeHtml(order.transaction_image)}')"
                             onerror="this.style.display='none'">
                    </div>
                </div>
            </div>
        `;
    }
    
    const statusClass = getStatusClass(order.status);
    const statusIcon = getStatusIcon(order.status);
    const statusText = statusKhmer[order.status] || order.status;
    
    const subtotal = parseFloat(order.total) || 0;
    const deliveryFee = parseFloat(order.delivery_fee) || 0;
    const finalTotal = parseFloat(order.final_total) || (subtotal + deliveryFee);
    
    modalBody.innerHTML = `
        <div class="order-info-grid">
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-hashtag"></i></div>
                <div class="info-content">
                    <div class="info-label">លេខសម្គាល់</div>
                    <div class="info-value">#${order.id}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-user"></i></div>
                <div class="info-content">
                    <div class="info-label">អតិថិជន</div>
                    <div class="info-value">${escapeHtml(order.customer_name || 'ភ្ញៀវ')}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-envelope"></i></div>
                <div class="info-content">
                    <div class="info-label">អ៊ីមែល</div>
                    <div class="info-value">${escapeHtml(order.customer_email || 'N/A')}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-phone"></i></div>
                <div class="info-content">
                    <div class="info-label">ទូរស័ព្ទ</div>
                    <div class="info-value">${escapeHtml(order.customer_phone || 'N/A')}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                <div class="info-content">
                    <div class="info-label">អាសយដ្ឋាន</div>
                    <div class="info-value">${escapeHtml(order.address || order.customer_address || 'N/A')}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-book"></i></div>
                <div class="info-content">
                    <div class="info-label">កំណត់ចំណាំ</div>
                    <div class="info-value">${escapeHtml(order.notes || 'មិនបានកំណត់ចំណាំ!')}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-calendar"></i></div>
                <div class="info-content">
                    <div class="info-label">កាលបរិច្ឆេទ</div>
                    <div class="info-value">${new Date(order.created_at).toLocaleString()}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-credit-card"></i></div>
                <div class="info-content">
                    <div class="info-label">វិធីទូទាត់</div>
                    <div class="info-value">${order.payment_method || 'សាច់ប្រាក់'}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-truck"></i></div>
                <div class="info-content">
                    <div class="info-label">ថ្លៃដឹកជញ្ជូន</div>
                    <div class="info-value">$${deliveryFee.toFixed(2)}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-tag"></i></div>
                <div class="info-content">
                    <div class="info-label">ស្ថានភាព</div>
                    <div class="info-value">
                        <span class="status-badge ${statusClass}">
                            <i class="fas ${statusIcon}"></i>
                            ${statusText}
                        </span>
                    </div>
                </div>
            </div>
            ${transactionImageHtml}
        </div>
        <div class="order-items">
            <h4><i class="fas fa-shopping-cart"></i> មុខម្ហូបដែលបានបញ្ជា</h4>
            ${itemsHtml}
        </div>
        <div class="order-total">
            <div class="total-row">
                <span>សរុបរង :</span>
                <span>$${subtotal.toFixed(2)}</span>
            </div>
            <div class="total-row">
                <span>ថ្លៃដឹកជញ្ជូន :</span>
                <span>$${deliveryFee.toFixed(2)}</span>
            </div>
            <div class="total-row final">
                <span>ចំនួនសរុប :</span>
                <span>$${finalTotal.toFixed(2)}</span>
            </div>
        </div>
    `;
}

function getStatusClass(status) {
    const classes = {
        'Pending': 'status-pending',
        'Processing': 'status-processing',
        'Completed': 'status-completed',
        'Cancelled': 'status-cancelled'
    };
    return classes[status] || '';
}

function getStatusIcon(status) {
    const icons = {
        'Pending': 'fa-clock',
        'Processing': 'fa-spinner',
        'Completed': 'fa-check-circle',
        'Cancelled': 'fa-times-circle'
    };
    return icons[status] || 'fa-question-circle';
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function openStatusUpdateModal(orderId) {
    if (orderId) {
        currentOrderId = orderId;
    }
    if (!currentOrderId) return;
    document.getElementById('updateOrderId').value = currentOrderId;
    document.getElementById('statusUpdateModal').style.display = 'flex';
}

function closeOrderModal() {
    document.getElementById('orderModal').style.display = 'none';
    currentOrderId = null;
    currentOrderData = null;
}

function closeStatusUpdateModal() {
    document.getElementById('statusUpdateModal').style.display = 'none';
}

function confirmStatusUpdate() {
    document.getElementById('statusUpdateForm').submit();
}

function confirmDeleteOrder(orderId) {
    if (confirm('តើអ្នកប្រាកដជាចង់លុបការបញ្ជាទិញ #' + orderId + ' នេះមែនទេ?\n\nការលុបនេះមិនអាចត្រឡប់វិញបានទេ!')) {
        const deleteForm = document.getElementById('deleteOrderForm');
        document.getElementById('deleteOrderId').value = orderId;
        deleteForm.submit();
    }
}

function exportOrders() {
    const rows = [];
    const headers = [];
    
    document.querySelectorAll('#ordersTable th').forEach(th => {
        if (th.innerText.trim() !== 'សកម្មភាព') {
            headers.push(th.innerText.trim());
        }
    });
    rows.push(headers.join(','));
    
    document.querySelectorAll('#ordersTable tbody tr').forEach(row => {
        const rowData = [];
        const cells = row.querySelectorAll('td');
        for (let i = 0; i < cells.length - 1; i++) {
            let text = cells[i].innerText.trim();
            text = text.replace(/\s+/g, ' ').replace(/,/g, ';');
            rowData.push(`"${text}"`);
        }
        if (rowData.length) {
            rows.push(rowData.join(','));
        }
    });
    
    const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `orders_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

function printReceipt() {
    if (!currentOrderData) {
        alert('មិនមានទិន្នន័យសម្រាប់បោះពុម្ពទេ');
        return;
    }
    
    const order = currentOrderData;
    const logoUrl = getLogoUrl();
    const subtotal = parseFloat(order.total) || 0;
    const deliveryFee = parseFloat(order.delivery_fee) || 0;
    const finalTotal = parseFloat(order.final_total) || (subtotal + deliveryFee);
    
    // Build logo HTML if exists and file is accessible
    let logoHtml = '';
    if (logoUrl) {
        logoHtml = `<img src="${logoUrl}" class="receipt-logo" style="max-width: 80px; max-height: 80px; margin-bottom: 8px; border-radius: 12px;" onerror="this.style.display='none'">`;
    }
    
    // Build receipt HTML using site settings
    const receiptHtml = `
    <div id="receiptPrintArea" style="font-family: 'Courier New', monospace; max-width: 350px; margin: 0 auto; padding: 15px; background: white;">
        <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 12px;">
            ${logoHtml}
            <h2 style="margin: 0; font-size: 18px;">${escapeHtml(siteSettings.name || 'FOODIE EXPRESS')}</h2>
            <p style="margin: 4px 0; font-size: 11px;">${escapeHtml(siteSettings.address || 'Phnom Penh, Cambodia')}</p>
            <p style="margin: 2px 0; font-size: 11px;">ទូរស័ព្ទ: ${escapeHtml(siteSettings.phone || '096 244 0903')}</p>
            <p style="margin: 4px 0; font-size: 10px;">${new Date().toLocaleString()}</p>
        </div>
        
        <div style="margin-bottom: 12px; font-size: 11px;">
            <p><strong>បង្កាន់ដៃលេខ:</strong> #${order.id}</p>
            <p><strong>អតិថិជន:</strong> ${escapeHtml(order.customer_name || 'ភ្ញៀវ')}</p>
            <p><strong>ទូរស័ព្ទ:</strong> ${escapeHtml(order.customer_phone || 'N/A')}</p>
            <p><strong>កាលបរិច្ឆេទ:</strong> ${new Date(order.created_at).toLocaleString()}</p>
        </div>
        
        <table style="width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 12px;">
            <thead>
                <tr>
                    <th style="text-align: left; border-bottom: 1px solid #000; padding: 4px 0;">មុខម្ហូប</th>
                    <th style="text-align: center; border-bottom: 1px solid #000; padding: 4px 0;">ចំនួន</th>
                    <th style="text-align: right; border-bottom: 1px solid #000; padding: 4px 0;">តម្លៃ</th>
                </tr>
            </thead>
            <tbody>
                ${order.items && order.items.length > 0 ? order.items.map(item => {
                    let itemName = escapeHtml(item.food_name || 'មុខម្ហូប');
                    const qty = item.quantity || 1;
                    const price = parseFloat(item.price) || 0;
                    const total = parseFloat(item.total) || (price * qty);
                    
                    // Add size/sugar info if available
                    let optionsInfo = '';
                    if (item.size_name) optionsInfo += ` (${item.size_name})`;
                    if (item.sugar_name) optionsInfo += ` - ${item.sugar_name}`;
                    
                    return `
                    <tr>
                        <td style="padding: 4px 0;">${itemName}${optionsInfo}</td>
                        <td style="text-align: center; padding: 4px 0;">${qty}</td>
                        <td style="text-align: right; padding: 4px 0;">$${total.toFixed(2)}</td>
                    </tr>
                    `;
                }).join('') : '<tr><td colspan="3" style="text-align: center;">គ្មានទិន្នន័យ</td></tr>'}
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="text-align: right; padding-top: 8px;">សរុបរង:</td>
                    <td style="text-align: right; padding-top: 8px;">$${subtotal.toFixed(2)}</td>
                </tr>
                <tr>
                    <td colspan="2" style="text-align: right;">ថ្លៃដឹកជញ្ជូន:</td>
                    <td style="text-align: right;">$${deliveryFee.toFixed(2)}</td>
                </tr>
                <tr style="border-top: 1px dashed #000;">
                    <td colspan="2" style="text-align: right; padding-top: 8px;"><strong>សរុប:</strong></td>
                    <td style="text-align: right; padding-top: 8px;"><strong>$${finalTotal.toFixed(2)}</strong></td>
                </tr>
                <tr>
                    <td colspan="2" style="text-align: right;"><strong>វិធីទូទាត់:</strong></td>
                    <td style="text-align: right;">${order.payment_method || 'សាច់ប្រាក់'}</td>
                </tr>
            </tfoot>
        </table>
        
        <div style="text-align: center; font-size: 9px; margin-top: 15px; padding-top: 8px; border-top: 1px dashed #000;">
            <p>សូមអរគុណ សូមអញ្ជើញមកម្តងទៀត!</p>
            <p>ទំនាក់ទំនង: ${escapeHtml(siteSettings.phone || '096 244 0903')}</p>
        </div>
    </div>
    `;
    
    // Create a temporary iframe for printing
    const printFrame = document.createElement('iframe');
    printFrame.style.position = 'absolute';
    printFrame.style.width = '0px';
    printFrame.style.height = '0px';
    printFrame.style.border = '0';
    document.body.appendChild(printFrame);
    
    const frameDoc = printFrame.contentWindow.document;
    frameDoc.open();
    frameDoc.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>បង្កាន់ដៃការបញ្ជាទិញ #${order.id}</title>
            <style>
                body { margin: 0; padding: 20px; font-family: 'Courier New', monospace; }
                @media print {
                    body { margin: 0; padding: 0; }
                }
                .receipt-logo {
                    max-width: 80px;
                    max-height: 80px;
                    margin-bottom: 8px;
                    border-radius: 12px;
                }
            </style>
        </head>
        <body>${receiptHtml}</body>
        </html>
    `);
    frameDoc.close();
    
    // Wait for content to load then print
    printFrame.contentWindow.focus();
    printFrame.contentWindow.print();
    
    // Remove iframe after printing
    setTimeout(() => {
        document.body.removeChild(printFrame);
    }, 1000);
}

// Close modals with Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeOrderModal();
        closeStatusUpdateModal();
        closeFullImageModal();
    }
});

// Close modal when clicking outside
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
});

function initThemeToggle() {
    const themeToggle = document.getElementById('themeToggle');
    const body = document.body;
    let currentTheme = body.getAttribute('data-theme') || 'light';
    
    function updateTheme(theme) {
        body.setAttribute('data-theme', theme);
        
        if (themeToggle) {
            const icon = themeToggle.querySelector('i');
            const text = themeToggle.querySelector('span');
            
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
                text.textContent = 'ភ្លឺ';
            } else {
                icon.className = 'fas fa-moon';
                text.textContent = 'ងងឹត';
            }
        }
        
        const expiryDate = new Date();
        expiryDate.setDate(expiryDate.getDate() + 30);
        document.cookie = `cashier_theme=${theme}; expires=${expiryDate.toUTCString()}; path=/`;
    }
    
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            currentTheme = newTheme;
            updateTheme(newTheme);
        });
    }
}ស

document.addEventListener('DOMContentLoaded', function() {
    initThemeToggle();
    updateClearButtonVisibility();
});
</script>
</body>
</html>