<?php
/**
 * vumpIT Database Configuration - RASPBERRY PI FIXED VERSION
 * This version includes detailed debugging and error handling
 */

// ========================================
// DATABASE CREDENTIALS
// ========================================
// CRITICAL FIX: Password updated to match your MariaDB configuration
define('DB_HOST', 'localhost');      // Usually 'localhost' for Raspberry Pi
define('DB_USER', 'root');            // Default MySQL user on Raspberry Pi
define('DB_PASS', '');          // ✅ FIXED: Added your MariaDB password
define('DB_NAME', 'vumpit_db');       // Database name
define('DB_PORT', '3306');            // Default MySQL port

// ========================================
// ERROR REPORTING & LOGGING
// ========================================
error_reporting(E_ALL);
ini_set('display_errors', 1);         // Show errors during development
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Create error log file if it doesn't exist
if (!file_exists(__DIR__ . '/error.log')) {
    touch(__DIR__ . '/error.log');
    chmod(__DIR__ . '/error.log', 0666);
}

// ========================================
// CORS HEADERS (Allow API Access)
// ========================================
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ========================================
// TIMEZONE SETTING
// ========================================
date_default_timezone_set('Asia/Manila');

// ========================================
// DATABASE CONNECTION CLASS
// ========================================
class Database {
    private static $instance = null;
    private $connection;
    private $isConnected = false;
    
    private function __construct() {
        $this->connect();
    }
    
    private function connect() {
        try {
            // Step 1: Test basic MySQL connection
            error_log("🔄 Attempting MySQL connection...");
            error_log("   Host: " . DB_HOST);
            error_log("   User: " . DB_USER);
            error_log("   Database: " . DB_NAME);
            error_log("   Port: " . DB_PORT);
            error_log("   Password: " . (DB_PASS ? "SET (hidden)" : "EMPTY"));
            
            // Build DSN
            $dsn = sprintf(
                "mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4",
                DB_HOST,
                DB_PORT,
                DB_NAME
            );
            
            // PDO Options
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            
            // Attempt connection
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Test query
            $stmt = $this->connection->query("SELECT DATABASE() as db, VERSION() as version");
            $info = $stmt->fetch();
            
            $this->isConnected = true;
            
            error_log("✅ Database connected successfully!");
            error_log("   Current DB: " . $info['db']);
            error_log("   MySQL Version: " . $info['version']);
            
            // Verify tables exist
            $this->verifyTables();
            
        } catch(PDOException $e) {
            $this->isConnected = false;
            $errorMsg = $e->getMessage();
            
            error_log("❌ DATABASE CONNECTION FAILED!");
            error_log("   Error Code: " . $e->getCode());
            error_log("   Error Message: " . $errorMsg);
            
            // Provide helpful error messages
            if (strpos($errorMsg, 'Access denied') !== false) {
                $this->showError(
                    'Database Access Denied',
                    'MySQL username or password is incorrect. Check DB_USER and DB_PASS in config.php',
                    [
                        'Current user' => DB_USER,
                        'Current password' => DB_PASS ? 'SET (hidden)' : 'EMPTY',
                        'Expected password' => 'Vumpit',
                        'Suggestion' => 'Verify password in config.php line 13'
                    ]
                );
            } elseif (strpos($errorMsg, 'Unknown database') !== false) {
                $this->showError(
                    'Database Not Found',
                    'The database "' . DB_NAME . '" does not exist',
                    [
                        'Database name' => DB_NAME,
                        'Solution' => 'Run vumpit_database.sql in phpMyAdmin',
                        'phpMyAdmin URL' => 'http://localhost/phpmyadmin'
                    ]
                );
            } elseif (strpos($errorMsg, 'Connection refused') !== false) {
                $this->showError(
                    'MySQL Server Not Running',
                    'Cannot connect to MySQL server',
                    [
                        'Check status' => 'sudo systemctl status mariadb',
                        'Start MySQL' => 'sudo systemctl start mariadb',
                        'Enable on boot' => 'sudo systemctl enable mariadb'
                    ]
                );
            } else {
                $this->showError(
                    'Database Connection Error',
                    $errorMsg,
                    [
                        'Host' => DB_HOST,
                        'Port' => DB_PORT,
                        'Database' => DB_NAME,
                        'User' => DB_USER
                    ]
                );
            }
            
            exit;
        }
    }
    
    private function verifyTables() {
        try {
            $requiredTables = [
                'users', 
                'students', 
                'classes', 
                'class_enrollments', 
                'bmi_history', 
                'jump_history', 
                'coach_statistics'
            ];
            
            $stmt = $this->connection->query("SHOW TABLES");
            $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $missingTables = array_diff($requiredTables, $existingTables);
            
            if (!empty($missingTables)) {
                error_log("⚠️ WARNING: Missing tables: " . implode(', ', $missingTables));
                error_log("   Please run vumpit_database.sql");
                
                $this->showError(
                    'Database Tables Missing',
                    'Some required tables do not exist in the database',
                    [
                        'Missing tables' => implode(', ', $missingTables),
                        'Solution' => 'Run vumpit_database.sql in phpMyAdmin',
                        'SQL file location' => '/var/www/html/VUMPIT/vumpit_database.sql'
                    ]
                );
                exit;
            }
            
            error_log("✅ All required tables exist");
            
        } catch(PDOException $e) {
            error_log("⚠️ Could not verify tables: " . $e->getMessage());
        }
    }
    
    private function showError($title, $message, $details = []) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        
        $response = [
            'success' => false,
            'error' => $title,
            'message' => $message,
            'details' => $details,
            'timestamp' => date('Y-m-d H:i:s'),
            'server' => 'Raspberry Pi - vumpIT'
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT);
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        if (!$this->isConnected) {
            $this->connect();
        }
        return $this->connection;
    }
    
    public function isConnected() {
        return $this->isConnected;
    }
}

// ========================================
// HELPER FUNCTIONS
// ========================================

/**
 * Get database connection
 */
function getDBConnection() {
    $db = Database::getInstance();
    return $db->getConnection();
}

/**
 * Send JSON response
 */
function sendJSON($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    
    // Pretty print for debugging
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    if ($json === false) {
        error_log("❌ JSON encoding error: " . json_last_error_msg());
        echo json_encode([
            'success' => false, 
            'error' => 'JSON encoding failed'
        ]);
    } else {
        echo $json;
    }
    
    exit;
}

/**
 * Validate required fields
 */
function validateRequired($data, $required) {
    $missing = [];
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $missing[] = $field;
        }
    }
    return $missing;
}

// ========================================
// INITIALIZATION TEST
// ========================================
try {
    $testDb = Database::getInstance();
    
    if ($testDb->isConnected()) {
        error_log("✅ Config.php loaded successfully");
        error_log("✅ Database connection ready");
    }
    
} catch (Exception $e) {
    error_log("❌ Config.php initialization failed: " . $e->getMessage());
}
?>
