<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $lastCalledNumber = getLastCalledNumber($pdo);
    $currentlyServing = getCurrentlyServing($pdo);
    
    echo json_encode([
        'success' => true,
        'last_called_number' => $lastCalledNumber,
        'current_serving' => $currentlyServing
    ]);
} catch (Exception $e) {
    error_log("AJAX check calls error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch call data'
    ]);
}
?>