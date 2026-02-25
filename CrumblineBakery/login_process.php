<?php
// Ensure session starts safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validation
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please fill in all fields";
        header("Location: login.php");
        exit();
    }
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT id, full_name, email, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            
            // Set basic session info
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];

            // Determine if Admin or Customer
            // Based on your previous logic, ID 1 is the Admin
            if ($user['id'] == 1) {
                $_SESSION['is_admin'] = true;
                header("Location: admin_dashboard.php");
            } else {
                $_SESSION['is_admin'] = false;
                header("Location: dashboard.php");
            }
            exit();
            
        } else {
            $_SESSION['error'] = "Invalid email or password";
        }
    } else {
        $_SESSION['error'] = "Invalid email or password";
    }
    
    $stmt->close();
    header("Location: login.php");
    exit();
}

$conn->close();
?>