#!/usr/bin/env python3
"""
VumpIT UWB Server - COMPLETE CORS FIXED VERSION
Receives sensor data, performs trilateration, and publishes to ingest service
✅ FIXED: Complete CORS support WITHOUT duplicate headers
✅ FIXED: Support for both POST and OPTIONS methods
✅ FIXED: Proper JSON content-type handling
"""

import os
import math
import json
import logging
import requests
from datetime import datetime
from flask import Flask, request, jsonify, render_template, make_response
from flask_cors import CORS
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

# Configure logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    handlers=[
        logging.FileHandler('/var/log/vumpit/uwb_server.log'),
        logging.StreamHandler()
    ]
)
logger = logging.getLogger(__name__)

# Initialize Flask app
app = Flask(__name__)

# ✅ CORS CONFIGURATION - ONLY USE Flask-CORS (no @app.after_request)
default_origins = os.getenv(
    'UWB_ALLOWED_ORIGINS',
    'http://localhost,http://127.0.0.1,http://192.168.254.103'
)
allowed_origins = [origin.strip() for origin in default_origins.split(',') if origin.strip()]

CORS(
    app,
    resources={
        r"/uwb*": {
            "origins": allowed_origins,
            "methods": ["GET", "POST", "OPTIONS"],
            "allow_headers": ["Content-Type", "Authorization", "X-API-Key", "Accept"],
            "expose_headers": ["Content-Length", "X-JSON"],
            "supports_credentials": False,
            "max_age": 3600,
        },
        r"/uwb_data": {
            "origins": allowed_origins,
            "methods": ["POST", "OPTIONS"],
            "allow_headers": ["Content-Type", "Authorization", "X-API-Key", "Accept"],
            "expose_headers": ["Content-Length", "X-JSON"],
            "supports_credentials": False,
            "max_age": 3600,
        },
        r"/dashboard": {
            "origins": allowed_origins,
            "methods": ["GET"],
            "allow_headers": ["Content-Type", "Authorization", "X-API-Key", "Accept"],
            "expose_headers": ["Content-Length", "X-JSON"],
            "supports_credentials": False,
            "max_age": 3600,
        },
    },
)

# Configuration
INGEST_API = os.getenv('API_BASE_URL', 'http://192.168.254.103:5001/api/v1')
API_KEY = os.getenv('SENSOR_API_KEY', 'vumpit_dev_key_2024_CHANGE_IN_PRODUCTION')
DEVICE_ID = os.getenv('DEVICE_ID', 'raspi01')
PUBLISH_ENABLED = os.getenv('PUBLISH_ENABLED', 'True').lower() == 'true'

# Anchor coordinates (3D positions in meters)
ANCHORS = {
    'A': (0.0, 0.0, 0.4),
    'B': (2.0, 0.0, 0.4),
    'C': (1.0, 1.5, 3.66)
}

# Store latest readings
data_store = {
    "A": None,
    "B": None,
    "C": None,
    "x": None,
    "y": None,
    "z": None,
    "weight": None,
    "current_user_id": None,
    "last_update": None
}


# ========================================
# TRILATERATION FUNCTIONS
# ========================================

def trilaterate_3d(P1, P2, P3, r1, r2, r3):
    """
    Perform 3D trilateration to find position from three anchor distances.
    """
    x1, y1, z1 = P1
    x2, y2, z2 = P2
    x3, y3, z3 = P3

    # Calculate vectors
    P1P2 = (x2 - x1, y2 - y1, z2 - z1)
    P1P3 = (x3 - x1, y3 - y1, z3 - z1)

    # Distance between P1 and P2
    d = math.sqrt(sum(p**2 for p in P1P2))

    # Unit vector from P1 to P2
    ex = tuple(P1P2[i] / d for i in range(3))
    
    # Signed magnitude of the projection of P1P3 onto ex
    i = sum(ex[j] * P1P3[j] for j in range(3))

    # Vector from P1 to P3 perpendicular to ex
    temp = (P1P3[0] - i * ex[0],
            P1P3[1] - i * ex[1],
            P1P3[2] - i * ex[2])

    # Normalize to get ey
    temp_norm = math.sqrt(sum(t*t for t in temp))
    ey = tuple(t / temp_norm for t in temp)

    # Cross product ex × ey to get ez
    ez = (
        ex[1]*ey[2] - ex[2]*ey[1],
        ex[2]*ey[0] - ex[0]*ey[2],
        ex[0]*ey[1] - ex[1]*ey[0]
    )

    # Signed magnitude of projection of P1P3 onto ey
    j = sum(ey[m] * P1P3[m] for m in range(3))

    # Calculate x, y coordinates in the new coordinate system
    x = (r1*r1 - r2*r2 + d*d) / (2*d)
    y = (r1*r1 - r3*r3 + i*i + j*j - 2*i*x) / (2*j)

    # Calculate z
    z_sq = r1*r1 - x*x - y*y
    if z_sq < 0:
        z_sq = 0
    z = math.sqrt(z_sq)

    # Transform back to original coordinate system
    sol1 = (x1 + ex[0]*x + ey[0]*y + ez[0]*z,
            y1 + ex[1]*x + ey[1]*y + ez[1]*z,
            z1 + ex[2]*x + ey[2]*y + ez[2]*z)

    sol2 = (x1 + ex[0]*x + ey[0]*y - ez[0]*z,
            y1 + ex[1]*x + ey[1]*y - ez[1]*z,
            z1 + ex[2]*x + ey[2]*y - ez[2]*z)

    return sol1 if sol1[2] > sol2[2] else sol2


def publish_to_ingest(data):
    """Publish sensor data to the ingest service API."""
    if not PUBLISH_ENABLED:
        logger.debug("Publishing disabled")
        return False
    
    try:
        url = f"{INGEST_API}/sensor/publish"
        
        payload = {
            'api_key': API_KEY,
            'device_id': DEVICE_ID,
            'user_id': data_store.get('current_user_id'),
            'timestamp': datetime.utcnow().isoformat() + 'Z',
            'source': 'uwb_sensor',
            **data
        }
        
        logger.info(f"📤 Publishing to {url}")
        logger.debug(f"Payload: {json.dumps(payload, indent=2)}")
        
        response = requests.post(
            url,
            json=payload,
            timeout=5,
            headers={'Content-Type': 'application/json'}
        )
        
        response.raise_for_status()
        result = response.json()
        
        if result.get('success'):
            logger.info(f"✅ Published successfully: {result.get('measurement_id')}")
            return True
        else:
            logger.error(f"❌ Publish failed: {result.get('error')}")
            return False
            
    except Exception as e:
        logger.error(f"❌ Publish error: {e}", exc_info=True)
        return False


# ========================================
# FLASK ROUTES WITH COMPLETE CORS SUPPORT
# ========================================

@app.route('/health', methods=['GET', 'OPTIONS'])
def health_check():
    """Health check endpoint with CORS support"""
    if request.method == 'OPTIONS':
        return '', 204
        
    return jsonify({
        'status': 'healthy',
        'service': 'vumpit-uwb-server',
        'version': '2.5.0',
        'cors_enabled': True,
        'publish_enabled': PUBLISH_ENABLED,
        'ingest_api': INGEST_API,
        'device_id': DEVICE_ID,
        'current_user': data_store.get('current_user_id'),
        'timestamp': datetime.now().isoformat()
    })


@app.route('/uwb_data', methods=['POST', 'OPTIONS'])
def uwb_data():
    """
    Receive UWB distance data and weight measurements from sensors.
    Compatible with existing ESP32 code.
    """
    if request.method == 'OPTIONS':
        return '', 204
        
    form = request.form
    published = []

    # Handle UWB distances
    if "A" in form and "B" in form and "C" in form:
        try:
            A = float(form["A"])
            B = float(form["B"])
            C = float(form["C"])

            data_store["A"] = A
            data_store["B"] = B
            data_store["C"] = C

            # Perform 3D trilateration
            x, y, z = trilaterate_3d(
                ANCHORS['A'], ANCHORS['B'], ANCHORS['C'],
                A, B, C
            )

            data_store["x"] = round(x, 4)
            data_store["y"] = round(y, 4)
            data_store["z"] = round(z, 4)
            data_store["last_update"] = datetime.now().isoformat()

            logger.info(f"📍 Position: x={x:.3f}, y={y:.3f}, z={z:.3f}")

            if publish_to_ingest({
                'measurement_type': 'position',
                'x': data_store["x"],
                'y': data_store["y"],
                'z': data_store["z"],
                'height': round(z * 100, 2)
            }):
                published.append('position')

        except Exception as e:
            logger.error(f"❌ Error processing UWB data: {e}", exc_info=True)

    # Handle weight data
    if "weight" in form:
        try:
            w = float(form["weight"])
            data_store["weight"] = round(w, 2)
            data_store["last_update"] = datetime.now().isoformat()
            
            logger.info(f"⚖️ Weight: {w} kg")

            if publish_to_ingest({
                'measurement_type': 'weight',
                'weight': data_store["weight"]
            }):
                published.append('weight')

        except Exception as e:
            logger.error(f"❌ Error processing weight: {e}", exc_info=True)

    return jsonify({
        'success': True,
        'published': published,
        'data_store': {k: v for k, v in data_store.items() if k != 'current_user_id'}
    })


@app.route('/uwb', methods=['GET', 'OPTIONS'])
def get_data():
    """Get current sensor readings with CORS support"""
    if request.method == 'OPTIONS':
        return '', 204
        
    return jsonify({
        'success': True,
        'data': {k: v for k, v in data_store.items() if k != 'current_user_id'},
        'timestamp': datetime.now().isoformat()
    })


@app.route('/uwb/set_user', methods=['POST', 'OPTIONS'])
def set_user():
    """
    Set the current user ID for measurements.
    ✅ FIXED: Complete CORS preflight support + JSON content-type handling
    """
    # Handle OPTIONS preflight
    if request.method == 'OPTIONS':
        return '', 204
    
    try:
        # Handle both JSON and form data
        if request.is_json:
            data = request.get_json()
        elif request.form:
            data = request.form.to_dict()
        else:
            # Try to parse as JSON even if Content-Type is wrong
            try:
                data = json.loads(request.data.decode('utf-8'))
            except:
                data = None
        
        if not data:
            logger.error("❌ No data received in set_user request")
            return jsonify({
                'success': False,
                'error': 'No data provided'
            }), 400
        
        user_id = data.get('user_id')
        
        if not user_id:
            logger.error("❌ Missing user_id in request")
            return jsonify({
                'success': False,
                'error': 'user_id required'
            }), 400
        
        data_store['current_user_id'] = user_id
        logger.info(f"👤 Current user set to: {user_id}")
        
        return jsonify({
            'success': True,
            'user_id': user_id,
            'message': f'User {user_id} set successfully'
        })
        
    except Exception as e:
        logger.error(f"❌ Error setting user: {e}", exc_info=True)
        return jsonify({
            'success': False,
            'error': str(e)
        }), 500


@app.route('/uwb/clear_user', methods=['POST', 'OPTIONS'])
def clear_user():
    """Clear the current user ID with CORS support"""
    # Handle OPTIONS preflight
    if request.method == 'OPTIONS':
        return '', 204
    
    old_user = data_store.get('current_user_id')
    data_store['current_user_id'] = None
    logger.info(f"👤 Cleared user: {old_user}")
    
    return jsonify({
        'success': True,
        'cleared_user': old_user
    })


@app.route('/dashboard')
def dashboard():
    """Dashboard page (optional)"""
    return render_template('dashboard.html')


# ========================================
# ERROR HANDLERS
# ========================================

@app.errorhandler(404)
def not_found(error):
    """Handle 404 errors"""
    return jsonify({
        'success': False,
        'error': 'Endpoint not found'
    }), 404


@app.errorhandler(500)
def internal_error(error):
    """Handle 500 errors"""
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
    host = os.getenv('UWB_SERVER_HOST', '0.0.0.0')
    port = int(os.getenv('UWB_SERVER_PORT', 5000))
    debug = os.getenv('UWB_SERVER_DEBUG', 'False').lower() == 'true'
    
    logger.info("=" * 70)
    logger.info("🚀 VumpIT UWB Server Starting (CORS COMPLETELY FIXED)")
    logger.info("=" * 70)
    logger.info(f"Host: {host}")
    logger.info(f"Port: {port}")
    logger.info(f"Debug: {debug}")
    logger.info(f"Ingest API: {INGEST_API}")
    logger.info(f"Auto-publish: {PUBLISH_ENABLED}")
    logger.info(f"Device ID: {DEVICE_ID}")
    logger.info("✅ CORS: Managed by Flask-CORS ONLY (no duplicate headers)")
    logger.info("✅ JSON + Form data support enabled")
    logger.info("✅ OPTIONS preflight handling enabled")
    logger.info("=" * 70)
    
    app.run(
        host=host,
        port=port,
        debug=debug
    )
