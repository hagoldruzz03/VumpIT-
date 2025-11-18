<?php
/**
 * vumpIT Logout Handler
 * 
 * Destroys PHP session and redirects to login page
 */

session_start();
require_once 'api/session.php';

// Destroy the session
destroyUserSession();

// Redirect to login page
header('Location: index.php');
exit;
?>