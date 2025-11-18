<?php
/**
 * vumpIT Measurements API - COMPLETE FIXED VERSION
 * Handles BMI and Jump measurements with full database integration
 * FIXES: Proper data saving, history retrieval, and student record updates
 */

require_once 'config.php';

header('Content-Type: application/json');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            handleGetRequest($db);
            break;
            
        case 'POST':
            handlePostRequest($db);
            break;
            
        case 'DELETE':
            handleDeleteRequest($db);
            break;
            
        default:
            sendJSON(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
} catch (PDOException $e) {
    error_log("Measurements API Error: " . $e->getMessage());
    sendJSON([
        'success' => false, 
        'error' => 'Database error occurred',
        'details' => $e->getMessage()
    ], 500);
} catch (Exception $e) {
    error_log("Measurements API Error: " . $e->getMessage());
    sendJSON([
        'success' => false, 
        'error' => 'An error occurred',
        'details' => $e->getMessage()
    ], 500);
}

/**
 * Handle GET requests - Retrieve measurement history
 */
function handleGetRequest($db) {
    // Validate required parameters
    if (!isset($_GET['user_id']) || !isset($_GET['type'])) {
        sendJSON([
            'success' => false, 
            'error' => 'User ID and type required'
        ], 400);
    }
    
    $userId = trim($_GET['user_id']);
    $type = trim($_GET['type']);
    
    // Validate user exists
    $stmt = $db->prepare("SELECT user_id FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) {
        sendJSON([
            'success' => false, 
            'error' => 'Student not found'
        ], 404);
    }
    
    if ($type === 'bmi') {
        // Get BMI history
        $stmt = $db->prepare("
            SELECT 
                id,
                user_id,
                measurement_date,
                weight,
                height,
                bmi,
                rating,
                created_at
            FROM bmi_history 
            WHERE user_id = ? 
            ORDER BY measurement_date DESC 
            LIMIT 50
        ");
        $stmt->execute([$userId]);
        $history = $stmt->fetchAll();
        
        // Log retrieval
        error_log("✓ Retrieved " . count($history) . " BMI records for user: " . $userId);
        
        sendJSON([
            'success' => true, 
            'history' => $history,
            'count' => count($history)
        ]);
        
    } elseif ($type === 'jump') {
        // Get Jump history
        $stmt = $db->prepare("
            SELECT 
                id,
                user_id,
                measurement_date,
                standing_reach,
                jump_reach,
                jump_height,
                vertical_jump,
                rating,
                created_at
            FROM jump_history 
            WHERE user_id = ? 
            ORDER BY measurement_date DESC 
            LIMIT 50
        ");
        $stmt->execute([$userId]);
        $history = $stmt->fetchAll();
        
        // Log retrieval
        error_log("✓ Retrieved " . count($history) . " jump records for user: " . $userId);
        
        sendJSON([
            'success' => true, 
            'history' => $history,
            'count' => count($history)
        ]);
        
    } else {
        sendJSON([
            'success' => false, 
            'error' => 'Invalid measurement type. Use "bmi" or "jump"'
        ], 400);
    }
}

/**
 * Handle POST requests - Save new measurements
 */
function handlePostRequest($db) {
    // Get and validate input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendJSON([
            'success' => false, 
            'error' => 'Invalid JSON input'
        ], 400);
    }
    
    // Log the received data
    error_log("Received measurement data: " . json_encode($input));
    
    // Validate required fields
    $missing = validateRequired($input, ['user_id', 'type']);
    if (!empty($missing)) {
        sendJSON([
            'success' => false, 
            'error' => 'Missing required fields: ' . implode(', ', $missing)
        ], 400);
    }
    
    $userId = trim($input['user_id']);
    $type = trim($input['type']);
    $date = isset($input['date']) ? trim($input['date']) : date('Y-m-d');
    
    // Verify student exists
    $stmt = $db->prepare("SELECT user_id, gender FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    $student = $stmt->fetch();
    
    if (!$student) {
        sendJSON([
            'success' => false, 
            'error' => 'Student not found'
        ], 404);
    }
    
    if ($type === 'bmi') {
        saveBMIMeasurement($db, $userId, $input, $date);
    } elseif ($type === 'jump') {
        saveJumpMeasurement($db, $userId, $input, $date, $student['gender']);
    } else {
        sendJSON([
            'success' => false, 
            'error' => 'Invalid measurement type'
        ], 400);
    }
}

/**
 * Save BMI measurement to database
 */
function saveBMIMeasurement($db, $userId, $input, $date) {
    // Validate BMI-specific fields
    if (!isset($input['weight']) || !isset($input['height'])) {
        sendJSON([
            'success' => false, 
            'error' => 'Weight and height are required for BMI measurement'
        ], 400);
    }
    
    $weight = floatval($input['weight']);
    $height = floatval($input['height']);
    
    // Validate measurements
    if ($weight <= 0 || $height <= 0) {
        sendJSON([
            'success' => false, 
            'error' => 'Invalid measurements. Weight and height must be positive numbers'
        ], 400);
    }
    
    if ($weight > 300 || $height > 300) {
        sendJSON([
            'success' => false, 
            'error' => 'Measurements exceed reasonable limits'
        ], 400);
    }
    
    // Calculate BMI
    $heightInMeters = $height / 100;
    $bmi = $weight / ($heightInMeters * $heightInMeters);
    $bmi = round($bmi, 2);
    
    // Determine rating
    if ($bmi < 18.5) {
        $rating = 'Underweight';
    } elseif ($bmi < 25) {
        $rating = 'Normal';
    } elseif ($bmi < 30) {
        $rating = 'Overweight';
    } else {
        $rating = 'Obese';
    }
    
    // Begin transaction for atomic operations
    $db->beginTransaction();
    
    try {
        // Insert or update BMI history
        $stmt = $db->prepare("
            INSERT INTO bmi_history 
            (user_id, measurement_date, weight, height, bmi, rating) 
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                weight = VALUES(weight),
                height = VALUES(height),
                bmi = VALUES(bmi),
                rating = VALUES(rating)
        ");
        
        $stmt->execute([$userId, $date, $weight, $height, $bmi, $rating]);
        
        error_log("✓ BMI history record saved/updated for user: $userId");
        
        // Update student's current BMI data
        $stmt = $db->prepare("
            UPDATE students 
            SET current_weight = ?,
                current_height = ?,
                updated_bmi_date = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE user_id = ?
        ");
        
        $stmt->execute([$weight, $height, $date, $userId]);
        
        error_log("✓ Student record updated with current BMI data for user: $userId");
        
        // Commit transaction
        $db->commit();
        
        // Log success
        error_log("✓✓✓ BMI measurement saved successfully for user: $userId - BMI: $bmi, Rating: $rating");
        
        // Return success with data
        sendJSON([
            'success' => true,
            'message' => 'BMI measurement saved successfully',
            'data' => [
                'user_id' => $userId,
                'weight' => $weight,
                'height' => $height,
                'bmi' => $bmi,
                'rating' => $rating,
                'date' => $date
            ]
        ], 201);
        
    } catch (Exception $e) {
        $db->rollBack();
        error_log("✗ Error saving BMI: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Save Jump measurement to database
 */
function saveJumpMeasurement($db, $userId, $input, $date, $gender) {
    // Validate jump-specific fields
    if (!isset($input['standing_reach']) || !isset($input['jump_reach'])) {
        sendJSON([
            'success' => false, 
            'error' => 'Standing reach and jump reach are required'
        ], 400);
    }
    
    $standingReach = floatval($input['standing_reach']);
    $jumpReach = floatval($input['jump_reach']);
    
    // Validate measurements
    if ($standingReach <= 0 || $jumpReach <= 0) {
        sendJSON([
            'success' => false, 
            'error' => 'Invalid measurements. Reach values must be positive'
        ], 400);
    }
    
    if ($jumpReach < $standingReach) {
        sendJSON([
            'success' => false, 
            'error' => 'Jump reach cannot be less than standing reach'
        ], 400);
    }
    
    // Calculate jump height and vertical jump
    $jumpHeight = round($jumpReach - $standingReach, 2);
    $verticalJump = $jumpHeight; // Same value for consistency
    
    // Determine rating based on gender
    $isMale = strtolower($gender) === 'male';
    
    if ($isMale) {
        if ($verticalJump >= 73.7) {
            $rating = 'Excellent';
        } elseif ($verticalJump >= 63.5) {
            $rating = 'Good';
        } elseif ($verticalJump >= 53.3) {
            $rating = 'Average';
        } elseif ($verticalJump >= 40.6) {
            $rating = 'Below Average';
        } else {
            $rating = 'Poor';
        }
    } else {
        if ($verticalJump >= 63.5) {
            $rating = 'Excellent';
        } elseif ($verticalJump >= 50.8) {
            $rating = 'Good';
        } elseif ($verticalJump >= 33.0) {
            $rating = 'Average';
        } elseif ($verticalJump >= 17.8) {
            $rating = 'Below Average';
        } else {
            $rating = 'Poor';
        }
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        // Insert or update jump history
        $stmt = $db->prepare("
            INSERT INTO jump_history 
            (user_id, measurement_date, standing_reach, jump_reach, 
             jump_height, vertical_jump, rating) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                standing_reach = VALUES(standing_reach),
                jump_reach = VALUES(jump_reach),
                jump_height = VALUES(jump_height),
                vertical_jump = VALUES(vertical_jump),
                rating = VALUES(rating)
        ");
        
        $stmt->execute([
            $userId, $date, $standingReach, $jumpReach, 
            $jumpHeight, $verticalJump, $rating
        ]);
        
        error_log("✓ Jump history record saved/updated for user: $userId");
        
        // Update student's current jump data
        $stmt = $db->prepare("
            UPDATE students 
            SET current_standing_reach = ?,
                current_jump_reach = ?,
                current_jump_height = ?,
                updated_jump_date = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE user_id = ?
        ");
        
        $stmt->execute([
            $standingReach, $jumpReach, $jumpHeight, 
            $date, $userId
        ]);
        
        error_log("✓ Student record updated with current jump data for user: $userId");
        
        // Commit transaction
        $db->commit();
        
        // Log success
        error_log("✓✓✓ Jump measurement saved successfully for user: $userId - Jump: $verticalJump cm, Rating: $rating");
        
        // Return success with data
        sendJSON([
            'success' => true,
            'message' => 'Jump measurement saved successfully',
            'data' => [
                'user_id' => $userId,
                'standing_reach' => $standingReach,
                'jump_reach' => $jumpReach,
                'jump_height' => $jumpHeight,
                'vertical_jump' => $verticalJump,
                'rating' => $rating,
                'date' => $date
            ]
        ], 201);
        
    } catch (Exception $e) {
        $db->rollBack();
        error_log("✗ Error saving jump measurement: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Handle DELETE requests - Remove measurement
 */
function handleDeleteRequest($db) {
    // Validate required parameters
    if (!isset($_GET['user_id']) || !isset($_GET['type']) || !isset($_GET['date'])) {
        sendJSON([
            'success' => false, 
            'error' => 'User ID, type, and date required'
        ], 400);
    }
    
    $userId = trim($_GET['user_id']);
    $type = trim($_GET['type']);
    $date = trim($_GET['date']);
    
    try {
        if ($type === 'bmi') {
            $stmt = $db->prepare("
                DELETE FROM bmi_history 
                WHERE user_id = ? AND measurement_date = ?
            ");
            $stmt->execute([$userId, $date]);
            
        } elseif ($type === 'jump') {
            $stmt = $db->prepare("
                DELETE FROM jump_history 
                WHERE user_id = ? AND measurement_date = ?
            ");
            $stmt->execute([$userId, $date]);
            
        } else {
            sendJSON([
                'success' => false, 
                'error' => 'Invalid measurement type'
            ], 400);
        }
        
        if ($stmt->rowCount() > 0) {
            error_log("✓ Deleted $type measurement for user: $userId on date: $date");
            sendJSON([
                'success' => true, 
                'message' => 'Measurement deleted successfully'
            ]);
        } else {
            sendJSON([
                'success' => false, 
                'error' => 'Measurement not found'
            ], 404);
        }
        
    } catch (PDOException $e) {
        error_log("✗ Error deleting measurement: " . $e->getMessage());
        sendJSON([
            'success' => false, 
            'error' => 'Failed to delete measurement'
        ], 500);
    }
}
?>