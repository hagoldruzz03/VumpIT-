#!/usr/bin/env python3
"""
VumpIT Sensor Publisher (OPTIONAL)
Reads data from UWB sensors and publishes directly to Flask ingest service

NOTE: This script is OPTIONAL when using uwb_server.py with auto-publish enabled.
Use this only if you want direct UWB → Ingest communication bypassing uwb_server.

RECOMMENDED: Use uwb_server.py with PUBLISH_ENABLED=True instead (simpler)
"""

import os
import sys
import time
import json
import logging
import queue
import threading
from datetime import datetime, timedelta
from typing import Optional, Dict, Any

import requests
from requests.adapters import HTTPAdapter
from urllib3.util.retry import Retry
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

# Configure logging
os.makedirs('/var/log/vumpit', exist_ok=True)
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    handlers=[
        logging.FileHandler('/var/log/vumpit/sensor_publisher.log'),
        logging.StreamHandler()
    ]
)
logger = logging.getLogger(__name__)


# ========================================
# CONFIGURATION
# ========================================

class Config:
    """Sensor publisher configuration"""
    
    # API Configuration
    API_BASE_URL = os.getenv('API_BASE_URL', 'http://localhost:5001/api/v1')
    API_KEY = os.getenv('SENSOR_API_KEY', 'vumpit_dev_key_2024_CHANGE_IN_PRODUCTION')
    DEVICE_ID = os.getenv('DEVICE_ID', 'raspi01')
    
    # UWB Sensor Configuration
    UWB_ENDPOINT = os.getenv('UWB_ENDPOINT', 'http://localhost:5000/uwb')
    UWB_POLL_INTERVAL = float(os.getenv('UWB_POLL_INTERVAL', '0.5'))
    
    # Retry Configuration
    MAX_RETRIES = int(os.getenv('MAX_RETRIES', '5'))
    RETRY_BACKOFF = float(os.getenv('RETRY_BACKOFF', '2.0'))
    RETRY_MAX_WAIT = int(os.getenv('RETRY_MAX_WAIT', '60'))
    
    # Duplicate Suppression
    DUPLICATE_THRESHOLD = float(os.getenv('DUPLICATE_THRESHOLD', '2.0'))
    
    # Queue Configuration
    MAX_QUEUE_SIZE = int(os.getenv('MAX_QUEUE_SIZE', '1000'))
    BATCH_SIZE = int(os.getenv('BATCH_SIZE', '10'))
    
    # Network Configuration
    REQUEST_TIMEOUT = int(os.getenv('REQUEST_TIMEOUT', '10'))
    VERIFY_SSL = os.getenv('VERIFY_SSL', 'True').lower() == 'true'
    
    @classmethod
    def print_config(cls):
        """Print current configuration"""
        logger.info("=" * 60)
        logger.info("Configuration:")
        logger.info(f"  API Base URL:     {cls.API_BASE_URL}")
        logger.info(f"  UWB Endpoint:     {cls.UWB_ENDPOINT}")
        logger.info(f"  Device ID:        {cls.DEVICE_ID}")
        logger.info(f"  Poll Interval:    {cls.UWB_POLL_INTERVAL}s")
        logger.info(f"  Max Retries:      {cls.MAX_RETRIES}")
        logger.info(f"  Verify SSL:       {cls.VERIFY_SSL}")
        logger.info("=" * 60)


# ========================================
# HTTP CLIENT WITH RETRY LOGIC
# ========================================

class RetryHTTPClient:
    """HTTP client with automatic retry and exponential backoff"""
    
    def __init__(self):
        self.session = requests.Session()
        
        retry_strategy = Retry(
            total=Config.MAX_RETRIES,
            backoff_factor=Config.RETRY_BACKOFF,
            status_forcelist=[429, 500, 502, 503, 504],
            allowed_methods=["GET", "POST"]
        )
        
        adapter = HTTPAdapter(max_retries=retry_strategy)
        self.session.mount("http://", adapter)
        self.session.mount("https://", adapter)
        
        self.session.headers.update({
            'X-API-Key': Config.API_KEY,
            'Content-Type': 'application/json',
            'User-Agent': f'VumpIT-Sensor-Publisher/{Config.DEVICE_ID}'
        })
    
    def post(self, url: str, data: Dict[str, Any], timeout: int = None) -> requests.Response:
        """POST request with retry logic"""
        timeout = timeout or Config.REQUEST_TIMEOUT
        
        try:
            response = self.session.post(
                url,
                json=data,
                timeout=timeout,
                verify=Config.VERIFY_SSL
            )
            response.raise_for_status()
            return response
        except requests.exceptions.RequestException as e:
            logger.error(f"❌ HTTP POST failed: {e}")
            raise
    
    def get(self, url: str, params: Dict[str, Any] = None, timeout: int = None) -> requests.Response:
        """GET request with retry logic"""
        timeout = timeout or Config.REQUEST_TIMEOUT
        
        try:
            response = self.session.get(
                url,
                params=params,
                timeout=timeout,
                verify=Config.VERIFY_SSL
            )
            response.raise_for_status()
            return response
        except requests.exceptions.RequestException as e:
            logger.error(f"❌ HTTP GET failed: {e}")
            raise


# ========================================
# MEASUREMENT QUEUE
# ========================================

class MeasurementQueue:
    """Thread-safe queue for measurements with duplicate suppression"""
    
    def __init__(self, maxsize: int = Config.MAX_QUEUE_SIZE):
        self.queue = queue.Queue(maxsize=maxsize)
        self.last_measurements = {}
        self.lock = threading.Lock()
    
    def add(self, measurement: Dict[str, Any]) -> bool:
        """Add measurement to queue if not duplicate"""
        key = self._generate_key(measurement)
        
        with self.lock:
            if key in self.last_measurements:
                last_time, last_data = self.last_measurements[key]
                
                if (datetime.now() - last_time).total_seconds() < Config.DUPLICATE_THRESHOLD:
                    if self._is_similar(measurement, last_data):
                        logger.debug(f"⏭️  Skipping duplicate: {key}")
                        return False
            
            try:
                self.queue.put(measurement, block=False)
                self.last_measurements[key] = (datetime.now(), measurement)
                logger.debug(f"✅ Queued: {key}")
                return True
            except queue.Full:
                logger.warning("⚠️  Queue full, dropping measurement")
                return False
    
    def get(self, timeout: float = None) -> Optional[Dict[str, Any]]:
        """Get measurement from queue"""
        try:
            return self.queue.get(timeout=timeout)
        except queue.Empty:
            return None
    
    def size(self) -> int:
        """Get current queue size"""
        return self.queue.qsize()
    
    def _generate_key(self, measurement: Dict[str, Any]) -> str:
        """Generate unique key for measurement"""
        measurement_type = measurement.get('measurement_type', 'unknown')
        user_id = measurement.get('user_id', 'anonymous')
        return f"{user_id}:{measurement_type}"
    
    def _is_similar(self, m1: Dict[str, Any], m2: Dict[str, Any], threshold: float = 0.01) -> bool:
        """Check if two measurements are similar"""
        numeric_fields = ['weight', 'x', 'y', 'z', 'height', 'standing_reach', 'jump_reach']
        
        for field in numeric_fields:
            v1 = m1.get(field)
            v2 = m2.get(field)
            
            if (v1 is None) != (v2 is None):
                return False
            
            if v1 is not None and v2 is not None:
                if abs(float(v1) - float(v2)) > threshold:
                    return False
        
        return True


# ========================================
# SENSOR READER
# ========================================

class SensorReader:
    """Read data from UWB sensors"""
    
    def __init__(self, http_client: RetryHTTPClient):
        self.http_client = http_client
        self.last_successful_read = None
    
    def read_uwb_data(self) -> Optional[Dict[str, Any]]:
        """Read current UWB sensor data"""
        try:
            response = self.http_client.get(Config.UWB_ENDPOINT, timeout=5)
            data = response.json()
            self.last_successful_read = datetime.now()
            
            measurement = {
                'device_id': Config.DEVICE_ID,
                'timestamp': datetime.now().isoformat(),
                'source': 'uwb_sensor'
            }
            
            if 'weight' in data and data['weight'] is not None:
                measurement['weight'] = float(data['weight'])
                measurement['measurement_type'] = 'weight'
            
            if 'x' in data and data['x'] is not None:
                measurement['x'] = float(data['x'])
            
            if 'y' in data and data['y'] is not None:
                measurement['y'] = float(data['y'])
            
            if 'z' in data and data['z'] is not None:
                measurement['z'] = float(data['z'])
                
                if 'measurement_type' not in measurement:
                    measurement['measurement_type'] = 'height'
                    measurement['height'] = float(data['z']) * 100
            
            has_data = any(k in measurement for k in ['weight', 'x', 'y', 'z', 'height'])
            
            if has_data:
                logger.debug(f"📡 UWB data read: {measurement}")
                return measurement
            else:
                return None
                
        except Exception as e:
            logger.error(f"❌ Failed to read UWB data: {e}")
            return None
    
    def is_connected(self) -> bool:
        """Check if sensor is connected"""
        if self.last_successful_read is None:
            return False
        return (datetime.now() - self.last_successful_read).total_seconds() < 10


# ========================================
# DATA PUBLISHER
# ========================================

class DataPublisher:
    """Publish sensor data to Flask ingest service"""
    
    def __init__(self, http_client: RetryHTTPClient, measurement_queue: MeasurementQueue):
        self.http_client = http_client
        self.measurement_queue = measurement_queue
        self.running = False
        self.publish_thread = None
        self.stats = {'published': 0, 'failed': 0, 'queued': 0}
    
    def start(self):
        """Start publisher thread"""
        if self.running:
            logger.warning("⚠️  Publisher already running")
            return
        
        self.running = True
        self.publish_thread = threading.Thread(target=self._publish_loop, daemon=True)
        self.publish_thread.start()
        logger.info("✅ Publisher thread started")
    
    def stop(self):
        """Stop publisher thread"""
        self.running = False
        if self.publish_thread:
            self.publish_thread.join(timeout=5)
        logger.info("🛑 Publisher thread stopped")
    
    def _publish_loop(self):
        """Main publish loop"""
        consecutive_failures = 0
        
        while self.running:
            try:
                measurement = self.measurement_queue.get(timeout=1.0)
                
                if measurement is None:
                    continue
                
                success = self._publish_measurement(measurement)
                
                if success:
                    self.stats['published'] += 1
                    consecutive_failures = 0
                else:
                    self.stats['failed'] += 1
                    consecutive_failures += 1
                    
                    if consecutive_failures > 0:
                        backoff = min(
                            Config.RETRY_BACKOFF ** consecutive_failures,
                            Config.RETRY_MAX_WAIT
                        )
                        logger.warning(f"⏳ Backing off {backoff:.1f}s after {consecutive_failures} failures")
                        time.sleep(backoff)
                
            except Exception as e:
                logger.error(f"❌ Error in publish loop: {e}", exc_info=True)
                time.sleep(1)
    
    def _publish_measurement(self, measurement: Dict[str, Any]) -> bool:
        """Publish single measurement"""
        try:
            url = f"{Config.API_BASE_URL}/sensor/publish"
            
            logger.info(f"📤 Publishing: type={measurement.get('measurement_type')}")
            
            response = self.http_client.post(url, measurement)
            
            if response.status_code == 201:
                result = response.json()
                logger.info(f"✅ Published: ID={result.get('measurement_id')}")
                return True
            else:
                logger.error(f"❌ Publish failed: HTTP {response.status_code}")
                return False
                
        except Exception as e:
            logger.error(f"❌ Failed to publish: {e}")
            return False
    
    def get_stats(self) -> Dict[str, int]:
        """Get publisher statistics"""
        stats = self.stats.copy()
        stats['queued'] = self.measurement_queue.size()
        return stats


# ========================================
# MAIN SERVICE
# ========================================

class SensorPublisherService:
    """Main service orchestrating sensor reading and data publishing"""
    
    def __init__(self):
        self.http_client = RetryHTTPClient()
        self.measurement_queue = MeasurementQueue()
        self.sensor_reader = SensorReader(self.http_client)
        self.data_publisher = DataPublisher(self.http_client, self.measurement_queue)
        self.running = False
    
    def start(self):
        """Start the sensor publisher service"""
        logger.info("=" * 60)
        logger.info("🚀 VumpIT Sensor Publisher Service Starting")
        logger.info("=" * 60)
        Config.print_config()
        
        self.data_publisher.start()
        self.running = True
        self._main_loop()
    
    def stop(self):
        """Stop the service"""
        logger.info("🛑 Stopping sensor publisher service...")
        self.running = False
        self.data_publisher.stop()
        logger.info("✅ Service stopped")
    
    def _main_loop(self):
        """Main sensor reading loop"""
        last_stats_log = time.time()
        
        while self.running:
            try:
                measurement = self.sensor_reader.read_uwb_data()
                
                if measurement:
                    added = self.measurement_queue.add(measurement)
                    
                    if added:
                        logger.debug(f"✅ Measurement queued")
                    else:
                        logger.debug(f"⏭️  Measurement skipped")
                
                if time.time() - last_stats_log > 30:
                    stats = self.data_publisher.get_stats()
                    logger.info(
                        f"📊 Stats - Published: {stats['published']}, "
                        f"Failed: {stats['failed']}, "
                        f"Queued: {stats['queued']}, "
                        f"Sensor: {'Connected' if self.sensor_reader.is_connected() else 'Disconnected'}"
                    )
                    last_stats_log = time.time()
                
                time.sleep(Config.UWB_POLL_INTERVAL)
                
            except KeyboardInterrupt:
                logger.info("⚠️  Keyboard interrupt received")
                break
            except Exception as e:
                logger.error(f"❌ Error in main loop: {e}", exc_info=True)
                time.sleep(1)


# ========================================
# MAIN
# ========================================

def main():
    """Main entry point"""
    os.makedirs('/var/log/vumpit', exist_ok=True)
    
    service = SensorPublisherService()
    
    try:
        service.start()
    except KeyboardInterrupt:
        logger.info("⚠️  Keyboard interrupt received")
    except Exception as e:
        logger.error(f"❌ Fatal error: {e}", exc_info=True)
        sys.exit(1)
    finally:
        service.stop()


if __name__ == '__main__':
    main()
