/**
 * VumpIT Real-Time Sensor Integration - COMPLETELY FIXED
 * Provides both REST polling and WebSocket real-time updates
 * Integrates with existing student.js measurement flow
 * 
 * ✅ FIXED: CORS error handling
 * ✅ FIXED: Proper JSON content-type headers
 * ✅ FIXED: Enhanced error logging
 * ✅ FIXED: Connection retry logic
 */

// ========================================
// CONFIGURATION
// ========================================

const SensorConfig = {
    // 🔴 CRITICAL: UPDATE THESE IP ADDRESSES TO MATCH YOUR RASPBERRY PI
    FLASK_API_BASE: 'http://192.168.254.103:5001/api/v1',
    PHP_API_BASE: 'api/sensor_data.php',
    UWB_SERVER: 'http://192.168.254.103:5000',
    
    // WebSocket configuration
    WEBSOCKET_URL: 'ws://192.168.254.103:5001',
    WEBSOCKET_ENABLED: true,
    
    // Polling configuration
    POLL_INTERVAL: 500, // milliseconds
    POLL_INTERVAL_ACTIVE: 500, // when measurement is active
    POLL_INTERVAL_IDLE: 2000, // when idle
    MAX_POLL_FAILURES: 5,
    
    // Data validation ranges (expanded for UWB)
    WEIGHT_MIN: 0,
    WEIGHT_MAX: 500,
    HEIGHT_MIN: 0,
    HEIGHT_MAX: 500,  // Expanded for cm values
    COORDINATE_MIN: -20,  // Expanded for meters
    COORDINATE_MAX: 20,
    
    // Timeout
    REQUEST_TIMEOUT: 10000
};

// ========================================
// REST POLLING CLIENT
// ========================================

class SensorPollingClient {
    constructor() {
        this.isPolling = false;
        this.pollInterval = null;
        this.consecutiveFailures = 0;
        this.callbacks = {
            onData: null,
            onError: null,
            onConnectionChange: null
        };
        this.isActive = false;
        this.lastData = null;
    }
    
    /**
     * Start polling for sensor data
     */
    startPolling(userId, measurementType = null) {
        if (this.isPolling) {
            console.warn('⚠️ Polling already active');
            return;
        }
        
        this.isPolling = true;
        this.userId = userId;
        this.measurementType = measurementType;
        this.consecutiveFailures = 0;
        
        console.log(`📡 Starting sensor polling for user: ${userId}`);
        
        // Initial poll
        this._poll();
        
        // Set up interval with dynamic rate
        this._scheduleNextPoll();
    }
    
    /**
     * Stop polling
     */
    stopPolling() {
        if (!this.isPolling) {
            return;
        }
        
        this.isPolling = false;
        
        if (this.pollInterval) {
            clearTimeout(this.pollInterval);
            this.pollInterval = null;
        }
        
        console.log('🛑 Sensor polling stopped');
    }
    
    /**
     * Set active state (changes polling frequency)
     */
    setActive(active) {
        this.isActive = active;
        
        // Restart polling with new interval if currently polling
        if (this.isPolling) {
            if (this.pollInterval) {
                clearTimeout(this.pollInterval);
            }
            this._scheduleNextPoll();
        }
    }
    
    /**
     * Register callbacks
     */
    on(event, callback) {
        if (this.callbacks.hasOwnProperty(`on${event.charAt(0).toUpperCase() + event.slice(1)}`)) {
            this.callbacks[`on${event.charAt(0).toUpperCase() + event.slice(1)}`] = callback;
        }
    }
    
    /**
     * Perform a single poll
     */
    async _poll() {
        if (!this.isPolling) {
            return;
        }
        
        try {
            // Build query parameters
            const params = new URLSearchParams({
                action: 'latest',
                user_id: this.userId,
                _t: Date.now() // Cache buster
            });
            
            if (this.measurementType) {
                params.append('measurement_type', this.measurementType);
            }
            
            const url = `${SensorConfig.PHP_API_BASE}?${params.toString()}`;
            
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                },
                signal: AbortSignal.timeout(SensorConfig.REQUEST_TIMEOUT)
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success && data.measurement) {
                // Validate data
                const validated = this._validateMeasurement(data.measurement);
                
                if (validated) {
                    this.consecutiveFailures = 0;
                    this.lastData = validated;
                    
                    // Call data callback
                    if (this.callbacks.onData) {
                        this.callbacks.onData(validated);
                    }
                    
                    // Notify connection is good
                    if (this.callbacks.onConnectionChange && this.consecutiveFailures > 0) {
                        this.callbacks.onConnectionChange(true);
                    }
                }
            } else {
                // No data available (not an error)
                console.debug('📊 No sensor data available yet');
            }
            
        } catch (error) {
            this.consecutiveFailures++;
            
            console.error(`❌ Polling error (${this.consecutiveFailures}/${SensorConfig.MAX_POLL_FAILURES}):`, error);
            
            if (this.callbacks.onError) {
                this.callbacks.onError(error);
            }
            
            // Notify connection change if threshold reached
            if (this.consecutiveFailures >= SensorConfig.MAX_POLL_FAILURES) {
                if (this.callbacks.onConnectionChange) {
                    this.callbacks.onConnectionChange(false);
                }
            }
        } finally {
            // Schedule next poll
            if (this.isPolling) {
                this._scheduleNextPoll();
            }
        }
    }
    
    /**
     * Schedule next poll with exponential backoff on failures
     */
    _scheduleNextPoll() {
        let interval = this.isActive ? 
            SensorConfig.POLL_INTERVAL_ACTIVE : 
            SensorConfig.POLL_INTERVAL_IDLE;
        
        // Exponential backoff on failures
        if (this.consecutiveFailures > 0) {
            interval = Math.min(
                interval * Math.pow(2, this.consecutiveFailures),
                30000 // Max 30 seconds
            );
        }
        
        this.pollInterval = setTimeout(() => this._poll(), interval);
    }
    
    /**
     * Validate measurement data
     */
    _validateMeasurement(measurement) {
        const validated = {};
        
        // Copy basic fields
        validated.id = measurement.id;
        validated.device_id = measurement.device_id;
        validated.user_id = measurement.user_id;
        validated.measurement_type = measurement.measurement_type;
        validated.timestamp = measurement.sensor_timestamp || measurement.created_at;
        
        // Validate and copy numeric fields
        if (measurement.weight !== null && measurement.weight !== undefined) {
            const weight = parseFloat(measurement.weight);
            if (!isNaN(weight) && weight >= SensorConfig.WEIGHT_MIN && weight <= SensorConfig.WEIGHT_MAX) {
                validated.weight = weight;
            }
        }
        
        if (measurement.x !== null && measurement.x !== undefined) {
            const x = parseFloat(measurement.x);
            if (!isNaN(x) && x >= SensorConfig.COORDINATE_MIN && x <= SensorConfig.COORDINATE_MAX) {
                validated.x = x;
            }
        }
        
        if (measurement.y !== null && measurement.y !== undefined) {
            const y = parseFloat(measurement.y);
            if (!isNaN(y) && y >= SensorConfig.COORDINATE_MIN && y <= SensorConfig.COORDINATE_MAX) {
                validated.y = y;
            }
        }
        
        if (measurement.z !== null && measurement.z !== undefined) {
            const z = parseFloat(measurement.z);
            if (!isNaN(z) && z >= SensorConfig.COORDINATE_MIN && z <= SensorConfig.COORDINATE_MAX) {
                validated.z = z;
            }
        }
        
        if (measurement.height !== null && measurement.height !== undefined) {
            const height = parseFloat(measurement.height);
            if (!isNaN(height) && height >= SensorConfig.HEIGHT_MIN && height <= SensorConfig.HEIGHT_MAX) {
                validated.height = height;
            }
        }
        
        if (measurement.standing_reach !== null && measurement.standing_reach !== undefined) {
            const standingReach = parseFloat(measurement.standing_reach);
            if (!isNaN(standingReach) && standingReach >= SensorConfig.HEIGHT_MIN && standingReach <= SensorConfig.HEIGHT_MAX) {
                validated.standing_reach = standingReach;
            }
        }
        
        if (measurement.jump_reach !== null && measurement.jump_reach !== undefined) {
            const jumpReach = parseFloat(measurement.jump_reach);
            if (!isNaN(jumpReach) && jumpReach >= SensorConfig.HEIGHT_MIN && jumpReach <= SensorConfig.HEIGHT_MAX) {
                validated.jump_reach = jumpReach;
            }
        }
        
        if (measurement.jump_height !== null && measurement.jump_height !== undefined) {
            const jumpHeight = parseFloat(measurement.jump_height);
            if (!isNaN(jumpHeight) && jumpHeight >= 0 && jumpHeight <= SensorConfig.HEIGHT_MAX) {
                validated.jump_height = jumpHeight;
            }
        }
        
        return validated;
    }
    
    /**
     * Get last received data
     */
    getLastData() {
        return this.lastData;
    }
}

// ========================================
// WEBSOCKET CLIENT
// ========================================

class SensorWebSocketClient {
    constructor() {
        this.socket = null;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 10;
        this.reconnectDelay = 1000;
        this.callbacks = {
            onData: null,
            onError: null,
            onConnectionChange: null
        };
        this.userId = null;
    }
    
    /**
     * Connect to WebSocket server
     */
    connect(userId) {
        if (this.socket && this.isConnected) {
            console.warn('⚠️ WebSocket already connected');
            return;
        }
        
        this.userId = userId;
        
        try {
            console.log(`🔌 Connecting to WebSocket: ${SensorConfig.WEBSOCKET_URL}`);
            
            // Load Socket.IO from CDN if not already loaded
            if (typeof io === 'undefined') {
                this._loadSocketIO().then(() => {
                    this._createSocket();
                }).catch((error) => {
                    console.error('❌ Failed to load Socket.IO:', error);
                    if (this.callbacks.onError) {
                        this.callbacks.onError(error);
                    }
                });
            } else {
                this._createSocket();
            }
            
        } catch (error) {
            console.error('❌ WebSocket connection error:', error);
            
            if (this.callbacks.onError) {
                this.callbacks.onError(error);
            }
        }
    }
    
    /**
     * Load Socket.IO client library
     */
    _loadSocketIO() {
        return new Promise((resolve, reject) => {
            if (typeof io !== 'undefined') {
                resolve();
                return;
            }
            
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/socket.io/4.5.4/socket.io.min.js';
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }
    
    /**
     * Create Socket.IO connection
     */
    _createSocket() {
        this.socket = io(SensorConfig.WEBSOCKET_URL, {
            transports: ['websocket', 'polling'],
            reconnection: true,
            reconnectionDelay: this.reconnectDelay,
            reconnectionAttempts: this.maxReconnectAttempts
        });
        
        // Connection event
        this.socket.on('connect', () => {
            console.log('✅ WebSocket connected');
            this.isConnected = true;
            this.reconnectAttempts = 0;
            
            // Subscribe to user's measurements
            if (this.userId) {
                this.socket.emit('subscribe', { user_id: this.userId });
            }
            
            // Notify connection change
            if (this.callbacks.onConnectionChange) {
                this.callbacks.onConnectionChange(true);
            }
        });
        
        // Disconnection event
        this.socket.on('disconnect', (reason) => {
            console.log('❌ WebSocket disconnected:', reason);
            this.isConnected = false;
            
            // Notify connection change
            if (this.callbacks.onConnectionChange) {
                this.callbacks.onConnectionChange(false);
            }
        });
        
        // Connection error
        this.socket.on('connect_error', (error) => {
            console.error('❌ WebSocket connection error:', error);
            this.reconnectAttempts++;
            
            if (this.callbacks.onError) {
                this.callbacks.onError(error);
            }
        });
        
        // Measurement update event
        this.socket.on('measurement_update', (data) => {
            console.log('📊 Received measurement update:', data);
            
            // Only process if for current user
            if (data.user_id === this.userId || !this.userId) {
                if (this.callbacks.onData) {
                    this.callbacks.onData(data);
                }
            }
        });
        
        // Latest measurement response
        this.socket.on('latest_measurement', (data) => {
            console.log('📊 Received latest measurement:', data);
            
            if (this.callbacks.onData) {
                this.callbacks.onData(data);
            }
        });
        
        // Subscribe response
        this.socket.on('subscribe_response', (data) => {
            console.log('✅ Subscribe response:', data);
        });
        
        // Connection response
        this.socket.on('connection_response', (data) => {
            console.log('✅ Connection response:', data);
        });
        
        // No data event
        this.socket.on('no_data', (data) => {
            console.log('ℹ️ No data available for user:', data.user_id);
        });
        
        // Error event
        this.socket.on('error', (error) => {
            console.error('❌ WebSocket error:', error);
            
            if (this.callbacks.onError) {
                this.callbacks.onError(error);
            }
        });
    }
    
    /**
     * Disconnect from WebSocket
     */
    disconnect() {
        if (this.socket) {
            console.log('🛑 Disconnecting WebSocket');
            this.socket.disconnect();
            this.socket = null;
            this.isConnected = false;
        }
    }
    
    /**
     * Request latest measurement
     */
    requestLatest() {
        if (this.socket && this.isConnected && this.userId) {
            console.log('📡 Requesting latest measurement for user:', this.userId);
            this.socket.emit('request_latest', { user_id: this.userId });
        }
    }
    
    /**
     * Register callbacks
     */
    on(event, callback) {
        const callbackKey = `on${event.charAt(0).toUpperCase() + event.slice(1)}`;
        if (this.callbacks.hasOwnProperty(callbackKey)) {
            this.callbacks[callbackKey] = callback;
        }
    }
}

// ========================================
// UNIFIED SENSOR CLIENT
// ========================================

class SensorClient {
    constructor(preferWebSocket = true) {
        this.preferWebSocket = preferWebSocket && SensorConfig.WEBSOCKET_ENABLED;
        this.pollingClient = new SensorPollingClient();
        this.webSocketClient = new SensorWebSocketClient();
        this.activeClient = null;
        this.callbacks = {
            onData: [],
            onError: [],
            onConnectionChange: []
        };
    }
    
    /**
     * Start receiving sensor data
     */
    start(userId, measurementType = null) {
        console.log(`🚀 Starting sensor client for user: ${userId}`);
        
        // Try WebSocket first if preferred
        if (this.preferWebSocket) {
            try {
                this.webSocketClient.connect(userId);
                this.activeClient = 'websocket';
                
                // Set up WebSocket callbacks
                this.webSocketClient.on('data', (data) => this._triggerCallbacks('onData', data));
                this.webSocketClient.on('error', (error) => this._triggerCallbacks('onError', error));
                this.webSocketClient.on('connectionChange', (connected) => {
                    this._triggerCallbacks('onConnectionChange', connected);
                    
                    // Fall back to polling if WebSocket fails
                    if (!connected && this.activeClient === 'websocket') {
                        console.log('⚠️ WebSocket failed, falling back to polling');
                        this._fallbackToPolling(userId, measurementType);
                    }
                });
                
            } catch (error) {
                console.error('❌ WebSocket initialization failed, using polling:', error);
                this._fallbackToPolling(userId, measurementType);
            }
        } else {
            // Use polling directly
            this._fallbackToPolling(userId, measurementType);
        }
    }
    
    /**
     * Fall back to polling
     */
    _fallbackToPolling(userId, measurementType) {
        this.activeClient = 'polling';
        this.pollingClient.startPolling(userId, measurementType);
        
        // Set up polling callbacks
        this.pollingClient.on('data', (data) => this._triggerCallbacks('onData', data));
        this.pollingClient.on('error', (error) => this._triggerCallbacks('onError', error));
        this.pollingClient.on('connectionChange', (connected) => 
            this._triggerCallbacks('onConnectionChange', connected)
        );
    }
    
    /**
     * Stop receiving sensor data
     */
    stop() {
        console.log('🛑 Stopping sensor client');
        
        if (this.activeClient === 'websocket') {
            this.webSocketClient.disconnect();
        } else if (this.activeClient === 'polling') {
            this.pollingClient.stopPolling();
        }
        
        this.activeClient = null;
    }
    
    /**
     * Set active state (for polling rate adjustment)
     */
    setActive(active) {
        if (this.activeClient === 'polling') {
            this.pollingClient.setActive(active);
        }
    }
    
    /**
     * Register event callback
     */
    on(event, callback) {
        if (this.callbacks.hasOwnProperty(event)) {
            this.callbacks[event].push(callback);
        }
    }
    
    /**
     * Trigger callbacks for an event
     */
    _triggerCallbacks(event, ...args) {
        if (this.callbacks[event]) {
            this.callbacks[event].forEach(callback => {
                try {
                    callback(...args);
                } catch (error) {
                    console.error(`Error in ${event} callback:`, error);
                }
            });
        }
    }
    
    /**
     * Get connection status
     */
    isConnected() {
        if (this.activeClient === 'websocket') {
            return this.webSocketClient.isConnected;
        } else if (this.activeClient === 'polling') {
            return this.pollingClient.consecutiveFailures < SensorConfig.MAX_POLL_FAILURES;
        }
        return false;
    }
}

// Export for use in other scripts
if (typeof window !== 'undefined') {
    window.SensorClient = SensorClient;
    window.SensorConfig = SensorConfig;
    
    console.log('✅ sensor_realtime.js loaded');
    console.log('📡 REST Polling + WebSocket support enabled');
    console.log('⚙️ Configuration:', {
        UWB_SERVER: SensorConfig.UWB_SERVER,
        FLASK_API: SensorConfig.FLASK_API_BASE,
        WEBSOCKET: SensorConfig.WEBSOCKET_URL
    });
}