-- ========================================
-- VumpIT Real-Time Measurements Schema
-- Migration: 001_create_measurements.sql
-- ========================================

USE vumpit_db;

-- ========================================
-- TABLE: sensor_measurements (Raw sensor data)
-- ========================================
CREATE TABLE IF NOT EXISTS sensor_measurements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_id VARCHAR(50) NOT NULL,
    user_id VARCHAR(50) DEFAULT NULL,
    measurement_type ENUM('weight', 'height', 'standing_reach', 'jump_reach', 'position') NOT NULL,
    
    -- Sensor readings
    weight DECIMAL(6,2) DEFAULT NULL COMMENT 'Weight in kg',
    x DECIMAL(8,4) DEFAULT NULL COMMENT 'X coordinate in meters',
    y DECIMAL(8,4) DEFAULT NULL COMMENT 'Y coordinate in meters', 
    z DECIMAL(8,4) DEFAULT NULL COMMENT 'Z coordinate (height) in meters',
    height DECIMAL(6,2) DEFAULT NULL COMMENT 'Calculated height in cm',
    standing_reach DECIMAL(6,2) DEFAULT NULL COMMENT 'Standing reach in cm',
    jump_reach DECIMAL(6,2) DEFAULT NULL COMMENT 'Jump reach in cm',
    jump_height DECIMAL(6,2) DEFAULT NULL COMMENT 'Vertical jump in cm',
    
    -- Metadata
    raw_json JSON DEFAULT NULL COMMENT 'Full sensor payload for debugging',
    source VARCHAR(50) DEFAULT 'uwb_sensor' COMMENT 'Data source identifier',
    status ENUM('pending', 'confirmed', 'rejected') DEFAULT 'pending',
    sensor_timestamp DATETIME NOT NULL COMMENT 'Timestamp from sensor',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL DEFAULT NULL,
    
    -- Indexes for efficient queries
    INDEX idx_user_id (user_id),
    INDEX idx_device_id (device_id),
    INDEX idx_measurement_type (measurement_type),
    INDEX idx_sensor_timestamp (sensor_timestamp DESC),
    INDEX idx_status (status),
    INDEX idx_user_type_status (user_id, measurement_type, status),
    INDEX idx_created_at (created_at DESC),
    
    FOREIGN KEY (user_id) REFERENCES students(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Real-time sensor measurements';

-- ========================================
-- TABLE: api_keys (Device authentication)
-- ========================================
CREATE TABLE IF NOT EXISTS api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key VARCHAR(64) NOT NULL UNIQUE,
    device_id VARCHAR(50) NOT NULL UNIQUE,
    device_name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_used_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_api_key (api_key),
    INDEX idx_device_id (device_id),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API authentication keys';

-- ========================================
-- TABLE: measurement_sessions (Track measurement sessions)
-- ========================================
CREATE TABLE IF NOT EXISTS measurement_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(50) NOT NULL UNIQUE,
    user_id VARCHAR(50) NOT NULL,
    device_id VARCHAR(50) NOT NULL,
    session_type ENUM('bmi', 'jump', 'combined') NOT NULL,
    status ENUM('started', 'in_progress', 'completed', 'cancelled') DEFAULT 'started',
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_session_id (session_id),
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_started_at (started_at DESC),
    
    FOREIGN KEY (user_id) REFERENCES students(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Measurement session tracking';

-- ========================================
-- TABLE: sensor_audit_log (Complete audit trail)
-- ========================================
CREATE TABLE IF NOT EXISTS sensor_audit_log (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    device_id VARCHAR(50) NOT NULL,
    endpoint VARCHAR(100) NOT NULL,
    method VARCHAR(10) NOT NULL,
    request_payload JSON DEFAULT NULL,
    response_status INT DEFAULT NULL,
    error_message TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_device_id (device_id),
    INDEX idx_created_at (created_at DESC),
    INDEX idx_response_status (response_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Complete sensor API audit log';

-- ========================================
-- Insert default API key for development
-- ========================================
INSERT INTO api_keys (api_key, device_id, device_name, description) 
VALUES (
    'vumpit_dev_key_2024_CHANGE_IN_PRODUCTION',
    'raspi01',
    'Development Raspberry Pi',
    'Default development API key - CHANGE IN PRODUCTION'
) ON DUPLICATE KEY UPDATE device_name = VALUES(device_name);

-- ========================================
-- Sample queries for testing
-- ========================================

-- Get latest measurement for a user
-- SELECT * FROM sensor_measurements 
-- WHERE user_id = 'STU001' 
-- ORDER BY sensor_timestamp DESC 
-- LIMIT 1;

-- Get all measurements in last session
-- SELECT * FROM sensor_measurements 
-- WHERE user_id = 'STU001' 
-- AND sensor_timestamp >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
-- ORDER BY sensor_timestamp DESC;

-- Get measurement statistics by type
-- SELECT 
--     measurement_type,
--     COUNT(*) as count,
--     AVG(weight) as avg_weight,
--     AVG(z) as avg_height
-- FROM sensor_measurements
-- WHERE user_id = 'STU001'
-- GROUP BY measurement_type;

-- Verify API key
-- SELECT * FROM api_keys 
-- WHERE api_key = 'your_api_key_here' 
-- AND is_active = TRUE 
-- AND (expires_at IS NULL OR expires_at > NOW());

COMMIT;

-- ========================================
-- Verification
-- ========================================
SELECT 'Migration completed successfully!' as Status;
SELECT COUNT(*) as api_keys_count FROM api_keys;
SHOW TABLES LIKE 'sensor_%';