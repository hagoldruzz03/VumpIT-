<?php
/**
 * vumpIT Enrollments API
 * Handles class enrollment operations
 */

require_once 'config.php';

header('Content-Type: application/json');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            // Get enrollments by class ID
            if (isset($_GET['class_id'])) {
                $stmt = $db->prepare("
                    SELECT ce.*, s.student_name, s.user_type, s.gender
                    FROM class_enrollments ce
                    LEFT JOIN students s ON ce.user_id = s.user_id
                    WHERE ce.class_id = ?
                    ORDER BY s.student_name
                ");
                $stmt->execute([$_GET['class_id']]);
                sendJSON(['success' => true, 'enrollments' => $stmt->fetchAll()]);
            }
            // Get enrollments by user ID
            elseif (isset($_GET['user_id'])) {
                $stmt = $db->prepare("
                    SELECT ce.*, c.class_name, c.user_college, c.course, c.year, c.section
                    FROM class_enrollments ce
                    LEFT JOIN classes c ON ce.class_id = c.class_id
                    WHERE ce.user_id = ?
                    ORDER BY c.class_name
                ");
                $stmt->execute([$_GET['user_id']]);
                sendJSON(['success' => true, 'enrollments' => $stmt->fetchAll()]);
            }
            // Get all enrollments
            else {
                $stmt = $db->query("SELECT * FROM class_enrollments ORDER BY enrollment_date DESC");
                sendJSON(['success' => true, 'enrollments' => $stmt->fetchAll()]);
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['class_id']) || !isset($input['user_id'])) {
                sendJSON(['success' => false, 'error' => 'Class ID and User ID required'], 400);
            }
            
            $classId = $input['class_id'];
            $userId = $input['user_id'];
            
            // Check if enrollment already exists
            $stmt = $db->prepare("
                SELECT * FROM class_enrollments 
                WHERE class_id = ? AND user_id = ?
            ");
            $stmt->execute([$classId, $userId]);
            
            if ($stmt->fetch()) {
                sendJSON(['success' => false, 'error' => 'Student already enrolled in this class'], 409);
            }
            
            // Check if student exists
            $stmt = $db->prepare("SELECT user_id FROM students WHERE user_id = ?");
            $stmt->execute([$userId]);
            if (!$stmt->fetch()) {
                sendJSON(['success' => false, 'error' => 'Student not found'], 404);
            }
            
            // Check if class exists
            $stmt = $db->prepare("SELECT class_id FROM classes WHERE class_id = ?");
            $stmt->execute([$classId]);
            if (!$stmt->fetch()) {
                sendJSON(['success' => false, 'error' => 'Class not found'], 404);
            }
            
            // Create enrollment
            $stmt = $db->prepare("
                INSERT INTO class_enrollments (class_id, user_id, enrollment_date) 
                VALUES (?, ?, NOW())
            ");
            
            $result = $stmt->execute([$classId, $userId]);
            
            if ($result) {
                // Update class student count
                updateClassCounts($db, $classId);
                
                sendJSON([
                    'success' => true, 
                    'message' => 'Student enrolled successfully'
                ], 201);
            } else {
                sendJSON(['success' => false, 'error' => 'Failed to enroll student'], 500);
            }
            break;
            
        case 'DELETE':
            if (!isset($_GET['class_id']) || !isset($_GET['user_id'])) {
                sendJSON(['success' => false, 'error' => 'Class ID and User ID required'], 400);
            }
            
            $classId = $_GET['class_id'];
            $userId = $_GET['user_id'];
            
            // Delete enrollment
            $stmt = $db->prepare("
                DELETE FROM class_enrollments 
                WHERE class_id = ? AND user_id = ?
            ");
            
            $result = $stmt->execute([$classId, $userId]);
            
            if ($result) {
                // Update class student count
                updateClassCounts($db, $classId);
                
                sendJSON(['success' => true, 'message' => 'Enrollment removed successfully']);
            } else {
                sendJSON(['success' => false, 'error' => 'Failed to remove enrollment'], 500);
            }
            break;
            
        default:
            sendJSON(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    error_log("Enrollments API Error: " . $e->getMessage());
    sendJSON(['success' => false, 'error' => 'Database error occurred'], 500);
}

/**
 * Update class enrollment counts
 */
function updateClassCounts($db, $classId) {
    try {
        // Count total enrolled students
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM class_enrollments 
            WHERE class_id = ?
        ");
        $stmt->execute([$classId]);
        $count = $stmt->fetch()['total'];
        
        // Update class record
        $stmt = $db->prepare("
            UPDATE classes 
            SET total_students = ?, total_all_students = ? 
            WHERE class_id = ?
        ");
        $stmt->execute([$count, $count, $classId]);
        
    } catch (PDOException $e) {
        error_log("Error updating class counts: " . $e->getMessage());
    }
}
?>