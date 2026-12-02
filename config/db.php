<?php
/**
 * Database Configuration File
 * Handles MySQL database connection for TherapyConnect
 */

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'therapyconnect');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error() . "<br>Make sure XAMPP MySQL is running and database 'therapyconnect' exists.");
}

// Set charset to utf8mb4 for proper emoji and special character support
mysqli_set_charset($conn, "utf8mb4");

/**
 * Function to sanitize input data
 * Prevents XSS attacks
 */
function sanitize_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return mysqli_real_escape_string($conn, $data);
}

/**
 * Function to validate email
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Function to check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Function to check user role
 */
function check_role($required_role) {
    if (!is_logged_in()) {
        header("Location: ../auth/login.php");
        exit();
    }
    
    if ($_SESSION['role'] !== $required_role) {
        header("Location: ../" . $_SESSION['role'] . "/dashboard.php");
        exit();
    }
}

/**
 * Function to get user info by ID
 */
function get_user_by_id($user_id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

/**
 * Function to format time ago
 */
function time_ago($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "Just now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "Yesterday" : "$days days ago";
    } else if ($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}

/**
 * Function to generate random session link for video calls
 */
function generate_session_link() {
    return bin2hex(random_bytes(16));
}

/**
 * Function to send JSON response (for AJAX)
 */
function json_response($success, $message, $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

/**
 * Function to get unread message count
 */
function get_unread_count($user_id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND read_status = 0");
    if (!$stmt) {
        return 0;
    }
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
}

/**
 * Function to get upcoming appointments count
 */
function get_upcoming_appointments_count($user_id, $role) {
    global $conn;
    $today = date('Y-m-d');
    
    if ($role === 'patient') {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM appointments WHERE patient_id = ? AND appointment_date >= ? AND status = 'scheduled'");
    } else {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM appointments WHERE therapist_id = ? AND appointment_date >= ? AND status = 'scheduled'");
    }
    
    if (!$stmt) {
        return 0;
    }
    
    mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
}
?>