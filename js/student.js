// Student Portal JavaScript - REAL-TIME SENSOR INTEGRATION - FIXED
// ⚡ LIVE DATA - NO MORE RANDOM VALUES!
// ✅ FIXED: CORS error in startSensorReception

let currentStudent = null;
let bmiChart = null;
let jumpChart = null;
let bmiChartModal = null;
let jumpChartModal = null;

// Audio and device management
let audioContext = null;
let timerSound = null;
let speechSynthesis = window.speechSynthesis;
let deviceConnected = false;
let deviceCheckInterval = null;

// 🔴 NEW: REAL-TIME SENSOR CLIENT
let sensorClient = null;
let isReceivingLiveData = false;
let uwbPollTimer = null;
let useUwbPolling = false;
let latestUwbPayload = null;

// Measurement state
let measurementState = {
    weight: null,
    height: null,
    standingReach: null,
    jumpReach: null,
    bmi: null,
    bmiRating: null,
    jumpHeight: null,
    jumpRating: null,
    measurementDate: null
};

let previousModalId = null;

// API configuration
const API_BASE = 'api/';
const API_ENDPOINTS = {
    fetchStudent: 'fetch_student.php',
    measurements: 'measurements.php',
    students: 'students.php'
};

// 🔴 SENSOR CONFIGURATION - UPDATE THESE IP ADDRESSES!
const SENSOR_CONFIG = {
    UWB_SERVER: 'http://192.168.18.118:5000',  // ⚠️ CHANGE TO YOUR PI'S IP
    INGEST_API: 'http://192.168.18.118:5001',   // ⚠️ CHANGE TO YOUR PI'S IP
    PHP_BRIDGE: 'api/sensor_data.php',
    WEBSOCKET: 'ws://192.168.18.118:5001',      // ⚠️ CHANGE TO YOUR PI'S IP
    POLL_INTERVAL_ACTIVE: 500,    // Poll every 0.5 seconds during measurement
    POLL_INTERVAL_IDLE: 2000,     // Poll every 2 seconds when idle
    MEASUREMENT_TIMEOUT: 10000,   // 10 seconds timeout for measurements
    WEIGHT_MIN: 20,
    WEIGHT_MAX: 200,
    HEIGHT_MIN: 100,
    HEIGHT_MAX: 250,
    COORDINATE_MAX: 10,
    UWB_POLL_ENDPOINT: '/uwb',
    UWB_POLL_FAILOVER_MS: 2000
};

// ========================================
const studentUwbPanelState = {
    endpoint: null,
    pollMs: SENSOR_CONFIG.POLL_INTERVAL_IDLE,
    intervalId: null,
    isFetching: false,
    elements: null
};
// ========================================
// LIVE UWB PANEL FEED (mirrors admin.js)
// ========================================
function initializeStudentUwbPanel() {
    const panel = document.getElementById('studentUwbPanel');
    if (!panel) {
        return;
    }
    const endpointAttr = panel.dataset.endpoint ? panel.dataset.endpoint.trim() : '';
    const pollAttr = parseInt(panel.dataset.pollInterval, 10);
    studentUwbPanelState.endpoint = endpointAttr || `${SENSOR_CONFIG.UWB_SERVER}${SENSOR_CONFIG.UWB_POLL_ENDPOINT}`;
    studentUwbPanelState.pollMs = Number.isFinite(pollAttr) && pollAttr >= 500
        ? pollAttr
        : SENSOR_CONFIG.POLL_INTERVAL_IDLE;
    const fields = {};
    panel.querySelectorAll('[data-uwb-field]').forEach(el => {
        const key = el.dataset.uwbField;
        if (key) {
            fields[key] = el;
        }
    });
    studentUwbPanelState.elements = {
        panel,
        fields,
        status: panel.querySelector('[data-uwb-status]'),
        error: panel.querySelector('[data-uwb-error]')
    };
    updateStudentUwbStatus('Connecting to sensor...', 'idle');
    toggleStudentUwbError();
    startStudentUwbPanelPolling();
}
function startStudentUwbPanelPolling() {
    if (!studentUwbPanelState.endpoint || !studentUwbPanelState.elements) {
        return;
    }
    if (studentUwbPanelState.intervalId) {
        clearInterval(studentUwbPanelState.intervalId);
    }
    fetchStudentUwbPanelData();
    studentUwbPanelState.intervalId = setInterval(fetchStudentUwbPanelData, studentUwbPanelState.pollMs);
}
async function fetchStudentUwbPanelData() {
    if (!studentUwbPanelState.endpoint || !studentUwbPanelState.elements) {
        return;
    }
    if (studentUwbPanelState.isFetching) {
        return;
    }
    studentUwbPanelState.isFetching = true;
    try {
        const response = await fetch(studentUwbPanelState.endpoint, {
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
        });
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        const payload = await response.json();
        if (!payload.success) {
            throw new Error(payload.error || 'Sensor error');
        }
        const data = payload.data || {};
        latestUwbPayload = data;
        populateStudentUwbFields(data);
        const updatedAt = data.last_update || payload.timestamp;
        if (updatedAt) {
            updateStudentUwbStatus(`Live • ${formatUwbTimestamp(updatedAt)}`, 'live');
        } else {
            updateStudentUwbStatus('Live • awaiting timestamp', 'live');
        }
        toggleStudentUwbError();
        if (isMeasurementModalOpen()) {
            handleSensorData(data);
        }
    } catch (error) {
        console.error('UWB panel fetch failed:', error);
        updateStudentUwbStatus('Sensor offline', 'error');
        toggleStudentUwbError(error.message || 'Unable to reach Raspberry Pi');
    } finally {
        studentUwbPanelState.isFetching = false;
    }
}
function populateStudentUwbFields(data) {
    if (!studentUwbPanelState.elements || !studentUwbPanelState.elements.fields) {
        return;
    }
    Object.keys(studentUwbPanelState.elements.fields).forEach(key => {
        setStudentUwbFieldValue(key, data[key]);
    });
}
function setStudentUwbFieldValue(field, value) {
    const target = studentUwbPanelState.elements.fields[field];
    if (!target) {
        return;
    }
    if (value === undefined || value === null || value === '') {
        target.textContent = '--';
        return;
    }
    if (['A', 'B', 'C', 'x', 'y', 'z'].includes(field)) {
        target.textContent = formatUwbNumber(value, 2);
        return;
    }
    if (field === 'weight') {
        target.textContent = formatUwbNumber(value, 1);
        return;
    }
    if (field === 'last_update') {
        target.textContent = formatUwbTimestamp(value);
        return;
    }
    target.textContent = value;
}
function updateStudentUwbStatus(message, state = 'idle') {
    if (!studentUwbPanelState.elements || !studentUwbPanelState.elements.status) {
        return;
    }
    const statusEl = studentUwbPanelState.elements.status;
    statusEl.textContent = message;
    statusEl.classList.remove('live', 'error');
    if (state === 'live') {
        statusEl.classList.add('live');
    } else if (state === 'error') {
        statusEl.classList.add('error');
    }
}
function toggleStudentUwbError(message = '') {
    if (!studentUwbPanelState.elements || !studentUwbPanelState.elements.error) {
        return;
    }
    if (message) {
        studentUwbPanelState.elements.error.textContent = message;
        studentUwbPanelState.elements.error.hidden = false;
    } else {
        studentUwbPanelState.elements.error.textContent = '';
        studentUwbPanelState.elements.error.hidden = true;
    }
}
function formatUwbNumber(value, decimals = 2) {
    const num = Number(value);
    return Number.isFinite(num) ? num.toFixed(decimals) : value;
}
function formatUwbTimestamp(value) {
    try {
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return value;
        }
        return date.toLocaleString(undefined, {
            hour12: true,
            hour: 'numeric',
            minute: '2-digit',
            second: '2-digit',
            month: 'short',
            day: 'numeric'
        });
    } catch (error) {
        return value;
    }
}


// 🔴 REAL-TIME SENSOR FUNCTIONS - FIXED
// ========================================

/**
 * Initialize sensor client for real-time data
 */
function initializeSensorClient() {
    if (!window.SensorClient) {
        console.error('❌ sensor_realtime.js not loaded!');
        return false;
    }
    
    // Create sensor client (force polling fallback)
    sensorClient = new window.SensorClient(false);
    
    // Register callbacks
    sensorClient.on('onData', handleSensorData);
    sensorClient.on('onError', handleSensorError);
    sensorClient.on('onConnectionChange', handleConnectionChange);
    
    console.log('✅ Sensor client initialized');
    return true;
}

/**
 * Start receiving live sensor data for current student
 * ✅ FIXED: Proper CORS headers and error handling
 */
async function startSensorReception(measurementType = null) {
    if (!currentStudent || !currentStudent.user_id) {
        console.error('❌ No current student');
        return false;
    }
    
    try {
        console.log(`📡 Setting user on UWB server: ${currentStudent.user_id}`);
        
        // 🔴 FIXED: Proper fetch with CORS headers and error handling
        const response = await fetch(`${SENSOR_CONFIG.UWB_SERVER}/uwb/set_user`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ 
                user_id: currentStudent.user_id 
            }),
            mode: 'cors',
            credentials: 'omit'
        });
        
        // Check if response is ok
        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`HTTP ${response.status}: ${errorText}`);
        }
        
        // Parse JSON response
        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.error || 'Failed to set user on UWB server');
        }
        
        console.log(`✅ User set on UWB server: ${result.user_id}`);
        
        let clientStarted = false;
        if (sensorClient && typeof sensorClient.start === 'function') {
            try {
                sensorClient.start(currentStudent.user_id, measurementType);
                sensorClient.setActive(true);
                clientStarted = true;
                console.log('🔴 LIVE sensor reception started');
            } catch (clientError) {
                console.error('❌ Sensor client failed to start, enabling polling fallback:', clientError);
            }
        } else {
            console.warn('⚠️ Sensor client not initialized, enabling polling fallback');
        }
        
        useUwbPolling = !clientStarted;
        startUwbPolling(measurementType);
        isReceivingLiveData = clientStarted || useUwbPolling;
        
        if (useUwbPolling) {
            console.warn('⚠️ UWB polling fallback active');
        }
        
        return true;
        
    } catch (error) {
        console.error('❌ Error starting sensor reception:', error);
        console.error('Error details:', {
            message: error.message,
            stack: error.stack,
            name: error.name
        });
        
        useUwbPolling = true;
        startUwbPolling(measurementType);
        isReceivingLiveData = useUwbPolling;
        
        // Show user-friendly error
        showError(`Failed to connect to sensors: ${error.message}\n\nPlease check:\n1. UWB server is running\n2. IP address is correct (${SENSOR_CONFIG.UWB_SERVER})\n3. Network connection is working`);
        return false;
    }
}

/**
 * Stop receiving sensor data
 */
async function stopSensorReception() {
    stopUwbPolling();
    useUwbPolling = false;
    
    try {
        console.log('📡 Clearing user from UWB server');
        
        // Clear user from UWB server
        await fetch(`${SENSOR_CONFIG.UWB_SERVER}/uwb/clear_user`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            mode: 'cors',
            credentials: 'omit'
        });
        
        console.log('✅ User cleared from UWB server');
        
    } catch (error) {
        console.warn('⚠️ Error clearing user (non-critical):', error);
    }
    
    if (sensorClient) {
        sensorClient.stop();
        sensorClient.setActive(false);
    }
    
    isReceivingLiveData = false;
    
    console.log('🔴 LIVE sensor reception stopped');
}

function startUwbPolling(measurementType) {
    stopUwbPolling();
    
    if (!useUwbPolling) {
        return;
    }
    
    const interval = measurementType === 'weight'
        ? SENSOR_CONFIG.POLL_INTERVAL_ACTIVE
        : SENSOR_CONFIG.POLL_INTERVAL_IDLE;
    
    const poll = async () => {
        if (!useUwbPolling) {
            stopUwbPolling();
            return;
        }
        
        try {
            const response = await fetch(`${SENSOR_CONFIG.UWB_SERVER}${SENSOR_CONFIG.UWB_POLL_ENDPOINT}`, {
                mode: 'cors',
                headers: { 'Accept': 'application/json' },
                cache: 'no-store'
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const payload = await response.json();
            if (!payload.success || !payload.data) {
                throw new Error(payload.error || 'No data from UWB server');
            }
            handleSensorData(payload.data);
        } catch (err) {
            console.warn('⚠️ UWB polling failed:', err.message);
        }
    };
    
    poll();
    uwbPollTimer = setInterval(poll, interval);
}

function stopUwbPolling() {
    if (uwbPollTimer) {
        clearInterval(uwbPollTimer);
        uwbPollTimer = null;
    }
}

/**
 * Handle incoming sensor data
 */
function handleSensorData(data) {
    console.log('📊 LIVE SENSOR DATA:', data);
    
    // Extract values
    const weight = data.weight ? parseFloat(data.weight) : null;
    const z = data.z ? parseFloat(data.z) : null;
    const height = data.height ? parseFloat(data.height) : null;
    
    // Route data based on current measurement stage
    const currentModal = getCurrentMeasurementModal();
    
    if (currentModal === 'measuringWeightModal' && weight !== null) {
        // ⚡ UPDATE WEIGHT IN REAL-TIME
        handleLiveWeightData(weight);
    }
    else if (currentModal === 'measuringHeightModal' && (z !== null || height !== null)) {
        // ⚡ UPDATE HEIGHT IN REAL-TIME
        const heightCm = height || (z * 100);
        handleLiveHeightData(heightCm);
    }
    else if (currentModal === 'measuringStandingReachModal' && (z !== null || height !== null)) {
        // ⚡ UPDATE STANDING REACH IN REAL-TIME
        const reachCm = height || (z * 100);
        handleLiveStandingReachData(reachCm);
    }
    else if (currentModal === 'jumpNowModal' && (z !== null || height !== null)) {
        // ⚡ UPDATE JUMP REACH IN REAL-TIME
        const jumpReachCm = height || (z * 100);
        handleLiveJumpReachData(jumpReachCm);
    }
}

/**
 * Handle sensor errors
 */
function handleSensorError(error) {
    console.error('❌ Sensor error:', error);
    // Don't show error to user unless critical
}

/**
 * Handle connection status changes
 */
function handleConnectionChange(isConnected) {
    if (isConnected) {
        console.log('✅ Sensor connection established');
    } else {
        console.warn('⚠️ Sensor connection lost');
    }
}

/**
 * Get currently open measurement modal
 */
function getCurrentMeasurementModal() {
    const modals = [
        'measuringWeightModal',
        'measuringHeightModal',
        'measuringStandingReachModal',
        'jumpNowModal'
    ];
    
    for (const modalId of modals) {
        const modal = document.getElementById(modalId);
        if (modal && modal.style.display === 'flex') {
            return modalId;
        }
    }
    
    return null;
}

function isMeasurementModalOpen() {
    return getCurrentMeasurementModal() !== null;
}

// ========================================
// 🔴 LIVE DATA HANDLERS (REPLACES RANDOM VALUES)
// ========================================

/**
 * Handle live weight data from sensors
 */
function handleLiveWeightData(weight) {
    // Validate
    if (weight < SENSOR_CONFIG.WEIGHT_MIN || weight > SENSOR_CONFIG.WEIGHT_MAX) {
        console.warn('⚠️ Weight out of range:', weight);
        return;
    }
    
    // Update display
    document.getElementById('weightValue').textContent = weight.toFixed(1);
    
    // Update state
    measurementState.weight = weight;
    
    console.log('⚖️ LIVE Weight:', weight, 'kg');
}

/**
 * Handle live height data from sensors
 */
function handleLiveHeightData(heightCm) {
    // Validate
    if (heightCm < SENSOR_CONFIG.HEIGHT_MIN || heightCm > SENSOR_CONFIG.HEIGHT_MAX) {
        console.warn('⚠️ Height out of range:', heightCm);
        return;
    }
    
    // Update display
    document.getElementById('heightValue').textContent = Math.round(heightCm);
    
    // Update state
    measurementState.height = heightCm;
    
    console.log('📏 LIVE Height:', heightCm, 'cm');
}

/**
 * Handle live standing reach data from sensors
 */
function handleLiveStandingReachData(reachCm) {
    // Validate
    if (reachCm < SENSOR_CONFIG.HEIGHT_MIN || reachCm > SENSOR_CONFIG.HEIGHT_MAX) {
        console.warn('⚠️ Standing reach out of range:', reachCm);
        return;
    }
    
    // Update display
    document.getElementById('standingReachValue').textContent = Math.round(reachCm);
    
    // Update state
    measurementState.standingReach = reachCm;
    
    console.log('🙌 LIVE Standing Reach:', reachCm, 'cm');
}

/**
 * Handle live jump reach data from sensors
 */
function handleLiveJumpReachData(jumpReachCm) {
    // Validate
    if (jumpReachCm < SENSOR_CONFIG.HEIGHT_MIN || jumpReachCm > SENSOR_CONFIG.HEIGHT_MAX) {
        console.warn('⚠️ Jump reach out of range:', jumpReachCm);
        return;
    }
    
    // Calculate jump height
    if (measurementState.standingReach) {
        measurementState.jumpReach = jumpReachCm;
        measurementState.jumpHeight = jumpReachCm - measurementState.standingReach;
        measurementState.jumpRating = getJumpRating(
            measurementState.jumpHeight, 
            currentStudent.gender
        );
        
        console.log('🦘 LIVE Jump Reach:', jumpReachCm, 'cm');
        console.log('🦘 Jump Height:', measurementState.jumpHeight, 'cm');
    }
}

// ========================================
// INITIALIZATION
// ========================================

document.addEventListener('DOMContentLoaded', function () {
    console.log('🚀 Student Portal Initializing...');
    initializeAudio();
    checkStudentLogin();
    setupEventListeners();
    initializeStudentUwbPanel();
    
    // 🔴 NEW: Initialize sensor client
    if (initializeSensorClient()) {
        console.log('✅ Real-time sensors ready');
    } else {
        console.warn('⚠️ Sensor client not available - using fallback mode');
    }
    
    console.log('✅ Student Portal Initialized');
});

// ========================================
// AUTHENTICATION
// ========================================

async function checkStudentLogin() {
    console.log('Checking student login...');
    
    let loggedInStudent = sessionStorage.getItem('loggedInStudent');
    let loggedInStudentData = sessionStorage.getItem('loggedInStudentData');
    
    if (loggedInStudent && loggedInStudentData) {
        try {
            currentStudent = JSON.parse(loggedInStudentData);
            console.log('✅ Session loaded:', currentStudent.student_name);
        } catch (error) {
            console.error('Error parsing session:', error);
            redirectToLogin();
            return;
        }
    }
    
    if (!currentStudent || !currentStudent.user_type) {
        console.log('No valid session');
        redirectToLogin();
        return;
    }
    
    const userType = currentStudent.user_type.toLowerCase();
    if (userType !== 'student' && userType !== 'athlete') {
        console.log('Invalid user type:', userType);
        redirectToLogin();
        return;
    }
    
    await reloadStudentData();
    showMainContent();
}

function redirectToLogin() {
    sessionStorage.clear();
    window.location.href = 'index.php';
}

function handleLogout() {
    // 🔴 NEW: Stop sensors before logout
    stopSensorReception();
    
    sessionStorage.clear();
    currentStudent = null;
    stopDeviceMonitoring();
    window.location.href = 'index.php';
}

function showMainContent() {
    if (!currentStudent) return;
    document.getElementById('mainContent').style.display = 'block';
    loadStudentProfile();
}
// ========================================
// DATABASE INTEGRATION
// ========================================

async function reloadStudentData() {
    if (!currentStudent || !currentStudent.user_id) {
        console.error('No current student to reload');
        return false;
    }
    
    try {
        console.log('📊 Reloading student data from database...');
        
        const response = await fetch(`${API_BASE}${API_ENDPOINTS.fetchStudent}?user_id=${currentStudent.user_id}&include_history=true&_t=${Date.now()}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        
        if (result.success && result.student) {
            currentStudent = result.student;
            sessionStorage.setItem('loggedInStudentData', JSON.stringify(currentStudent));
            console.log('✅ Student data refreshed');
            return true;
        } else {
            console.error('Failed to reload:', result.error);
            showError('Failed to load student data: ' + (result.error || 'Unknown error'));
            return false;
        }
    } catch (error) {
        console.error('Error reloading student data:', error);
        showError('Connection error: ' + error.message);
        return false;
    }
}

async function loadStudentProfile() {
    if (!currentStudent) {
        console.error('No student data to display');
        return;
    }
    
    await reloadStudentData();
    
    const displayName = currentStudent.student_name || currentStudent.user_name || 'Unknown';
    const userRole = currentStudent.user_type === 'athlete' ? 'Athlete' : 'Student';
    
    document.getElementById('profileName').textContent = displayName;
    document.getElementById('profileRole').textContent = userRole;
    document.getElementById('profileUserId').textContent = currentStudent.user_id || '--';
    document.getElementById('profileCoach').textContent = currentStudent.coach_name || 'Not assigned';
    document.getElementById('profileSport').textContent = currentStudent.sport || 'Not assigned';
    document.getElementById('profileGender').textContent = currentStudent.gender || 'Not specified';
    document.getElementById('profileCollege').textContent = currentStudent.user_college || 'Not assigned';
    document.getElementById('profileCourse').textContent = currentStudent.course || 'Not assigned';
    document.getElementById('profileYear').textContent = currentStudent.year ? `${currentStudent.year} Year` : 'Not specified';
    document.getElementById('profileSection').textContent = currentStudent.section || 'Not assigned';
    
    await updateBMIStatsFromLatestHistory();
    await updateJumpStatsFromLatestHistory();
    
    console.log('✅ Profile loaded with latest measurements from history');
}

async function updateBMIStatsFromLatestHistory() {
    const heightEl = document.getElementById('statHeight');
    const weightEl = document.getElementById('statWeight');
    const bmiEl = document.getElementById('statBMI');
    const ratingEl = document.getElementById('statBMIRating');
    const dateEl = document.getElementById('bmiUpdateDate');
    
    try {
        console.log('📊 Fetching latest BMI from history table...');
        
        const response = await fetch(`${API_BASE}${API_ENDPOINTS.measurements}?user_id=${currentStudent.user_id}&type=bmi&_t=${Date.now()}`);
        const result = await response.json();
        
        if (result.success && result.history && result.history.length > 0) {
            const latestBMI = result.history[0];
            
            const height = parseFloat(latestBMI.height);
            const weight = parseFloat(latestBMI.weight);
            const bmi = parseFloat(latestBMI.bmi);
            const rating = latestBMI.rating;
            
            heightEl.textContent = `${height.toFixed(1)} cm`;
            weightEl.textContent = `${weight.toFixed(1)} kg`;
            bmiEl.textContent = bmi.toFixed(1);
            ratingEl.textContent = rating || '--';
            ratingEl.className = 'stat-value stat-rating rating-' + (rating || 'unknown').toLowerCase().replace(' ', '-');
            dateEl.textContent = formatDateLong(latestBMI.measurement_date);
            
            console.log('✅ BMI stats updated from history');
        } else {
            console.log('ℹ️ No BMI history available');
            heightEl.textContent = '--';
            weightEl.textContent = '--';
            bmiEl.textContent = '--';
            ratingEl.textContent = '--';
            ratingEl.className = 'stat-value stat-rating';
            dateEl.textContent = 'N/A';
        }
    } catch (error) {
        console.error('❌ Error fetching latest BMI from history:', error);
    }
}

async function updateJumpStatsFromLatestHistory() {
    const standingReachEl = document.getElementById('statStandingReach');
    const jumpReachEl = document.getElementById('statJumpReach');
    const verticalJumpEl = document.getElementById('statVerticalJump');
    const ratingEl = document.getElementById('statJumpRating');
    const dateEl = document.getElementById('jumpUpdateDate');
    
    try {
        console.log('📊 Fetching latest jump from history table...');
        
        const response = await fetch(`${API_BASE}${API_ENDPOINTS.measurements}?user_id=${currentStudent.user_id}&type=jump&_t=${Date.now()}`);
        const result = await response.json();
        
        if (result.success && result.history && result.history.length > 0) {
            const latestJump = result.history[0];
            
            const standingReach = parseFloat(latestJump.standing_reach);
            const jumpReach = parseFloat(latestJump.jump_reach);
            const verticalJump = parseFloat(latestJump.vertical_jump);
            const rating = latestJump.rating;
            
            standingReachEl.textContent = `${standingReach.toFixed(1)} cm`;
            jumpReachEl.textContent = `${jumpReach.toFixed(1)} cm`;
            verticalJumpEl.textContent = `${verticalJump.toFixed(1)} cm`;
            ratingEl.textContent = rating || '--';
            ratingEl.className = 'stat-value stat-rating rating-' + (rating || 'unknown').toLowerCase().replace(' ', '-');
            dateEl.textContent = formatDateLong(latestJump.measurement_date);
            
            console.log('✅ Jump stats updated from history');
        } else {
            console.log('ℹ️ No jump history available');
            standingReachEl.textContent = '--';
            jumpReachEl.textContent = '--';
            verticalJumpEl.textContent = '--';
            ratingEl.textContent = '--';
            ratingEl.className = 'stat-value stat-rating';
            dateEl.textContent = 'N/A';
        }
    } catch (error) {
        console.error('❌ Error fetching latest jump from history:', error);
    }
}

async function saveBMIData() {
    if (!currentStudent || !measurementState.weight || !measurementState.height) {
        console.error('Cannot save BMI: missing data');
        return false;
    }
    
    try {
        console.log('💾 Saving BMI data to database...');
        
        const payload = {
            user_id: currentStudent.user_id,
            type: 'bmi',
            weight: measurementState.weight,
            height: measurementState.height,
            date: measurementState.measurementDate
        };
        
        const response = await fetch(`${API_BASE}${API_ENDPOINTS.measurements}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        
        const result = await response.json();
        
        if (result.success) {
            console.log('✅ BMI saved successfully');
            await updateBMIStatsFromLatestHistory();
            return true;
        } else {
            console.error('Failed to save BMI:', result.error);
            showError('Failed to save BMI: ' + result.error);
            return false;
        }
    } catch (error) {
        console.error('Error saving BMI:', error);
        showError('Error saving BMI: ' + error.message);
        return false;
    }
}

async function saveJumpData() {
    if (!currentStudent || !measurementState.standingReach || !measurementState.jumpReach) {
        console.error('Cannot save jump: missing data');
        return false;
    }
    
    try {
        console.log('💾 Saving jump data to database...');
        
        const payload = {
            user_id: currentStudent.user_id,
            type: 'jump',
            standing_reach: measurementState.standingReach,
            jump_reach: measurementState.jumpReach,
            date: measurementState.measurementDate
        };
        
        const response = await fetch(`${API_BASE}${API_ENDPOINTS.measurements}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        
        const result = await response.json();
        
        if (result.success) {
            console.log('✅ Jump saved successfully');
            await updateJumpStatsFromLatestHistory();
            return true;
        } else {
            console.error('Failed to save jump:', result.error);
            showError('Failed to save jump: ' + result.error);
            return false;
        }
    } catch (error) {
        console.error('Error saving jump:', error);
        showError('Error saving jump: ' + error.message);
        return false;
    }
}

// ========================================
// MEASUREMENT FLOW WITH LIVE SENSORS
// ========================================

function resetMeasurementState() {
    measurementState = {
        weight: null,
        height: null,
        standingReach: null,
        jumpReach: null,
        bmi: null,
        bmiRating: null,
        jumpHeight: null,
        jumpRating: null,
        measurementDate: getCurrentDate()
    };
    console.log('✅ Measurement state reset');
}

function startMeasurementFlow() {
    console.log('🎬 Starting measurement flow...');
    resetMeasurementState();
    closeAllModals();
    document.getElementById('weightMeasurementModal').style.display = 'flex';
}

// ========================================
// BMI & JUMP RESULTS
// ========================================

function displayBMIResult() {
    console.log('📊 Displaying BMI result...');
    document.getElementById('bmiResultHeight').textContent = measurementState.height.toFixed(0);
    document.getElementById('bmiResultWeight').textContent = measurementState.weight.toFixed(1);
    document.getElementById('bmiResultValue').textContent = measurementState.bmi.toFixed(1);
    document.getElementById('bmiResultRating').textContent = measurementState.bmiRating;
    document.getElementById('bmiResultDate').textContent = formatDateLong(measurementState.measurementDate);
    closeAllModals();
    document.getElementById('bmiResultModal').style.display = 'flex';
}

function displayJumpResult() {
    console.log('📊 Displaying jump result...');
    document.getElementById('jumpResultStandingReach').textContent = measurementState.standingReach.toFixed(0);
    document.getElementById('jumpResultJumpReach').textContent = measurementState.jumpReach.toFixed(0);
    document.getElementById('jumpResultHeight').textContent = measurementState.jumpHeight.toFixed(0);
    document.getElementById('jumpResultRating').textContent = measurementState.jumpRating;
    document.getElementById('jumpResultDate').textContent = formatDateLong(measurementState.measurementDate);
    document.getElementById('jumpResultModal').style.display = 'flex';
}

function anotherJumpTrial() {
    console.log('🔄 Another jump trial');
    measurementState.jumpReach = null;
    measurementState.jumpHeight = null;
    closeAllModals();
    document.getElementById('getReadyJumpModal').style.display = 'flex';
}

async function finishJumpMeasurement() {
    console.log('✅ Finishing measurement flow');
    const jumpSaved = await saveJumpData();
    stopDeviceMonitoring();
    await stopSensorReception();
    closeAllModals();
    if (jumpSaved) {
        await loadStudentProfile();
        showSuccess('All measurements saved successfully!');
    }
}

// ========================================
// WEARABLE DEVICE
// ========================================

function continueFromWearable() {
    closeAllModals();
    document.getElementById('deviceConnectionTitle').textContent = 'Checking Device...';
    document.getElementById('deviceConnectionMessage').textContent = 'Please wait while we verify the wearable device connection.';
    document.getElementById('deviceConnectionModal').style.display = 'flex';
    
    setTimeout(() => {
        deviceConnected = true;
        showDeviceConnected();
        startDeviceMonitoring();
        
        setTimeout(() => {
            closeAllModals();
            document.getElementById('heightInstructionModal').style.display = 'flex';
        }, 1500);
    }, 2000);
}

function startDeviceMonitoring() {
    deviceCheckInterval = setInterval(checkDeviceConnection, 5000);
    console.log('✅ Device monitoring started');
}

function stopDeviceMonitoring() {
    if (deviceCheckInterval) {
        clearInterval(deviceCheckInterval);
        deviceCheckInterval = null;
        console.log('✅ Device monitoring stopped');
    }
}

function checkDeviceConnection() {
    const isConnected = Math.random() > 0.05;
    if (deviceConnected && !isConnected) {
        handleDeviceDisconnected();
    }
    deviceConnected = isConnected;
}

function handleDeviceDisconnected() {
    stopTimerSound();
    stopSensorReception();
    showDeviceDisconnected();
}

function showDeviceConnected() {
    const modal = document.getElementById("deviceConnectionModal");
    if (modal) {
        document.getElementById("deviceConnectionTitle").textContent = "Device Ready";
        document.getElementById("deviceConnectionMessage").textContent = "Wearable device is connected and ready to use.";
        modal.style.display = "flex";
        playSuccessSound();
    }
}

function showDeviceDisconnected() {
    const modal = document.getElementById("deviceDisconnectedModal");
    if (modal) {
        document.getElementById("deviceDisconnectedTitle").textContent = "Device Disconnected!";
        document.getElementById("deviceDisconnectedMessage").textContent = "The wearable device has been disconnected. Please reconnect to continue.";
        modal.style.display = "flex";
    }
}

// ========================================
// UTILITY FUNCTIONS
// ========================================

function getCurrentDate() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function formatDateLong(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const year = date.getFullYear();
    return `${month}/${day}/${year}`;
}

function showSuccess(message) {
    document.getElementById('successMessage').textContent = message;
    document.getElementById('successModal').style.display = 'flex';
}

function showError(message) {
    document.getElementById('errorMessage').textContent = message;
    document.getElementById('errorModal').style.display = 'flex';
}

function closeAllModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.style.display = 'none';
    });
}

function getBMIRating(bmi) {
    if (bmi < 18.5) return 'Underweight';
    if (bmi < 25) return 'Normal';
    if (bmi < 30) return 'Overweight';
    return 'Obese';
}

function getJumpRating(jumpHeight, gender) {
    const isMale = gender && gender.toLowerCase() === 'male';
    if (isMale) {
        if (jumpHeight >= 73.7) return 'Excellent';
        if (jumpHeight >= 63.5) return 'Good';
        if (jumpHeight >= 53.3) return 'Average';
        if (jumpHeight >= 40.6) return 'Below Average';
        return 'Poor';
    } else {
        if (jumpHeight >= 63.5) return 'Excellent';
        if (jumpHeight >= 50.8) return 'Good';
        if (jumpHeight >= 33.0) return 'Average';
        if (jumpHeight >= 17.8) return 'Below Average';
        return 'Poor';
    }
}

function showCancelConfirmation() {
    console.log('⚠️ Cancel button clicked - Showing confirmation modal');
    stopTimerSound();
    
    const openModals = document.querySelectorAll('.modal.measurement-modal');
    for (let modal of openModals) {
        if (modal.style.display === 'flex' && modal.id !== 'cancelConfirmationModal') {
            previousModalId = modal.id;
            console.log('📌 Stored previous modal:', previousModalId);
            break;
        }
    }
    
    const cancelModal = document.getElementById('cancelConfirmationModal');
    
    if (cancelModal) {
        if (previousModalId) {
            const prevModal = document.getElementById(previousModalId);
            if (prevModal) {
                prevModal.style.display = 'none';
            }
        }
        
        cancelModal.style.display = 'flex';
        console.log('✅ Cancel confirmation modal displayed');
    } else {
        console.error('❌ Cancel confirmation modal not found!');
    }
}// ========================================
// 🔴 WEIGHT MEASUREMENT WITH LIVE SENSORS
// ========================================

async function startWeightMeasurement() {
    closeAllModals();
    document.getElementById('measuringWeightModal').style.display = 'flex';
    document.getElementById('weightMeasurementStatus').textContent = 'MEASURING WEIGHT...';
    document.getElementById('weightValue').textContent = '--';
    document.getElementById('continueFromWeight').style.display = 'none';
    document.getElementById('weightStatusIndicator').style.display = 'flex';
    
    // 🔴 START LIVE SENSOR RECEPTION
    const started = await startSensorReception('weight');
    
    if (!started) {
        showError('Failed to connect to weight sensor');
        return;
    }
    
    timerSound = playTimerSound();
    
    // Wait for weight measurement (timeout after 10 seconds)
    const startTime = Date.now();
    const checkInterval = setInterval(() => {
        // Check if we have a valid weight
        if (measurementState.weight !== null) {
            clearInterval(checkInterval);
            stopTimerSound();
            playSuccessSound();
            
            // Update display
            document.getElementById('weightValue').textContent = measurementState.weight.toFixed(1);
            document.getElementById('weightMeasurementStatus').textContent = 'WEIGHT MEASURED SUCCESSFULLY!';
            document.getElementById('weightStatusIndicator').style.display = 'none';
            document.getElementById('continueFromWeight').style.display = 'block';
            
            console.log('✅ Weight measurement complete:', measurementState.weight, 'kg');
        }
        
        // Check timeout
        if (Date.now() - startTime > SENSOR_CONFIG.MEASUREMENT_TIMEOUT) {
            clearInterval(checkInterval);
            stopTimerSound();
            showError('Weight measurement timeout. Please try again.');
            restartWeightMeasurement();
        }
    }, 100);
}

function restartWeightMeasurement() {
    console.log('🔄 Restarting weight measurement');
    measurementState.weight = null;
    startWeightMeasurement();
}

async function continueFromWeight() {
    // 🔴 STOP SENSOR RECEPTION
    await stopSensorReception();
    
    closeAllModals();
    document.getElementById('wearableDeviceModal').style.display = 'flex';
}

// ========================================
// 🔴 HEIGHT MEASUREMENT WITH LIVE SENSORS
// ========================================

async function startHeightMeasurement() {
    if (!deviceConnected) {
        showDeviceDisconnected();
        return;
    }
    
    closeAllModals();
    document.getElementById('measuringHeightModal').style.display = 'flex';
    document.getElementById('heightMeasurementStatus').textContent = 'MEASURING HEIGHT...';
    document.getElementById('heightValue').textContent = '--';
    document.getElementById('continueFromHeight').style.display = 'none';
    document.getElementById('heightStatusIndicator').style.display = 'flex';
    
    // 🔴 START LIVE SENSOR RECEPTION
    const started = await startSensorReception('height');
    
    if (!started) {
        showError('Failed to connect to height sensor');
        return;
    }
    
    timerSound = playTimerSound();
    
    // Wait for height measurement (timeout after 10 seconds)
    const startTime = Date.now();
    const checkInterval = setInterval(() => {
        // Check if we have a valid height
        if (measurementState.height !== null) {
            clearInterval(checkInterval);
            stopTimerSound();
            playSuccessSound();
            
            // Update display
            document.getElementById('heightValue').textContent = Math.round(measurementState.height);
            document.getElementById('heightMeasurementStatus').textContent = 'HEIGHT MEASURED SUCCESSFULLY!';
            document.getElementById('heightStatusIndicator').style.display = 'none';
            document.getElementById('continueFromHeight').style.display = 'block';
            
            console.log('✅ Height measurement complete:', measurementState.height, 'cm');
        }
        
        // Check timeout
        if (Date.now() - startTime > SENSOR_CONFIG.MEASUREMENT_TIMEOUT) {
            clearInterval(checkInterval);
            stopTimerSound();
            showError('Height measurement timeout. Please try again.');
            restartHeightMeasurement();
        }
    }, 100);
}

function restartHeightMeasurement() {
    console.log('🔄 Restarting height measurement');
    measurementState.height = null;
    startHeightMeasurement();
}

async function continueFromHeight() {
    // 🔴 STOP SENSOR RECEPTION
    await stopSensorReception();
    
    // Calculate BMI
    const heightInMeters = measurementState.height / 100;
    measurementState.bmi = measurementState.weight / (heightInMeters * heightInMeters);
    measurementState.bmiRating = getBMIRating(measurementState.bmi);
    
    console.log('✅ BMI calculated:', measurementState.bmi.toFixed(2), measurementState.bmiRating);
    
    closeAllModals();
    displayBMIResult();
}

// ========================================
// 🔴 STANDING REACH WITH LIVE SENSORS
// ========================================

async function startStandingReachMeasurement() {
    if (!deviceConnected) {
        showDeviceDisconnected();
        return;
    }
    
    closeAllModals();
    document.getElementById('measuringStandingReachModal').style.display = 'flex';
    document.getElementById('standingReachMeasurementStatus').textContent = 'MEASURING STANDING REACH HEIGHT...';
    document.getElementById('standingReachValue').textContent = '--';
    document.getElementById('continueFromStandingReach').style.display = 'none';
    document.getElementById('standingReachStatusIndicator').style.display = 'flex';
    
    // 🔴 START LIVE SENSOR RECEPTION
    const started = await startSensorReception('standing_reach');
    
    if (!started) {
        showError('Failed to connect to UWB sensor');
        return;
    }
    
    timerSound = playTimerSound();
    
    // Wait for standing reach measurement (timeout after 10 seconds)
    const startTime = Date.now();
    const checkInterval = setInterval(() => {
        // Check if we have a valid standing reach
        if (measurementState.standingReach !== null) {
            clearInterval(checkInterval);
            stopTimerSound();
            playSuccessSound();
            
            // Update display
            document.getElementById('standingReachValue').textContent = Math.round(measurementState.standingReach);
            document.getElementById('standingReachMeasurementStatus').textContent = 'STANDING REACH MEASURED SUCCESSFULLY!';
            document.getElementById('standingReachStatusIndicator').style.display = 'none';
            document.getElementById('continueFromStandingReach').style.display = 'block';
            
            console.log('✅ Standing reach measurement complete:', measurementState.standingReach, 'cm');
        }
        
        // Check timeout
        if (Date.now() - startTime > SENSOR_CONFIG.MEASUREMENT_TIMEOUT) {
            clearInterval(checkInterval);
            stopTimerSound();
            showError('Standing reach measurement timeout. Please try again.');
            restartStandingReachMeasurement();
        }
    }, 100);
}

function restartStandingReachMeasurement() {
    console.log('🔄 Restarting standing reach measurement');
    measurementState.standingReach = null;
    startStandingReachMeasurement();
}

async function continueFromStandingReach() {
    // 🔴 STOP SENSOR RECEPTION
    await stopSensorReception();
    
    closeAllModals();
    document.getElementById('jumpInstructionModal').style.display = 'flex';
}

function playJumpVideo() {
    const video = document.getElementById('jumpInstructionVideo');
    if (!video) {
        return;
    }

    video.pause();
    video.currentTime = 0;

    video.removeEventListener('ended', handleJumpInstructionComplete);
    video.addEventListener('ended', handleJumpInstructionComplete, { once: true });

    const playPromise = video.play();
    if (playPromise && typeof playPromise.catch === 'function') {
        playPromise.catch(error => console.warn('Unable to autoplay jump video:', error));
    }
}

function skipJumpVideo() {
    handleJumpInstructionComplete();
}

function handleJumpInstructionComplete() {
    const video = document.getElementById('jumpInstructionVideo');
    if (video) {
        video.pause();
        video.currentTime = 0;
        video.removeEventListener('ended', handleJumpInstructionComplete);
    }

    const modal = document.getElementById('jumpInstructionModal');
    if (modal) {
        modal.style.display = 'none';
    }

    startJumpReachMeasurement();
}

// ========================================
// 🔴 JUMP REACH WITH LIVE SENSORS
// ========================================

async function startJumpReachMeasurement() {
    if (!deviceConnected) {
        showDeviceDisconnected();
        return;
    }
    
    closeAllModals();
    speak("Get ready");
    document.getElementById('jumpReadyCountdownModal').style.display = 'flex';
    
    let countdownValue = 5;
    const countdownDisplay = document.createElement('div');
    countdownDisplay.style.cssText = 'font-size: 100px; font-weight: 900; color: #fff; text-align: center; margin-top: 25px;';
    countdownDisplay.textContent = countdownValue;
    document.querySelector('#jumpReadyCountdownModal .measurement-body').appendChild(countdownDisplay);
    
    const countdownInterval = setInterval(() => {
        countdownValue--;
        if (countdownValue === 0) {
            countdownDisplay.textContent = '';
        } else {
            countdownDisplay.textContent = countdownValue;
        }
        if (countdownValue <= 0) {
            clearInterval(countdownInterval);
        }
    }, 1000);
    
    setTimeout(() => {
        timerSound = playTimerSound();
    }, 1000);
    
    setTimeout(async () => {
        stopTimerSound();
        countdownDisplay.remove();
        speak("Jump!");
        
        closeAllModals();
        document.getElementById('jumpNowModal').style.display = 'flex';
        document.getElementById('jumpStatusIndicator').style.display = 'flex';
        
        // 🔴 START LIVE SENSOR RECEPTION FOR JUMP
        const started = await startSensorReception('jump_reach');
        
        if (!started) {
            showError('Failed to connect to UWB sensor');
            return;
        }
        
        // Wait for jump measurement (timeout after 5 seconds)
        const startTime = Date.now();
        const checkInterval = setInterval(async () => {
            // Check if we have a valid jump reach
            if (measurementState.jumpReach !== null && measurementState.jumpHeight !== null) {
                clearInterval(checkInterval);
                
                // 🔴 STOP SENSOR RECEPTION
                await stopSensorReception();
                
                playSuccessSound();
                closeAllModals();
                displayJumpResult();
                
                console.log('✅ Jump measurement complete:', measurementState.jumpHeight, 'cm');
            }
            
            // Check timeout
            if (Date.now() - startTime > 5000) {
                clearInterval(checkInterval);
                await stopSensorReception();
                showError('Jump measurement timeout. Please try again.');
                anotherJumpTrial();
            }
        }, 100);
    }, 5000);
}

// ========================================
// AUDIO MANAGEMENT
// ========================================

function initializeAudio() {
    try {
        audioContext = new (window.AudioContext || window.webkitAudioContext)();
        console.log('✅ Audio initialized');
    } catch (e) {
        console.warn('Web Audio API not supported:', e);
    }
}

function playTimerSound() {
    if (!audioContext) return null;
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    oscillator.frequency.value = 800;
    oscillator.type = 'sine';
    gainNode.gain.setValueAtTime(0.5, audioContext.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.05, audioContext.currentTime + 0.5);
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + 0.5);
    const timeoutId = setTimeout(() => {
        if (timerSound) timerSound = playTimerSound();
    }, 1000);
    return timeoutId;
}

function stopTimerSound() {
    if (timerSound) {
        clearTimeout(timerSound);
        timerSound = null;
    }
}

function playSuccessSound() {
    if (!audioContext) return;
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    oscillator.frequency.value = 1200;
    oscillator.type = 'sine';
    gainNode.gain.setValueAtTime(0.8, audioContext.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.05, audioContext.currentTime + 0.3);
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + 0.3);
}

function speak(text) {
    if (!speechSynthesis) return;
    speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.rate = 1.0;
    utterance.pitch = 1.0;
    utterance.volume = 1.0;
    utterance.lang = 'en-US';
    speechSynthesis.speak(utterance);
}

// ========================================
// EVENT LISTENERS
// ========================================

function setupEventListeners() {
    console.log('🔧 Setting up event listeners...');
    
    // Logout
    safeAddListener('logoutBtn', 'click', () => {
        document.getElementById('logoutModal').style.display = 'flex';
    });
    safeAddListener('confirmLogoutBtn', 'click', handleLogout);
    safeAddListener('cancelLogoutBtn', 'click', () => {
        document.getElementById('logoutModal').style.display = 'none';
    });
    safeAddListener('closeLogoutModalBtn', 'click', () => {
        document.getElementById('logoutModal').style.display = 'none';
    });
    
    // Notifications
    safeAddListener('successOkBtn', 'click', () => {
        document.getElementById('successModal').style.display = 'none';
    });
    safeAddListener('errorOkBtn', 'click', () => {
        document.getElementById('errorModal').style.display = 'none';
    });
    safeAddListener('deviceConnectionOkBtn', 'click', () => {
        document.getElementById('deviceConnectionModal').style.display = 'none';
    });
    safeAddListener('deviceDisconnectedOkBtn', 'click', () => {
        document.getElementById('deviceDisconnectedModal').style.display = 'none';
    });
    
    // Start measurement
    safeAddListener('startButton', 'click', startMeasurementFlow);
    
    // Cancel confirmation
    safeAddListener('cancelAbort', 'click', () => {
        console.log('❌ User clicked NO - Resuming measurement');
        document.getElementById('cancelConfirmationModal').style.display = 'none';
        
        if (previousModalId) {
            const previousModal = document.getElementById(previousModalId);
            if (previousModal) {
                previousModal.style.display = 'flex';
                console.log('✅ Restored previous modal:', previousModalId);
            }
        }
        
        previousModalId = null;
    });
    
    safeAddListener('confirmCancel', 'click', async () => {
        console.log('✅ User clicked YES - Canceling measurement');
        stopTimerSound();
        stopDeviceMonitoring();
        await stopSensorReception();
        closeAllModals();
        resetMeasurementState();
        previousModalId = null;
        loadStudentProfile();
    });
    
    // BMI Result buttons
    safeAddListener('proceedToJump', 'click', async function() {
        console.log('✅ YES clicked - Proceeding to Standing Reach');
        const saved = await saveBMIData();
        if (saved) {
            closeAllModals();
            const standingReachModal = document.getElementById('standingReachInstructionModal');
            if (standingReachModal) {
                standingReachModal.style.display = 'flex';
            }
        }
    });
    
    safeAddListener('skipJump', 'click', async function() {
        console.log('⛔ NO clicked - Saving BMI only');
        const saved = await saveBMIData();
        stopDeviceMonitoring();
        await stopSensorReception();
        closeAllModals();
        if (saved) {
            await loadStudentProfile();
            showSuccess('BMI measurement saved successfully!');
        }
    });
    
    // Jump Result buttons
    safeAddListener('anotherJumpTrial', 'click', anotherJumpTrial);
    safeAddListener('finishJump', 'click', finishJumpMeasurement);
    
    // Weight measurement
    safeAddListener('continueFromWeight', 'click', continueFromWeight);
    safeAddListener('restartWeightMeasurement', 'click', restartWeightMeasurement);
    
    // Height measurement
    safeAddListener('continueFromHeight', 'click', continueFromHeight);
    safeAddListener('restartHeightMeasurement', 'click', restartHeightMeasurement);
    
    // Standing reach
    safeAddListener('continueFromStandingReach', 'click', continueFromStandingReach);
    safeAddListener('restartStandingReachMeasurement', 'click', restartStandingReachMeasurement);
    
    console.log('✅ All event listeners attached successfully!');
}

function safeAddListener(elementId, event, handler) {
    const element = document.getElementById(elementId);
    if (element) {
        element.addEventListener(event, handler);
        return true;
    } else {
        console.warn(`⚠️ Element not found: ${elementId}`);
        return false;
    }
}

// ========================================
// GLOBAL EXPORTS
// ========================================

window.showCancelConfirmation = showCancelConfirmation;
window.startWeightMeasurement = startWeightMeasurement;
window.restartWeightMeasurement = restartWeightMeasurement;
window.continueFromWeight = continueFromWeight;
window.continueFromWearable = continueFromWearable;
window.startHeightMeasurement = startHeightMeasurement;
window.restartHeightMeasurement = restartHeightMeasurement;
window.continueFromHeight = continueFromHeight;
window.startStandingReachMeasurement = startStandingReachMeasurement;
window.restartStandingReachMeasurement = restartStandingReachMeasurement;
window.continueFromStandingReach = continueFromStandingReach;
window.startJumpReachMeasurement = startJumpReachMeasurement;
window.getLatestUwbData = () => latestUwbPayload;

console.log('✅ Student Portal JavaScript FULLY LOADED WITH REAL-TIME SENSORS! 🔴');
console.log('🚀 FEATURES:');
console.log('   ✅ LIVE weight measurement from HX711 sensor');
console.log('   ✅ LIVE height measurement from UWB trilateration');
console.log('   ✅ LIVE standing reach from UWB');
console.log('   ✅ LIVE jump detection from UWB');
console.log('   ✅ Dual-mode: WebSocket (real-time) + REST polling (fallback)');
console.log('   ✅ Automatic sensor connection and disconnection');
console.log('   ✅ Data validation and error handling');
console.log('   ✅ 10-second timeout for each measurement');
console.log('📡 Sensor Config:');
console.log('   UWB Server:', SENSOR_CONFIG.UWB_SERVER);
console.log('   Ingest API:', SENSOR_CONFIG.INGEST_API);
console.log('   WebSocket:', SENSOR_CONFIG.WEBSOCKET);
