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

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

$user_id = isset($input['user_id']) && $input['user_id'] > 0 ? (int)$input['user_id'] : null;
$items = $input['items'] ?? [];
$total = (float)($input['total'] ?? 0);
$payment_method = $input['payment_method'] ?? 'សាច់ប្រាក់';
$address = $input['address'] ?? '';

// Validation
if (empty($items)) {
    echo json_encode(['success' => false, 'message' => 'សូមបន្ថែមមុខម្ហូបទៅក្នុងកន្ត្រក']);
    exit;
}

// Calculate total from items to verify
$calculated_total = 0;
foreach ($items as $item) {
    $quantity = (int)($item['quantity'] ?? 1);
    $price = (float)($item['price'] ?? 0);
    $calculated_total += $quantity * $price;
}

// Use the calculated total if not provided or mismatch
if ($total <= 0 || abs($total - $calculated_total) > 0.01) {
    $total = $calculated_total;
}

// Start transaction
$conn->begin_transaction();

try {
    // Insert order
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total, final_total, status, payment_method, address, created_at) VALUES (?, ?, ?, 'Pending', ?, ?, NOW())");
    $stmt->bind_param("iddss", $user_id, $total, $total, $payment_method, $address);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to create order: " . $stmt->error);
    }
    
    $order_id = $stmt->insert_id;
    $stmt->close();
    
    // Insert order items
    $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, food_id, quantity, price) VALUES (?, ?, ?, ?)");
    
    foreach ($items as $item) {
        $food_id = (int)($item['food_id'] ?? 0);
        $quantity = (int)($item['quantity'] ?? 1);
        $price = (float)($item['price'] ?? 0);
        
        if ($food_id <= 0) {
            throw new Exception("Invalid food item");
        }
        
        $item_stmt->bind_param("iiid", $order_id, $food_id, $quantity, $price);
        
        if (!$item_stmt->execute()) {
            throw new Exception("Failed to add order item: " . $item_stmt->error);
        }
    }
    $item_stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'ការបញ្ជាទិញបានបញ្ចប់ដោយជោគជ័យ!',
        'order_id' => $order_id,
        'order' => [
            'id' => $order_id,
            'total' => $total,
            'status' => 'Pending',
            'items_count' => count($items)
        ]
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>