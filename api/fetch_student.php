<?php
/**
 * vumpIT Fetch Student API
 * Dedicated endpoint for student portal to fetch complete student data
 * Returns student profile with all measurements and history
 */

require_once 'config.php';

header('Content-Type: application/json');

$db = getDBConnection();

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        sendJSON(['success' => false, 'error' => 'Invalid request method'], 405);
    }
    
    // Validate user_id parameter
    if (!isset($_GET['user_id'])) {
        sendJSON(['success' => false, 'error' => 'User ID required'], 400);
    }
    
    $userId = trim($_GET['user_id']);
    
    // Fetch student data with coach information
    $stmt = $db->prepare("
        SELECT 
            s.*,
            u.user_name as coach_name
        FROM students s
        LEFT JOIN users u ON s.coach_id = u.user_id
        WHERE s.user_id = ?
    ");
    
    $stmt->execute([$userId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        sendJSON(['success' => false, 'error' => 'Student not found'], 404);
    }
    
    // Calculate current BMI if weight and height are available
    if ($student['current_weight'] && $student['current_height']) {
        $heightInMeters = $student['current_height'] / 100;
        $bmi = $student['current_weight'] / ($heightInMeters * $heightInMeters);
        $student['current_bmi'] = round($bmi, 2);
        
        // Determine BMI rating
        if ($bmi < 18.5) {
            $student['current_bmi_rating'] = 'Underweight';
        } elseif ($bmi < 25) {
            $student['current_bmi_rating'] = 'Normal';
        } elseif ($bmi < 30) {
            $student['current_bmi_rating'] = 'Overweight';
        } else {
            $student['current_bmi_rating'] = 'Obese';
        }
    } else {
        $student['current_bmi'] = null;
        $student['current_bmi_rating'] = null;
    }
    
    // Calculate vertical jump if standing and jump reach are available
    if ($student['current_standing_reach'] && $student['current_jump_reach']) {
        $verticalJump = $student['current_jump_reach'] - $student['current_standing_reach'];
        $student['current_vertical_jump'] = round($verticalJump, 2);
        
        // Determine jump rating based on gender
        $isMale = strtolower($student['gender']) === 'male';
        
        if ($isMale) {
            if ($verticalJump >= 73.7) {
                $student['current_jump_rating'] = 'Excellent';
            } elseif ($verticalJump >= 63.5) {
                $student['current_jump_rating'] = 'Good';
            } elseif ($verticalJump >= 53.3) {
                $student['current_jump_rating'] = 'Average';
            } elseif ($verticalJump >= 40.6) {
                $student['current_jump_rating'] = 'Below Average';
            } else {
                $student['current_jump_rating'] = 'Poor';
            }
        } else {
            if ($verticalJump >= 63.5) {
                $student['current_jump_rating'] = 'Excellent';
            } elseif ($verticalJump >= 50.8) {
                $student['current_jump_rating'] = 'Good';
            } elseif ($verticalJump >= 33.0) {
                $student['current_jump_rating'] = 'Average';
            } elseif ($verticalJump >= 17.8) {
                $student['current_jump_rating'] = 'Below Average';
            } else {
                $student['current_jump_rating'] = 'Poor';
            }
        }
    } else {
        $student['current_vertical_jump'] = null;
        $student['current_jump_rating'] = null;
    }
    
    // Optionally fetch BMI history (limit to recent 30 records)
    if (isset($_GET['include_history']) && $_GET['include_history'] === 'true') {
        $stmt = $db->prepare("
            SELECT * FROM bmi_history 
            WHERE user_id = ? 
            ORDER BY measurement_date DESC 
            LIMIT 30
        ");
        $stmt->execute([$userId]);
        $student['bmi_history'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch jump history
        $stmt = $db->prepare("
            SELECT * FROM jump_history 
            WHERE user_id = ? 
            ORDER BY measurement_date DESC 
            LIMIT 30
        ");
        $stmt->execute([$userId]);
        $student['jump_history'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Log successful fetch
    error_log("✓ Student profile fetched: {$userId}");
    
    // Return student data
    sendJSON([
        'success' => true,
        'student' => $student
    ]);
    
} catch (PDOException $e) {
    error_log("Fetch Student API Error: " . $e->getMessage());
    sendJSON([
        'success' => false, 
        'error' => 'Database error occurred',
        'details' => $e->getMessage()
    ], 500);
} catch (Exception $e) {
    error_log("Fetch Student API Error: " . $e->getMessage());
    sendJSON([
        'success' => false, 
        'error' => 'An error occurred',
        'details' => $e->getMessage()
    ], 500);
}
?>