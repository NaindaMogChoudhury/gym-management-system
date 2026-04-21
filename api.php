<?php
require_once 'config.php';

// Set JSON response header
header('Content-Type: application/json');

// Check authentication for all API calls
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$conn = getDBConnection();
$action = $_GET['action'] ?? '';

// Helper function to send JSON response
function sendResponse($success, $data = null, $message = '') {
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message
    ]);
    exit();
}

// GET MEMBERS LIST
if ($action === 'get_members') {
    $search = $_GET['search'] ?? '';
    
    $sql = "SELECT * FROM members WHERE full_name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY id DESC";
    $stmt = $conn->prepare($sql);
    $searchParam = "%$search%";
    $stmt->bind_param("sss", $searchParam, $searchParam, $searchParam);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $members = [];
    while ($row = $result->fetch_assoc()) {
        $members[] = $row;
    }
    
    sendResponse(true, $members);
}

// GET SINGLE MEMBER
if ($action === 'get_member') {
    $id = intval($_GET['id'] ?? 0);
    
    $stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        sendResponse(true, $result->fetch_assoc());
    } else {
        sendResponse(false, null, 'Member not found');
    }
}

// CREATE MEMBER
if ($action === 'create_member' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $full_name = trim($data['full_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $address = trim($data['address'] ?? '');
    $membership_start = $data['membership_start'] ?? '';
    $membership_end = $data['membership_end'] ?? '';
    $status = $data['status'] ?? 'active';
    
    // Validation
    if (empty($full_name) || empty($membership_start) || empty($membership_end)) {
        sendResponse(false, null, 'Required fields missing');
    }
    
    $stmt = $conn->prepare("INSERT INTO members (full_name, email, phone, address, membership_start, membership_end, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $full_name, $email, $phone, $address, $membership_start, $membership_end, $status);
    
    if ($stmt->execute()) {
        sendResponse(true, ['id' => $conn->insert_id], 'Member created successfully');
    } else {
        sendResponse(false, null, 'Failed to create member');
    }
}

// UPDATE MEMBER
if ($action === 'update_member' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = intval($data['id'] ?? 0);
    $full_name = trim($data['full_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $address = trim($data['address'] ?? '');
    $membership_start = $data['membership_start'] ?? '';
    $membership_end = $data['membership_end'] ?? '';
    $status = $data['status'] ?? 'active';
    
    if (empty($full_name) || empty($membership_start) || empty($membership_end)) {
        sendResponse(false, null, 'Required fields missing');
    }
    
    $stmt = $conn->prepare("UPDATE members SET full_name = ?, email = ?, phone = ?, address = ?, membership_start = ?, membership_end = ?, status = ? WHERE id = ?");
    $stmt->bind_param("sssssssi", $full_name, $email, $phone, $address, $membership_start, $membership_end, $status, $id);
    
    if ($stmt->execute()) {
        sendResponse(true, null, 'Member updated successfully');
    } else {
        sendResponse(false, null, 'Failed to update member');
    }
}

// DELETE MEMBER
if ($action === 'delete_member' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    
    $stmt = $conn->prepare("DELETE FROM members WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        sendResponse(true, null, 'Member deleted successfully');
    } else {
        sendResponse(false, null, 'Failed to delete member');
    }
}

// GET PAYMENTS FOR A MEMBER
if ($action === 'get_payments') {
    $member_id = intval($_GET['member_id'] ?? 0);
    
    $stmt = $conn->prepare("SELECT p.*, m.full_name FROM payments p JOIN members m ON p.member_id = m.id WHERE p.member_id = ? ORDER BY p.payment_date DESC");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    
    sendResponse(true, $payments);
}

// GET ALL PAYMENTS
if ($action === 'get_all_payments') {
    $sql = "SELECT p.*, m.full_name FROM payments p JOIN members m ON p.member_id = m.id ORDER BY p.payment_date DESC LIMIT 50";
    $result = $conn->query($sql);
    
    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    
    sendResponse(true, $payments);
}

// RECORD PAYMENT
if ($action === 'record_payment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $member_id = intval($data['member_id'] ?? 0);
    $amount = floatval($data['amount'] ?? 0);
    $payment_date = $data['payment_date'] ?? date('Y-m-d');
    $payment_method = $data['payment_method'] ?? 'cash';
    $notes = trim($data['notes'] ?? '');
    
    if ($member_id <= 0 || $amount <= 0) {
        sendResponse(false, null, 'Invalid payment data');
    }
    
    $stmt = $conn->prepare("INSERT INTO payments (member_id, amount, payment_date, payment_method, notes) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("idsss", $member_id, $amount, $payment_date, $payment_method, $notes);
    
    if ($stmt->execute()) {
        sendResponse(true, ['id' => $conn->insert_id], 'Payment recorded successfully');
    } else {
        sendResponse(false, null, 'Failed to record payment');
    }
}

// RENEW MEMBERSHIP
if ($action === 'renew_membership' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $member_id = intval($data['member_id'] ?? 0);
    $new_end_date = $data['new_end_date'] ?? '';
    
    if ($member_id <= 0 || empty($new_end_date)) {
        sendResponse(false, null, 'Invalid renewal data');
    }
    
    $stmt = $conn->prepare("UPDATE members SET membership_end = ?, status = 'active' WHERE id = ?");
    $stmt->bind_param("si", $new_end_date, $member_id);
    
    if ($stmt->execute()) {
        sendResponse(true, null, 'Membership renewed successfully');
    } else {
        sendResponse(false, null, 'Failed to renew membership');
    }
}

// GET NOTIFICATIONS
if ($action === 'get_notifications') {
    $threshold = NOTIFICATION_THRESHOLD;
    $today = date('Y-m-d');
    
    // Find members with expiring or expired memberships
    $sql = "SELECT m.id, m.full_name, m.membership_end, m.status,
            DATEDIFF(m.membership_end, ?) as days_remaining
            FROM members m
            WHERE (m.membership_end <= DATE_ADD(?, INTERVAL ? DAY) AND m.status = 'active')
            OR m.status = 'expired'
            ORDER BY m.membership_end ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $today, $today, $threshold);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $type = $row['days_remaining'] < 0 || $row['status'] === 'expired' ? 'expired' : 'expiring';
        $message = $type === 'expired' 
            ? "{$row['full_name']}'s membership expired on {$row['membership_end']}"
            : "{$row['full_name']}'s membership expires in {$row['days_remaining']} day(s) on {$row['membership_end']}";
        
        $notifications[] = [
            'id' => $row['id'],
            'member_id' => $row['id'],
            'full_name' => $row['full_name'],
            'membership_end' => $row['membership_end'],
            'days_remaining' => $row['days_remaining'],
            'type' => $type,
            'message' => $message
        ];
    }
    
    sendResponse(true, $notifications);
}

// GET DASHBOARD STATS
if ($action === 'get_stats') {
    $stats = [];
    
    // Total members
    $result = $conn->query("SELECT COUNT(*) as total FROM members");
    $stats['total_members'] = $result->fetch_assoc()['total'];
    
    // Active members
    $result = $conn->query("SELECT COUNT(*) as total FROM members WHERE status = 'active'");
    $stats['active_members'] = $result->fetch_assoc()['total'];
    
    // Expired members
    $result = $conn->query("SELECT COUNT(*) as total FROM members WHERE status = 'expired'");
    $stats['expired_members'] = $result->fetch_assoc()['total'];
    
    // Total revenue this month
    $result = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())");
    $stats['monthly_revenue'] = $result->fetch_assoc()['total'];
    
    sendResponse(true, $stats);
}

// Invalid action
sendResponse(false, null, 'Invalid action');
$conn->close();
?>
