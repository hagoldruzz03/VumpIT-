// vumpIT Login System - API Integrated with Refresh Button & Auto-focus
document.addEventListener('DOMContentLoaded', function() {
    if (typeof DataStore === 'undefined') {
        console.error('DataStore not loaded');
        return;
    }
    
    setupEventListeners();
    checkExistingSession();
    setupVideoTutorialIcon();
    setupAboutUsIcon();
    setupRefreshButton();
    
    // Initial focus on RFID input
    focusRFIDInput();
});

// Function to focus on RFID input
function focusRFIDInput() {
    setTimeout(() => {
        const userIdInput = document.getElementById('userId');
        if (userIdInput) {
            userIdInput.focus();
            console.log('RFID input focused and ready');
        }
    }, 300);
}

// Re-focus RFID input whenever returning to main view
function refocusOnReturn() {
    focusRFIDInput();
}

function setupEventListeners() {
    const userId = document.getElementById('userId');
    if (!userId) return;
    
    let typingTimer;
    let lastProcessedValue = '';
    let isProcessing = false;
    
    const processLogin = async () => {
        const value = userId.value.trim();
        if (value === lastProcessedValue || isProcessing || !value) return;
        
        isProcessing = true;
        lastProcessedValue = value;
        await handleAutoLogin(value);
        isProcessing = false;
    };
    
    userId.addEventListener('input', () => {
        clearTimeout(typingTimer);
        const value = userId.value.trim();
        if (value) {
            showVerificationModal('checking', 'Checking...');
            typingTimer = setTimeout(processLogin, 800);
        } else {
            hideVerificationModal();
        }
    });
    
    userId.addEventListener('keypress', (e) => {
        if (e.key === 'Enter' && userId.value.trim()) {
            clearTimeout(typingTimer);
            processLogin();
        }
    });
    
    // Re-focus when clicking anywhere on the page
    document.addEventListener('click', (e) => {
        // Don't refocus if clicking on modal elements or buttons
        if (!e.target.closest('.modal') && 
            !e.target.closest('.icon-btn') && 
            !e.target.closest('.verification-modal') &&
            !e.target.closest('.refresh-btn')) {
            focusRFIDInput();
        }
    });
}

async function handleAutoLogin(userId) {
    if (!userId) return;
    
    try {
        const result = await DataStore.login(userId);
        
        if (!result.success) {
            // Show error - DO NOT clear input automatically
            showVerificationModal('error', result.error || 'User not found', true);
            return;
        }
        
        const user = result.user;
        const userType = user.user_type?.toLowerCase();
        
        showVerificationModal('success', 'Login successful!');
        
        if (userType === 'coach') {
            sessionStorage.setItem('loggedInUser', JSON.stringify(user));
            sessionStorage.setItem('userType', 'coach');
            sessionStorage.setItem('loggedInCoach', JSON.stringify(user));
            setTimeout(() => window.location.href = 'coach.php', 800);
        } else if (userType === 'student' || userType === 'athlete') {
            sessionStorage.setItem('loggedInUser', JSON.stringify(user));
            sessionStorage.setItem('userType', userType);
            sessionStorage.setItem('loggedInStudent', userId);
            sessionStorage.setItem('loggedInStudentData', JSON.stringify(user));
            setTimeout(() => window.location.href = 'student.php', 800);
        } else if (userType === 'admin') {
            sessionStorage.setItem('loggedInUser', JSON.stringify(user));
            sessionStorage.setItem('userType', 'admin');
            sessionStorage.setItem('loggedInAdmin', JSON.stringify(user));
            setTimeout(() => window.location.href = 'admin.php', 800);
        }
    } catch (error) {
        console.error('Login error:', error);
        showVerificationModal('error', 'Login failed. Try again.', true);
    }
}

function showVerificationModal(status, message, showRefreshBtn = false) {
    const modal = document.getElementById('verificationModal');
    if (!modal) return;
    
    modal.className = 'verification-modal active ' + status;
    const text = modal.querySelector('.verification-text');
    if (text) text.textContent = message;
    
    // Update icon based on status
    const iconContainer = modal.querySelector('.verification-icon');
    if (iconContainer) {
        if (status === 'checking') {
            iconContainer.innerHTML = `
                <svg class="verification-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                </svg>
            `;
        } else if (status === 'success') {
            iconContainer.innerHTML = `
                <svg class="verification-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            `;
        } else if (status === 'error') {
            iconContainer.innerHTML = `
                <svg class="verification-error" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            `;
        }
    }
    
    // Auto-hide error messages after 4 seconds
    if (status === 'error') {
        setTimeout(() => hideVerificationModal(), 4000);
    }
}

function hideVerificationModal() {
    const modal = document.getElementById('verificationModal');
    if (modal) modal.className = 'verification-modal';
}

// Setup Refresh Button - Opens index.php
function setupRefreshButton() {
    const refreshBtn = document.getElementById('refreshBtn');
    
    if (refreshBtn) {
        refreshBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            
            console.log('Refresh button clicked: Redirecting to index.php...');
            
            // Redirect to index.php
            window.location.href = 'index.php';
        });
    }
}

function checkExistingSession() {
    const userType = sessionStorage.getItem('userType');
    const loggedInUser = sessionStorage.getItem('loggedInUser');
    
    if (loggedInUser && userType) {
        if (userType === 'coach') {
            window.location.href = 'coach.php';
        } else if (userType === 'student' || userType === 'athlete') {
            window.location.href = 'student.php';
        } else if (userType === 'admin') {
            window.location.href = 'admin.php';
        }
    }
}

function setupVideoTutorialIcon() {
    const btn = document.getElementById('videoTutorialIconBtn');
    const modal = document.getElementById('videoTutorialModal');
    const closeBtn = document.getElementById('tutorialCloseBtn');
    
    if (btn && modal) {
        btn.onclick = () => {
            modal.classList.add('active');
        };
        
        if (closeBtn) {
            closeBtn.onclick = () => {
                modal.classList.remove('active');
                // Re-focus RFID input when closing modal
                refocusOnReturn();
            };
        }
    }
}

function setupAboutUsIcon() {
    const btn = document.getElementById('aboutUsIconBtn');
    const modal = document.getElementById('aboutUsModal');
    const closeBtn = document.getElementById('aboutCloseBtn');
    
    if (btn && modal) {
        btn.onclick = () => {
            modal.classList.add('active');
        };
        
        if (closeBtn) {
            closeBtn.onclick = () => {
                modal.classList.remove('active');
                // Re-focus RFID input when closing modal
                refocusOnReturn();
            };
        }
    }
}

// Handle visibility change - refocus when tab becomes visible
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
        focusRFIDInput();
    }
});

// Handle window focus - refocus when window regains focus
window.addEventListener('focus', () => {
    focusRFIDInput();
});