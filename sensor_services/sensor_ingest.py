#!/usr/bin/env python3
"""
VumpIT Sensor Ingest Service - COMPLETE CORS FIXED VERSION
Receives sensor data from Raspberry Pi and stores in MariaDB
Provides both REST and WebSocket endpoints for real-time data

FIXES:
- ✅ Complete CORS support WITHOUT duplicate headers
- ✅ OPTIONS preflight handling on ALL endpoints
- ✅ WebSocket CORS configuration
- ✅ DateTime format conversion for MySQL
- ✅ Expanded validation ranges for UWB sensors
"""

import os
import json
import logging
import secrets
from datetime import datetime
from decimal import Decimal
from typing import Optional, Dict, Any

from flask import Flask, request, jsonify
from flask_cors import CORS
from flask_socketio import SocketIO, emit
import mysql.connector
from mysql.connector import pooling
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

# Configure logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    handlers=[
        logging.FileHandler('/var/log/vumpit/sensor_ingest.log'),
        logging.StreamHandler()
    ]
)
logger = logging.getLogger(__name__)

# Initialize Flask app
app = Flask(__name__)
app.config['SECRET_KEY'] = os.getenv('FLASK_SECRET_KEY', secrets.token_hex(32))
app.config['JSON_SORT_KEYS'] = False

# ✅ CORS CONFIGURATION - ONLY USE Flask-CORS (no @app.after_request)
CORS(app, 
    resources={
        r"/*": {
            "origins": "*",
            "methods": ["GET", "POST", "PUT", "DELETE", "OPTIONS"],
            "allow_headers": ["Content-Type", "Authorization", "X-API-Key", "Accept"],
            "expose_headers": ["Content-Length", "X-JSON"],
            "supports_credentials": False,
            "max_age": 3600
        }
    }
)

# Initialize SocketIO with CORS support
socketio = SocketIO(
    app,
    cors_allowed_origins="*",
    async_mode='threading',
    logger=True,
    engineio_logger=True,
    ping_timeout=60,
    ping_interval=25
)

# Database connection pool
DB_CONFIG = {
    'host': os.getenv('DB_HOST', 'localhost'),
    'port': int(os.getenv('DB_PORT', 3306)),
    'user': os.getenv('DB_USER', 'root'),
    'password': os.getenv('DB_PASSWORD', 'Vumpit'),
    'database': os.getenv('DB_NAME', 'vumpit_db'),
    'pool_name': 'vumpit_pool',
    'pool_size': 10,
    'pool_reset_session': True
}

try:
    connection_pool = pooling.MySQLConnectionPool(**DB_CONFIG)
    logger.info("✅ Database connection pool initialized")
except mysql.connector.Error as err:
    logger.error(f"❌ Database connection failed: {err}")
    connection_pool = None


# ========================================
# DATABASE UTILITIES
# ========================================

def get_db_connection():
    """Get database connection from pool"""
    try:
        return connection_pool.get_connection()
    except mysql.connector.Error as err:
        logger.error(f"❌ Failed to get database connection: {err}")
        return None


def execute_query(query: str, params: tuple = None, fetch: bool = False):
    """Execute database query with connection pooling"""
    conn = get_db_connection()
    if not conn:
        return None
    
    try:
        cursor = conn.cursor(dictionary=True)
        cursor.execute(query, params or ())
        
        if fetch:
            result = cursor.fetchall()
        else:
            conn.commit()
            result = cursor.lastrowid
        
        cursor.close()
        return result
    except mysql.connector.Error as err:
        logger.error(f"❌ Query execution failed: {err}")
        logger.error(f"Query: {query}")
        logger.error(f"Params: {params}")
        conn.rollback()
        return None
    finally:
        conn.close()


# ========================================
# AUTHENTICATION
# ========================================

def verify_api_key(api_key: str) -> Optional[Dict[str, Any]]:
    """Verify API key and return device info"""
    query = """
        SELECT id, device_id, device_name, is_active, expires_at
        FROM api_keys
        WHERE api_key = %s 
        AND is_active = TRUE
        AND (expires_at IS NULL OR expires_at > NOW())
    """
    
    result = execute_query(query, (api_key,), fetch=True)
    
    if result and len(result) > 0:
        # Update last_used_at
        update_query = "UPDATE api_keys SET last_used_at = NOW() WHERE id = %s"
        execute_query(update_query, (result[0]['id'],))
        
        logger.info(f"✅ API key verified for device: {result[0]['device_id']}")
        return result[0]
    
    logger.warning(f"⚠️ Invalid API key attempt")
    return None


def require_api_key(f):
    """Decorator to require API key authentication"""
    from functools import wraps
    
    @wraps(f)
    def decorated_function(*args, **kwargs):
        api_key = request.headers.get('X-API-Key') or request.json.get('api_key') if request.json else None
        
        if not api_key:
            logger.warning("❌ Missing API key in request")
            return jsonify({
                'success': False,
                'error': 'API key required',
                'message': 'Include X-API-Key header or api_key in JSON body'
            }), 401
        
        device_info = verify_api_key(api_key)
        if not device_info:
            logger.warning(f"❌ Invalid API key: {api_key[:8]}...")
            return jsonify({
                'success': False,
                'error': 'Invalid API key'
            }), 403
        
        request.device_info = device_info
        return f(*args, **kwargs)
    
    return decorated_function


# ========================================
# SENSOR DATA VALIDATION
# ========================================

def validate_sensor_data(data: Dict[str, Any]) -> tuple[bool, Optional[str]]:
    """Validate incoming sensor data"""
    
    # Check required fields
    if 'device_id' not in data:
        return False, "Missing device_id"
    
    if 'timestamp' not in data:
        return False, "Missing timestamp"
    
    # Validate numeric fields with expanded ranges
    numeric_fields = ['weight', 'x', 'y', 'z', 'height', 'standing_reach', 'jump_reach']
    
    for field in numeric_fields:
        if field in data:
            try:
                value = float(data[field])
                
                # Sanity checks with expanded ranges
                if field == 'weight' and (value < 0 or value > 500):
                    return False, f"Invalid {field}: {value} (must be 0-500 kg)"
                
                if field in ['x', 'y', 'z'] and abs(value) > 20:
                    return False, f"Invalid {field}: {value} (must be -20 to 20 meters)"
                
                if field in ['height', 'standing_reach', 'jump_reach'] and (value < 0 or value > 500):
                    return False, f"Invalid {field}: {value} (must be 0-500 cm)"
                
            except (ValueError, TypeError):
                return False, f"Invalid numeric value for {field}"
    
    # Validate timestamp format
    try:
        datetime.fromisoformat(data['timestamp'].replace('Z', '+00:00'))
    except (ValueError, AttributeError):
        return False, "Invalid timestamp format (use ISO 8601)"
    
    return True, None


# ========================================
# REST API ENDPOINTS WITH CORS SUPPORT
# ========================================

@app.route('/api/v1/health', methods=['GET', 'OPTIONS'])
def health_check():
    """Health check endpoint with CORS support"""
    if request.method == 'OPTIONS':
        return '', 204
        
    db_status = 'connected' if connection_pool else 'disconnected'
    
    return jsonify({
        'status': 'healthy',
        'service': 'vumpit-sensor-ingest',
        'version': '1.3.0',
        'database': db_status,
        'cors_enabled': True,
        'websocket_enabled': True,
        'timestamp': datetime.now().isoformat()
    })


@app.route('/api/v1/sensor/publish', methods=['POST', 'OPTIONS'])
@require_api_key
def publish_sensor_data():
    """
    Receive sensor data from Raspberry Pi
    
    Expected JSON payload:
    {
        "api_key": "your_api_key",
        "device_id": "raspi01",
        "user_id": "STU001",
        "measurement_type": "weight",
        "weight": 62.4,
        "x": 0.12,
        "y": 0.03,
        "z": 1.23,
        "height": 178.5,
        "timestamp": "2025-11-18T12:34:56Z"
    }
    """
    if request.method == 'OPTIONS':
        return '', 204
        
    try:
        data = request.get_json()
        
        if not data:
            return jsonify({
                'success': False,
                'error': 'No JSON data provided'
            }), 400
        
        # Validate sensor data
        is_valid, error_msg = validate_sensor_data(data)
        if not is_valid:
            logger.warning(f"❌ Invalid sensor data: {error_msg}")
            return jsonify({
                'success': False,
                'error': error_msg
            }), 400
        
        # Extract fields
        device_id = data['device_id']
        user_id = data.get('user_id')
        measurement_type = data.get('measurement_type', 'position')
        weight = data.get('weight')
        x = data.get('x')
        y = data.get('y')
        z = data.get('z')
        height = data.get('height')
        standing_reach = data.get('standing_reach')
        jump_reach = data.get('jump_reach')
        jump_height = data.get('jump_height')
        source = data.get('source', 'uwb_sensor')
        
        # Convert ISO timestamp to MySQL format
        sensor_timestamp_raw = data['timestamp']
        try:
            # Parse ISO format and convert to MySQL datetime
            dt = datetime.fromisoformat(sensor_timestamp_raw.replace('Z', '+00:00'))
            sensor_timestamp = dt.strftime('%Y-%m-%d %H:%M:%S')
        except Exception as e:
            logger.warning(f"Timestamp conversion failed: {e}, using raw value")
            sensor_timestamp = sensor_timestamp_raw
        
        # Insert into database
        insert_query = """
            INSERT INTO sensor_measurements 
            (device_id, user_id, measurement_type, weight, x, y, z, height, 
             standing_reach, jump_reach, jump_height, raw_json, source, 
             sensor_timestamp, status)
            VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
        """
        
        params = (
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
            json.dumps(data),
            source,
            sensor_timestamp,
            'confirmed'
        )
        
        measurement_id = execute_query(insert_query, params)
        
        if measurement_id:
            logger.info(f"✅ Measurement saved: ID={measurement_id}, device={device_id}, type={measurement_type}")
            
            # Emit real-time update via WebSocket
            try:
                socketio.emit('measurement_update', {
                    'measurement_id': measurement_id,
                    'device_id': device_id,
                    'user_id': user_id,
                    'measurement_type': measurement_type,
                    'weight': float(weight) if weight else None,
                    'x': float(x) if x else None,
                    'y': float(y) if y else None,
                    'z': float(z) if z else None,
                    'height': float(height) if height else None,
                    'standing_reach': float(standing_reach) if standing_reach else None,
                    'jump_reach': float(jump_reach) if jump_reach else None,
                    'timestamp': sensor_timestamp_raw
                }, namespace='/')
                logger.info(f"✅ WebSocket broadcast sent for measurement ID={measurement_id}")
            except Exception as ws_error:
                logger.warning(f"⚠️ WebSocket broadcast failed (non-critical): {ws_error}")
            
            # Log to audit table
            audit_query = """
                INSERT INTO sensor_audit_log 
                (device_id, endpoint, method, request_payload, response_status, ip_address)
                VALUES (%s, %s, %s, %s, %s, %s)
            """
            execute_query(audit_query, (
                device_id,
                '/api/v1/sensor/publish',
                'POST',
                json.dumps(data),
                200,
                request.remote_addr
            ))
            
            return jsonify({
                'success': True,
                'measurement_id': measurement_id,
                'message': 'Measurement saved successfully'
            }), 201
        else:
            logger.error("❌ Failed to save measurement to database")
            return jsonify({
                'success': False,
                'error': 'Database insert failed'
            }), 500
            
    except Exception as e:
        logger.error(f"❌ Error in publish_sensor_data: {str(e)}", exc_info=True)
        return jsonify({
            'success': False,
            'error': 'Internal server error',
            'details': str(e)
        }), 500


@app.route('/api/v1/measurements/latest', methods=['GET', 'OPTIONS'])
def get_latest_measurement():
    """
    Get latest measurement for a user or device
    
    Query params:
    - user_id: Filter by user ID
    - device_id: Filter by device ID
    - measurement_type: Filter by measurement type
    """
    if request.method == 'OPTIONS':
        return '', 204
        
    user_id = request.args.get('user_id')
    device_id = request.args.get('device_id')
    measurement_type = request.args.get('measurement_type')
    
    if not user_id and not device_id:
        return jsonify({
            'success': False,
            'error': 'user_id or device_id required'
        }), 400
    
    # Build query
    conditions = []
    params = []
    
    if user_id:
        conditions.append("user_id = %s")
        params.append(user_id)
    
    if device_id:
        conditions.append("device_id = %s")
        params.append(device_id)
    
    if measurement_type:
        conditions.append("measurement_type = %s")
        params.append(measurement_type)
    
    conditions.append("status = 'confirmed'")
    
    where_clause = " AND ".join(conditions)
    
    query = f"""
        SELECT 
            id, device_id, user_id, measurement_type,
            weight, x, y, z, height, standing_reach, jump_reach, jump_height,
            source, sensor_timestamp, created_at
        FROM sensor_measurements
        WHERE {where_clause}
        ORDER BY sensor_timestamp DESC
        LIMIT 1
    """
    
    result = execute_query(query, tuple(params), fetch=True)
    
    if result and len(result) > 0:
        measurement = result[0]
        
        # Convert Decimal to float for JSON serialization
        for key in ['weight', 'x', 'y', 'z', 'height', 'standing_reach', 'jump_reach', 'jump_height']:
            if measurement.get(key) is not None:
                measurement[key] = float(measurement[key])
        
        # Convert datetime to ISO string
        if measurement.get('sensor_timestamp'):
            measurement['sensor_timestamp'] = measurement['sensor_timestamp'].isoformat()
        if measurement.get('created_at'):
            measurement['created_at'] = measurement['created_at'].isoformat()
        
        return jsonify({
            'success': True,
            'measurement': measurement
        })
    else:
        return jsonify({
            'success': False,
            'error': 'No measurements found'
        }), 404


@app.route('/api/v1/measurements/recent', methods=['GET', 'OPTIONS'])
def get_recent_measurements():
    """
    Get recent measurements for a user
    
    Query params:
    - user_id: User ID (required)
    - limit: Number of records (default 10, max 100)
    - measurement_type: Filter by type
    """
    if request.method == 'OPTIONS':
        return '', 204
        
    user_id = request.args.get('user_id')
    
    if not user_id:
        return jsonify({
            'success': False,
            'error': 'user_id required'
        }), 400
    
    limit = min(int(request.args.get('limit', 10)), 100)
    measurement_type = request.args.get('measurement_type')
    
    conditions = ["user_id = %s", "status = 'confirmed'"]
    params = [user_id]
    
    if measurement_type:
        conditions.append("measurement_type = %s")
        params.append(measurement_type)
    
    where_clause = " AND ".join(conditions)
    params.append(limit)
    
    query = f"""
        SELECT 
            id, device_id, user_id, measurement_type,
            weight, x, y, z, height, standing_reach, jump_reach, jump_height,
            source, sensor_timestamp, created_at
        FROM sensor_measurements
        WHERE {where_clause}
        ORDER BY sensor_timestamp DESC
        LIMIT %s
    """
    
    results = execute_query(query, tuple(params), fetch=True)
    
    if results:
        measurements = []
        for m in results:
            # Convert Decimal to float
            for key in ['weight', 'x', 'y', 'z', 'height', 'standing_reach', 'jump_reach', 'jump_height']:
                if m.get(key) is not None:
                    m[key] = float(m[key])
            
            # Convert datetime to ISO string
            if m.get('sensor_timestamp'):
                m['sensor_timestamp'] = m['sensor_timestamp'].isoformat()
            if m.get('created_at'):
                m['created_at'] = m['created_at'].isoformat()
            
            measurements.append(m)
        
        return jsonify({
            'success': True,
            'count': len(measurements),
            'measurements': measurements
        })
    else:
        return jsonify({
            'success': True,
            'count': 0,
            'measurements': []
        })


# ========================================
# WEBSOCKET EVENTS
# ========================================

@socketio.on('connect')
def handle_connect():
    """Handle WebSocket client connection"""
    logger.info(f"✅ WebSocket client connected: {request.sid}")
    emit('connection_response', {
        'status': 'connected',
        'sid': request.sid,
        'timestamp': datetime.now().isoformat()
    })


@socketio.on('disconnect')
def handle_disconnect():
    """Handle WebSocket client disconnected"""
    logger.info(f"❌ WebSocket client disconnected: {request.sid}")


@socketio.on('subscribe')
def handle_subscribe(data):
    """Subscribe to specific user's measurements"""
    user_id = data.get('user_id')
    
    if user_id:
        logger.info(f"📡 Client {request.sid} subscribed to user {user_id}")
        emit('subscribe_response', {
            'status': 'subscribed',
            'user_id': user_id
        })
    else:
        emit('subscribe_response', {
            'status': 'error',
            'message': 'user_id required'
        })


@socketio.on('request_latest')
def handle_request_latest(data):
    """Request latest measurement for a user"""
    user_id = data.get('user_id')
    
    if not user_id:
        emit('error', {'message': 'user_id required'})
        return
    
    query = """
        SELECT 
            id, device_id, user_id, measurement_type,
            weight, x, y, z, height, standing_reach, jump_reach, jump_height,
            sensor_timestamp
        FROM sensor_measurements
        WHERE user_id = %s AND status = 'confirmed'
        ORDER BY sensor_timestamp DESC
        LIMIT 1
    """
    
    result = execute_query(query, (user_id,), fetch=True)
    
    if result and len(result) > 0:
        m = result[0]
        
        # Convert Decimal to float
        for key in ['weight', 'x', 'y', 'z', 'height', 'standing_reach', 'jump_reach', 'jump_height']:
            if m.get(key) is not None:
                m[key] = float(m[key])
        
        # Convert datetime
        if m.get('sensor_timestamp'):
            m['sensor_timestamp'] = m['sensor_timestamp'].isoformat()
        
        emit('latest_measurement', m)
    else:
        emit('no_data', {'user_id': user_id})


# ========================================
# ERROR HANDLERS
# ========================================

@app.errorhandler(404)
def not_found(error):
    return jsonify({
        'success': False,
        'error': 'Endpoint not found'
    }), 404


@app.errorhandler(500)
def internal_error(error):
    logger.error(f"Internal server error: {error}")
    return jsonify({
        'success': False,
        'error': 'Internal server error'
    }), 500


# ========================================
# MAIN APPLICATION
# ========================================

if __name__ == '__main__':
    # Ensure log directory exists
    os.makedirs('/var/log/vumpit', exist_ok=True)
    
    # Get configuration from environment
    host = os.getenv('FLASK_HOST', '0.0.0.0')
    port = int(os.getenv('FLASK_PORT', 5001))
    debug = os.getenv('FLASK_DEBUG', 'False').lower() == 'true'
    
    logger.info("=" * 70)
    logger.info("🚀 VumpIT Sensor Ingest Service Starting (CORS FIXED)")
    logger.info("=" * 70)
    logger.info(f"Host: {host}")
    logger.info(f"Port: {port}")
    logger.info(f"Debug: {debug}")
    logger.info(f"Database: {DB_CONFIG['host']}:{DB_CONFIG['port']}/{DB_CONFIG['database']}")
    logger.info("✅ CORS: Managed by Flask-CORS ONLY (no duplicate headers)")
    logger.info("✅ WebSocket: Enabled with CORS support")
    logger.info("=" * 70)
    
    # Run with SocketIO
    socketio.run(
        app,
        host=host,
        port=port,
        debug=debug,
        allow_unsafe_werkzeug=True
    )
