<?php
/**
 * vumpIT Authentication API
 * Handles user login and authentication
 */

require_once 'config.php';

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'error' => 'Invalid request method'], 405);
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (!$input || !isset($input['user_id'])) {
    sendJSON(['success' => false, 'error' => 'User ID required'], 400);
}

$userId = trim($input['user_id']);

if (empty($userId)) {
    sendJSON(['success' => false, 'error' => 'User ID cannot be empty'], 400);
}

try {
    $db = getDBConnection();
    
    // First, check the users table (admin/coach)
    $stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if ($user) {
        // User found in users table
        // Ensure consistent field naming for coach
        if ($user['user_type'] === 'coach') {
            $user['coach_id'] = $user['user_id'];
            $user['coach_name'] = $user['user_name'];
            // Add sport field from database
            $user['sport'] = $user['sport'] ?? 'N/A';
        }
        
        sendJSON(['success' => true, 'user' => $user]);
    }
    
    // Not found in users table, check students table
    $stmt = $db->prepare("
        SELECT s.*, u.user_name as coach_name 
        FROM students s 
        LEFT JOIN users u ON s.coach_id = u.user_id 
        WHERE s.user_id = ?
    ");
    $stmt->execute([$userId]);
    $student = $stmt->fetch();
    
    if ($student) {
        // Student found - ensure consistent field naming
        sendJSON(['success' => true, 'user' => $student]);
    }
    
    // User not found in either table
    sendJSON(['success' => false, 'error' => 'User not found'], 404);
    
} catch (PDOException $e) {
    error_log("Auth Error: " . $e->getMessage());
    sendJSON(['success' => false, 'error' => 'Database error occurred'], 500);
}
?>