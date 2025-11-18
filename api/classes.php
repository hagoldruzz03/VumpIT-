<?php
/**
 * vumpIT Classes API - FIXED VERSION
 * CRITICAL FIX: Cascading delete for classes → students
 * When a class is deleted, all enrolled students are also deleted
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
            
        case 'PUT':
            handlePutRequest($db);
            break;
            
        case 'DELETE':
            handleDeleteRequest($db);
            break;
            
        default:
            sendJSON(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    error_log("Classes API Error: " . $e->getMessage());
    sendJSON(['success' => false, 'error' => 'Database error occurred'], 500);
}

/**
 * Handle GET requests
 */
function handleGetRequest($db) {
    if (isset($_GET['class_id'])) {
        $stmt = $db->prepare("
            SELECT c.*, u.user_name as coach_name,
            (SELECT COUNT(*) FROM class_enrollments WHERE class_id = c.class_id) as enrolled_count
            FROM classes c 
            LEFT JOIN users u ON c.coach_id = u.user_id 
            WHERE c.class_id = ?
        ");
        $stmt->execute([$_GET['class_id']]);
        $class = $stmt->fetch();
        
        if ($class) {
            sendJSON(['success' => true, 'class' => $class]);
        } else {
            sendJSON(['success' => false, 'error' => 'Class not found'], 404);
        }
    }
    elseif (isset($_GET['coach_id'])) {
        $stmt = $db->prepare("
            SELECT c.*, 
            (SELECT COUNT(*) FROM class_enrollments WHERE class_id = c.class_id) as enrolled_count
            FROM classes c 
            WHERE c.coach_id = ? 
            ORDER BY c.class_name
        ");
        $stmt->execute([$_GET['coach_id']]);
        sendJSON(['success' => true, 'classes' => $stmt->fetchAll()]);
    }
    else {
        $stmt = $db->query("
            SELECT c.*, u.user_name as coach_name,
            (SELECT COUNT(*) FROM class_enrollments WHERE class_id = c.class_id) as enrolled_count
            FROM classes c 
            LEFT JOIN users u ON c.coach_id = u.user_id 
            ORDER BY c.class_name
        ");
        sendJSON(['success' => true, 'classes' => $stmt->fetchAll()]);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendJSON(['success' => false, 'error' => 'Invalid input'], 400);
    }
    
    $required = ['class_name', 'coach_id', 'user_college', 'course', 'year', 'section'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            sendJSON(['success' => false, 'error' => "Missing required field: $field"], 400);
        }
    }
    
    $classId = 'CLS' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    $stmt = $db->prepare("SELECT class_id FROM classes WHERE class_id = ?");
    $stmt->execute([$classId]);
    while ($stmt->fetch()) {
        $classId = 'CLS' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $stmt->execute([$classId]);
    }
    
    $stmt = $db->prepare("SELECT sport FROM users WHERE user_id = ?");
    $stmt->execute([$input['coach_id']]);
    $coach = $stmt->fetch();
    $sport = $coach ? $coach['sport'] : 'N/A';
    
    $stmt = $db->prepare("
        INSERT INTO classes 
        (class_id, class_name, coach_id, sport, user_college, course, year, section, 
         schedule, location, total_students, total_all_students) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)
    ");
    
    $result = $stmt->execute([
        $classId,
        $input['class_name'],
        $input['coach_id'],
        $sport,
        $input['user_college'],
        $input['course'],
        $input['year'],
        $input['section'],
        $input['schedule'] ?? '',
        $input['location'] ?? ''
    ]);
    
    if ($result) {
        sendJSON(['success' => true, 'message' => 'Class created successfully', 'class_id' => $classId], 201);
    } else {
        sendJSON(['success' => false, 'error' => 'Failed to create class'], 500);
    }
}/**
 * Handle PUT requests
 */
function handlePutRequest($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($_GET['class_id'])) {
        sendJSON(['success' => false, 'error' => 'Invalid request'], 400);
    }
    
    $classId = $_GET['class_id'];
    
    $updates = [];
    $params = [];
    
    $fields = ['class_name', 'user_college', 'course', 'year', 'section', 'schedule', 'location'];
    foreach ($fields as $field) {
        if (isset($input[$field])) {
            $updates[] = "$field = ?";
            $params[] = $input[$field];
        }
    }
    
    if (empty($updates)) {
        sendJSON(['success' => false, 'error' => 'No fields to update'], 400);
    }
    
    $params[] = $classId;
    $sql = "UPDATE classes SET " . implode(', ', $updates) . " WHERE class_id = ?";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute($params);
    
    if ($result) {
        sendJSON(['success' => true, 'message' => 'Class updated successfully']);
    } else {
        sendJSON(['success' => false, 'error' => 'Failed to update class'], 500);
    }
}

/**
 * Handle DELETE requests
 * 🔴 CRITICAL FIX: Cascading delete for students
 */
function handleDeleteRequest($db) {
    if (!isset($_GET['class_id'])) {
        sendJSON(['success' => false, 'error' => 'Class ID required'], 400);
    }
    
    $classId = $_GET['class_id'];
    
    // Begin transaction for atomic deletion
    $db->beginTransaction();
    
    try {
        error_log("🗑️ Starting cascading delete for class: $classId");
        
        // Step 1: Get all students enrolled in this class
        $stmt = $db->prepare("
            SELECT user_id 
            FROM class_enrollments 
            WHERE class_id = ?
        ");
        $stmt->execute([$classId]);
        $enrolledStudents = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $studentCount = count($enrolledStudents);
        error_log("📋 Found $studentCount students to delete");
        
        // Step 2: Delete all enrolled students (will cascade to measurements and enrollments)
        if ($studentCount > 0) {
            foreach ($enrolledStudents as $userId) {
                // Delete student (this will cascade delete enrollments, BMI history, jump history)
                $stmt = $db->prepare("DELETE FROM students WHERE user_id = ?");
                $stmt->execute([$userId]);
                error_log("  ✅ Deleted student: $userId");
            }
        }
        
        // Step 3: Delete the class itself
        $stmt = $db->prepare("DELETE FROM classes WHERE class_id = ?");
        $stmt->execute([$classId]);
        error_log("✅ Deleted class: $classId");
        
        // Commit transaction
        $db->commit();
        
        error_log("✅✅✅ Cascading delete completed successfully");
        
        sendJSON([
            'success' => true, 
            'message' => 'Class and all enrolled students deleted successfully',
            'deleted_students' => $studentCount
        ]);
        
    } catch (Exception $e) {
        // Rollback on error
        $db->rollBack();
        error_log("❌ Cascading delete failed: " . $e->getMessage());
        sendJSON([
            'success' => false, 
            'error' => 'Failed to delete class: ' . $e->getMessage()
        ], 500);
    }
}
?>