<?php
/**
 * VumpIT Sensor Data API Bridge
 * PHP bridge between frontend and Flask sensor ingest service
 * Provides REST polling endpoint for real-time measurements
 */

require_once 'config.php';



header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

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
            
        default:
            sendJSON(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
} catch (PDOException $e) {
    error_log("Sensor Data API Error: " . $e->getMessage());
    sendJSON([
        'success' => false, 
        'error' => 'Database error occurred',
        'details' => $e->getMessage()
    ], 500);
} catch (Exception $e) {
    error_log("Sensor Data API Error: " . $e->getMessage());
    sendJSON([
        'success' => false, 
        'error' => 'An error occurred',
        'details' => $e->getMessage()
    ], 500);
}

/**
 * Handle GET requests - Retrieve sensor measurements
 */
function handleGetRequest($db) {
    // Get latest measurement for a user
    if (isset($_GET['action']) && $_GET['action'] === 'latest') {
        getLatestMeasurement($db);
    }
    // Get recent measurements for a user
    elseif (isset($_GET['action']) && $_GET['action'] === 'recent') {
        getRecentMeasurements($db);
    }
    // Get measurements by session
    elseif (isset($_GET['action']) && $_GET['action'] === 'session') {
        getSessionMeasurements($db);
    }
    // Default: Get latest for specified user
    else {
        getLatestMeasurement($db);
    }
}

/**
 * Get latest measurement for a user
 */
function getLatestMeasurement($db) {
    if (!isset($_GET['user_id'])) {
        sendJSON([
            'success' => false,
            'error' => 'user_id parameter required'
        ], 400);
    }
    
    $userId = trim($_GET['user_id']);
    $measurementType = $_GET['measurement_type'] ?? null;
    
    // Build query
    $sql = "
        SELECT 
            id,
            device_id,
            user_id,
            measurement_type,
            weight,
            x,
            y,
            z,
            height,
            standing_reach,
            jump_reach,
            jump_height,
            source,
            sensor_timestamp,
            created_at
        FROM sensor_measurements
        WHERE user_id = ? AND status = 'confirmed'
    ";
    
    $params = [$userId];
    
    if ($measurementType) {
        $sql .= " AND measurement_type = ?";
        $params[] = $measurementType;
    }
    
    $sql .= " ORDER BY sensor_timestamp DESC LIMIT 1";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $measurement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($measurement) {
        // Convert numeric fields to floats
        $numericFields = ['weight', 'x', 'y', 'z', 'height', 'standing_reach', 'jump_reach', 'jump_height'];
        foreach ($numericFields as $field) {
            if (isset($measurement[$field]) && $measurement[$field] !== null) {
                $measurement[$field] = (float) $measurement[$field];
            }
        }
        
        // Format timestamps
        if (isset($measurement['sensor_timestamp'])) {
            $measurement['sensor_timestamp'] = date('c', strtotime($measurement['sensor_timestamp']));
        }
        if (isset($measurement['created_at'])) {
            $measurement['created_at'] = date('c', strtotime($measurement['created_at']));
        }
        
        sendJSON([
            'success' => true,
            'measurement' => $measurement,
            'timestamp' => date('c')
        ]);
    } else {
        sendJSON([
            'success' => false,
            'error' => 'No measurements found',
            'user_id' => $userId
        ], 404);
    }
}

/**
 * Get recent measurements for a user
 */
function getRecentMeasurements($db) {
    if (!isset($_GET['user_id'])) {
        sendJSON([
            'success' => false,
            'error' => 'user_id parameter required'
        ], 400);
    }
    
    $userId = trim($_GET['user_id']);
    $limit = min((int)($_GET['limit'] ?? 20), 100);
    $measurementType = $_GET['measurement_type'] ?? null;
    
    // Build query
    $sql = "
        SELECT 
            id,
            device_id,
            user_id,
            measurement_type,
            weight,
            x,
            y,
            z,
            height,
            standing_reach,
            jump_reach,
            jump_height,
            source,
            sensor_timestamp,
            created_at
        FROM sensor_measurements
        WHERE user_id = ? AND status = 'confirmed'
    ";
    
    $params = [$userId];
    
    if ($measurementType) {
        $sql .= " AND measurement_type = ?";
        $params[] = $measurementType;
    }
    
    $sql .= " ORDER BY sensor_timestamp DESC LIMIT ?";
    $params[] = $limit;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $measurements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format measurements
    foreach ($measurements as &$m) {
        // Convert numeric fields
        $numericFields = ['weight', 'x', 'y', 'z', 'height', 'standing_reach', 'jump_reach', 'jump_height'];
        foreach ($numericFields as $field) {
            if (isset($m[$field]) && $m[$field] !== null) {
                $m[$field] = (float) $m[$field];
            }
        }
        
        // Format timestamps
        if (isset($m['sensor_timestamp'])) {
            $m['sensor_timestamp'] = date('c', strtotime($m['sensor_timestamp']));
        }
        if (isset($m['created_at'])) {
            $m['created_at'] = date('c', strtotime($m['created_at']));
        }
    }
    
    sendJSON([
        'success' => true,
        'count' => count($measurements),
        'measurements' => $measurements,
        'timestamp' => date('c')
    ]);
}

/**
 * Get measurements from a specific session (last N minutes)
 */
function getSessionMeasurements($db) {
    if (!isset($_GET['user_id'])) {
        sendJSON([
            'success' => false,
            'error' => 'user_id parameter required'
        ], 400);
    }
    
    $userId = trim($_GET['user_id']);
    $minutes = min((int)($_GET['minutes'] ?? 10), 60);
    
    $sql = "
        SELECT 
            id,
            device_id,
            user_id,
            measurement_type,
            weight,
            x,
            y,
            z,
            height,
            standing_reach,
            jump_reach,
            jump_height,
            source,
            sensor_timestamp,
            created_at
        FROM sensor_measurements
        WHERE user_id = ? 
        AND status = 'confirmed'
        AND sensor_timestamp >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ORDER BY sensor_timestamp DESC
    ";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$userId, $minutes]);
    $measurements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format measurements
    foreach ($measurements as &$m) {
        $numericFields = ['weight', 'x', 'y', 'z', 'height', 'standing_reach', 'jump_reach', 'jump_height'];
        foreach ($numericFields as $field) {
            if (isset($m[$field]) && $m[$field] !== null) {
                $m[$field] = (float) $m[$field];
            }
        }
        
        if (isset($m['sensor_timestamp'])) {
            $m['sensor_timestamp'] = date('c', strtotime($m['sensor_timestamp']));
        }
        if (isset($m['created_at'])) {
            $m['created_at'] = date('c', strtotime($m['created_at']));
        }
    }
    
    sendJSON([
        'success' => true,
        'count' => count($measurements),
        'session_duration_minutes' => $minutes,
        'measurements' => $measurements,
        'timestamp' => date('c')
    ]);
}/**
 * Handle POST requests - Create measurement session
 */
function handlePostRequest($db) {
    if (!isset($_POST['action'])) {
        sendJSON([
            'success' => false,
            'error' => 'action parameter required'
        ], 400);
    }
    
    $action = $_POST['action'];
    
    switch ($action) {
        case 'start_session':
            startMeasurementSession($db);
            break;
            
        case 'end_session':
            endMeasurementSession($db);
            break;
            
        default:
            sendJSON([
                'success' => false,
                'error' => 'Invalid action'
            ], 400);
    }
}

/**
 * Start a new measurement session
 */
function startMeasurementSession($db) {
    $userId = $_POST['user_id'] ?? null;
    $sessionType = $_POST['session_type'] ?? 'combined';
    $deviceId = $_POST['device_id'] ?? 'web_frontend';
    
    if (!$userId) {
        sendJSON([
            'success' => false,
            'error' => 'user_id required'
        ], 400);
    }
    
    // Generate session ID
    $sessionId = 'session_' . uniqid() . '_' . time();
    
    // Insert session
    $sql = "
        INSERT INTO measurement_sessions 
        (session_id, user_id, device_id, session_type, status, started_at)
        VALUES (?, ?, ?, ?, 'started', NOW())
    ";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$sessionId, $userId, $deviceId, $sessionType]);
    
    if ($result) {
        error_log("✅ Measurement session started: $sessionId for user $userId");
        
        sendJSON([
            'success' => true,
            'session_id' => $sessionId,
            'user_id' => $userId,
            'session_type' => $sessionType,
            'started_at' => date('c')
        ], 201);
    } else {
        sendJSON([
            'success' => false,
            'error' => 'Failed to create session'
        ], 500);
    }
}

/**
 * End a measurement session
 */
function endMeasurementSession($db) {
    $sessionId = $_POST['session_id'] ?? null;
    
    if (!$sessionId) {
        sendJSON([
            'success' => false,
            'error' => 'session_id required'
        ], 400);
    }
    
    // Update session status
    $sql = "
        UPDATE measurement_sessions 
        SET status = 'completed', completed_at = NOW()
        WHERE session_id = ?
    ";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$sessionId]);
    
    if ($result && $stmt->rowCount() > 0) {
        error_log("✅ Measurement session completed: $sessionId");
        
        sendJSON([
            'success' => true,
            'session_id' => $sessionId,
            'completed_at' => date('c')
        ]);
    } else {
        sendJSON([
            'success' => false,
            'error' => 'Session not found or already completed'
        ], 404);
    }
}

/**
 * Helper function to send JSON response
 */

?>
