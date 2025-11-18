<?php
/**
 * vumpIT Users API - ENHANCED WITH CASCADING DELETE
 * Version: 2.0 - Cascading Coach Deletion
 * 
 * New Features:
 * - Automatic deletion of coach's students when coach is deleted
 * - Automatic deletion of coach's classes when coach is deleted
 * - Comprehensive deletion logging
 * - Transaction-based deletion for data integrity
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
    error_log("Users API Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    sendJSON([
        'success' => false, 
        'error' => 'Database error occurred',
        'details' => $e->getMessage()
    ], 500);
} catch (Exception $e) {
    error_log("General Error: " . $e->getMessage());
    sendJSON([
        'success' => false, 
        'error' => 'An error occurred',
        'details' => $e->getMessage()
    ], 500);
}

/**
 * Handle GET requests - Retrieve user data
 */
function handleGetRequest($db) {
    // Get single user by ID
    if (isset($_GET['user_id'])) {
        $userId = trim($_GET['user_id']);
        
        $stmt = $db->prepare("
            SELECT 
                user_id,
                user_name,
                user_type,
                sport,
                coach_college,
                gender,
                created_at,
                updated_at
            FROM users 
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // If it's a coach, get their statistics
            if ($user['user_type'] === 'coach') {
                $user['statistics'] = getCoachStatistics($db, $userId);
            }
            
            error_log("✅ User found: " . json_encode($user));
            sendJSON(['success' => true, 'user' => $user]);
        } else {
            error_log("❌ User not found: " . $userId);
            sendJSON(['success' => false, 'error' => 'User not found'], 404);
        }
    } 
    // Get all users
    else {
        $stmt = $db->query("
            SELECT 
                user_id,
                user_name,
                user_type,
                sport,
                coach_college,
                gender,
                created_at,
                updated_at
            FROM users 
            ORDER BY user_type, user_name
        ");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add statistics for coaches
        foreach ($users as &$user) {
            if ($user['user_type'] === 'coach') {
                $user['statistics'] = getCoachStatistics($db, $user['user_id']);
            }
        }
        
        error_log("✅ Retrieved " . count($users) . " users");
        sendJSON(['success' => true, 'users' => $users]);
    }
}

/**
 * Handle POST requests - Create new user
 */
function handlePostRequest($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendJSON(['success' => false, 'error' => 'Invalid JSON input'], 400);
    }
    
    // Validate required fields
    $required = ['user_id', 'user_name', 'user_type'];
    $missing = [];
    foreach ($required as $field) {
        if (!isset($input[$field]) || trim($input[$field]) === '') {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        sendJSON([
            'success' => false, 
            'error' => 'Missing required fields: ' . implode(', ', $missing)
        ], 400);
    }
    
    $userId = trim($input['user_id']);
    
    // Check if user ID already exists
    $stmt = $db->prepare("SELECT user_id FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    
    if ($stmt->fetch()) {
        error_log("❌ Duplicate user ID detected: " . $userId);
        sendJSON([
            'success' => false, 
            'error' => 'User ID already exists in users table'
        ], 409);
    }
    
    // Prepare data for insertion
    $userName = trim($input['user_name']);
    $userType = trim($input['user_type']);
    $sport = isset($input['sport']) ? trim($input['sport']) : '';
    $college = isset($input['coach_college']) ? trim($input['coach_college']) : 
               (isset($input['college']) ? trim($input['college']) : '');
    $gender = isset($input['gender']) ? trim($input['gender']) : '';
    
    // Auto-set sport for admin
    if ($userType === 'admin' && empty($sport)) {
        $sport = 'All Sports';
    }
    
    // Insert new user
    $stmt = $db->prepare("
        INSERT INTO users 
        (user_id, user_name, user_type, sport, coach_college, gender) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    try {
        $result = $stmt->execute([
            $userId,
            $userName,
            $userType,
            $sport,
            $college,
            $gender
        ]);
        
        if ($result) {
            error_log("✅ User created successfully: " . $userId);
            
            // If it's a coach, initialize their statistics
            if ($userType === 'coach') {
                initializeCoachStatistics($db, $userId, $sport);
            }
            
            sendJSON([
                'success' => true, 
                'message' => 'User created successfully',
                'user_id' => $userId
            ], 201);
        } else {
            error_log("❌ Failed to create user: " . $userId);
            sendJSON(['success' => false, 'error' => 'Failed to create user'], 500);
        }
    } catch (PDOException $e) {
        error_log("❌ Database error creating user: " . $e->getMessage());
        
        if ($e->getCode() == 23000 || strpos($e->getMessage(), 'Duplicate') !== false) {
            sendJSON([
                'success' => false, 
                'error' => 'User ID already exists'
            ], 409);
        } else {
            sendJSON([
                'success' => false, 
                'error' => 'Database error: ' . $e->getMessage()
            ], 500);
        }
    }
}

/**
 * Handle PUT requests - Update user
 */
function handlePutRequest($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendJSON(['success' => false, 'error' => 'Invalid JSON input'], 400);
    }
    
    if (!isset($_GET['user_id'])) {
        sendJSON(['success' => false, 'error' => 'User ID required'], 400);
    }
    
    $userId = trim($_GET['user_id']);
    
    // Check if user exists
    $stmt = $db->prepare("SELECT user_id, user_type FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $existingUser = $stmt->fetch();
    
    if (!$existingUser) {
        sendJSON(['success' => false, 'error' => 'User not found'], 404);
    }
    
    // Build dynamic update query
    $updates = [];
    $params = [];
    
    $allowedFields = ['user_name', 'user_type', 'sport', 'coach_college', 'gender'];
    
    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $updates[] = "$field = ?";
            $params[] = trim($input[$field]);
        }
    }
    
    // Handle college field alias
    if (isset($input['college']) && !isset($input['coach_college'])) {
        $updates[] = "coach_college = ?";
        $params[] = trim($input['college']);
    }
    
    if (empty($updates)) {
        sendJSON(['success' => false, 'error' => 'No fields to update'], 400);
    }
    
    $params[] = $userId;
    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE user_id = ?";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute($params);
    
    if ($result) {
        error_log("✅ User updated successfully: " . $userId);
        sendJSON(['success' => true, 'message' => 'User updated successfully']);
    } else {
        error_log("❌ Failed to update user: " . $userId);
        sendJSON(['success' => false, 'error' => 'Failed to update user'], 500);
    }
}

/**
 * Get coach statistics
 */
function getCoachStatistics($db, $coachId) {
    try {
        // Count students
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM students WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        $studentCount = $stmt->fetch()['count'];
        
        // Count athletes
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM students WHERE coach_id = ? AND user_type = 'athlete'");
        $stmt->execute([$coachId]);
        $athleteCount = $stmt->fetch()['count'];
        
        // Count classes
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM classes WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        $classCount = $stmt->fetch()['count'];
        
        return [
            'total_students' => $studentCount,
            'total_athletes' => $athleteCount,
            'total_classes' => $classCount
        ];
    } catch (PDOException $e) {
        error_log("Error getting coach statistics: " . $e->getMessage());
        return [
            'total_students' => 0,
            'total_athletes' => 0,
            'total_classes' => 0
        ];
    }
}

/**
 * Initialize coach statistics
 */
function initializeCoachStatistics($db, $coachId, $sport) {
    try {
        $stmt = $db->prepare("
            INSERT INTO coach_statistics 
            (coach_id, sport, total_class, total_students, total_athletes, total_all_students) 
            VALUES (?, ?, 0, 0, 0, 0)
            ON DUPLICATE KEY UPDATE
            sport = VALUES(sport)
        ");
        $stmt->execute([$coachId, $sport]);
        error_log("✅ Coach statistics initialized for: " . $coachId);
    } catch (PDOException $e) {
        error_log("Error initializing coach statistics: " . $e->getMessage());
    }
}/**
 * Handle DELETE requests - Delete user with cascading
 * CRITICAL: Implements cascading delete for coaches
 */
function handleDeleteRequest($db) {
    if (!isset($_GET['user_id'])) {
        sendJSON(['success' => false, 'error' => 'User ID required'], 400);
    }
    
    $userId = trim($_GET['user_id']);
    
    // Get user information
    $stmt = $db->prepare("SELECT user_id, user_name, user_type FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        sendJSON(['success' => false, 'error' => 'User not found'], 404);
    }
    
    // If deleting a coach, perform cascading delete
    if ($user['user_type'] === 'coach') {
        $deletionResult = deleteCoachWithCascade($db, $userId, $user['user_name']);
        
        if ($deletionResult['success']) {
            sendJSON([
                'success' => true,
                'message' => 'Coach and all associated data deleted successfully',
                'deleted_items' => $deletionResult['deleted_items'],
                'summary' => $deletionResult['summary']
            ]);
        } else {
            sendJSON([
                'success' => false,
                'error' => $deletionResult['error']
            ], 500);
        }
    } 
    // Regular deletion for non-coach users
    else {
        $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
        $result = $stmt->execute([$userId]);
        
        if ($result) {
            error_log("✅ User deleted successfully: " . $userId);
            sendJSON(['success' => true, 'message' => 'User deleted successfully']);
        } else {
            error_log("❌ Failed to delete user: " . $userId);
            sendJSON(['success' => false, 'error' => 'Failed to delete user'], 500);
        }
    }
}

/**
 * CRITICAL FUNCTION: Delete coach with cascading delete
 * This function ensures complete removal of all coach-related data
 * 
 * @param PDO $db Database connection
 * @param string $coachId Coach user ID
 * @param string $coachName Coach name for logging
 * @return array Result with success status and deletion details
 */
function deleteCoachWithCascade($db, $coachId, $coachName) {
    error_log("🗑️ Starting cascading delete for coach: $coachId ($coachName)");
    
    // Initialize tracking variables
    $deletedItems = [
        'students' => [],
        'classes' => [],
        'enrollments' => 0,
        'bmi_records' => 0,
        'jump_records' => 0,
        'statistics' => false
    ];
    
    try {
        // Start transaction for atomic operation
        $db->beginTransaction();
        
        // Step 1: Get all students assigned to this coach
        $stmt = $db->prepare("SELECT user_id, student_name FROM students WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("📊 Found " . count($students) . " students to delete");
        
        // Step 2: Delete each student and their data
        foreach ($students as $student) {
            $studentId = $student['user_id'];
            $studentName = $student['student_name'];
            
            // Delete student's BMI history
            $stmt = $db->prepare("DELETE FROM bmi_history WHERE user_id = ?");
            $stmt->execute([$studentId]);
            $bmiDeleted = $stmt->rowCount();
            $deletedItems['bmi_records'] += $bmiDeleted;
            
            // Delete student's jump history
            $stmt = $db->prepare("DELETE FROM jump_history WHERE user_id = ?");
            $stmt->execute([$studentId]);
            $jumpDeleted = $stmt->rowCount();
            $deletedItems['jump_records'] += $jumpDeleted;
            
            // Delete student's class enrollments
            $stmt = $db->prepare("DELETE FROM class_enrollments WHERE user_id = ?");
            $stmt->execute([$studentId]);
            $enrollmentsDeleted = $stmt->rowCount();
            $deletedItems['enrollments'] += $enrollmentsDeleted;
            
            // Delete the student record
            $stmt = $db->prepare("DELETE FROM students WHERE user_id = ?");
            $stmt->execute([$studentId]);
            
            $deletedItems['students'][] = [
                'user_id' => $studentId,
                'name' => $studentName,
                'bmi_records' => $bmiDeleted,
                'jump_records' => $jumpDeleted,
                'enrollments' => $enrollmentsDeleted
            ];
            
            error_log("  ✅ Deleted student: $studentId ($studentName) - BMI: $bmiDeleted, Jump: $jumpDeleted, Enrollments: $enrollmentsDeleted");
        }
        
        // Step 3: Get all classes taught by this coach
        $stmt = $db->prepare("SELECT class_id, class_name FROM classes WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("📚 Found " . count($classes) . " classes to delete");
        
        // Step 4: Delete each class and its enrollments
        foreach ($classes as $class) {
            $classId = $class['class_id'];
            $className = $class['class_name'];
            
            // Delete class enrollments
            $stmt = $db->prepare("DELETE FROM class_enrollments WHERE class_id = ?");
            $stmt->execute([$classId]);
            $classEnrollments = $stmt->rowCount();
            
            // Delete the class
            $stmt = $db->prepare("DELETE FROM classes WHERE class_id = ?");
            $stmt->execute([$classId]);
            
            $deletedItems['classes'][] = [
                'class_id' => $classId,
                'name' => $className,
                'enrollments' => $classEnrollments
            ];
            
            error_log("  ✅ Deleted class: $classId ($className) - Enrollments: $classEnrollments");
        }
        
        // Step 5: Delete coach statistics
        $stmt = $db->prepare("DELETE FROM coach_statistics WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        if ($stmt->rowCount() > 0) {
            $deletedItems['statistics'] = true;
            error_log("  ✅ Deleted coach statistics");
        }
        
        // Step 6: Finally, delete the coach user record
        $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$coachId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("Failed to delete coach user record");
        }
        
        // Commit transaction
        $db->commit();
        
        // Build summary message
        $summary = sprintf(
            "Coach '%s' deleted successfully. Removed: %d students, %d classes, %d enrollments, %d BMI records, %d jump records",
            $coachName,
            count($deletedItems['students']),
            count($deletedItems['classes']),
            $deletedItems['enrollments'],
            $deletedItems['bmi_records'],
            $deletedItems['jump_records']
        );
        
        error_log("✅✅✅ Cascading delete completed successfully for coach: $coachId");
        error_log($summary);
        
        return [
            'success' => true,
            'deleted_items' => $deletedItems,
            'summary' => $summary
        ];
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        
        error_log("❌ Error during cascading delete for coach $coachId: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        
        return [
            'success' => false,
            'error' => 'Failed to delete coach and associated data: ' . $e->getMessage()
        ];
    }
}

/**
 * Get detailed deletion preview for a coach
 * Useful for confirmation dialogs
 * 
 * @param PDO $db Database connection
 * @param string $coachId Coach user ID
 * @return array Preview of what will be deleted
 */
function getCoachDeletionPreview($db, $coachId) {
    try {
        $preview = [
            'coach_id' => $coachId,
            'students_count' => 0,
            'athletes_count' => 0,
            'classes_count' => 0,
            'total_enrollments' => 0,
            'total_measurements' => 0
        ];
        
        // Count students
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM students WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        $preview['students_count'] = $stmt->fetch()['count'];
        
        // Count athletes
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM students WHERE coach_id = ? AND user_type = 'athlete'");
        $stmt->execute([$coachId]);
        $preview['athletes_count'] = $stmt->fetch()['count'];
        
        // Count classes
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM classes WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        $preview['classes_count'] = $stmt->fetch()['count'];
        
        // Count total enrollments across all classes
        $stmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM class_enrollments ce
            INNER JOIN classes c ON ce.class_id = c.class_id
            WHERE c.coach_id = ?
        ");
        $stmt->execute([$coachId]);
        $preview['total_enrollments'] = $stmt->fetch()['count'];
        
        // Count total measurements (BMI + Jump)
        $stmt = $db->prepare("
            SELECT 
                (SELECT COUNT(*) FROM bmi_history WHERE user_id IN (SELECT user_id FROM students WHERE coach_id = ?)) +
                (SELECT COUNT(*) FROM jump_history WHERE user_id IN (SELECT user_id FROM students WHERE coach_id = ?))
                as count
        ");
        $stmt->execute([$coachId, $coachId]);
        $preview['total_measurements'] = $stmt->fetch()['count'];
        
        return $preview;
        
    } catch (PDOException $e) {
        error_log("Error getting deletion preview: " . $e->getMessage());
        return null;
    }
}/**
 * OPTIONAL: Endpoint to get deletion preview
 * Can be called before actual deletion to show user what will be deleted
 */
if ($method === 'GET' && isset($_GET['deletion_preview']) && isset($_GET['user_id'])) {
    $userId = trim($_GET['user_id']);
    
    // Check if user is a coach
    $stmt = $db->prepare("SELECT user_type FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        sendJSON(['success' => false, 'error' => 'User not found'], 404);
    }
    
    if ($user['user_type'] !== 'coach') {
        sendJSON(['success' => false, 'error' => 'User is not a coach'], 400);
    }
    
    $preview = getCoachDeletionPreview($db, $userId);
    
    if ($preview) {
        sendJSON(['success' => true, 'preview' => $preview]);
    } else {
        sendJSON(['success' => false, 'error' => 'Failed to generate preview'], 500);
    }
}

/**
 * Logging helper function
 */
function logDeletion($type, $id, $name, $details = []) {
    $timestamp = date('Y-m-d H:i:s');
    $detailsStr = !empty($details) ? json_encode($details) : '';
    error_log("[$timestamp] Deleted $type: $id ($name) $detailsStr");
}

/**
 * Validate coach deletion is allowed
 * Can be extended with business rules
 */
function canDeleteCoach($db, $coachId) {
    // Example: Don't allow deletion if coach has active measurements in last 30 days
    // This is optional and can be customized based on requirements
    
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) as recent_count
            FROM (
                SELECT user_id FROM bmi_history 
                WHERE user_id IN (SELECT user_id FROM students WHERE coach_id = ?)
                AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                UNION ALL
                SELECT user_id FROM jump_history 
                WHERE user_id IN (SELECT user_id FROM students WHERE coach_id = ?)
                AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ) as recent_measurements
        ");
        $stmt->execute([$coachId, $coachId]);
        $recentCount = $stmt->fetch()['recent_count'];
        
        // Allow deletion regardless - just log the information
        if ($recentCount > 0) {
            error_log("⚠️ Warning: Coach $coachId has $recentCount recent measurements (last 30 days)");
        }
        
        return [
            'allowed' => true,
            'warnings' => $recentCount > 0 ? ["Coach has $recentCount recent measurements"] : []
        ];
        
    } catch (PDOException $e) {
        error_log("Error checking deletion eligibility: " . $e->getMessage());
        return [
            'allowed' => true,
            'warnings' => []
        ];
    }
}

/**
 * Batch delete helper (for future use)
 * Allows deletion of multiple coaches at once
 */
function batchDeleteCoaches($db, $coachIds) {
    $results = [
        'successful' => [],
        'failed' => []
    ];
    
    foreach ($coachIds as $coachId) {
        // Get coach info
        $stmt = $db->prepare("SELECT user_id, user_name FROM users WHERE user_id = ? AND user_type = 'coach'");
        $stmt->execute([$coachId]);
        $coach = $stmt->fetch();
        
        if (!$coach) {
            $results['failed'][] = [
                'coach_id' => $coachId,
                'error' => 'Coach not found'
            ];
            continue;
        }
        
        // Perform cascading delete
        $deletionResult = deleteCoachWithCascade($db, $coachId, $coach['user_name']);
        
        if ($deletionResult['success']) {
            $results['successful'][] = [
                'coach_id' => $coachId,
                'coach_name' => $coach['user_name'],
                'deleted_items' => $deletionResult['deleted_items']
            ];
        } else {
            $results['failed'][] = [
                'coach_id' => $coachId,
                'coach_name' => $coach['user_name'],
                'error' => $deletionResult['error']
            ];
        }
    }
    
    return $results;
}

/**
 * Archive coach instead of deleting (alternative approach)
 * This keeps the data but marks the coach as inactive
 */
function archiveCoach($db, $coachId) {
    try {
        $db->beginTransaction();
        
        // Add archived_at column if it doesn't exist (migration would handle this)
        // For now, we'll use a status field or similar
        
        // Mark coach as archived
        $stmt = $db->prepare("UPDATE users SET status = 'archived' WHERE user_id = ?");
        $stmt->execute([$coachId]);
        
        // Optionally, also archive their students
        $stmt = $db->prepare("UPDATE students SET status = 'archived' WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        
        // Optionally, archive their classes
        $stmt = $db->prepare("UPDATE classes SET status = 'archived' WHERE coach_id = ?");
        $stmt->execute([$coachId]);
        
        $db->commit();
        
        error_log("✅ Coach $coachId archived successfully");
        
        return [
            'success' => true,
            'message' => 'Coach archived successfully'
        ];
        
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("❌ Error archiving coach: " . $e->getMessage());
        
        return [
            'success' => false,
            'error' => 'Failed to archive coach: ' . $e->getMessage()
        ];
    }
}

/**
 * API Documentation
 * 
 * GET /users.php - Get all users
 * GET /users.php?user_id=COACH001 - Get specific user
 * GET /users.php?user_id=COACH001&deletion_preview=true - Preview what will be deleted
 * 
 * POST /users.php - Create new user
 * Body: {
 *   "user_id": "COACH001",
 *   "user_name": "John Doe",
 *   "user_type": "coach",
 *   "sport": "Basketball",
 *   "coach_college": "College of Engineering",
 *   "gender": "Male"
 * }
 * 
 * PUT /users.php?user_id=COACH001 - Update user
 * Body: {
 *   "user_name": "John Smith",
 *   "sport": "Football"
 * }
 * 
 * DELETE /users.php?user_id=COACH001 - Delete user (with cascading for coaches)
 * 
 * Response Format:
 * {
 *   "success": true,
 *   "message": "Operation completed",
 *   "data": { ... },
 *   "deleted_items": { ... }, // For deletions
 *   "summary": "..." // For deletions
 * }
 */

/**
 * Error codes:
 * 400 - Bad Request (invalid input)
 * 404 - Not Found (user doesn't exist)
 * 405 - Method Not Allowed
 * 409 - Conflict (duplicate user ID)
 * 500 - Internal Server Error
 */

error_log("✅ Users API loaded with cascading delete functionality");
?>