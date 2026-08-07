<?php
session_start();
include("../database/db.php");

// Set header to return JSON
header('Content-Type: application/json');

// Check if cashier is logged in
if (!isset($_SESSION['cashier_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get action from request
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Handle Create Customer
if ($action === 'create_customer') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    // Validation
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'សូមបញ្ចូលឈ្មោះអតិថិជន']);
        exit;
    }
    
    // Check if email already exists (if provided)
    if (!empty($email)) {
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if ($check_result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'អ៊ីមែលនេះមានរួចហើយ']);
            $check_stmt->close();
            exit;
        }
        $check_stmt->close();
    }
    
    // Generate random password for new customer
    $random_password = bin2hex(random_bytes(4));
    $hashed_password = password_hash($random_password, PASSWORD_DEFAULT);
    
    // Insert new customer
    $stmt = $conn->prepare("INSERT INTO users (name, email, phone, address, password) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $name, $email, $phone, $address, $hashed_password);
    
    if ($stmt->execute()) {
        $customer_id = $stmt->insert_id;
        echo json_encode([
            'success' => true, 
            'message' => 'បានបង្កើតអតិថិជនថ្មីដោយជោគជ័យ',
            'customer_id' => $customer_id,
            'customer' => [
                'id' => $customer_id,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'address' => $address
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'បរាជ័យក្នុងការបង្កើតអតិថិជន: ' . $stmt->error]);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// Handle Get Single Customer
if ($action === 'get_customer') {
    $customer_id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    
    if ($customer_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'លេខសម្គាល់អតិថិជនមិនត្រឹមត្រូវ']);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT id, name, email, phone, address FROM users WHERE id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'customer' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'រកមិនឃើញអតិថិជន']);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// Handle Update Customer
if ($action === 'update_customer') {
    $customer_id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if ($customer_id <= 0 || empty($name)) {
        echo json_encode(['success' => false, 'message' => 'ទិន្នន័យមិនត្រឹមត្រូវ']);
        exit;
    }
    
    // Check if email exists for another customer
    if (!empty($email)) {
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_stmt->bind_param("si", $email, $customer_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if ($check_result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'អ៊ីមែលនេះត្រូវបានប្រើប្រាស់រួចហើយ']);
            $check_stmt->close();
            exit;
        }
        $check_stmt->close();
    }
    
    $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $name, $phone, $email, $address, $customer_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'បានកែប្រែព័ត៌មានអតិថិជនដោយជោគជ័យ']);
    } else {
        echo json_encode(['success' => false, 'message' => 'បរាជ័យក្នុងការកែប្រែ: ' . $stmt->error]);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// Default: Get All Customers (with optional search)
$search = $_GET['search'] ?? $_POST['search'] ?? '';

if (!empty($search)) {
    $stmt = $conn->prepare("SELECT id, name, email, phone, address FROM users WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY name ASC");
    $search_param = "%$search%";
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT id, name, email, phone, address FROM users ORDER BY name ASC");
}

$customers = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $customers[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'email' => $row['email'] ?? '',
            'phone' => $row['phone'] ?? '',
            'address' => $row['address'] ?? ''
        ];
    }
}

echo json_encode([
    'success' => true,
    'customers' => $customers,
    'total' => count($customers)
]);

if (isset($stmt)) $stmt->close();
$conn->close();
?>