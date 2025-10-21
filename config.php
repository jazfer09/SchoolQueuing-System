<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'school_queuing_system');

// Create connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session for admin authentication
session_start();

// Admin credentials (you can add more users to database later)
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'admin123');

// Authentication functions
function authenticateAdmin($username, $password) {
    if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        return true;
    }
    return false;
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function adminLogout() {
    session_destroy();
    header('Location: login.php?logout=success');
    exit;
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Queue functions
function getNextQueueNumber($pdo) {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_name = 'current_number'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $nextNumber = intval($result['setting_value']) + 1;
    
    // Update current number
    $updateStmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_name = 'current_number'");
    $updateStmt->execute([$nextNumber]);
    
    return sprintf("%03d", $nextNumber);
}

function addToQueue($pdo, $studentName, $purpose) {
    $queueNumber = getNextQueueNumber($pdo);
    
    $stmt = $pdo->prepare("INSERT INTO queue (queue_number, student_name, purpose, status) VALUES (?, ?, ?, 'waiting')");
    $stmt->execute([$queueNumber, $studentName, $purpose]);
    
    return $queueNumber;
}

function getWaitingQueue($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM queue WHERE status = 'waiting' ORDER BY created_at ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCurrentlyServing($pdo) {
    $stmt = $pdo->prepare("
        SELECT q.*, t.teller_name 
        FROM queue q 
        JOIN tellers t ON q.teller_id = t.id 
        WHERE q.status = 'serving' 
        ORDER BY q.served_at ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAvailableTellers($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM tellers WHERE status = 'available'");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function callNextQueue($pdo, $tellerId) {
    // Get next waiting queue
    $stmt = $pdo->prepare("SELECT * FROM queue WHERE status = 'waiting' ORDER BY created_at ASC LIMIT 1");
    $stmt->execute();
    $nextQueue = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$nextQueue) {
        return null;
    }
    
    // Update queue status
    $updateQueue = $pdo->prepare("UPDATE queue SET status = 'serving', teller_id = ?, served_at = NOW() WHERE id = ?");
    $updateQueue->execute([$tellerId, $nextQueue['id']]);
    
    // Update teller status
    $updateTeller = $pdo->prepare("UPDATE tellers SET status = 'busy', current_queue_id = ? WHERE id = ?");
    $updateTeller->execute([$nextQueue['id'], $tellerId]);
    
    // Update last called number
    $updateLastCalled = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_name = 'last_called_number'");
    $updateLastCalled->execute([$nextQueue['queue_number']]);
    
    return $nextQueue;
}

function completeService($pdo, $tellerId) {
    // Get current queue for this teller
    $stmt = $pdo->prepare("SELECT current_queue_id FROM tellers WHERE id = ?");
    $stmt->execute([$tellerId]);
    $teller = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($teller && $teller['current_queue_id']) {
        // Complete the queue
        $updateQueue = $pdo->prepare("UPDATE queue SET status = 'completed', completed_at = NOW() WHERE id = ?");
        $updateQueue->execute([$teller['current_queue_id']]);
        
        // Free the teller
        $updateTeller = $pdo->prepare("UPDATE tellers SET status = 'available', current_queue_id = NULL WHERE id = ?");
        $updateTeller->execute([$tellerId]);
        
        return true;
    }
    
    return false;
}

function getQueueStats($pdo) {
    $stats = [];
    
    // Total waiting
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM queue WHERE status = 'waiting'");
    $stmt->execute();
    $stats['waiting'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total serving
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM queue WHERE status = 'serving'");
    $stmt->execute();
    $stats['serving'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total completed today
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM queue WHERE status = 'completed' AND DATE(completed_at) = CURDATE()");
    $stmt->execute();
    $stats['completed_today'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    return $stats;
}

function getLastCalledNumber($pdo) {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_name = 'last_called_number'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['setting_value'] : '000';
}

function getQueueReports($pdo, $filters = []) {
    $sql = "SELECT 
                queue_number,
                student_name,
                purpose,
                status,
                created_at,
                served_at,
                completed_at,
                TIMESTAMPDIFF(MINUTE, created_at, served_at) as wait_time_minutes,
                TIMESTAMPDIFF(MINUTE, served_at, completed_at) as service_time_minutes
            FROM queue 
            WHERE 1=1";
    
    $params = [];
    
    // Apply filters
    if (!empty($filters['student_search'])) {
        $sql .= " AND (student_name LIKE ? OR queue_number LIKE ?)";
        $search = '%' . $filters['student_search'] . '%';
        $params[] = $search;
        $params[] = $search;
    }
    
    if (!empty($filters['status'])) {
        $sql .= " AND status = ?";
        $params[] = $filters['status'];
    }
    
    if (!empty($filters['date_from'])) {
        $sql .= " AND DATE(created_at) >= ?";
        $params[] = $filters['date_from'];
    }
    
    if (!empty($filters['date_to'])) {
        $sql .= " AND DATE(created_at) <= ?";
        $params[] = $filters['date_to'];
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    if (!empty($filters['limit'])) {
        $sql .= " LIMIT " . intval($filters['limit']);
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>