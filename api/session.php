<?php
/**
 * vumpIT Session Management
 * 
 * Handles user sessions and authentication state
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * 
 * @return bool True if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

/**
 * Get logged in user ID
 * 
 * @return string|null User ID or null if not logged in
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get logged in user type
 * 
 * @return string|null User type or null if not logged in
 */
function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

/**
 * Get logged in user data
 * 
 * @return array|null User data array or null if not logged in
 */
function getUserData() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'user_type' => $_SESSION['user_type'],
        'first_name' => $_SESSION['first_name'] ?? '',
        'last_name' => $_SESSION['last_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? ''
    ];
}

/**
 * Set user session after successful login
 * 
 * @param array $userData User data from database
 */
function setUserSession($userData) {
    $_SESSION['user_id'] = $userData['user_id'];
    $_SESSION['user_type'] = $userData['user_type'];
    $_SESSION['first_name'] = $userData['first_name'];
    $_SESSION['last_name'] = $userData['last_name'];
    $_SESSION['email'] = $userData['email'] ?? '';
    $_SESSION['full_name'] = $userData['first_name'] . ' ' . $userData['last_name'];
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
}

/**
 * Destroy user session (logout)
 */
function destroyUserSession() {
    $_SESSION = array();
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Check session timeout
 * 
 * @param int $timeout Timeout in seconds (default: 3600 = 1 hour)
 * @return bool True if session is valid
 */
function checkSessionTimeout($timeout = 3600) {
    if (!isset($_SESSION['last_activity'])) {
        return false;
    }
    
    if ((time() - $_SESSION['last_activity']) > $timeout) {
        destroyUserSession();
        return false;
    }
    
    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Require login - redirect to index if not logged in
 * 
 * @param string $redirectUrl URL to redirect if not logged in
 */
function requireLogin($redirectUrl = 'index.php') {
    if (!isLoggedIn() || !checkSessionTimeout()) {
        header("Location: $redirectUrl");
        exit;
    }
}

/**
 * Require specific user type
 * 
 * @param string|array $allowedTypes Allowed user types
 * @param string $redirectUrl URL to redirect if unauthorized
 */
function requireUserType($allowedTypes, $redirectUrl = 'index.php') {
    requireLogin($redirectUrl);
    
    $allowedTypes = is_array($allowedTypes) ? $allowedTypes : [$allowedTypes];
    $userType = getUserType();
    
    if (!in_array($userType, $allowedTypes)) {
        header("Location: $redirectUrl");
        exit;
    }
}

/**
 * Regenerate session ID for security
 */
function regenerateSession() {
    session_regenerate_id(true);
}
?>