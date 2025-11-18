<?php
/**
 * vumpIT Students API - UPDATED VERSION
 * Added: Cascading deletion when class is removed
 * Simplified: Student creation with class metadata auto-population
 */

require_once 'config.php';

header('Content-Type: application/json');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            // Get single student by ID with history
            if (isset($_GET['user_id'])) {
                $stmt = $db->prepare("
                    SELECT s.*, u.user_name as coach_name 
                    FROM students s 
                    LEFT JOIN users u ON s.coach_id = u.user_id 
                    WHERE s.user_id = ?
                ");
                $stmt->execute([$_GET['user_id']]);
                $student = $stmt->fetch();
                
                if ($student) {
                    // Get BMI history
                    $stmt2 = $db->prepare("
                        SELECT * FROM bmi_history 
                        WHERE user_id = ? 
                        ORDER BY measurement_date DESC 
                        LIMIT 30
                    ");
                    $stmt2->execute([$_GET['user_id']]);
                    $student['bmi_history'] = $stmt2->fetchAll();
                    
                    // Get jump history
                    $stmt3 = $db->prepare("
                        SELECT * FROM jump_history 
                        WHERE user_id = ? 
                        ORDER BY measurement_date DESC 
                        LIMIT 30
                    ");
                    $stmt3->execute([$_GET['user_id']]);
                    $student['jump_history'] = $stmt3->fetchAll();
                    
                    sendJSON(['success' => true, 'student' => $student]);
                } else {
                    sendJSON(['success' => false, 'error' => 'Student not found'], 404);
                }
            }
            // Get students by class ID
            elseif (isset($_GET['class_id'])) {
                $stmt = $db->prepare("
                    SELECT s.*, u.user_name as coach_name 
                    FROM students s
                    INNER JOIN class_enrollments ce ON s.user_id = ce.user_id
                    LEFT JOIN users u ON s.coach_id = u.user_id
                    WHERE ce.class_id = ?
                    ORDER BY s.student_name
                ");
                $stmt->execute([$_GET['class_id']]);
                $students = $stmt->fetchAll();
                
                sendJSON(['success' => true, 'students' => $students]);
            }
            // Get students by coach ID
            elseif (isset($_GET['coach_id'])) {
                $stmt = $db->prepare("
                    SELECT s.*, u.user_name as coach_name 
                    FROM students s
                    LEFT JOIN users u ON s.coach_id = u.user_id
                    WHERE s.coach_id = ? 
                    ORDER BY s.student_name
                ");
                $stmt->execute([$_GET['coach_id']]);
                sendJSON(['success' => true, 'students' => $stmt->fetchAll()]);
            }
            // Get all students
            else {
                $stmt = $db->query("
                    SELECT s.*, u.user_name as coach_name 
                    FROM students s
                    LEFT JOIN users u ON s.coach_id = u.user_id
                    ORDER BY s.student_name
                ");
                sendJSON(['success' => true, 'students' => $stmt->fetchAll()]);
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                sendJSON(['success' => false, 'error' => 'Invalid input'], 400);
            }
            
            // Validate required fields (simplified)
            $required = ['user_id', 'student_name', 'gender', 'user_type'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    sendJSON(['success' => false, 'error' => "Missing required field: $field"], 400);
                }
            }
            
            // Check if user ID already exists
            $stmt = $db->prepare("SELECT user_id FROM students WHERE user_id = ?");
            $stmt->execute([$input['user_id']]);
            if ($stmt->fetch()) {
                sendJSON(['success' => false, 'error' => 'User ID already exists'], 409);
            }
            
            // Get sport from coach if coach_id provided
            $sport = 'General';
            if (!empty($input['coach_id'])) {
                $stmt = $db->prepare("SELECT sport FROM users WHERE user_id = ?");
                $stmt->execute([$input['coach_id']]);
                $coach = $stmt->fetch();
                if ($coach) {
                    $sport = $coach['sport'];
                }
            }
            
            // Insert new student (simplified - no measurements on creation)
            $stmt = $db->prepare("
                INSERT INTO students 
                (user_id, student_name, user_type, gender, sport, user_college, 
                 course, year, section, coach_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $input['user_id'],
                $input['student_name'],
                $input['user_type'] ?? 'student',
                $input['gender'],
                $sport,
                $input['user_college'] ?? '',
                $input['course'] ?? '',
                $input['year'] ?? '',
                $input['section'] ?? '',
                $input['coach_id'] ?? null
            ]);
            
            if ($result) {
                // Update coach statistics
                if (!empty($input['coach_id'])) {
                    updateCoachStatistics($db, $input['coach_id']);
                }
                
                sendJSON([
                    'success' => true, 
                    'message' => 'Student created successfully',
                    'user_id' => $input['user_id']
                ], 201);
            } else {
                sendJSON(['success' => false, 'error' => 'Failed to create student'], 500);
            }
            break;
            
        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($_GET['user_id'])) {
                sendJSON(['success' => false, 'error' => 'Invalid request'], 400);
            }
            
            $userId = $_GET['user_id'];
            
            // Build dynamic update query (only basic fields)
            $updates = [];
            $params = [];
            
            $fields = [
                'student_name', 'user_type', 'gender', 'sport', 
                'user_college', 'course', 'year', 'section', 'coach_id'
            ];
            
            foreach ($fields as $field) {
                if (isset($input[$field])) {
                    $updates[] = "$field = ?";
                    $params[] = $input[$field];
                }
            }
            
            if (empty($updates)) {
                sendJSON(['success' => false, 'error' => 'No fields to update'], 400);
            }
            
            $params[] = $userId;
            $sql = "UPDATE students SET " . implode(', ', $updates) . " WHERE user_id = ?";
            
            $stmt = $db->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                // Update coach statistics if coach changed
                if (isset($input['coach_id'])) {
                    updateCoachStatistics($db, $input['coach_id']);
                }
                
                sendJSON(['success' => true, 'message' => 'Student updated successfully']);
            } else {
                sendJSON(['success' => false, 'error' => 'Failed to update student'], 500);
            }
            break;
            
        case 'DELETE':
            if (!isset($_GET['user_id'])) {
                sendJSON(['success' => false, 'error' => 'User ID required'], 400);
            }
            
            $userId = $_GET['user_id'];
            
            // Get coach_id before deletion for statistics update
            $stmt = $db->prepare("SELECT coach_id FROM students WHERE user_id = ?");
            $stmt->execute([$userId]);
            $student = $stmt->fetch();
            $coachId = $student ? $student['coach_id'] : null;
            
            // Delete student (cascading will handle enrollments, history)
            $stmt = $db->prepare("DELETE FROM students WHERE user_id = ?");
            $result = $stmt->execute([$userId]);
            
            if ($result) {
                // Update coach statistics
                if ($coachId) {
                    updateCoachStatistics($db, $coachId);
                }
                
                sendJSON(['success' => true, 'message' => 'Student deleted successfully']);
            } else {
                sendJSON(['success' => false, 'error' => 'Failed to delete student'], 500);
            }
            break;
            
        default:
            sendJSON(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    error_log("Students API Error: " . $e->getMessage());
    sendJSON(['success' => false, 'error' => 'Database error occurred'], 500);
}

/**
 * Update coach statistics after student changes
 */
function updateCoachStatistics($db, $coachId) {
    try {
        // Count total students
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM students 
            WHERE coach_id = ?
        ");
        $stmt->execute([$coachId]);
        $totalStudents = $stmt->fetch()['total'];
        
        // Count athletes
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM students 
            WHERE coach_id = ? AND user_type = 'athlete'
        ");
        $stmt->execute([$coachId]);
        $totalAthletes = $stmt->fetch()['total'];
        
        // Count classes
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM classes 
            WHERE coach_id = ?
        ");
        $stmt->execute([$coachId]);
        $totalClasses = $stmt->fetch()['total'];
        
        // Get sport
        $stmt = $db->prepare("SELECT sport FROM users WHERE user_id = ?");
        $stmt->execute([$coachId]);
        $coach = $stmt->fetch();
        $sport = $coach ? $coach['sport'] : '';
        
        // Update or insert statistics
        $stmt = $db->prepare("
            INSERT INTO coach_statistics 
            (coach_id, sport, total_class, total_students, total_athletes, total_all_students) 
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            total_class = VALUES(total_class),
            total_students = VALUES(total_students),
            total_athletes = VALUES(total_athletes),
            total_all_students = VALUES(total_all_students),
            last_updated = CURRENT_TIMESTAMP
        ");
        
        $stmt->execute([
            $coachId,
            $sport,
            $totalClasses,
            $totalStudents,
            $totalAthletes,
            $totalStudents
        ]);
        
    } catch (PDOException $e) {
        error_log("Error updating coach statistics: " . $e->getMessage());
    }
}
?><?php
/**
 * vumpIT Classes API - UPDATED VERSION
 * Added: Cascading deletion - when class deleted, all enrolled students are deleted
 */

require_once 'config.php';

header('Content-Type: application/json');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            // Get single class by ID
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
            // Get classes by coach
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
            // Get all classes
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
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                sendJSON(['success' => false, 'error' => 'Invalid input'], 400);
            }
            
            // Validate required fields
            $required = ['class_name', 'coach_id', 'user_college', 'course', 'year', 'section'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    sendJSON(['success' => false, 'error' => "Missing required field: $field"], 400);
                }
            }
            
            // Generate class ID
            $classId = 'CLS' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Check if class ID exists
            $stmt = $db->prepare("SELECT class_id FROM classes WHERE class_id = ?");
            $stmt->execute([$classId]);
            while ($stmt->fetch()) {
                $classId = 'CLS' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $stmt->execute([$classId]);
            }
            
            // Get coach's sport
            $stmt = $db->prepare("SELECT sport FROM users WHERE user_id = ?");
            $stmt->execute([$input['coach_id']]);
            $coach = $stmt->fetch();
            $sport = $coach ? $coach['sport'] : 'N/A';
            
            // Insert class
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
            break;
            
        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($_GET['class_id'])) {
                sendJSON(['success' => false, 'error' => 'Invalid request'], 400);
            }
            
            $classId = $_GET['class_id'];
            
            // Build update query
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
            break;
            
        case 'DELETE':
            if (!isset($_GET['class_id'])) {
                sendJSON(['success' => false, 'error' => 'Class ID required'], 400);
            }
            
            $classId = $_GET['class_id'];
            
            // BEGIN CASCADING DELETION
            $db->beginTransaction();
            
            try {
                // 1. Get all student IDs enrolled in this class
                $stmt = $db->prepare("
                    SELECT user_id FROM class_enrollments 
                    WHERE class_id = ?
                ");
                $stmt->execute([$classId]);
                $enrolledStudents = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // 2. Delete all students enrolled in this class
                if (!empty($enrolledStudents)) {
                    $placeholders = implode(',', array_fill(0, count($enrolledStudents), '?'));
                    $stmt = $db->prepare("DELETE FROM students WHERE user_id IN ($placeholders)");
                    $stmt->execute($enrolledStudents);
                    
                    error_log("Deleted " . count($enrolledStudents) . " students from class $classId");
                }
                
                // 3. Delete class (enrollments will cascade via foreign key)
                $stmt = $db->prepare("DELETE FROM classes WHERE class_id = ?");
                $stmt->execute([$classId]);
                
                // 4. Commit transaction
                $db->commit();
                
                sendJSON([
                    'success' => true, 
                    'message' => 'Class and all enrolled students deleted successfully',
                    'students_deleted' => count($enrolledStudents)
                ]);
                
            } catch (Exception $e) {
                $db->rollBack();
                error_log("Error in cascade deletion: " . $e->getMessage());
                sendJSON(['success' => false, 'error' => 'Failed to delete class: ' . $e->getMessage()], 500);
            }
            break;
            
        default:
            sendJSON(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    error_log("Classes API Error: " . $e->getMessage());
    sendJSON(['success' => false, 'error' => 'Database error occurred'], 500);
}
?>