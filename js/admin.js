// Admin Interface JavaScript - ENHANCED WITH CASCADING DELETE
// Version: 2.0 - Improved Coach Deletion with Cascading
// Features:
// - Preview what will be deleted before deletion
// - Detailed deletion confirmation for coaches
// - Progress tracking during deletion
// - Comprehensive deletion summary

// Global variables
let currentAdmin = null;
let currentEditUserId = null;
let userToDelete = null;
let allUsers = [];

const UWB_DEFAULT_ENDPOINT = 'http://192.168.18.118:5000/uwb';
const UWB_DEFAULT_POLL_MS = 2000;
const uwbState = {
    endpoint: UWB_DEFAULT_ENDPOINT,
    pollMs: UWB_DEFAULT_POLL_MS,
    intervalId: null,
    elements: null,
    isFetching: false
};

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Admin Interface: Initializing with cascading delete...');
    checkLoginStatus();
    setupUserTypeListener();
});

// Setup user type change listener
function setupUserTypeListener() {
    const userTypeSelect = document.getElementById('userType');
    if (userTypeSelect) {
        userTypeSelect.addEventListener('change', handleUserTypeChange);
    }
}

// Handle user type change for dropdown
function handleUserTypeChange() {
    const userType = document.getElementById('userType').value;
    const sportField = document.getElementById('sport');
    const sportFieldContainer = document.getElementById('sportField');
    
    if (userType === 'admin') {
        sportField.disabled = true;
        sportField.required = false;
        sportField.value = 'All Sports';
        sportFieldContainer.style.opacity = '0.5';
        sportFieldContainer.style.pointerEvents = 'none';
    } else if (userType === 'coach') {
        sportField.disabled = false;
        sportField.required = true;
        if (sportField.value === 'All Sports') {
            sportField.value = '';
        }
        sportFieldContainer.style.opacity = '1';
        sportFieldContainer.style.pointerEvents = 'auto';
    }
}

// Check login status
function checkLoginStatus() {
    const loggedInAdmin = sessionStorage.getItem('loggedInAdmin');
    
    if (!loggedInAdmin) {
        console.log('❌ No admin session found');
        window.location.href = 'index.php';
        return;
    }
    
    try {
        currentAdmin = JSON.parse(loggedInAdmin);
        
        if (currentAdmin.user_type !== 'admin') {
            console.log('❌ Invalid user type:', currentAdmin.user_type);
            sessionStorage.removeItem('loggedInAdmin');
            window.location.href = 'index.php';
            return;
        }
        
        console.log('✅ Admin session validated:', currentAdmin.user_name);
        showDashboard();
    } catch (error) {
        console.error('Error parsing admin session:', error);
        sessionStorage.removeItem('loggedInAdmin');
        window.location.href = 'index.php';
    }
}

// Show dashboard
function showDashboard() {
    const dashboard = document.getElementById('dashboard');
    if (dashboard) {
        dashboard.style.display = 'block';
    }
    document.body.style.overflow = 'hidden';
    initializeAdmin();
}

// Handle logout
function handleLogout() {
    console.log('Logging out...');
    currentAdmin = null;
    sessionStorage.removeItem('loggedInAdmin');
    sessionStorage.clear();
    hideLogoutConfirmModal();
    window.location.href = 'index.php';
}

// Show/Hide logout confirmation modal
function showLogoutConfirmModal() {
    document.getElementById('logoutConfirmModal').classList.add('active');
}

function hideLogoutConfirmModal() {
    document.getElementById('logoutConfirmModal').classList.remove('active');
}

// Initialize admin interface
async function initializeAdmin() {
    if (!currentAdmin) return;
    
    const adminName = currentAdmin.user_name || 'ADMIN';
    const welcomeTitle = document.getElementById('welcomeTitle');
    if (welcomeTitle) {
        welcomeTitle.textContent = `Welcome, ${adminName.toUpperCase()}`;
    }
    
    await loadUsers();
    attachEventListeners();
    setupLiveUwbFeed();
}

// Attach event listeners
function attachEventListeners() {
    // Search functionality
    const searchBtn = document.getElementById('searchBtn');
    if (searchBtn) {
        searchBtn.addEventListener('click', handleSearch);
    }
    
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                handleSearch();
            }
        });
        searchInput.addEventListener('input', handleSearch);
    }
    
    // Add user button
    const addBtn = document.getElementById('addBtn');
    if (addBtn) {
        addBtn.addEventListener('click', openAddUserModal);
    }
    
    // Delete button
    const deleteBtn = document.getElementById('deleteBtn');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', openDeleteModal);
    }
    
    // Modal close buttons
    const closeModal = document.getElementById('closeModal');
    if (closeModal) {
        closeModal.addEventListener('click', closeUserModal);
    }
    
    const cancelBtn = document.getElementById('cancelBtn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('userForm').reset();
            handleUserTypeChange();
        });
    }
    
    const closeViewModal = document.getElementById('closeViewModal');
    if (closeViewModal) {
        closeViewModal.addEventListener('click', closeViewModalFunc);
    }
    
    const closeDeleteModal = document.getElementById('closeDeleteModal');
    if (closeDeleteModal) {
        closeDeleteModal.addEventListener('click', closeDeleteModalFunc);
    }
    
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener('click', closeDeleteModalFunc);
    }
    
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', confirmDelete);
    }
    
    // Form submission
    const userForm = document.getElementById('userForm');
    if (userForm) {
        userForm.addEventListener('submit', handleFormSubmit);
    }
    
    // Logout buttons
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', showLogoutConfirmModal);
    }
    
    const closeLogoutConfirmBtn = document.getElementById('closeLogoutConfirmBtn');
    if (closeLogoutConfirmBtn) {
        closeLogoutConfirmBtn.addEventListener('click', hideLogoutConfirmModal);
    }
    
    const cancelLogoutConfirmBtn = document.getElementById('cancelLogoutConfirmBtn');
    if (cancelLogoutConfirmBtn) {
        cancelLogoutConfirmBtn.addEventListener('click', hideLogoutConfirmModal);
    }
    
    const confirmLogoutConfirmBtn = document.getElementById('confirmLogoutConfirmBtn');
    if (confirmLogoutConfirmBtn) {
        confirmLogoutConfirmBtn.addEventListener('click', handleLogout);
    }
    
    // Close modals on outside click
    const deleteModal = document.getElementById('deleteModal');
    if (deleteModal) {
        deleteModal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteModalFunc();
            }
        });
    }
    
    const logoutConfirmModal = document.getElementById('logoutConfirmModal');
    if (logoutConfirmModal) {
        logoutConfirmModal.addEventListener('click', function(e) {
            if (e.target === this) {
                hideLogoutConfirmModal();
            }
        });
    }
}

// Connects the dashboard to the Raspberry Pi `/uwb` endpoint
function setupLiveUwbFeed() {
    const panel = document.getElementById('uwbPanel');
    if (!panel) {
        console.warn('UWB panel not found - skipping live feed setup');
        return;
    }
    
    const endpointAttr = panel.dataset.endpoint ? panel.dataset.endpoint.trim() : '';
    const pollAttr = parseInt(panel.dataset.pollInterval, 10);
    
    uwbState.endpoint = endpointAttr || UWB_DEFAULT_ENDPOINT;
    uwbState.pollMs = Number.isFinite(pollAttr) && pollAttr >= 500 ? pollAttr : UWB_DEFAULT_POLL_MS;
    
    const fields = {};
    panel.querySelectorAll('[data-uwb-field]').forEach(el => {
        const key = el.dataset.uwbField;
        if (key) {
            fields[key] = el;
            el.textContent = '--';
        }
    });
    
    uwbState.elements = {
        panel,
        status: panel.querySelector('[data-uwb-status]'),
        error: panel.querySelector('[data-uwb-error]'),
        fields
    };
    
    updateUwbStatus('Connecting to sensor...', 'idle');
    toggleUwbError();
    startUwbPolling();
}

function startUwbPolling() {
    if (!uwbState.endpoint || !uwbState.elements) {
        return;
    }
    
    if (uwbState.intervalId) {
        clearInterval(uwbState.intervalId);
    }
    
    fetchUwbData();
    uwbState.intervalId = setInterval(fetchUwbData, uwbState.pollMs);
}

async function fetchUwbData() {
    if (!uwbState.elements || !uwbState.endpoint) {
        return;
    }

    if (uwbState.isFetching) {
        return;
    }
    
    uwbState.isFetching = true;
    
    try {
        const response = await fetch(uwbState.endpoint, {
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
        populateUwbFields(data);
        
        const updatedAt = data.last_update || payload.timestamp;
        if (updatedAt) {
            updateUwbStatus(`Live • ${formatUwbTimestamp(updatedAt)}`, 'live');
        } else {
            updateUwbStatus('Live • awaiting timestamp', 'live');
        }
        
        toggleUwbError();
    } catch (error) {
        console.error('UWB fetch failed:', error);
        updateUwbStatus('Sensor offline', 'error');
        toggleUwbError(error.message || 'Unable to reach Raspberry Pi');
    } finally {
        uwbState.isFetching = false;
    }
}

function populateUwbFields(data) {
    if (!uwbState.elements || !uwbState.elements.fields) {
        return;
    }
    
    Object.keys(uwbState.elements.fields).forEach(key => {
        setUwbFieldValue(key, data[key]);
    });
}

function setUwbFieldValue(field, value) {
    const target = uwbState.elements.fields[field];
    if (!target) return;
    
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

function updateUwbStatus(message, state = 'idle') {
    if (!uwbState.elements || !uwbState.elements.status) {
        return;
    }
    
    const statusEl = uwbState.elements.status;
    statusEl.textContent = message;
    statusEl.classList.remove('live', 'error');
    
    if (state === 'live') {
        statusEl.classList.add('live');
    } else if (state === 'error') {
        statusEl.classList.add('error');
    }
}

function toggleUwbError(message = '') {
    if (!uwbState.elements || !uwbState.elements.error) {
        return;
    }
    
    if (message) {
        uwbState.elements.error.textContent = message;
        uwbState.elements.error.hidden = false;
    } else {
        uwbState.elements.error.textContent = '';
        uwbState.elements.error.hidden = true;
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

// Load and display users with proper error handling
async function loadUsers(searchQuery = '') {
    const tableBody = document.getElementById('userTableBody');
    
    // Show loading state
    tableBody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 40px;">Loading users...</td></tr>';
    
    try {
        console.log('📊 Loading users from API...');
        
        // Fetch fresh data from API using DataStore
        allUsers = await DataStore.getAllUsers();
        
        if (!allUsers || allUsers.length === 0) {
            console.log('⚠️ No users found');
            tableBody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 40px;">No users found</td></tr>';
            return;
        }
        
        console.log(`✅ Loaded ${allUsers.length} users successfully`);
        
        // Filter if search query exists
        let displayUsers = allUsers;
        if (searchQuery) {
            const lowerQuery = searchQuery.toLowerCase();
            displayUsers = allUsers.filter(user => {
                return (
                    (user.user_id && user.user_id.toLowerCase().includes(lowerQuery)) ||
                    (user.user_name && user.user_name.toLowerCase().includes(lowerQuery)) ||
                    (user.user_type && user.user_type.toLowerCase().includes(lowerQuery)) ||
                    (user.sport && user.sport.toLowerCase().includes(lowerQuery)) ||
                    (user.coach_college && user.coach_college.toLowerCase().includes(lowerQuery)) ||
                    (user.gender && user.gender.toLowerCase().includes(lowerQuery))
                );
            });
            console.log(`🔍 Search filtered to ${displayUsers.length} users`);
        }
        
        if (displayUsers.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="no-results">
                        ${searchQuery ? 'No users found matching your search.' : 'No users available.'}
                    </td>
                </tr>
            `;
            return;
        }
        
        tableBody.innerHTML = '';
        
        displayUsers.forEach(user => {
            const row = createUserRow(user);
            tableBody.appendChild(row);
        });
        
        console.log('✅ Users table rendered successfully');
        
    } catch (error) {
        console.error('❌ Error loading users:', error);
        tableBody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 40px; color: #ef4444;">Failed to load users</td></tr>';
    }
}

// Create user table row with proper event handling
function createUserRow(user) {
    const row = document.createElement('tr');
    row.dataset.userId = user.user_id;
    
    const college = user.coach_college || 'N/A';
    const userType = capitalizeFirstLetter(user.user_type || 'unknown');
    const sport = user.sport || 'N/A';
    const gender = user.gender || 'N/A';
    
    row.innerHTML = `
        <td>${user.user_id}</td>
        <td>${user.user_name}</td>
        <td>${userType}</td>
        <td>${sport}</td>
        <td>${college}</td>
        <td>${gender}</td>
        <td>
            <div class="action-cell">
                <button class="view-btn" data-action="view" data-user-id="${user.user_id}">View</button>
                <button class="edit-btn" data-action="edit" data-user-id="${user.user_id}">Edit</button>
            </div>
        </td>
    `;
    
    // Proper event delegation for buttons
    const viewBtn = row.querySelector('.view-btn');
    const editBtn = row.querySelector('.edit-btn');
    
    if (viewBtn) {
        viewBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            e.preventDefault();
            const userId = this.getAttribute('data-user-id');
            console.log('👁️ View button clicked for user:', userId);
            viewUser(userId);
        });
    }
    
    if (editBtn) {
        editBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            e.preventDefault();
            const userId = this.getAttribute('data-user-id');
            console.log('✏️ Edit button clicked for user:', userId);
            editUser(userId);
        });
    }
    
    return row;
}

// Handle search
function handleSearch() {
    const searchQuery = document.getElementById('searchInput').value.trim();
    console.log('🔍 Searching for:', searchQuery);
    loadUsers(searchQuery);
}

// Open add user modal
function openAddUserModal() {
    console.log('➕ Opening add user modal');
    currentEditUserId = null;
    document.getElementById('modalTitle').textContent = 'ADD NEW USER';
    document.getElementById('userForm').reset();
    document.getElementById('userId').disabled = false;
    
    const sportField = document.getElementById('sport');
    const sportFieldContainer = document.getElementById('sportField');
    
    sportField.disabled = false;
    sportField.required = true;
    sportFieldContainer.style.opacity = '1';
    sportFieldContainer.style.pointerEvents = 'auto';
    
    document.getElementById('userModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

// Utility function to capitalize first letter
function capitalizeFirstLetter(string) {
    if (!string) return '';
    return string.charAt(0).toUpperCase() + string.slice(1);
}// Edit, View, and Form Submission Functions with Enhanced Deletion

// Edit user function with sport dropdown support
async function editUser(userId) {
    console.log('✏️ Editing user:', userId);
    
    try {
        const user = await DataStore.getUserById(userId);
        
        if (!user) {
            console.error('❌ User not found:', userId);
            showNotification('User not found!', 'error');
            return;
        }
        
        console.log('✅ User data loaded:', user);
        
        currentEditUserId = userId;
        document.getElementById('modalTitle').textContent = 'EDIT USER';
        
        document.getElementById('userId').value = user.user_id || '';
        document.getElementById('userId').disabled = true;
        document.getElementById('userName').value = user.user_name || '';
        document.getElementById('userType').value = user.user_type || '';
        document.getElementById('gender').value = user.gender || '';
        
        const sport = user.sport || '';
        const sportSelect = document.getElementById('sport');
        
        let sportExists = false;
        for (let option of sportSelect.options) {
            if (option.value === sport) {
                sportExists = true;
                break;
            }
        }
        
        if (!sportExists && sport && sport !== 'All Sports') {
            const newOption = document.createElement('option');
            newOption.value = sport;
            newOption.textContent = sport + ' (Custom)';
            sportSelect.appendChild(newOption);
            console.log('⚠️ Added custom sport option:', sport);
        }
        
        sportSelect.value = sport;
        
        const college = user.coach_college || '';
        const collegeSelect = document.getElementById('college');
        
        let collegeExists = false;
        for (let option of collegeSelect.options) {
            if (option.value === college) {
                collegeExists = true;
                break;
            }
        }
        
        if (!collegeExists && college) {
            const newOption = document.createElement('option');
            newOption.value = college;
            newOption.textContent = college;
            collegeSelect.appendChild(newOption);
        }
        
        collegeSelect.value = college;
        
        handleUserTypeChange();
        
        document.getElementById('userModal').classList.add('active');
        document.body.style.overflow = 'hidden';
        
        console.log('✅ Edit modal opened successfully');
        
    } catch (error) {
        console.error('❌ Error editing user:', error);
        showNotification('Failed to load user data', 'error');
    }
}

// View user function with proper data display
async function viewUser(userId) {
    console.log('👁️ Viewing user:', userId);
    
    try {
        const user = await DataStore.getUserById(userId);
        
        if (!user) {
            console.error('❌ User not found:', userId);
            showNotification('User not found!', 'error');
            return;
        }
        
        console.log('✅ User data loaded for viewing:', user);
        
        const college = user.coach_college || 'N/A';
        const userType = capitalizeFirstLetter(user.user_type || 'unknown');
        const sport = user.sport || 'N/A';
        const gender = user.gender || 'N/A';
        
        document.getElementById('viewUserContent').innerHTML = `
            <div class="profile-section">
                <h2 class="profile-section-title">Personal Information</h2>
                <div class="profile-grid">
                    <div class="profile-item">
                        <div class="profile-item-label">User ID</div>
                        <div class="profile-item-value">${user.user_id}</div>
                    </div>
                    <div class="profile-item">
                        <div class="profile-item-label">Full Name</div>
                        <div class="profile-item-value">${user.user_name}</div>
                    </div>
                    <div class="profile-item">
                        <div class="profile-item-label">User Type</div>
                        <div class="profile-item-value">${userType}</div>
                    </div>
                    <div class="profile-item">
                        <div class="profile-item-label">Gender</div>
                        <div class="profile-item-value">${gender}</div>
                    </div>
                </div>
            </div>

            <div class="profile-section" style="margin-top: 30px;">
                <h2 class="profile-section-title">Academic & Sports Information</h2>
                <div class="profile-grid">
                    <div class="profile-item">
                        <div class="profile-item-label">Sport</div>
                        <div class="profile-item-value">${sport}</div>
                    </div>
                    <div class="profile-item">
                        <div class="profile-item-label">College</div>
                        <div class="profile-item-value">${college}</div>
                    </div>
                </div>
            </div>
        `;
        
        document.getElementById('viewModal').classList.add('active');
        document.body.style.overflow = 'hidden';
        
        console.log('✅ View modal opened successfully');
        
    } catch (error) {
        console.error('❌ Error viewing user:', error);
        showNotification('Failed to load user data', 'error');
    }
}

// Handle form submission with sport dropdown validation
async function handleFormSubmit(e) {
    e.preventDefault();
    
    console.log('💾 Form submitted');
    
    const userType = document.getElementById('userType').value;
    const userId = document.getElementById('userId').value.trim();
    
    if (!userId) {
        showNotification('User ID is required', 'error');
        return;
    }
    
    const userData = {
        user_id: userId,
        user_name: document.getElementById('userName').value.trim(),
        user_type: userType,
        gender: document.getElementById('gender').value
    };
    
    if (userType === 'admin') {
        userData.sport = 'All Sports';
    } else {
        const selectedSport = document.getElementById('sport').value.trim();
        if (!selectedSport) {
            showNotification('⚠️ Please select a sport for coach user type', 'error');
            return;
        }
        userData.sport = selectedSport;
    }
    
    const college = document.getElementById('college').value.trim();
    userData.coach_college = college;
    
    console.log('User data to save:', userData);
    
    if (currentEditUserId) {
        console.log('🔄 Updating user:', currentEditUserId);
        
        try {
            const result = await DataStore.updateUser(currentEditUserId, userData);
            
            if (result.success) {
                console.log('✅ User updated successfully');
                showNotification(`User ${userData.user_name} updated successfully!`, 'success');
                closeUserModal();
                await loadUsers();
            } else {
                console.error('❌ Failed to update user:', result.error);
                showNotification('Failed to update user: ' + (result.error || 'Unknown error'), 'error');
            }
        } catch (error) {
            console.error('❌ Error updating user:', error);
            showNotification('Failed to update user', 'error');
        }
    } else {
        console.log('➕ Adding new user');
        
        try {
            const exists = await DataStore.checkUserIdExists(userId);
            
            if (exists) {
                console.error('❌ User ID already exists:', userId);
                showNotification('⚠️ User ID already exists! Please use a different ID.', 'error');
                
                const userIdField = document.getElementById('userId');
                userIdField.style.borderColor = '#ef4444';
                userIdField.style.borderWidth = '2px';
                userIdField.focus();
                
                setTimeout(() => {
                    userIdField.style.borderColor = '';
                    userIdField.style.borderWidth = '';
                }, 3000);
                
                return;
            }
            
            console.log('✅ User ID is unique, adding user...');
            
            const result = await DataStore.addUser(userData);
            
            if (result.success) {
                console.log('✅ User added successfully');
                showNotification(`User ${userData.user_name} added successfully!`, 'success');
                closeUserModal();
                await loadUsers();
            } else {
                console.error('❌ Failed to add user:', result.error);
                
                if (result.error && result.error.toLowerCase().includes('duplicate')) {
                    showNotification('⚠️ User ID already exists! Please use a different ID.', 'error');
                } else {
                    showNotification('Failed to add user: ' + (result.error || 'Unknown error'), 'error');
                }
            }
        } catch (error) {
            console.error('❌ Error adding user:', error);
            showNotification('Failed to add user', 'error');
        }
    }
}

// ENHANCED: Open delete confirmation modal with preview
async function openDeleteModal() {
    const selectedRow = document.querySelector('.user-table tbody tr.selected');
    
    if (!selectedRow) {
        showNotification('⚠️ Please select a user to delete by clicking on a row.', 'error');
        return;
    }
    
    const userId = selectedRow.dataset.userId;
    const user = allUsers.find(u => u.user_id === userId);
    
    if (!user) {
        showNotification('User not found!', 'error');
        return;
    }
    
    userToDelete = userId;
    
    // Check if user is a coach - show enhanced confirmation
    if (user.user_type === 'coach') {
        await showCoachDeletionConfirmation(user);
    } else {
        // Regular deletion confirmation
        document.getElementById('deleteMessage').innerHTML = `
            Are you sure you want to delete <strong style="color: #ff6b35;">${user.user_name}</strong>?<br>
            <span style="color: #6b7280; font-size: 15px;">(User ID: ${user.user_id})</span>
        `;
        
        document.getElementById('deleteModal').classList.add('active');
    }
}

// CRITICAL NEW FUNCTION: Show enhanced deletion confirmation for coaches
async function showCoachDeletionConfirmation(coach) {
    console.log('🚨 Preparing coach deletion confirmation for:', coach.user_id);
    
    try {
        // Get deletion preview from API
        const response = await fetch(`api/users.php?user_id=${coach.user_id}&deletion_preview=true`);
        const result = await response.json();
        
        let previewHTML = '';
        
        if (result.success && result.preview) {
            const preview = result.preview;
            
            previewHTML = `
                <div style="background: #fff3cd; border: 2px solid #ffc107; border-radius: 8px; padding: 16px; margin: 16px 0;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                        <svg style="width: 24px; height: 24px; color: #ff6b35;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                        <strong style="color: #856404; font-size: 16px;">Cascading Deletion Warning</strong>
                    </div>
                    <p style="color: #856404; margin-bottom: 12px; font-size: 14px;">
                        Deleting this coach will also permanently remove:
                    </p>
                    <ul style="color: #856404; margin: 0; padding-left: 20px; font-size: 14px;">
                        <li><strong>${preview.students_count}</strong> students (${preview.athletes_count} athletes)</li>
                        <li><strong>${preview.classes_count}</strong> classes</li>
                        <li><strong>${preview.total_enrollments}</strong> class enrollments</li>
                        <li><strong>${preview.total_measurements}</strong> measurement records (BMI + Jump)</li>
                    </ul>
                </div>
            `;
        }
        
        document.getElementById('deleteMessage').innerHTML = `
            <strong style="font-size: 18px; color: #ff6b35;">
                Delete Coach: ${coach.user_name}
            </strong>
            <br>
            <span style="color: #6b7280; font-size: 15px;">(User ID: ${coach.user_id})</span>
            ${previewHTML}
            <p style="color: #dc2626; font-weight: 600; margin-top: 16px;">
                ⚠️ This action cannot be undone!
            </p>
        `;
        
        document.getElementById('deleteModal').classList.add('active');
        
    } catch (error) {
        console.error('Error getting deletion preview:', error);
        
        // Fallback to basic confirmation
        document.getElementById('deleteMessage').innerHTML = `
            Are you sure you want to delete coach <strong style="color: #ff6b35;">${coach.user_name}</strong>?<br>
            <span style="color: #6b7280; font-size: 15px;">(User ID: ${coach.user_id})</span>
            <br><br>
            <p style="color: #ff6b35; font-weight: 600;">
                ⚠️ This will also delete all students, classes, and data associated with this coach!
            </p>
        `;
        
        document.getElementById('deleteModal').classList.add('active');
    }
}// ENHANCED: Confirm delete with progress tracking
async function confirmDelete() {
    if (!userToDelete) return;
    
    console.log('🗑️ Deleting user:', userToDelete);
    
    const user = allUsers.find(u => u.user_id === userToDelete);
    
    if (!user) {
        showNotification('User not found!', 'error');
        closeDeleteModalFunc();
        return;
    }
    
    // Show loading state
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    const originalText = deleteBtn.innerHTML;
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = `
        <svg class="spinner" style="width: 20px; height: 20px; animation: spin 1s linear infinite;" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" opacity="0.25"></circle>
            <path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" opacity="0.75"></path>
        </svg>
        Deleting...
    `;
    
    try {
        const result = await DataStore.deleteUser(userToDelete);
        
        if (result.success) {
            console.log('✅ User deleted successfully');
            
            // Show detailed success message for coaches
            if (user.user_type === 'coach' && result.summary) {
                console.log('📊 Deletion summary:', result.summary);
                
                // Build detailed notification
                let message = `Coach ${user.user_name} deleted successfully!\n\n`;
                
                if (result.deleted_items) {
                    const items = result.deleted_items;
                    message += `Removed:\n`;
                    message += `• ${items.students?.length || 0} students\n`;
                    message += `• ${items.classes?.length || 0} classes\n`;
                    message += `• ${items.enrollments || 0} enrollments\n`;
                    message += `• ${items.bmi_records || 0} BMI records\n`;
                    message += `• ${items.jump_records || 0} jump records`;
                }
                
                showNotification(message, 'success');
            } else {
                showNotification(`User ${user.user_name} deleted successfully!`, 'success');
            }
            
            closeDeleteModalFunc();
            await loadUsers();
            userToDelete = null;
        } else {
            console.error('❌ Failed to delete user:', result.error);
            showNotification('Failed to delete user: ' + (result.error || 'Unknown error'), 'error');
            
            // Reset button
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
        }
    } catch (error) {
        console.error('❌ Error deleting user:', error);
        showNotification('Failed to delete user', 'error');
        
        // Reset button
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = originalText;
    }
}

// Close modals
function closeUserModal() {
    document.getElementById('userModal').classList.remove('active');
    document.getElementById('userForm').reset();
    currentEditUserId = null;
    document.body.style.overflow = 'hidden';
    
    const userIdField = document.getElementById('userId');
    userIdField.style.borderColor = '';
    userIdField.style.borderWidth = '';
    
    const sportField = document.getElementById('sport');
    const sportFieldContainer = document.getElementById('sportField');
    
    sportField.disabled = false;
    sportField.required = true;
    sportFieldContainer.style.opacity = '1';
    sportFieldContainer.style.pointerEvents = 'auto';
}

function closeViewModalFunc() {
    document.getElementById('viewModal').classList.remove('active');
    document.body.style.overflow = 'hidden';
}

function closeDeleteModalFunc() {
    document.getElementById('deleteModal').classList.remove('active');
    userToDelete = null;
    
    // Reset delete button
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    if (deleteBtn) {
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = `
            <svg class="btn-icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
            </svg>
            Delete
        `;
    }
}

// Show notification with icon
function showNotification(message, type = 'success') {
    let notification = document.getElementById('notification');
    if (!notification) {
        notification = document.createElement('div');
        notification.id = 'notification';
        notification.className = 'notification';
        document.body.appendChild(notification);
    }
    
    const icon = type === 'success' 
        ? '<svg class="notification-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>'
        : '<svg class="notification-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';
    
    // Format message with line breaks
    const formattedMessage = message.replace(/\n/g, '<br>');
    
    notification.innerHTML = icon + '<span>' + formattedMessage + '</span>';
    notification.className = `notification ${type} active`;
    
    console.log(`${type === 'success' ? '✅' : '❌'} Notification:`, message);
    
    setTimeout(() => {
        notification.classList.remove('active');
    }, type === 'success' && message.length > 100 ? 5000 : 3500);
}

// Row selection functionality
document.addEventListener('click', function(e) {
    const clickedButton = e.target.closest('button');
    
    if (clickedButton) {
        const isActionButton = clickedButton.classList.contains('view-btn') || 
                               clickedButton.classList.contains('edit-btn');
        
        if (isActionButton) {
            console.log('🔘 Action button clicked, skipping row selection');
            return;
        }
    }
    
    const row = e.target.closest('.user-table tbody tr');
    
    if (row && !e.target.closest('.action-cell')) {
        console.log('📌 Row selected:', row.dataset.userId);
        
        document.querySelectorAll('.user-table tbody tr').forEach(r => {
            r.classList.remove('selected');
        });
        
        row.classList.add('selected');
    }
});

// Handle keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        console.log('⌨️ ESC pressed - closing modals');
        
        if (document.getElementById('userModal').classList.contains('active')) {
            closeUserModal();
        }
        if (document.getElementById('viewModal').classList.contains('active')) {
            closeViewModalFunc();
        }
        if (document.getElementById('deleteModal').classList.contains('active')) {
            closeDeleteModalFunc();
        }
        if (document.getElementById('logoutConfirmModal').classList.contains('active')) {
            hideLogoutConfirmModal();
        }
    }
    
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        console.log('⌨️ Ctrl+N pressed - opening add user modal');
        openAddUserModal();
    }
    
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            console.log('⌨️ Ctrl+F pressed - focusing search');
            searchInput.focus();
            searchInput.select();
        }
    }
});

// Add spinning animation for loading states
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);

// Make functions globally accessible
window.editUser = editUser;
window.viewUser = viewUser;
window.handleFormSubmit = handleFormSubmit;
window.openDeleteModal = openDeleteModal;
window.confirmDelete = confirmDelete;
window.closeUserModal = closeUserModal;
window.closeViewModalFunc = closeViewModalFunc;
window.closeDeleteModalFunc = closeDeleteModalFunc;
window.showLogoutConfirmModal = showLogoutConfirmModal;
window.hideLogoutConfirmModal = hideLogoutConfirmModal;
window.handleLogout = handleLogout;

// Debug helper
window.debugAdmin = function() {
    console.log('=== Admin Debug Info ===');
    console.log('Current Admin:', currentAdmin);
    console.log('All Users Count:', allUsers.length);
    console.log('Current Edit User ID:', currentEditUserId);
    console.log('User To Delete:', userToDelete);
    console.log('DataStore Available:', typeof DataStore !== 'undefined');
    console.log('API Base:', DataStore.API_BASE);
    console.log('Sport Field Type:', document.getElementById('sport').tagName);
    
    // Show coach statistics
    const coaches = allUsers.filter(u => u.user_type === 'coach');
    console.log('Total Coaches:', coaches.length);
    coaches.forEach(coach => {
        console.log(`  - ${coach.user_name} (${coach.user_id}): Sport = ${coach.sport}`);
    });
};

console.log('✅✅✅ Admin Interface: Fully Initialized with Cascading Delete');
console.log('🔥 NEW FEATURES:');
console.log('   ✅ Cascading delete for coaches');
console.log('   ✅ Deletion preview with statistics');
console.log('   ✅ Enhanced confirmation dialogs');
console.log('   ✅ Progress tracking during deletion');
console.log('   ✅ Detailed deletion summaries');
console.log('💡 Tip: Type debugAdmin() in console for debug info');
console.log('💡 Keyboard shortcuts: Ctrl+N (Add User), Ctrl+F (Search), ESC (Close)');
